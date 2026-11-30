<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MoldTemplateExport implements FromArray, WithHeadings, ShouldAutoSize, WithColumnFormatting, WithEvents, WithStyles
{
    // Dropdown dan format berlaku sampai baris ini
    private const LAST_ROW = 500;
    private const LAST_COL = 'N';
    private const RED      = 'E60012';
    private const BORDER   = '8C8C8C'; // abu-abu tua supaya garis jelas terlihat

    /**
     * Urutan kolom sama dengan form Tambah mold.
     * Nama header (snake_case) JANGAN diubah karena dibaca oleh MoldsImport.
     */
    public function headings(): array
    {
        return [
            'part_name',                // A  Part name / kode mold
            'part_no',                  // B  Part no (pisahkan dengan koma kalau lebih dari satu)
            'kategori',                 // C  Blow / Inject
            'spec',                     // D
            'tipe',                     // E
            'lokasi',                   // F
            'lokasi_per_tahun_expired', // G
            'kebutuhan',                // H  Kebutuhan (pcs)
            'supplier',                 // I
            'penggantian_terakhir',     // J  dd/mm/yyyy
            'frekuensi_nilai',          // K  angka
            'frekuensi_satuan',         // L  Hari / Bulan / Tahun
            'lead_time_nilai',          // M  angka
            'lead_time_satuan',         // N  Hari / Bulan / Tahun
        ];
    }

    public function array(): array
    {
        // Template kosong: hanya header, tanpa baris contoh
        return [];
    }

    public function styles(Worksheet $sheet): array
    {
        $last = self::LAST_COL;

        // Header merah, teks putih tebal (sama dengan export Daftar Mold)
        $sheet->getStyle("A1:{$last}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::RED]],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
                'wrapText'   => true,
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(32);

        // Garis di semua sel (header sampai baris terakhir) supaya jelas mana yang harus diisi
        $sheet->getStyle("A1:{$last}" . self::LAST_ROW)->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)
            ->getColor()->setRGB(self::BORDER);

        // Garis luar tabel dibuat lebih tebal
        $sheet->getStyle("A1:{$last}" . self::LAST_ROW)->getBorders()->getOutline()
            ->setBorderStyle(Border::BORDER_MEDIUM)
            ->getColor()->setRGB('333333');

        // Garis di bawah header dibuat lebih tebal
        $sheet->getStyle("A1:{$last}1")->getBorders()->getBottom()
            ->setBorderStyle(Border::BORDER_MEDIUM)
            ->getColor()->setRGB('333333');

        $sheet->getStyle("A2:{$last}" . self::LAST_ROW)->getAlignment()
            ->setVertical(Alignment::VERTICAL_CENTER);

        // Kolom rata tengah: kategori, kebutuhan, tanggal, angka & satuan
        foreach (['C', 'H', 'J', 'K', 'L', 'M', 'N'] as $col) {
            $sheet->getStyle("{$col}2:{$col}" . self::LAST_ROW)->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $sheet->freezePane('A2');

        return [];
    }

    public function columnFormats(): array
    {
        return [
            'J' => NumberFormat::FORMAT_DATE_DDMMYYYY,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $this->addDropdown($sheet, 'C', '"Blow,Inject"', 'Pilih Blow atau Inject.');
                $this->addDropdown($sheet, 'L', '"Hari,Bulan,Tahun"', 'Pilih Hari, Bulan, atau Tahun.');
                $this->addDropdown($sheet, 'N', '"Hari,Bulan,Tahun"', 'Pilih Hari, Bulan, atau Tahun.');
            },
        ];
    }

    private function addDropdown(Worksheet $sheet, string $col, string $list, string $message): void
    {
        for ($row = 2; $row <= self::LAST_ROW; $row++) {
            $validation = $sheet->getCell("{$col}{$row}")->getDataValidation();
            $validation->setType(DataValidation::TYPE_LIST)
                ->setErrorStyle(DataValidation::STYLE_STOP)
                ->setAllowBlank(true)
                ->setShowInputMessage(true)
                ->setShowErrorMessage(true)
                ->setShowDropDown(true)
                ->setErrorTitle('Pilihan tidak valid')
                ->setError($message)
                ->setFormula1($list);
        }
    }
}