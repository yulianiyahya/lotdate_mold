<?php

namespace App\Imports;

use App\Models\Mold;
use App\Models\ReplacementHistory;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToCollection;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Import mold dari Excel.
 *
 * Aturan No Mold:
 *  - Baris dengan No Mold yang sama dianggap SATU mold.
 *  - Baris dengan "Penggantian terakhir" paling baru menjadi data mold.
 *  - Baris yang lebih lama masuk ke RIWAYAT PENGGANTIAN mold tersebut
 *    (langsung berstatus disetujui).
 *  - Baris lama yang tanggalnya sama dengan baris lain dianggap dobel dan dilewati.
 *  - Baris tanpa No Mold diperlakukan sebagai mold sendiri.
 *
 * Aturan duplikat terhadap data yang sudah ada di database:
 *  - No Mold sudah dipakai mold aktif  : seluruh kelompok dilewati.
 *  - Part no terisi dan sudah dipakai  : seluruh kelompok dilewati.
 *  - Part no kosong, nama sudah ada    : seluruh kelompok dilewati.
 *
 * Kolom dikenali dari NAMA header, bukan urutannya. Kolom tak dikenal
 * (No, Remarks, dan lain-lain) diabaikan.
 */
class MoldsImport implements ToCollection
{
    public int $imported = 0;        // jumlah mold baru
    public int $historyImported = 0; // jumlah baris riwayat penggantian
    public int $skipped = 0;
    public array $errors = [];

    /** Berapa baris teratas yang dicek untuk mencari baris header. */
    private const HEADER_SCAN_ROWS = 15;

    private const UNITS = [
        'day' => 'Day', 'hari' => 'Day',
        'month' => 'Month', 'bulan' => 'Month',
        'year' => 'Year', 'tahun' => 'Year',
    ];

    private const CATEGORIES = [
        'blow'   => 'Blow',
        'inject' => 'Inject',
    ];

    /** Nama header (sudah di-slug) => nama field baku. */
    private const ALIASES = [
        'no_mold'                   => 'no_mold',
        'part_name'                 => 'part_name',
        'part_name_kode_mold'       => 'part_name',
        'part_no'                   => 'part_no',
        'customer'                  => 'customer',
        'project'                   => 'project',
        'kategori'                  => 'kategori',
        'name_tag_kmi'              => 'name_tag_kmi',
        'spec'                      => 'spec',
        'tipe'                      => 'tipe',
        'lokasi'                    => 'lokasi',
        'lokasi_per_tahun_expired'  => 'lokasi_per_tahun_expired',
        'kebutuhan'                 => 'kebutuhan',
        'kebutuhan_pcs'             => 'kebutuhan',
        'supplier'                  => 'supplier',
        'installed_by'              => 'installed_by',
        'penggantian_terakhir'      => 'penggantian_terakhir',
        'frekuensi_nilai'           => 'frekuensi_nilai',
        'frekuensi_penggantian'     => 'frekuensi_nilai',
        'frekuensi_satuan'          => 'frekuensi_satuan',
        'satuan_frekuensi'          => 'frekuensi_satuan',
        'lead_time_nilai'           => 'lead_time_nilai',
        'lead_time_mulai_warning'   => 'lead_time_nilai',
        'lead_time_satuan'          => 'lead_time_satuan',
        'satuan_lead_time'          => 'lead_time_satuan',
    ];

