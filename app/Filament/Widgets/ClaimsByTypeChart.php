<?php

namespace App\Filament\Widgets;

use App\Models\ProcessingClaim;
use Filament\Widgets\ChartWidget;

class ClaimsByTypeChart extends ChartWidget
{
    protected ?string $heading = 'Claims by Type';
    protected static ?int $sort = 3;
    protected int | string | array $columnSpan = 1;

    protected function getData(): array
    {
        $types = ['withdrawal', 'retirement', 'early_retirement', 'retrenchment', 'death'];
        $labels = ['Withdrawal', 'Retirement', 'Early Retirement', 'Retrenchment', 'Death'];
        $data = [];
        $colors = ['#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6'];

        foreach ($types as $type) {
            $data[] = ProcessingClaim::where('claim_type', $type)->count();
        }

        return [
            'datasets' => [
                [
                    'data' => $data,
                    'backgroundColor' => $colors,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
