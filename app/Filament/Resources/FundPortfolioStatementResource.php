<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FundPortfolioStatementResource\Pages;
use App\Models\FundPortfolioStatement;
use App\Services\StatementImportService;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\FileUpload;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\Facades\Auth;
use Filament\Forms\Set;
use Filament\Forms\Get;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;

class FundPortfolioStatementResource extends Resource
{
    protected static ?string $model = FundPortfolioStatement::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-document-arrow-up';

    protected static string | \UnitEnum | null $navigationGroup = 'Fund Management';

    protected static ?int $navigationSort = 7;

    public static function form(Schema $form): Schema
    {
        return $form
            ->schema([
                Section::make('General Information')
                    ->description('Identify the fund, manager, and relevant period.')
                    ->columns(4)
                    ->schema([
                        Select::make('pension_fund_id')
                            ->relationship('pensionFund', 'name')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->columnSpan(2),
                        Select::make('asset_manager_id')
                            ->relationship('assetManager', 'name')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->columnSpan(2),
                        Select::make('period_month')
                            ->options([
                                1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
                                5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
                                9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
                            ])
                            ->required(),
                        TextInput::make('period_year')
                            ->numeric()
                            ->default(now()->year)
                            ->required(),
                        FileUpload::make('source_file_path')
                            ->label('Statement File (Excel, CSV, PDF)')
                            ->disk('local')
                            ->directory('performance_statements')
                            ->required()
                            ->preserveFilenames()
                            ->columnSpan(2)
                            ->afterStateUpdated(function ($state, Set $set, Get $get) {
                                if (!$state) return;
                                
                                $service = app(StatementImportService::class);
                                $file = new \Illuminate\Http\UploadedFile(
                                    storage_path('app/' . $state),
                                    basename($state)
                                );
                                
                                $data = $service->import(
                                    $file,
                                    (int)$get('pension_fund_id'),
                                    (int)$get('asset_manager_id'),
                                    (int)$get('period_month'),
                                    (int)$get('period_year'),
                                    Auth::id()
                                );
                                
                                foreach ($data->toArray() as $key => $value) {
                                    $set($key, $value);
                                }
                            }),
                    ]),
                
                Section::make('Core Financials')
                    ->description('Fund value totals and transaction figures.')
                    ->columns(3)
                    ->schema([
                        TextInput::make('opening_fund_value')
                            ->label('Opening Balance')
                            ->numeric()
                            ->prefix('$')
                            ->extraInputAttributes(['class' => 'font-bold text-lg']),
                        TextInput::make('closing_fund_value')
                            ->label('Closing Balance')
                            ->numeric()
                            ->prefix('$')
                            ->extraInputAttributes(['class' => 'font-bold text-lg']),
                        TextInput::make('net_asset_value')
                            ->label('NAV')
                            ->numeric()
                            ->prefix('$')
                            ->extraInputAttributes(['class' => 'font-bold text-lg text-primary-600']),
                        
                        TextInput::make('contributions_received')->numeric()->prefix('$'),
                        TextInput::make('withdrawals_paid')->numeric()->prefix('$'),
                        TextInput::make('investment_income')->numeric()->prefix('$'),
                        TextInput::make('management_fees')->numeric()->prefix('$'),
                    ]),
                
                Section::make('Asset Allocation (Values)')
                    ->description('Breakdown of fund values across different asset classes.')
                    ->columns(3)
                    ->schema([
                        TextInput::make('equities_value')->label('Equities')->numeric()->prefix('$'),
                        TextInput::make('bonds_value')->label('Bonds / Fixed Income')->numeric()->prefix('$'),
                        TextInput::make('property_value')->label('Property')->numeric()->prefix('$'),
                        TextInput::make('cash_value')->label('Cash')->numeric()->prefix('$'),
                        TextInput::make('money_market_value')->label('Money Market')->numeric()->prefix('$'),
                        TextInput::make('offshore_value')->label('Offshore')->numeric()->prefix('$'),
                    ]),
                
                Section::make('Performance & Returns')
                    ->description('Reported return figures as provided by the manager.')
                    ->columns(3)
                    ->compact()
                    ->schema([
                        TextInput::make('gross_return')->numeric()->suffix('%'),
                        TextInput::make('net_return')->numeric()->suffix('%')->extraInputAttributes(['class' => 'font-bold']),
                        TextInput::make('benchmark_return')->numeric()->suffix('%'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('pensionFund.name')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('assetManager.name')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('period_month')
                    ->label('Month')
                    ->formatStateUsing(fn (int $state): string => date('M', mktime(0, 0, 0, $state, 1))),
                TextColumn::make('period_year')->label('Year')->sortable(),
                TextColumn::make('net_asset_value')->money('USD')->sortable(),
                TextColumn::make('net_return')
                    ->label('Net (%)')
                    ->suffix('%')
                    ->weight('bold')
                    ->color(fn (float $state): string => $state >= 0 ? 'success' : 'danger'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'verified' => 'info',
                        default => 'warning',
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('pension_fund_id')
                    ->relationship('pensionFund', 'name')
                    ->label('Fund'),
                Tables\Filters\SelectFilter::make('asset_manager_id')
                    ->relationship('assetManager', 'name')
                    ->label('Manager'),
            ])
            ->actions([
                EditAction::make(),
                Action::make('recalculate')
                    ->label('Recalculate')
                    ->icon('heroicon-o-arrow-path')
                    ->color('info')
                    ->action(fn (FundPortfolioStatement $record) => app(\App\Services\PerformanceCalculationService::class)->calculate($record)),
                
                Action::make('export_pdf')
                    ->label('PDF Report')
                    ->icon('heroicon-o-document-text')
                    ->color('danger')
                    ->action(function (FundPortfolioStatement $record) {
                        $perf = $record->performanceRecord;
                        if (!$perf) {
                            $perf = app(\App\Services\PerformanceCalculationService::class)->calculate($record);
                        }

                        $data = [
                            ['Metric', 'Fund Value / Performance'],
                            ['Period', $record->period_label],
                            ['Fund Manager', $record->assetManager->name],
                            ['Opening Balance', '$' . number_format($record->opening_fund_value, 2)],
                            ['Closing Balance', '$' . number_format($record->closing_fund_value, 2)],
                            ['Contributions', '$' . number_format($record->contributions_received, 2)],
                            ['Withdrawals', '$' . number_format($record->withdrawals_paid, 2)],
                            ['Investment Income', '$' . number_format($record->investment_income, 2)],
                            ['Management Fees', '$' . number_format($record->management_fees, 2)],
                            ['', ''],
                            ['Performance Metrics', ''],
                            ['Net Return (%)', number_format($perf->net_return, 2) . '%'],
                            ['Benchmark Return (%)', number_format($perf->benchmark_return, 2) . '%'],
                            ['Alpha (%)', number_format($perf->alpha, 2) . '%'],
                            ['YTD Return (%)', number_format($perf->ytd_return, 2) . '%'],
                        ];

                        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('reports.pdf-template', [
                            'title' => 'Fund Performance Report - ' . $record->period_label,
                            'headings' => ['Metric', 'Value'],
                            'data' => array_slice($data, 1),
                        ]);

                        return response()->streamDownload(
                            fn () => print ($pdf->output()),
                            'performance_report_' . $record->id . '.pdf'
                        );
                    }),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFundPortfolioStatements::route('/'),
            'create' => Pages\CreateFundPortfolioStatement::route('/create'),
            'edit' => Pages\EditFundPortfolioStatement::route('/{record}/edit'),
        ];
    }
}
