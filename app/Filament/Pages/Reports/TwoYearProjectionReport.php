<?php

namespace App\Filament\Pages\Reports;

use App\Models\Member;
use App\Models\ProjectionRun;
use App\Models\ProjectionRunResult;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DatePicker;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Grid;
use Carbon\Carbon;

class TwoYearProjectionReport extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-presentation-chart-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Reports';

    protected static ?int $navigationSort = 7;

    protected static ?string $title = '2-Year Projection Model';

    protected string $view = 'filament.pages.reports.generic-report';

    public ?int $selectedRunId = null;

    public function table(Table $table): Table
    {
        return $table
            ->query(
                ProjectionRunResult::query()
                    ->when($this->selectedRunId, fn($q) => $q->where('projection_run_id', $this->selectedRunId))
                    ->when(!$this->selectedRunId, fn($q) => $q->whereRaw('1 = 0'))
            )
            ->headerActions([
                Action::make('run_projection')
                    ->label('Run New Projection')
                    ->icon('heroicon-o-play')
                    ->color('primary')
                    ->form([
                        Section::make('Simulation Settings')
                            ->description('Specify the base rates for this projection run.')
                            ->schema([
                                DatePicker::make('start_date')
                                    ->label('Projection Start Date')
                                    ->default(now())
                                    ->required(),
                                Grid::make(3)->schema([
                                    TextInput::make('rate_ee')
                                        ->label('EE Rate (%)')
                                        ->numeric()
                                        ->default(5)
                                        ->required()
                                        ->suffix('%'),
                                    TextInput::make('rate_er')
                                        ->label('ER Rate (%)')
                                        ->numeric()
                                        ->default(8)
                                        ->required()
                                        ->suffix('%'),
                                    TextInput::make('special_fund_rate')
                                        ->label('SF Rate (% of ER)')
                                        ->numeric()
                                        ->default(3)
                                        ->required()
                                        ->suffix('%'),
                                ]),
                                Grid::make(2)->schema([
                                    TextInput::make('interest_rate')
                                        ->label('Monthly Interest (%)')
                                        ->numeric()
                                        ->default(1)
                                        ->required()
                                        ->suffix('%'),
                                    TextInput::make('salary_increment')
                                        ->label('Salary Growth (15% per 6mo)')
                                        ->numeric()
                                        ->default(15)
                                        ->required()
                                        ->suffix('%'),
                                ]),
                            ])
                    ])
                    ->action(function (array $data) {
                        $run = ProjectionRun::create([
                            'start_date' => $data['start_date'],
                            'created_by' => Auth::id(),
                        ]);

                        $members = Member::all();

                        $rateEE = (float) $data['rate_ee'] / 100;
                        $rateER = (float) $data['rate_er'] / 100;
                        $specialFundRate = (float) $data['special_fund_rate'] / 100;
                        $interestRate = (float) $data['interest_rate'] / 100;
                        $salaryIncrement = (float) $data['salary_increment'] / 100;
                        
                        foreach ($members as $member) {
                            $salary = $member->salary_usd > 0 ? $member->salary_usd : 0;
                            if ($salary <= 0) continue;

                            $baseSalary = $salary;
                            
                            // Calculate Projected Salary (Max)
                            $pSalary = $salary;
                            for ($i = 0; $i < 3; $i++) {
                                $pSalary *= (1 + $salaryIncrement);
                            }

                            // Calculate Totals
                            $totalNoInterest = 0;
                            $totalWithInterest = 0;
                            
                            $currentSalaryLoop = $salary;
                            for ($month = 1; $month <= 24; $month++) {
                                if ($month > 1 && ($month - 1) % 6 == 0) {
                                    $currentSalaryLoop *= (1 + $salaryIncrement);
                                }
                                $ee = $currentSalaryLoop * $rateEE;
                                $grossER = $currentSalaryLoop * $rateER;
                                $sf = $grossER * $specialFundRate;
                                $netER = $grossER - $sf;
                                $monthlyTotal = $ee + $netER;
                                
                                $totalNoInterest += $monthlyTotal;
                                
                                $totalWithInterest += $monthlyTotal;
                                $totalWithInterest *= (1 + $interestRate);
                            }

                            ProjectionRunResult::create([
                                'projection_run_id' => $run->id,
                                'member_id' => $member->id,
                                'member_no' => $member->member_no,
                                'name' => $member->name,
                                'surname' => $member->surname,
                                'customer_name' => $member->customer?->name,
                                'pension_fund_name' => $member->pensionFund?->name,
                                'base_salary' => $baseSalary,
                                'projected_salary' => $pSalary,
                                'acc_without_interest' => $totalNoInterest,
                                'acc_with_interest' => $totalWithInterest,
                            ]);
                        }

                        $this->selectedRunId = $run->id;

                        Notification::make()
                            ->title('Projection Completed')
                            ->body('Successfully generated and SAVED a new 24-month projection run.')
                            ->success()
                            ->send();
                    })
            ])
            ->emptyStateHeading('No Projection Run Selected')
            ->emptyStateDescription('Run a new projection or use the filter to pick a previous run.')
            ->emptyStateIcon('heroicon-o-presentation-chart-line')
            ->columns([
                TextColumn::make('member_no')->label('Member No')->sortable()->searchable(),
                TextColumn::make('name')->sortable()->searchable(),
                TextColumn::make('surname')->sortable()->searchable(),
                TextColumn::make('customer_name')->label('Company'),
                TextColumn::make('pension_fund_name')->label('Fund'),
                TextColumn::make('base_salary')
                    ->label('Base Salary')
                    ->money('USD')
                    ->sortable(),
                TextColumn::make('projected_salary')
                    ->label('Max Salary (Yr 2)')
                    ->money('USD'),
                TextColumn::make('acc_without_interest')
                    ->label('Total (No Interest)')
                    ->money('USD'),
                TextColumn::make('acc_with_interest')
                    ->label('Total (With 1% Int)')
                    ->money('USD')
                    ->badge()
                    ->color('success'),
            ])
            ->filters([
                SelectFilter::make('projection_run_id')
                    ->label('Select Projection Run')
                    ->options(fn () => ProjectionRun::latest()->get()->mapWithKeys(fn ($run) => [
                        $run->id => 'Run on ' . $run->created_at->format('d M Y H:i') . ' (Start: ' . $run->start_date . ')'
                    ]))
                    ->query(function (Builder $query, array $data) {
                        if ($data['value']) {
                            $this->selectedRunId = (int) $data['value'];
                        }
                    })
            ])
            ->defaultSort('member_no');
    }
}
