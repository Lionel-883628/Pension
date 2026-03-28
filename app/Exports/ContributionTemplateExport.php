<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ContributionTemplateExport implements FromArray, WithHeadings
{
    public function headings(): array
    {
        return [
            'member_no',
            'salary_usd',
            'ee_contribution_usd',
            'er_contribution_usd',
            'salary_zim',
            'ee_contribution_zim',
            'er_contribution_zim',
        ];
    }

    public function array(): array
    {
        return [
            [
                'RIB-100',
                '1500.00',
                '75.00',
                '120.00',
                '300000.00',
                '15000.00',
                '24000.00',
            ],
            [
                'RIB-101',
                '2000.00',
                '100.00',
                '160.00',
                '400000.00',
                '20000.00',
                '32000.00',
            ],
        ];
    }
}