    public function collection(Collection $rows)
    {
        $rows = $rows->values();

        [$headerIndex, $columns] = $this->findHeader($rows);

        if ($headerIndex === null) {
            $this->errors[] = 'Baris header tidak ditemukan. Pastikan file memiliki kolom '
                . 'Part name, Frekuensi penggantian, Lead time, dan Penggantian terakhir. '
                . 'Gunakan tombol "Unduh template" bila ragu.';
            $this->skipped++;

            return;
        }

        /* ===== Tahap 1: baca & validasi tiap baris ===== */
        $records = [];

        foreach ($rows as $i => $row) {
            if ($i <= $headerIndex) {
                continue; // judul, ringkasan, dan header itu sendiri
            }

            $line  = $i + 1; // nomor baris sebenarnya di Excel
            $cells = $row instanceof Collection ? $row->toArray() : (array) $row;

            // Baris dianggap kosong bila semua kolom yang dikenali kosong
            $hasData = collect($columns)->contains(
                fn ($idx) => trim((string) ($cells[$idx] ?? '')) !== ''
            );

            if (! $hasData) {
                continue;
            }

            $get = fn (string $key) => isset($columns[$key]) ? ($cells[$columns[$key]] ?? null) : null;

            // Lewati baris contoh dari template lama
            if ($this->text($get('spec')) === 'Spec contoh'
                && $this->text($get('supplier')) === 'PT Contoh') {
                continue;
            }

            $data = [
                'no_mold'                 => $this->text($get('no_mold')),
                'part_name'               => $this->text($get('part_name')),
                'part_no'                 => $this->partNo($get('part_no')),
                'customer'                => $this->text($get('customer')),
                'project'                 => $this->text($get('project')),
                'category'                => $this->category($get('kategori')),
                'name_tag_kmi'            => $this->text($get('name_tag_kmi')),
                'spec'                    => $this->text($get('spec')),
                'type'                    => $this->text($get('tipe')),
                'location'                => $this->text($get('lokasi')),
                'location_yearly_expired' => $this->text($get('lokasi_per_tahun_expired')),
                'kebutuhan'               => $this->number($get('kebutuhan')),
                'supplier'                => $this->text($get('supplier')),
                'installed_by'            => $this->text($get('installed_by')),
                'frequency_value'         => $this->number($get('frekuensi_nilai')),
                'frequency_unit'          => self::UNITS[strtolower($this->text($get('frekuensi_satuan')))] ?? null,
                'lead_time_value'         => $this->number($get('lead_time_nilai')),
                'lead_time_unit'          => self::UNITS[strtolower($this->text($get('lead_time_satuan')))] ?? null,
                'last_replaced_date'      => $this->parseDate($get('penggantian_terakhir')),
            ];

            $validator = Validator::make($data, [
                'no_mold'            => 'nullable|string|max:100',
                'part_name'          => 'required|string|max:150',
                'customer'           => 'nullable|string|max:150',
                'project'            => 'nullable|string|max:150',
                'category'           => 'nullable|in:Blow,Inject',
                'name_tag_kmi'       => 'nullable|string|max:150',
                'kebutuhan'          => 'nullable|integer|min:0',
                'frequency_value'    => 'required|integer|min:1',
                'frequency_unit'     => 'required|in:Day,Month,Year',
                'lead_time_value'    => 'required|integer|min:1',
                'lead_time_unit'     => 'required|in:Day,Month,Year',
                'last_replaced_date' => 'required|date|before_or_equal:today',
            ], [
                'part_name.required'          => 'Part name wajib diisi.',
                'category.in'                 => 'Kategori harus Blow atau Inject.',
                'frequency_value.required'    => 'Frekuensi penggantian wajib diisi (angka).',
                'frequency_unit.required'     => 'Satuan frekuensi harus Hari/Bulan/Tahun.',
                'frequency_unit.in'           => 'Satuan frekuensi harus Hari/Bulan/Tahun.',
                'lead_time_value.required'    => 'Lead time wajib diisi (angka).',
                'lead_time_unit.required'     => 'Satuan lead time harus Hari/Bulan/Tahun.',
                'lead_time_unit.in'           => 'Satuan lead time harus Hari/Bulan/Tahun.',
                'last_replaced_date.required' => 'Penggantian terakhir wajib diisi (dd/mm/yyyy).',
                'last_replaced_date.before_or_equal' => 'Penggantian terakhir tidak boleh melewati hari ini.',
            ]);

            if ($validator->fails()) {
                $this->skipped++;
                $this->errors[] = "Baris {$line}: " . implode(' ', $validator->errors()->all());
                continue;
            }

            $records[] = ['idx' => $i, 'line' => $line, 'data' => $data];
        }

        /* ===== Tahap 2: kelompokkan per No Mold ===== */
        $groups = [];

        foreach ($records as $rec) {
            $noMold = $rec['data']['no_mold'];
            $key    = $noMold !== '' ? 'm:' . mb_strtolower($noMold) : 'r:' . $rec['line'];
            $groups[$key][] = $rec;
        }

        /* ===== Tahap 3: simpan tiap kelompok ===== */
        foreach ($groups as $recs) {
            $this->importGroup($recs);
        }
    }

