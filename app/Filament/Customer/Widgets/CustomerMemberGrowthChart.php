<?php

namespace App\Filament\Customer\Widgets;

use App\Models\Member;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class CustomerMemberGrowthChart extends ChartWidget
{
    protected ?string $heading = 'Our Member Growth (Last 12 Months)';
    protected static ?int $sort = 2;
    protected int | string | array $columnSpan = 1;

    protected function getData(): array
    {
        $customerId = Auth::user()?->customer_id;
        
        if (!$customerId) {
            return [];
        }

        $data = [];
        $labels = [];

        for ($i = 11; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $labels[] = $date->format('M Y');
            $data[] = Member::where('customer_id', $customerId)
                ->where('status', 'approved')
                ->where('created_at', '<=', $date->endOfMonth())
                ->count();
        }

        return [
            'datasets' => [
                [
                    'label' => 'Registered Members',
                    'data' => $data,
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
