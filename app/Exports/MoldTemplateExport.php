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
    private const LAST_COL = 'S';
    private const RED      = 'E60012';
    private const BORDER   = '8C8C8C';

    /**
     * Urutan kolom sama dengan export Daftar Mold.
     * Kolom dikenali MoldsImport dari NAMA header, jadi nama header JANGAN diubah.
     * Kolom "No" diisi otomatis dan diabaikan saat import.
     */
    public function headings(): array
    {
        return [
            'No',                        // A  otomatis
            'No Mold',                   // B
            'Part name',                 // C  wajib
            'Part no',                   // D  pisahkan dengan koma kalau lebih dari satu
            'Customer',                  // E
            'Project',                   // F
            'Kategori',                  // G  Blow / Inject
            'Name Tag KMI',              // H
            'Spec',                      // I
            'Tipe',                      // J
            'Lokasi',                    // K
            'Lokasi per tahun expired',  // L
            'Kebutuhan (pcs)',           // M
            'Supplier',                  // N
            'Penggantian terakhir',      // O  dd/mm/yyyy, wajib
            'Frekuensi penggantian',     // P  angka, wajib
            'Satuan frekuensi',          // Q  Hari / Bulan / Tahun
            'Lead time (mulai warning)', // R  angka, wajib
            'Satuan lead time',          // S  Hari / Bulan / Tahun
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

        // Header merah, teks putih tebal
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

        // Garis di semua sel supaya jelas mana yang harus diisi
        $sheet->getStyle("A1:{$last}" . self::LAST_ROW)->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)
            ->getColor()->setRGB(self::BORDER);

        // Garis luar tabel lebih tebal
        $sheet->getStyle("A1:{$last}" . self::LAST_ROW)->getBorders()->getOutline()
            ->setBorderStyle(Border::BORDER_MEDIUM)
            ->getColor()->setRGB('333333');

        // Garis bawah header lebih tebal
        $sheet->getStyle("A1:{$last}1")->getBorders()->getBottom()
            ->setBorderStyle(Border::BORDER_MEDIUM)
            ->getColor()->setRGB('333333');

        $sheet->getStyle("A2:{$last}" . self::LAST_ROW)->getAlignment()
            ->setVertical(Alignment::VERTICAL_CENTER);

        // Kolom rata tengah: No, Kategori, Kebutuhan, tanggal, angka & satuan
        foreach (['A', 'G', 'M', 'O', 'P', 'Q', 'R', 'S'] as $col) {
            $sheet->getStyle("{$col}2:{$col}" . self::LAST_ROW)->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $sheet->freezePane('A2');

        return [];
    }

    public function columnFormats(): array
    {
        return [
            'O' => NumberFormat::FORMAT_DATE_DDMMYYYY,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                // Nomor urut otomatis: muncul begitu Part name diisi
                for ($row = 2; $row <= self::LAST_ROW; $row++) {
                    $sheet->setCellValue("A{$row}", "=IF(C{$row}=\"\",\"\",ROW()-1)");
                }

                $this->addDropdown($sheet, 'G', '"Blow,Inject"', 'Pilih Blow atau Inject.');
                $this->addDropdown($sheet, 'Q', '"Hari,Bulan,Tahun"', 'Pilih Hari, Bulan, atau Tahun.');
                $this->addDropdown($sheet, 'S', '"Hari,Bulan,Tahun"', 'Pilih Hari, Bulan, atau Tahun.');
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