<?php

namespace App\Filament\Pages\Reports;

use App\Models\Contribution;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ContributionReport extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-chart-bar';

    protected static string|\UnitEnum|null $navigationGroup = 'Reports';

    protected static ?int $navigationSort = 6;

    protected static ?string $title = 'Contribution Report';

    protected string $view = 'filament.pages.reports.generic-report';

    public function table(Table $table): Table
    {
        return $table
            ->query(Contribution::query()->with(['member', 'pensionFund']))
            ->columns([
                TextColumn::make('member.member_no')->label('Member No')->sortable()->searchable(),
                TextColumn::make('member.surname')->label('Surname')->searchable(),
                TextColumn::make('pensionFund.name')->label('Fund'),
                TextColumn::make('period_month')->formatStateUsing(fn ($state) => date('F', mktime(0, 0, 0, $state, 1))),
                TextColumn::make('period_year')->label('Year')->sortable(),
                TextColumn::make('salary')->money('USD')->summarize(Sum::make()->money('USD')),
                TextColumn::make('ee_contribution')->label('EE')->money('USD')->summarize(Sum::make()->money('USD')),
                TextColumn::make('er_contribution')->label('ER')->money('USD')->summarize(Sum::make()->money('USD')),
                TextColumn::make('er_to_special_fund')->label('Special Fund')->money('USD')->summarize(Sum::make()->money('USD')),
            ])
            ->filters([
                SelectFilter::make('pension_fund_id')->label('Fund')->relationship('pensionFund', 'name'),
                Filter::make('period')
                    ->form([
                        Select::make('period_year')
                            ->options(fn () => Contribution::distinct()->orderByDesc('period_year')->pluck('period_year', 'period_year')->toArray()),
                        Select::make('period_month')
                            ->options([
                                1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
                                5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
                                9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
                            ]),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['period_year'] ?? null, fn ($q, $v) => $q->where('period_year', $v))
                        ->when($data['period_month'] ?? null, fn ($q, $v) => $q->where('period_month', $v))),
                Filter::make('date_range')
                    ->form([
                        DatePicker::make('from')->displayFormat('d/m/Y'),
                        DatePicker::make('until')->displayFormat('d/m/Y'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'], fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
                        ->when($data['until'], fn ($q, $d) => $q->whereDate('created_at', '<=', $d))),
            ])
            ->defaultSort('created_at', 'desc')
            ->headerActions([
                Action::make('export_excel')
                    ->label('Excel')
                    ->icon('heroicon-o-table-cells')
                    ->color('success')
                    ->action(fn () => \Maatwebsite\Excel\Facades\Excel::download(
                        new \App\Exports\GenericReportExport(
                            $this->getFilteredTableQuery(),
                            ['Member No', 'Surname', 'Fund', 'Month', 'Year', 'Salary', 'EE', 'ER', 'Special Fund'],
                            fn ($contrib) => [
                                $contrib->member->member_no ?? '',
                                $contrib->member->surname ?? '',
                                $contrib->pensionFund->name ?? '',
                                date('F', mktime(0, 0, 0, $contrib->period_month, 1)),
                                $contrib->period_year,
                                $contrib->salary,
                                $contrib->ee_contribution,
                                $contrib->er_contribution,
                                $contrib->er_to_special_fund,
                            ]
                        ),
                        'contribution_report_'.now()->format('YmdHis').'.xlsx'
                    )),
                Action::make('export_pdf')
                    ->label('PDF')
                    ->icon('heroicon-o-document-text')
                    ->color('danger')
                    ->action(function () {
                        set_time_limit(0);
                        ini_set('memory_limit', '512M');

                        $query = $this->getFilteredTableQuery()->with(['member', 'pensionFund']);
                        $data = $query->get()->map(fn ($contrib) => [
                            $contrib->member->member_no ?? '',
                            $contrib->member->surname ?? '',
                            $contrib->pensionFund->name ?? '',
                            date('F', mktime(0, 0, 0, $contrib->period_month, 1)),
                            $contrib->period_year,
                            number_format($contrib->salary, 2),
                            number_format($contrib->ee_contribution, 2),
                            number_format($contrib->er_contribution, 2),
                            number_format($contrib->er_to_special_fund, 2),
                        ])->toArray();

                        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('reports.pdf-template', [
                            'title' => 'Contribution Report',
                            'headings' => ['No', 'Surname', 'Fund', 'Month', 'Year', 'Salary', 'EE', 'ER', 'Spec'],
                            'data' => $data,
                        ])->setPaper('a4', 'landscape');

                        return response()->streamDownload(
                            fn () => print ($pdf->output()),
                            'contribution_report_'.now()->format('YmdHis').'.pdf'
                        );
                    }),
            ]);
    }
}
