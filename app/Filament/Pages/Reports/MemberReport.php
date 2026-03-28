<?php

namespace App\Filament\Pages\Reports;

use App\Models\Member;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MemberReport extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-chart-bar';

    protected static string|\UnitEnum|null $navigationGroup = 'Reports';

    protected static ?int $navigationSort = 6;

    protected static ?string $title = 'Member Report';

    protected string $view = 'filament.pages.reports.generic-report';

    public function table(Table $table): Table
    {
        return $table
            ->query(Member::query())
            ->columns([
                TextColumn::make('member_no')->label('Member No')->sortable()->searchable(),
                TextColumn::make('name')->sortable()->searchable(),
                TextColumn::make('surname')->sortable()->searchable(),
                TextColumn::make('dob')->label('DOB')->date('d/m/Y'),
                TextColumn::make('gender'),
                TextColumn::make('id_number')->label('ID Number'),
                TextColumn::make('customer.name')->label('Company'),
                TextColumn::make('pensionFund.name')->label('Fund'),
                TextColumn::make('salary')->money('USD'),
                TextColumn::make('date_joined_fund')->date('d/m/Y')->label('Joined Fund'),
                TextColumn::make('status')->badge()->colors([
                    'warning' => 'pending', 'success' => 'approved',
                    'danger' => 'rejected', 'gray' => 'terminated',
                ]),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'terminated' => 'Terminated']),
                SelectFilter::make('pension_fund_id')->label('Fund')->relationship('pensionFund', 'name'),
                SelectFilter::make('customer_id')->label('Company')->relationship('customer', 'name'),
                Filter::make('date_range')
                    ->form([
                        DatePicker::make('from')->displayFormat('d/m/Y'),
                        DatePicker::make('until')->displayFormat('d/m/Y'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'], fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
                        ->when($data['until'], fn ($q, $d) => $q->whereDate('created_at', '<=', $d))),
            ])
            ->defaultSort('member_no')
            ->headerActions([
                Action::make('export_excel')
                    ->label('Excel')
                    ->icon('heroicon-o-table-cells')
                    ->color('success')
                    ->action(fn () => \Maatwebsite\Excel\Facades\Excel::download(
                        new \App\Exports\GenericReportExport(
                            $this->getFilteredTableQuery(),
                            ['Member No', 'Name', 'Surname', 'DOB', 'Gender', 'ID Number', 'Company', 'Fund', 'Salary', 'Joined Fund', 'Status'],
                            fn ($member) => [
                                $member->member_no,
                                $member->name,
                                $member->surname,
                                $member->dob ? $member->dob->format('d/m/Y') : '',
                                $member->gender,
                                $member->id_number,
                                $member->customer->name ?? '',
                                $member->pensionFund->name ?? '',
                                $member->salary,
                                $member->date_joined_fund ? $member->date_joined_fund->format('d/m/Y') : '',
                                $member->status,
                            ]
                        ),
                        'member_report_'.now()->format('YmdHis').'.xlsx'
                    )),
                Action::make('export_pdf')
                    ->label('PDF')
                    ->icon('heroicon-o-document-text')
                    ->color('danger')
                    ->action(function () {
                        set_time_limit(0);
                        ini_set('memory_limit', '512M');

                        $query = $this->getFilteredTableQuery()->with(['customer', 'pensionFund']);
                        $data = $query->get()->map(fn ($member) => [
                            $member->member_no,
                            $member->name,
                            $member->surname,
                            $member->dob ? $member->dob->format('d/m/Y') : '',
                            $member->gender,
                            $member->id_number,
                            $member->customer->name ?? '',
                            $member->pensionFund->name ?? '',
                            $member->salary,
                            $member->date_joined_fund ? $member->date_joined_fund->format('d/m/Y') : '',
                            $member->status,
                        ])->toArray();

                        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('reports.pdf-template', [
                            'title' => 'Member Report',
                            'headings' => ['No', 'Name', 'Surname', 'DOB', 'G', 'ID', 'Company', 'Fund', 'Salary', 'Joined', 'Status'],
                            'data' => $data,
                        ])->setPaper('a4', 'landscape');

                        return response()->streamDownload(
                            fn () => print ($pdf->output()),
                            'member_report_'.now()->format('YmdHis').'.pdf'
                        );
                    }),
            ]);
    }
}
