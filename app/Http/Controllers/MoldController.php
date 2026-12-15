<?php

namespace App\Http\Controllers;

use App\Exports\MoldsExport;
use App\Models\Mold;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class MoldController extends Controller
{
    private const CATEGORIES = ['Blow', 'Inject'];
    private const UNITS      = ['Day', 'Month', 'Year'];

    public function index(Request $request)
    {
        $query = Mold::query()->where('is_active', true);

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(fn ($w) => $w
                ->where('part_name', 'like', "%{$q}%")
                ->orWhere('part_no', 'like', "%{$q}%")
                ->orWhere('no_mold', 'like', "%{$q}%")
                ->orWhere('customer', 'like', "%{$q}%")
                ->orWhere('project', 'like', "%{$q}%")
                ->orWhere('name_tag_kmi', 'like', "%{$q}%"));
        }

        if ($request->filled('kategori')) {
            $query->where('category', $request->kategori);
        }

        if (in_array($request->kondisi, ['aktif', 'runout'], true)) {
            $query->where('kondisi', $request->kondisi);
        }

        $today = Carbon::today()->toDateString();
        $warn  = Mold::warningStartSql();

        if ($request->status === 'expired') {
            $query->whereDate('next_due_date', '<', $today);
        } elseif ($request->status === 'warning') {
            $query->whereDate('next_due_date', '>=', $today)
                  ->whereRaw("DATE({$warn}) <= ?", [$today]);
        } elseif ($request->status === 'normal') {
            $query->whereRaw("DATE({$warn}) > ?", [$today]);
        }

        $molds = $query->orderBy('next_due_date')
            ->orderBy('part_name')
            ->paginate(10)
            ->withQueryString();

        return view('molds.index', [
            'molds'      => $molds,
            'categories' => self::CATEGORIES,
        ]);
    }

    /**
     * Print preview: semua mold sesuai filter aktif (tanpa paginasi).
     * Memakai query yang sama dengan export Excel supaya hasilnya konsisten.
     */
    public function print(Request $request)
    {
        $molds = (new MoldsExport(
            $request->query('q'),
            $request->query('kategori'),
            $request->query('status')
        ))->collection();

        $filters = collect([
            $request->filled('q')        ? 'Pencarian: "' . $request->q . '"' : null,
            $request->filled('kategori') ? 'Kategori: ' . $request->kategori : null,
            $request->filled('status')   ? 'Status: ' . ucfirst($request->status) : null,
        ])->filter()->implode(', ');

        return view('molds.print', [
            'molds'   => $molds,
            'filters' => $filters ?: 'Semua mold aktif',
            'counts'  => [
                'expired' => $molds->where('status', 'expired')->count(),
                'warning' => $molds->where('status', 'warning')->count(),
                'normal'  => $molds->where('status', 'normal')->count(),
            ],
        ]);
    }

    public function create()
    {
        $this->authorizePic();

        return view('molds.create', [
            'categories' => self::CATEGORIES,
            'types'      => self::CATEGORIES,
            'units'      => self::UNITS,
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizePic();

        $data = $request->validate($this->rules(), $this->messages(), $this->attributes());

        $mold = Mold::create($data + [
            'next_due_date' => Mold::calculateDueDate($data['last_replaced_date'], (int) $data['frequency_value'], $data['frequency_unit']),
            'pic_id'        => auth()->id(),
            'is_active'     => true,
        ]);

        $this->triggerReminder($mold);

        return redirect()->route('molds.index')->with('success', 'Mold berhasil ditambahkan.');
    }

    public function edit(Mold $mold)
    {
        $this->authorizePic();

        return view('molds.edit', [
            'mold'       => $mold,
            'categories' => self::CATEGORIES,
            'types'      => self::CATEGORIES,
            'units'      => self::UNITS,
        ]);
    }

    public function update(Request $request, Mold $mold)
    {
        $this->authorizePic();

        $data = $request->validate($this->rules($mold), $this->messages(), $this->attributes());

        $newDue  = Mold::calculateDueDate($data['last_replaced_date'], (int) $data['frequency_value'], $data['frequency_unit']);
        $payload = $data + ['next_due_date' => $newDue];

        // Jatuh tempo berubah = siklus baru, jadi reminder boleh dikirim lagi
        if (! $mold->next_due_date || ! $mold->next_due_date->equalTo($newDue)) {
            $payload['reminder_sent_at'] = null;
        }

        $mold->update($payload);

        $this->triggerReminder($mold->refresh());

        return redirect()->route('molds.index')->with('success', 'Data mold berhasil diperbarui.');
    }

    // Tidak menghapus permanen, supaya riwayat penggantian tetap aman.
    public function destroy(Mold $mold)
    {
        $this->authorizePic();

        $mold->update(['is_active' => false]);

        return redirect()->route('molds.index')->with('success', 'Mold berhasil dihapus.');
    }

    /**
     * Atasan mengubah kondisi mold: aktif <-> runout.
     * Runout wajib disertai alasan; kembali ke aktif menghapus data runout.
     */
    public function updateCondition(Request $request, Mold $mold)
    {
        abort_if(auth()->user()->isPic(), 403);

        $data = $request->validate([
            'kondisi'       => ['required', Rule::in(array_keys(Mold::KONDISI))],
            'runout_reason' => ['required_if:kondisi,runout', 'nullable', Rule::in(array_keys(Mold::RUNOUT_REASONS))],
            'runout_note'   => ['nullable', 'string', 'max:255'],
        ], [
            'runout_reason.required_if' => 'Alasan runout wajib dipilih.',
            'runout_reason.in'          => 'Alasan runout tidak valid.',
        ]);

        if ($data['kondisi'] === 'runout') {
            $mold->update([
                'kondisi'       => 'runout',
                'runout_reason' => $data['runout_reason'],
                'runout_note'   => $data['runout_note'] ?? null,
                'runout_at'     => now(),
                'runout_by'     => auth()->id(),
            ]);

            return back()->with('success', "Mold \"{$mold->part_name}\" ditandai runout.");
        }

        $mold->update([
            'kondisi'       => 'aktif',
            'runout_reason' => null,
            'runout_note'   => null,
            'runout_at'     => null,
            'runout_by'     => null,
        ]);

        return back()->with('success', "Mold \"{$mold->part_name}\" dikembalikan ke aktif.");
    }

    private function triggerReminder(Mold $mold): void
    {
        if ($mold->status === 'normal' || $mold->reminder_sent_at) {
            return;
        }

        try {
            Artisan::call('reminders:send');
        } catch (\Throwable $e) {
            Log::warning('Reminder otomatis gagal: ' . $e->getMessage());
        }
    }

    private function authorizePic(): void
    {
        abort_unless(auth()->user()->isPic(), 403);
    }

    /**
     * @param  Mold|null  $ignore  mold yang sedang diedit (dikecualikan dari cek duplikat)
     */
    private function rules(?Mold $ignore = null): array
    {
        return [
            // No Mold tidak boleh sama dengan mold aktif lain (aturan sama dengan impor Excel).
            'no_mold' => ['nullable', 'string', 'max:100', function ($attribute, $value, $fail) use ($ignore) {
                $value = trim((string) $value);

                if ($value === '' || $value === '-') {
                    return;
                }

                $dup = Mold::where('is_active', true)
                    ->where('no_mold', $value)
                    ->when($ignore, fn ($q) => $q->where('id', '!=', $ignore->id))
                    ->first();

                if ($dup) {
                    $fail("No Mold sudah dipakai oleh mold \"{$dup->part_name}\".");
                }
            }],
            'part_name' => ['required', 'string', 'max:150', function ($attribute, $value, $fail) use ($ignore) {
                // Nama part boleh sama. Cek nama hanya bila part no dikosongkan,
                // dan hanya terhadap mold lain yang juga tanpa part no.
                $partNo = trim((string) request('part_no'));

                if ($partNo !== '' && $partNo !== '-') {
                    return;
                }

                $dup = Mold::where('is_active', true)
                    ->where('part_name', $value)
                    ->where(fn ($q) => $q->whereNull('part_no')->orWhere('part_no', '')->orWhere('part_no', '-'))
                    ->when($ignore, fn ($q) => $q->where('id', '!=', $ignore->id))
                    ->exists();

                if ($dup) {
                    $fail('Part name sudah ada. Isi part no agar bisa dibedakan.');
                }
            }],
            'part_no' => ['nullable', 'string', 'max:150', function ($attribute, $value, $fail) use ($ignore) {
                if ($dup = Mold::findActiveByPartNo($value, $ignore?->id)) {
                    $fail("Part no sudah dipakai oleh mold \"{$dup->part_name}\".");
                }
            }],
            'customer'                => ['nullable', 'string', 'max:150'],
            'project'                 => ['nullable', 'string', 'max:150'],
            'category'                => ['nullable', Rule::in(self::CATEGORIES)],
            'name_tag_kmi'            => ['nullable', 'string', 'max:150'],
            'spec'                    => ['nullable', 'string', 'max:150'],
            'type'                    => ['nullable', 'string', 'max:100'],
            'location'                => ['nullable', 'string', 'max:100'],
            'location_yearly_expired' => ['nullable', 'string', 'max:150'],
            'kebutuhan'               => ['nullable', 'integer', 'min:0'],
            'supplier'                => ['nullable', 'string', 'max:150'],
            'frequency_value'         => ['required', 'integer', 'min:1'],
            'frequency_unit'          => ['required', Rule::in(self::UNITS)],
            'lead_time_value'         => ['required', 'integer', 'min:1'],
            'lead_time_unit'          => ['required', Rule::in(self::UNITS)],
            'last_replaced_date'      => ['required', 'date', 'before_or_equal:today'],
        ];
    }

    private function messages(): array
    {
        return [
            'required'      => ':attribute wajib diisi.',
            'max'           => ':attribute terlalu panjang.',
            'min'           => ':attribute harus lebih dari 0.',
            'integer'       => ':attribute harus berupa angka.',
            'kebutuhan.min' => 'Kebutuhan tidak boleh negatif.',
            'date'          => ':attribute tidak valid.',
            'last_replaced_date.before_or_equal' => 'Penggantian terakhir tidak boleh melewati hari ini.',
        ];
    }

    private function attributes(): array
    {
        return [
            'no_mold'                 => 'No Mold',
            'part_name'               => 'Part name',
            'part_no'                 => 'Part no',
            'customer'                => 'Customer',
            'project'                 => 'Project',
            'category'                => 'Kategori',
            'name_tag_kmi'            => 'Name Tag KMI',
            'spec'                    => 'Spec',
            'type'                    => 'Tipe',
            'location'                => 'Lokasi',
            'location_yearly_expired' => 'Lokasi per tahun expired',
            'kebutuhan'               => 'Kebutuhan',
            'supplier'                => 'Supplier',
            'frequency_value'         => 'Frekuensi',
            'frequency_unit'          => 'Satuan frekuensi',
            'lead_time_value'         => 'Lead time',
            'lead_time_unit'          => 'Satuan lead time',
            'last_replaced_date'      => 'Penggantian terakhir',
        ];
    }
}