<?php

namespace App\Imports;

use App\Models\Mold;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToCollection;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Import mold dari Excel.
 *
 * Bisa membaca dua bentuk file:
 *  1. Template import  : header di baris 1 (part_name, frekuensi_nilai, ...).
 *  2. Hasil export Daftar Mold : judul di baris 1-3, header di baris 4,
 *     ada kolom "No", header berbunyi "Part name / kode mold", dst.
 *
 * Baris header dicari otomatis, jadi baris judul/ringkasan dan kolom "No"
 * diabaikan. Kolom dikenali dari NAMA header, bukan dari urutannya.
 *
 * Aturan duplikat:
 *  - Part no terisi  : yang dicek HANYA part no (nama part boleh sama).
 *  - Part no kosong/-: dicek berdasarkan nama, hanya terhadap mold lain
 *                      yang juga tanpa part no (supaya impor ulang tidak
 *                      membuat data kembar).
 */
class MoldsImport implements ToCollection
{
    public int $imported = 0;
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

    /**
     * Nama header (sudah di-slug) => nama field baku.
     * Kolom yang tidak ada di daftar ini (misalnya "No") diabaikan.
     */
    private const ALIASES = [
        // part name
        'part_name'                 => 'part_name',
        'part_name_kode_mold'       => 'part_name',
        // part no
        'part_no'                   => 'part_no',
        // kategori
        'kategori'                  => 'kategori',
        // spec, tipe, lokasi
        'spec'                      => 'spec',
        'tipe'                      => 'tipe',
        'lokasi'                    => 'lokasi',
        'lokasi_per_tahun_expired'  => 'lokasi_per_tahun_expired',
        // kebutuhan
        'kebutuhan'                 => 'kebutuhan',
        'kebutuhan_pcs'             => 'kebutuhan',
        // supplier, installed by
        'supplier'                  => 'supplier',
        'installed_by'              => 'installed_by',
        // penggantian terakhir
        'penggantian_terakhir'      => 'penggantian_terakhir',
        // frekuensi
        'frekuensi_nilai'           => 'frekuensi_nilai',
        'frekuensi_penggantian'     => 'frekuensi_nilai',
        'frekuensi_satuan'          => 'frekuensi_satuan',
        'satuan_frekuensi'          => 'frekuensi_satuan',
        // lead time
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
                . 'part_name (atau "Part name / kode mold"), frekuensi, lead time, dan penggantian_terakhir. '
                . 'Gunakan tombol "Unduh template" bila ragu.';
            $this->skipped++;

            return;
        }

        foreach ($rows as $i => $row) {
            if ($i <= $headerIndex) {
                continue; // judul, ringkasan, dan header itu sendiri
            }

            $line  = $i + 1; // nomor baris sebenarnya di Excel
            $cells = $row instanceof Collection ? $row->toArray() : (array) $row;

            if (! collect($cells)->filter(fn ($v) => $v !== null && trim((string) $v) !== '')->count()) {
                continue;
            }

            $get = fn (string $key) => isset($columns[$key]) ? ($cells[$columns[$key]] ?? null) : null;

            // Lewati baris contoh dari template lama
            if ($this->text($get('spec')) === 'Spec contoh'
                && $this->text($get('supplier')) === 'PT Contoh') {
                continue;
            }

            $freqUnit = self::UNITS[strtolower($this->text($get('frekuensi_satuan')))] ?? null;
            $leadUnit = self::UNITS[strtolower($this->text($get('lead_time_satuan')))] ?? null;

            $data = [
                'part_name'               => $this->text($get('part_name')),
                'part_no'                 => $this->partNo($get('part_no')),
                'category'                => $this->category($get('kategori')),
                'spec'                    => $this->text($get('spec')),
                'type'                    => $this->text($get('tipe')),
                'location'                => $this->text($get('lokasi')),
                'location_yearly_expired' => $this->text($get('lokasi_per_tahun_expired')),
                'kebutuhan'               => $this->number($get('kebutuhan')),
                'supplier'                => $this->text($get('supplier')),
                'installed_by'            => $this->text($get('installed_by')),
                'frequency_value'         => $this->number($get('frekuensi_nilai')),
                'frequency_unit'          => $freqUnit,
                'lead_time_value'         => $this->number($get('lead_time_nilai')),
                'lead_time_unit'          => $leadUnit,
                'last_replaced_date'      => $this->parseDate($get('penggantian_terakhir')),
            ];

            $validator = Validator::make($data, [
                'part_name'          => 'required|string|max:150',
                'category'           => 'nullable|in:Blow,Inject',
                'kebutuhan'          => 'nullable|integer|min:0',
                'frequency_value'    => 'required|integer|min:1',
                'frequency_unit'     => 'required|in:Day,Month,Year',
                'lead_time_value'    => 'required|integer|min:1',
                'lead_time_unit'     => 'required|in:Day,Month,Year',
                'last_replaced_date' => 'required|date|before_or_equal:today',
            ], [
                'part_name.required'          => 'part_name wajib diisi.',
                'category.in'                 => 'kategori harus Blow atau Inject.',
                'frequency_value.required'    => 'frekuensi_nilai wajib diisi (angka).',
                'frequency_unit.required'     => 'frekuensi_satuan harus Hari/Bulan/Tahun.',
                'frequency_unit.in'           => 'frekuensi_satuan harus Hari/Bulan/Tahun.',
                'lead_time_value.required'    => 'lead_time_nilai wajib diisi (angka).',
                'lead_time_unit.required'     => 'lead_time_satuan harus Hari/Bulan/Tahun.',
                'lead_time_unit.in'           => 'lead_time_satuan harus Hari/Bulan/Tahun.',
                'last_replaced_date.required' => 'penggantian_terakhir wajib diisi (dd/mm/yyyy).',
                'last_replaced_date.before_or_equal' => 'penggantian_terakhir tidak boleh melewati hari ini.',
            ]);

            if ($validator->fails()) {
                $this->skipped++;
                $this->errors[] = "Baris {$line}: " . implode(' ', $validator->errors()->all());
                continue;
            }

            // ---- Cek duplikat ----
            if ($data['part_no'] !== '') {
                // Part no terisi: yang dicek HANYA part no (nama boleh sama)
                if ($dup = Mold::findActiveByPartNo($data['part_no'])) {
                    $this->skipped++;
                    $this->errors[] = "Baris {$line}: part no \"{$data['part_no']}\" sudah dipakai oleh mold \"{$dup->part_name}\".";
                    continue;
                }
            } elseif (Mold::where('part_name', $data['part_name'])
                    ->where('is_active', true)
                    ->where(fn ($q) => $q->whereNull('part_no')->orWhere('part_no', ''))
                    ->exists()) {
                // Part no kosong: cadangan, cek nama hanya terhadap mold yang juga tanpa part no
                $this->skipped++;
                $this->errors[] = "Baris {$line}: part name \"{$data['part_name']}\" (tanpa part no) sudah ada.";
                continue;
            }

            foreach ($data as $k => $v) {
                if ($v === '') {
                    $data[$k] = null;
                }
            }

            // Aturan jatuh tempo sama persis dengan form Tambah/Edit
            $data['next_due_date'] = Mold::calculateDueDate(
                $data['last_replaced_date'],
                (int) $data['frequency_value'],
                $data['frequency_unit']
            );

            $data['pic_id']    = auth()->id();
            $data['is_active'] = true;

            Mold::create($data);
            $this->imported++;
        }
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