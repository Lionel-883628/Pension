<?php

namespace App\Filament\Pages\Reports;

use App\Models\ProcessingClaim;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\Filter;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Actions\Action;
use Illuminate\Database\Eloquent\Builder;

class ProcessingReport extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-document-chart-bar';
    protected static string | \UnitEnum | null $navigationGroup = 'Reports';
    protected static ?int $navigationSort = 6;
    protected static ?string $title = 'Processing / Claims Report';
    protected string $view = 'filament.pages.reports.generic-report';

    public function table(Table $table): Table
    {
        return $table
            ->query(ProcessingClaim::query()->with(['member', 'pensionFund']))
            ->columns([
                TextColumn::make('id')->label('#'),
                TextColumn::make('member.member_no')->label('Member No')->sortable()->searchable(),
                TextColumn::make('member.full_name')->label('Name'),
                TextColumn::make('pensionFund.name')->label('Fund'),
                TextColumn::make('claim_type')->formatStateUsing(fn ($state) => match ($state) {
                    'withdrawal' => 'Withdrawal', 'retirement' => 'Retirement',
                    'early_retirement' => 'Early Ret.', 'late_retirement' => 'Late Ret.',
                    'retrenchment' => 'Retrenchment', 'death' => 'Death',
                    default => $state
                })->badge(),
                TextColumn::make('total_accumulation')->money('USD')->label('Total')->summarize(Sum::make()->money('USD')),
                TextColumn::make('cash_portion')->money('USD')->label('Cash')->summarize(Sum::make()->money('USD')),
                TextColumn::make('transfer_portion')->money('USD')->label('Transfer')->summarize(Sum::make()->money('USD')),
                TextColumn::make('pension_purchase')->money('USD')->label('Pension')->summarize(Sum::make()->money('USD')),
                TextColumn::make('gla_benefit')->money('USD')->label('GLA'),
                TextColumn::make('claim_date')->date('d/m/Y')->sortable(),
                TextColumn::make('status')->badge()->colors([
                    'warning' => 'pending', 'success' => 'approved',
                    'primary' => 'paid', 'danger' => 'rejected',
                ]),
            ])
            ->filters([
                SelectFilter::make('claim_type')
                    ->options([
                        'withdrawal' => 'Withdrawal', 'retirement' => 'Retirement',
                        'early_retirement' => 'Early Retirement', 'retrenchment' => 'Retrenchment',
                        'death' => 'Death',
                    ]),
                SelectFilter::make('status')
                    ->options(['pending' => 'Pending', 'approved' => 'Approved', 'paid' => 'Paid', 'rejected' => 'Rejected']),
                SelectFilter::make('pension_fund_id')->label('Fund')->relationship('pensionFund', 'name'),
                Filter::make('date_range')
                    ->form([
                        DatePicker::make('from')->displayFormat('d/m/Y'),
                        DatePicker::make('until')->displayFormat('d/m/Y'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'], fn ($q, $d) => $q->whereDate('claim_date', '>=', $d))
                        ->when($data['until'], fn ($q, $d) => $q->whereDate('claim_date', '<=', $d))),
            ])
            ->defaultSort('claim_date', 'desc')
            ->headerActions([
                Action::make('export_excel')
                    ->label('Excel')
                    ->icon('heroicon-o-table-cells')
                    ->color('success')
                    ->action(fn () => \Maatwebsite\Excel\Facades\Excel::download(
                        new \App\Exports\GenericReportExport(
                            $this->getFilteredTableQuery(),
                            ['ID', 'Member No', 'Name', 'Fund', 'Type', 'Total', 'Cash', 'Transfer', 'Pension', 'GLA', 'Date', 'Status'],
                            fn ($claim) => [
                                $claim->id,
                                $claim->member->member_no ?? '',
                                $claim->member->full_name ?? '',
                                $claim->pensionFund->name ?? '',
                                $claim->claim_type,
                                $claim->total_accumulation,
                                $claim->cash_portion,
                                $claim->transfer_portion,
                                $claim->pension_purchase,
                                $claim->gla_benefit,
                                $claim->claim_date ? $claim->claim_date->format('d/m/Y') : '',
                                $claim->status,
                            ]
                        ),
                        'claims_report_' . now()->format('YmdHis') . '.xlsx'
                    )),
                Action::make('export_pdf')
                    ->label('PDF')
                    ->icon('heroicon-o-document-text')
                    ->color('danger')
                    ->action(function () {
                        set_time_limit(0);
                        ini_set('memory_limit', '512M');

                        $query = $this->getFilteredTableQuery()->with(['member', 'pensionFund']);
                        $data = $query->get()->map(fn ($claim) => [
                            $claim->id,
                            $claim->member->member_no ?? '',
                            $claim->member->full_name ?? '',
                            $claim->pensionFund->name ?? '',
                            $claim->claim_type,
                            number_format($claim->total_accumulation, 2),
                            number_format($claim->cash_portion, 2),
                            number_format($claim->transfer_portion, 2),
                            number_format($claim->pension_purchase, 2),
                            number_format($claim->gla_benefit ?? 0, 2),
                            $claim->claim_date ? $claim->claim_date->format('d/m/Y') : '',
                            $claim->status,
                        ])->toArray();

                        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('reports.pdf-template', [
                            'title' => 'Processing / Claims Report',
                            'headings' => ['ID', 'No', 'Name', 'Fund', 'Type', 'Tot', 'Cash', 'Trf', 'Pen', 'GLA', 'Date', 'Stat'],
                            'data' => $data,
                        ])->setPaper('a4', 'landscape');

                        return response()->streamDownload(
                            fn () => print($pdf->output()),
                            'claims_report_' . now()->format('YmdHis') . '.pdf'
                        );
                    }),
            ]);
    }
}
