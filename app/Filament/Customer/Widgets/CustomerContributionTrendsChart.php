<?php

namespace App\Filament\Customer\Widgets;

use App\Models\Contribution;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Auth;

class CustomerContributionTrendsChart extends ChartWidget
{
    protected ?string $heading = 'Yearly Contribution Trends';
    protected static ?int $sort = 3;
    protected int | string | array $columnSpan = 1;

    protected function getData(): array
    {
        $customerId = Auth::user()?->customer_id;
        
        if (!$customerId) {
            return [];
        }

        $year = now()->year;
        $eeData = [];
        $erData = [];
        $labels = [];

        for ($month = 1; $month <= 12; $month++) {
            $labels[] = date('M', mktime(0, 0, 0, $month, 1));
            
            $eeData[] = Contribution::whereHas('member', function ($query) use ($customerId) {
                    $query->where('customer_id', $customerId);
                })
                ->where('period_year', $year)
                ->where('period_month', $month)
                ->sum('ee_contribution');

            $erData[] = Contribution::whereHas('member', function ($query) use ($customerId) {
                    $query->where('customer_id', $customerId);
                })
                ->where('period_year', $year)
                ->where('period_month', $month)
                ->sum('er_contribution');
        }

        return [
            'datasets' => [
                [
                    'label' => 'Employee',
                    'data' => $eeData,
                    'borderColor' => '#3B82F6',
                    'backgroundColor' => 'rgba(59, 130, 246, 0.1)',
                    'fill' => true,
                ],
                [
                    'label' => 'Employer',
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
