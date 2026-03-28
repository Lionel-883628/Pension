<?php

namespace App\Filament\Widgets;

use App\Models\Member;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class MemberGrowthChart extends ChartWidget
{
    protected ?string $heading = 'Member Growth (Last 12 Months)';
    protected static ?int $sort = 4;
    protected int | string | array $columnSpan = 1;

    protected function getData(): array
    {
        $data = [];
        $labels = [];

        for ($i = 11; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $labels[] = $date->format('M Y');
            $data[] = Member::where('status', 'approved')
                ->where('created_at', '<=', $date->endOfMonth())
                ->count();
        }

        return [
            'datasets' => [
                [
                    'label' => 'Total Members',
                    'data' => $data,
                    'borderColor' => '#6366F1',
                    'backgroundColor' => 'rgba(99, 102, 241, 0.1)',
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