    /**
     * Satu kelompok = satu mold (No Mold sama).
     * Baris terbaru jadi mold, sisanya jadi riwayat penggantian.
     */
    private function importGroup(array $recs): void
    {
        // Tanggal terbaru dulu; kalau sama, urutan baris di Excel
        usort($recs, function ($a, $b) {
            return strcmp($b['data']['last_replaced_date'], $a['data']['last_replaced_date'])
                ?: $a['idx'] <=> $b['idx'];
        });

        $master = array_shift($recs);
        $data   = $master['data'];
        $line   = $master['line'];
        $label  = $data['no_mold'] !== '' ? "No Mold {$data['no_mold']}" : "baris {$line}";

        // ---- Cek duplikat terhadap database ----
        $reason = $this->duplicateReason($data);

        if ($reason !== null) {
            $count = 1 + count($recs);
            $this->skipped += $count;
            $this->errors[] = "Baris {$line} ({$label}): {$reason}"
                . ($count > 1 ? " {$count} baris di kelompok ini dilewati." : '');
            return;
        }

        // ---- Riwayat: buang baris lama yang tanggalnya dobel ----
        $seen    = [$data['last_replaced_date'] => true];
        $history = [];

        foreach ($recs as $rec) {
            $date = $rec['data']['last_replaced_date'];

            if (isset($seen[$date])) {
                $this->skipped++;
                $this->errors[] = "Baris {$rec['line']} ({$label}): tanggal penggantian {$this->fmt($date)} sudah ada di baris lain, dilewati.";
                continue;
            }

            $seen[$date] = true;
            $history[]   = $rec;
        }

        // ---- Simpan mold + riwayat dalam satu transaksi ----
        try {
            DB::transaction(function () use ($data, $history) {
                $payload = $data;

                foreach ($payload as $k => $v) {
                    if ($v === '') {
                        $payload[$k] = null;
                    }
                }

                // Aturan jatuh tempo sama persis dengan form Tambah/Edit
                $payload['next_due_date'] = Mold::calculateDueDate(
                    $payload['last_replaced_date'],
                    (int) $payload['frequency_value'],
                    $payload['frequency_unit']
                );
                $payload['pic_id']    = auth()->id();
                $payload['is_active'] = true;

                $mold = Mold::create($payload);

                foreach ($history as $n => $rec) {
                    // Penggantian sebelumnya = baris berikutnya di daftar (lebih lama lagi)
                    $prev = $history[$n + 1]['data'] ?? null;
                    $this->insertHistory($mold, $rec['data'], $prev);
                }
            });
        } catch (\Throwable $e) {
            $count = 1 + count($recs);
            $this->skipped += $count;
            $this->errors[] = "Baris {$line} ({$label}): gagal disimpan. " . $e->getMessage();
            return;
        }

        $this->imported++;
        $this->historyImported += count($history);
    }

    /** Alasan kelompok ini ditolak karena bentrok dengan data di database (null = aman). */
    private function duplicateReason(array $data): ?string
    {
        if ($data['no_mold'] !== ''
            && Mold::where('is_active', true)->where('no_mold', $data['no_mold'])->exists()) {
            return "No Mold \"{$data['no_mold']}\" sudah dipakai oleh mold lain.";
        }

        if ($data['part_no'] !== '') {
            // Part no terisi: yang dicek HANYA part no (nama boleh sama)
            if ($dup = Mold::findActiveByPartNo($data['part_no'])) {
                return "part no \"{$data['part_no']}\" sudah dipakai oleh mold \"{$dup->part_name}\".";
            }

            return null;
        }

        // Part no kosong: cek nama hanya terhadap mold yang juga tanpa part no
        $exists = Mold::where('part_name', $data['part_name'])
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('part_no')->orWhere('part_no', ''))
            ->exists();

