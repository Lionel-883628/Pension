<?php

namespace App\Filament\Widgets;

use App\Models\Contribution;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class ContributionTrendsChart extends ChartWidget
{
    protected ?string $heading = 'Monthly Contribution Trends';
    protected static ?int $sort = 2;
    protected int | string | array $columnSpan = 1;

    protected function getData(): array
    {
        $year = now()->year;
        $eeData = [];
        $erData = [];
        $labels = [];

        for ($month = 1; $month <= 12; $month++) {
            $labels[] = date('M', mktime(0, 0, 0, $month, 1));
            $eeData[] = Contribution::where('period_year', $year)
                ->where('period_month', $month)
                ->sum('ee_contribution');
            $erData[] = Contribution::where('period_year', $year)
                ->where('period_month', $month)
                ->sum('er_contribution');
        }

        return [
            'datasets' => [
                [
                    'label' => 'Employee Contributions',
                    'data' => $eeData,
                    'borderColor' => '#3B82F6',
                    'backgroundColor' => 'rgba(59, 130, 246, 0.1)',
                    'fill' => true,
                ],
                [
                    'label' => 'Employer Contributions',
                    'data' => $erData,
                    'borderColor' => '#10B981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.1)',
                    'fill' => true,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
