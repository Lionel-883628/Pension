<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class GenericReportExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    protected $query;
    protected $headings;
    protected $mapping;

    public function __construct($query, array $headings, callable $mapping)
    {
        $this->query = $query;
        $this->headings = $headings;
        $this->mapping = $mapping;
    }

    public function query()
    {
        return $this->query;
    }

    public function headings(): array
    {
        return $this->headings;
    }

    public function map($row): array
    {
        return ($this->mapping)($row);
    }

    public function styles(Worksheet $sheet)
    {
        // Style the header row
        $sheet->getStyle('1')->getFont()->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_WHITE));
        $sheet->getStyle('1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('4338CA'); // Indigo 700

        // Alternate row colors for better readability
        $highestRow = $sheet->getHighestRow();
        $highestColumn = $sheet->getHighestColumn();
        
        // Add thin borders to all data cells
        $range = 'A1:' . $highestColumn . $highestRow;
        $sheet->getStyle($range)->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)->getColor()->setARGB('E2E8F0');

        // Right-align numbers for financial clarity
        for ($col = 'A'; $col <= $highestColumn; $col++) {
            $sampleValue = $sheet->getCell($col . '2')->getValue();
            if (is_numeric($sampleValue)) {
                $sheet->getStyle($col . '1:' . $col . $highestRow)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
            }
        }

        return [];
    }
}