        return $exists ? "part name \"{$data['part_name']}\" (tanpa part no) sudah ada." : null;
    }

    /**
     * Tulis satu baris riwayat penggantian yang sudah disetujui.
     *
     * Kolom tabel replacement_history:
     *  replacement_date = tanggal penggantian
     *  old_due_date     = jatuh tempo sebelum penggantian ini
     *                     (dari penggantian sebelumnya; kalau tidak ada, dipakai
     *                      tanggal penggantian itu sendiri = dianggap tepat waktu)
     *  new_due_date     = jatuh tempo setelah penggantian ini
     *  changed_by       = user yang mengimpor
     */
    private function insertHistory(Mold $mold, array $data, ?array $prev): void
    {
        $table = (new ReplacementHistory())->getTable();
        $date  = $data['last_replaced_date'];

        $newDue = Mold::calculateDueDate(
            $date,
            (int) $data['frequency_value'],
            $data['frequency_unit']
        )->format('Y-m-d');

        $oldDue = $prev
            ? Mold::calculateDueDate(
                $prev['last_replaced_date'],
                (int) $prev['frequency_value'],
                $prev['frequency_unit']
            )->format('Y-m-d')
            : $date;

        $now = now();

        $values = [
            'mold_id'          => $mold->id,
            'replacement_date' => $date,
            'old_due_date'     => $oldDue,
            'new_due_date'     => $newDue,
            'status'           => 'approved',
            'changed_by'       => auth()->id(),
            'approved_by'      => auth()->id(),
            'approved_at'      => $now,
            'notes'            => 'Diimpor dari Excel',
            'created_at'       => $now,
            'updated_at'       => $now,
        ];

        // Hanya kolom yang benar-benar ada di tabel
        $existing = Schema::getColumnListing($table);

        DB::table($table)->insert(array_intersect_key($values, array_flip($existing)));
    }

    /**
     * Cari baris header di beberapa baris teratas.
     *
     * @return array{0: ?int, 1: array<string,int>} [indeks baris header, peta field => indeks kolom]
     */
    private function findHeader(Collection $rows): array
    {
        foreach ($rows->take(self::HEADER_SCAN_ROWS) as $i => $row) {
            $cells   = $row instanceof Collection ? $row->toArray() : (array) $row;
            $columns = [];

            foreach ($cells as $index => $value) {
                $slug = Str::slug((string) $value, '_');
                $key  = self::ALIASES[$slug] ?? null;

                if ($key !== null && ! isset($columns[$key])) {
                    $columns[$key] = $index;
                }
            }

            if (isset($columns['part_name'])) {
                return [$i, $columns];
            }
        }

        return [null, []];
    }

    private function fmt(string $ymd): string
    {
        return Carbon::parse($ymd)->format('d/m/Y');
    }

    /** Teks bersih. Tanda "-" (isi kosong pada file export) dianggap kosong. */
    private function text($value): string
    {
        $value = trim((string) ($value ?? ''));

        return $value === '-' ? '' : $value;
    }

    /** Part no: di file export satu part no per baris sel, di sistem dipisah koma. */
    private function partNo($value): string
    {
        $value = $this->text($value);

        if ($value === '') {
            return '';
        }

        $parts = preg_split('/[\r\n,]+/', $value) ?: [];
        $parts = array_filter(array_map('trim', $parts), fn ($p) => $p !== '' && $p !== '-');

        return implode(', ', $parts);
    }

    /** Kategori tidak peka huruf besar/kecil: BLOW, blow, Blow semuanya diterima. */
    private function category($value): string
    {
        $text = $this->text($value);

        return self::CATEGORIES[strtolower($text)] ?? $text;
    }

    /** Angka bersih. Kosong atau "-" menjadi null; 6.0 menjadi 6. */
    private function number($value)
    {
        if ($value === null) {
            return null;
        }

        $text = trim((string) $value);

        if ($text === '' || $text === '-') {
            return null;
        }

        if (is_numeric($text)) {
            return (float) $text == (int) $text ? (int) $text : (float) $text;
        }

        return $text; // biar ditolak oleh validator
    }

    private function parseDate($value): ?string
    {
        if ($value === null || trim((string) $value) === '' || trim((string) $value) === '-') {
            return null;
        }

        try {
            if (is_numeric($value)) {
                return Carbon::instance(ExcelDate::excelToDateTimeObject($value))->format('Y-m-d');
            }

            return Carbon::createFromFormat('d/m/Y', trim($value))->format('Y-m-d');
        } catch (\Throwable $e) {
            try {
                return Carbon::parse($value)->format('Y-m-d');
            } catch (\Throwable $e2) {
                return null;
            }
        }
    }
}