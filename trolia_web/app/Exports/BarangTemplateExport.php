<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class BarangTemplateExport implements FromArray, WithHeadings, WithStyles, ShouldAutoSize, WithEvents
{
    public function headings(): array
    {
        return [
            'Nama Produk',
            'Kategori',
            'Harga Bronze',
            'Harga Silver',
            'Harga Gold',
            'Satuan',
            'Merek',
            'Berat',
            'Stok',
            'Deskripsi',
            'is_aktif',
        ];
    }

    public function array(): array
    {
        return [[
            'Contoh Produk',
            'Nama Kategori',
            10000,
            9500,
            9000,
            'pcs',
            'Merek',
            '1 kg',
            10,
            'Deskripsi produk',
            1,
        ]];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            'A1:K1' => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '22C55E']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $sheet->getStyle('A1:K1')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '22C55E']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getStyle('A1:K2')->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => 'B7B7B7'],
                        ],
                    ],
                ]);
                $sheet->getRowDimension(1)->setRowHeight(24);
                $sheet->getStyle('A2:K2')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getStyle('C2:E2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('I2:K2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $values = array_merge([$this->headings()], $this->array());
                foreach (range('A', 'K') as $index => $column) {
                    $length = max(array_map(
                        static fn (array $row): int => mb_strlen((string) ($row[$index] ?? '')),
                        $values
                    ));
                    $sheet->getColumnDimension($column)->setAutoSize(false);
                    $sheet->getColumnDimension($column)->setWidth(min(max($length + 3, 12), 32));
                }
            },
        ];
    }
}