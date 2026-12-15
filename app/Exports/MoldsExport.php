<?php

namespace App\Exports;

use App\Models\Mold;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MoldsExport implements
    FromCollection,
    WithHeadings,
    WithMapping,
    WithStyles,
    WithTitle,
    WithColumnWidths,
    WithCustomStartCell
{
    // Baris header tabel (baris 1-3 dipakai untuk judul & ringkasan)
    private const HEADER_ROW = 4;
    private const LAST_COL   = 'S';

    // Baris kosong bergaris di bawah data, supaya baris yang diketik manual langsung punya garis.
    // Area bergaris = jumlah data + EXTRA_ROWS, minimal MIN_ROWS baris.
    private const EXTRA_ROWS = 20;
    private const MIN_ROWS   = 50;

    // Saat dicetak, kalau belum ada data, cetak sekian baris kosong saja
    private const EMPTY_PRINT_ROWS = 10;

    private const RED        = 'E60012';
    private const RED_SOFT   = 'FDECEE';
    private const BORDER     = 'DDDDDD';
    private const ZEBRA      = 'F9F9F9';

    // Label satuan (nilai di database: Day/Month/Year)
    private const UNIT_LABEL = [
        'Day'   => 'Hari',
        'Month' => 'Bulan',
        'Year'  => 'Tahun',
    ];

    private Collection $molds;
    private int $no = 0;

    private ?string $q;
    private ?string $kategori;
    private ?string $status;

    public function __construct(?string $q = null, ?string $kategori = null, ?string $status = null)
    {
        $this->q        = $q;
        $this->kategori = $kategori;
        $this->status   = $status;

        $this->molds = Mold::query()
            ->where('is_active', true)
            ->when($q, function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('part_name', 'like', '%' . $q . '%')
                      ->orWhere('part_no', 'like', '%' . $q . '%')
                      ->orWhere('no_mold', 'like', '%' . $q . '%')
                      ->orWhere('customer', 'like', '%' . $q . '%')
                      ->orWhere('project', 'like', '%' . $q . '%')
                      ->orWhere('name_tag_kmi', 'like', '%' . $q . '%');
                });
            })
            ->when($kategori, fn ($query) => $query->where('category', $kategori))
            ->orderBy('next_due_date')
            ->orderBy('part_name')
            ->get()
            // Status dihitung dari accessor Mold::status, sama persis dengan Daftar Mold.
            ->when($status, fn ($c) => $c->filter(fn ($m) => $m->status === $status)->values());
    }

    public function collection(): Collection
    {
        return $this->molds;
    }

    public function title(): string
    {
        return 'Daftar Mold';
    }

    public function startCell(): string
    {
        return 'A' . self::HEADER_ROW;
    }

    /**
     * Urutan kolom sama dengan template import.
     * Jatuh tempo, sisa waktu, dan status tidak diexport (dihitung otomatis oleh sistem).
     */
    public function headings(): array
    {
        return [
            'No',
            'No Mold',
            'Part name',
            'Part no',
            'Customer',
            'Project',
            'Kategori',
            'Name Tag KMI',
            'Spec',
            'Tipe',
            'Lokasi',
            'Lokasi per tahun expired',
            'Kebutuhan (pcs)',
            'Supplier',
            'Penggantian terakhir',
            'Frekuensi penggantian',
            'Satuan frekuensi',
            'Lead time (mulai warning)',
            'Satuan lead time',
        ];
    }

    public function map($mold): array
    {
        return [
            ++$this->no,
            $mold->no_mold ?: '-',
            $mold->part_name,
            // Satu part no per baris di dalam sel supaya rapi
            implode("\n", $mold->part_no_list) ?: '-',
            $mold->customer ?: '-',
            $mold->project ?: '-',
            $mold->category ?: '-',
            $mold->name_tag_kmi ?: '-',
            $mold->spec ?: '-',
            $mold->type ?: '-',
            $mold->location ?: '-',
            $mold->location_yearly_expired ?: '-',
            $mold->kebutuhan ?? '-',
            $mold->supplier ?: '-',
            $mold->last_replaced_date?->format('d/m/Y') ?? '-',
            $mold->frequency_value,
            self::UNIT_LABEL[$mold->frequency_unit] ?? $mold->frequency_unit,
            $mold->lead_time_value,
            self::UNIT_LABEL[$mold->lead_time_unit] ?? $mold->lead_time_unit,
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 6,   // No
            'B' => 14,  // No Mold
            'C' => 30,  // Part name
            'D' => 22,  // Part no
            'E' => 20,  // Customer
            'F' => 18,  // Project
            'G' => 11,  // Kategori
            'H' => 18,  // Name Tag KMI
            'I' => 22,  // Spec
            'J' => 18,  // Tipe
            'K' => 14,  // Lokasi
            'L' => 28,  // Lokasi per tahun expired
            'M' => 14,  // Kebutuhan
            'N' => 24,  // Supplier
            'O' => 18,  // Penggantian terakhir
            'P' => 14,  // Frekuensi penggantian
            'Q' => 12,  // Satuan frekuensi
            'R' => 16,  // Lead time
            'S' => 12,  // Satuan lead time
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $h        = self::HEADER_ROW;
        $last     = self::LAST_COL;
        $first    = $h + 1;
        $rowCount = max($this->molds->count() + self::EXTRA_ROWS, self::MIN_ROWS);
        $lastRow  = $h + $rowCount;
        $printRow = $h + ($this->molds->isEmpty() ? self::EMPTY_PRINT_ROWS : $this->molds->count());

        /* ===== Judul & ringkasan (baris 1-3) ===== */
        $counts = [
            'expired' => $this->molds->where('status', 'expired')->count(),
            'warning' => $this->molds->where('status', 'warning')->count(),
            'normal'  => $this->molds->where('status', 'normal')->count(),
        ];

        $sheet->setCellValue('A1', 'DAFTAR MOLD');
        $sheet->setCellValue('A2', 'PT Kyoraku Blowmolding Indonesia  |  Per ' . now()->format('d/m/Y') . '  |  ' . $this->filterLabel());
        $sheet->setCellValue(
            'A3',
            'Total ' . $this->molds->count() . ' mold   •   Expired: ' . $counts['expired']
            . '   •   Warning: ' . $counts['warning']
            . '   •   Normal: ' . $counts['normal']
        );

        foreach ([1, 2, 3] as $r) {
            $sheet->mergeCells("A{$r}:{$last}{$r}");
            $sheet->getStyle("A{$r}")->getAlignment()
                ->setVertical(Alignment::VERTICAL_CENTER)
                ->setHorizontal(Alignment::HORIZONTAL_LEFT);
        }

        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => self::RED]],
        ]);
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['size' => 10, 'color' => ['rgb' => '666666']],
        ]);
        $sheet->getStyle('A3')->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '333333']],
        ]);

        $sheet->getRowDimension(1)->setRowHeight(28);
        $sheet->getRowDimension(2)->setRowHeight(18);
        $sheet->getRowDimension(3)->setRowHeight(20);

        // Garis merah di bawah ringkasan
        $sheet->getStyle("A3:{$last}3")->getBorders()->getBottom()
            ->setBorderStyle(Border::BORDER_MEDIUM)
            ->getColor()->setRGB(self::RED);

        /* ===== Header tabel (merah) ===== */
        $sheet->getStyle("A{$h}:{$last}{$h}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::RED]],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
                'wrapText'   => true,
            ],
        ]);
        $sheet->getRowDimension($h)->setRowHeight(32);

        /* ===== Isi tabel ===== */
        $body = "A{$first}:{$last}{$lastRow}";

        // Border seluruh tabel (header sampai baris terakhir)
        $sheet->getStyle("A{$h}:{$last}{$lastRow}")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)
            ->getColor()->setRGB(self::BORDER);

        // Berlaku juga untuk baris kosong, supaya tampilannya konsisten
        $sheet->getStyle($body)->getAlignment()
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setWrapText(true);

        // Kolom rata tengah: No, Kategori, Kebutuhan, Penggantian terakhir,
        // Frekuensi, Satuan frekuensi, Lead time, Satuan lead time
        foreach (['A', 'G', 'M', 'O', 'P', 'Q', 'R', 'S'] as $col) {
            $sheet->getStyle("{$col}{$first}:{$col}{$lastRow}")->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $sheet->getStyle("M{$first}:M{$lastRow}")->getNumberFormat()->setFormatCode('#,##0');

        // Part name tebal
        $sheet->getStyle("C{$first}:C{$lastRow}")->getFont()->setBold(true);

        /* ===== Zebra per baris ===== */
        foreach ($this->molds->values() as $i => $mold) {
            $row = $first + $i;

            if ($i % 2 === 1) {
                $sheet->getStyle("A{$row}:{$last}{$row}")->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB(self::ZEBRA);
            }
        }

        /* ===== Fitur tabel ===== */
        $sheet->freezePane('D' . $first);                       // header + kolom No, No Mold & Part name tetap
        $sheet->setAutoFilter("A{$h}:{$last}{$lastRow}");       // dropdown filter di header
        $sheet->setShowGridlines(false);

        /* ===== Pengaturan cetak ===== */
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0)
            ->setRowsToRepeatAtTopByStartAndEnd($h, $h);
        // Baris kosong cadangan tidak ikut tercetak
        $sheet->getPageSetup()->setPrintArea("A1:{$last}{$printRow}");
        $sheet->getSheetView()->setZoomScale(90);
        $sheet->getPageSetup()->setFitToPage(true);

        return [];
    }

    /** Teks filter aktif untuk baris sub-judul. */
    private function filterLabel(): string
    {
        $parts = [];

        if ($this->q)        { $parts[] = 'Pencarian: "' . $this->q . '"'; }
        if ($this->kategori) { $parts[] = 'Kategori: ' . $this->kategori; }
        if ($this->status)   { $parts[] = 'Status: ' . ucfirst($this->status); }

        return $parts ? 'Filter: ' . implode(', ', $parts) : 'Semua mold aktif';
    }
}