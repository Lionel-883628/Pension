<?php

namespace App\Filament\Pages\Reports;

use App\Models\MemberBalance;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\Filter;
use Filament\Forms\Components\Select;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Actions\Action;
use Illuminate\Database\Eloquent\Builder;

class InterestReport extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-document-chart-bar';
    protected static string | \UnitEnum | null $navigationGroup = 'Reports';
    protected static ?int $navigationSort = 6;
    protected static ?string $title = 'Interest Report';
    protected string $view = 'filament.pages.reports.generic-report';

    public function table(Table $table): Table
    {
        return $table
            ->query(MemberBalance::query()->with(['member', 'member.pensionFund']))
            ->columns([
                TextColumn::make('member.member_no')->label('Member No')->sortable()->searchable(),
                TextColumn::make('member.full_name')->label('Name'),
                TextColumn::make('member.pensionFund.name')->label('Fund'),
                TextColumn::make('period_year')->label('Year')->sortable(),
                TextColumn::make('opening_member_balance')->money('USD')->label('Open EE'),
                TextColumn::make('accumulated_ee_contributions')->money('USD')->label('Accum EE'),
                TextColumn::make('interest_ee')->money('USD')->label('Interest EE')->summarize(Sum::make()->money('USD')),
                TextColumn::make('opening_company_balance')->money('USD')->label('Open ER'),
                TextColumn::make('accumulated_er_contributions')->money('USD')->label('Accum ER'),
                TextColumn::make('interest_er')->money('USD')->label('Interest ER')->summarize(Sum::make()->money('USD')),
                TextColumn::make('balance_date')->date('d/m/Y')->sortable(),
            ])
            ->filters([
                Filter::make('period_year')
                    ->form([
                        Select::make('period_year')
                            ->options(fn () => MemberBalance::distinct()->orderByDesc('period_year')->pluck('period_year', 'period_year')->toArray()),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['period_year'] ?? null, fn ($q, $v) => $q->where('period_year', $v))),
            ])
            ->defaultSort('balance_date', 'desc')
            ->headerActions([
                Action::make('export_excel')
                    ->label('Excel')
                    ->icon('heroicon-o-table-cells')
                    ->color('success')
                    ->action(fn () => \Maatwebsite\Excel\Facades\Excel::download(
                        new \App\Exports\GenericReportExport(
                            $this->getFilteredTableQuery(),
                            ['Member No', 'Name', 'Fund', 'Year', 'Open EE', 'Accum EE', 'Int EE', 'Open ER', 'Accum ER', 'Int ER', 'Date'],
                            fn ($balance) => [
                                $balance->member->member_no ?? '',
                                $balance->member->full_name ?? '',
                                $balance->member->pensionFund->name ?? '',
                                $balance->period_year,
                                $balance->opening_member_balance,
                                $balance->accumulated_ee_contributions,
                                $balance->interest_ee,
                                $balance->opening_company_balance,
                                $balance->accumulated_er_contributions,
                                $balance->interest_er,
                                $balance->balance_date ? $balance->balance_date->format('d/m/Y') : '',
                            ]
                        ),
                        'interest_report_' . now()->format('YmdHis') . '.xlsx'
                    )),
                Action::make('export_pdf')
                    ->label('PDF')
                    ->icon('heroicon-o-document-text')
                    ->color('danger')
                    ->action(function () {
                        set_time_limit(0);
                        ini_set('memory_limit', '512M');

                        $query = $this->getFilteredTableQuery()->with(['member', 'member.pensionFund']);
                        $data = $query->get()->map(fn ($balance) => [
                            $balance->member->member_no ?? '',
                            $balance->member->full_name ?? '',
                            $balance->member->pensionFund->name ?? '',
                            $balance->period_year,
                            number_format($balance->opening_member_balance, 2),
                            number_format($balance->accumulated_ee_contributions, 2),
                            number_format($balance->interest_ee, 2),
                            number_format($balance->opening_company_balance, 2),
                            number_format($balance->accumulated_er_contributions, 2),
                            number_format($balance->interest_er, 2),
                            $balance->balance_date ? $balance->balance_date->format('d/m/Y') : '',
                        ])->toArray();

                        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('reports.pdf-template', [
                            'title' => 'Interest Report',
                            'headings' => ['No', 'Name', 'Fund', 'Year', 'Open EE', 'Accum EE', 'Int EE', 'Open ER', 'Accum ER', 'Int ER', 'Date'],
                            'data' => $data,
                        ])->setPaper('a4', 'landscape');

                        return response()->streamDownload(
                            fn () => print($pdf->output()),
                            'interest_report_' . now()->format('YmdHis') . '.pdf'
                        );
                    }),
            ]);
    }
}
