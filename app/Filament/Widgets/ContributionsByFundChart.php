<?php

namespace App\Filament\Widgets;

use App\Models\Contribution;
use App\Models\PensionFund;
use Filament\Widgets\ChartWidget;

class ContributionsByFundChart extends ChartWidget
{
    protected ?string $heading = 'Contributions by Fund (YTD)';
    protected static ?int $sort = 5;
    protected int | string | array $columnSpan = 1;

    protected function getData(): array
    {
        $funds = PensionFund::where('is_active', true)->get();
        $labels = [];
        $eeData = [];
        $erData = [];

        foreach ($funds as $fund) {
            $labels[] = $fund->code;
            $eeData[] = Contribution::where('pension_fund_id', $fund->id)
                ->where('period_year', now()->year)
                ->sum('ee_contribution');
            $erData[] = Contribution::where('pension_fund_id', $fund->id)
                ->where('period_year', now()->year)
                ->sum('er_contribution');
        }

        return [
            'datasets' => [
                [
                    'label' => 'Employee',
                    'data' => $eeData,
                    'backgroundColor' => '#3B82F6',
                ],
                [
                    'label' => 'Employer',
                    'data' => $erData,
                    'backgroundColor' => '#10B981',
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
