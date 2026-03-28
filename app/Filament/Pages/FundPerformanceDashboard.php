<?php

namespace App\Filament\Pages;

use App\Models\FundPerformanceRecord;
use App\Models\PensionFund;
use Filament\Pages\Page;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;

class FundPerformanceDashboard extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-presentation-chart-line';

    protected static string | \UnitEnum | null $navigationGroup = 'Fund Management';

    protected static ?int $navigationSort = 8;

    protected static ?string $title = 'Performance Dashboard';

    protected string $view = 'filament.pages.fund-performance-dashboard';

    public ?int $fund_id = null;
    public ?int $asset_manager_id = null;

    public function mount(): void
    {
        $this->fund_id = PensionFund::first()?->id;
        $this->form->fill(['fund_id' => $this->fund_id]);
    }

    public function form(Schema $form): Schema
    {
        return $form
            ->schema([
                Grid::make(2)
                    ->schema([
                        Select::make('fund_id')
                            ->label('Select Pension Fund')
                            ->options(PensionFund::pluck('name', 'id'))
                            ->live()
                            ->afterStateUpdated(function ($state) {
                                $this->fund_id = $state;
                                $this->asset_manager_id = null;
                            }),
                        Select::make('asset_manager_id')
                            ->label('Filter Asset Manager')
                            ->options(function (callable $get) {
                                $fundId = $get('fund_id');
                                if (!$fundId) return [];
                                
                                return \App\Models\AssetManager::whereHas('statements', function ($q) use ($fundId) {
                                    $q->where('pension_fund_id', $fundId);
                                })->pluck('name', 'id');
                            })
                            ->live()
                            ->afterStateUpdated(fn ($state) => $this->asset_manager_id = $state)
                            ->placeholder('Compare All Managers'),
                    ]),
            ]);
    }

    public function submit(): void
    {
        // Livewire updates component state automatically via .live() on form fields
    }

    public function getViewData(): array
    {
        if (!$this->fund_id) return [];

        $query = FundPerformanceRecord::where('pension_fund_id', $this->fund_id);
        
        if ($this->asset_manager_id) {
            $query->whereHas('statement', function ($q) {
                $q->where('asset_manager_id', $this->asset_manager_id);
            });
        }

        $records = $query->orderBy('period_year')
            ->orderBy('period_month')
            ->get();

        $labels = $records->map(fn ($r) => date('M Y', mktime(0, 0, 0, $r->period_month, 1, (int)$r->period_year)))->toArray();
        $fundReturns = $records->pluck('net_return')->toArray();
        $benchmarkReturns = $records->pluck('benchmark_return')->toArray();

        return [
            'labels' => $labels,
            'fundReturns' => $fundReturns,
            'benchmarkReturns' => $benchmarkReturns,
            'records' => $records,
        ];
    }
}
