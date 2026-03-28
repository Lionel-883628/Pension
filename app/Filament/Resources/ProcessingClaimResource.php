<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProcessingClaimResource\Pages;
use App\Models\ProcessingClaim;
use App\Models\Member;
use App\Services\BenefitCalculationService;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Group;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Actions\ViewAction;
use Filament\Actions\EditAction;
use Filament\Actions\Action;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\BulkActionGroup;
use Illuminate\Support\Facades\Auth;

class ProcessingClaimResource extends Resource
{
    protected static ?string $model = ProcessingClaim::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-arrow-path-rounded-square';
    protected static string | \UnitEnum | null $navigationGroup = 'Processing';
    protected static ?int $navigationSort = 5;
    protected static ?string $navigationLabel = 'Benefit Claims';

    public static function form(Schema $form): Schema
    {
        return $form->schema([
            Section::make('Claim Details')
                ->schema([
                    Select::make('member_id')
                        ->label('Member')
                        ->options(
                            Member::where('status', 'approved')
                                ->get()
                                ->mapWithKeys(fn ($m) => [$m->id => "{$m->member_no} - {$m->name} {$m->surname}"])
                        )
                        ->required()
                        ->searchable()
                        ->reactive()
                        ->afterStateUpdated(function ($state, callable $set) {
                            if ($state) {
                                $member = Member::find($state);
                                if ($member) {
                                    $set('pension_fund_id', $member->pension_fund_id);
                                }
                            }
                        }),
                    Select::make('pension_fund_id')
                        ->label('Pension Fund')
                        ->relationship('pensionFund', 'name')
                        ->required()
                        ->disabled()
                        ->dehydrated(),
                    Select::make('claim_type')
                        ->options([
                            'withdrawal' => 'Withdrawal (Resignation/Dismissal)',
                            'retirement' => 'Normal Retirement',
                            'early_retirement' => 'Early Retirement',
                            'late_retirement' => 'Late Retirement',
                            'retrenchment' => 'Retrenchment',
                            'death' => 'Death Benefit',
                        ])
                        ->required()
                        ->reactive(),
                    DatePicker::make('claim_date')->required()->default(now())->displayFormat('d/m/Y'),
                    DatePicker::make('effective_date')->required()->default(now())->displayFormat('d/m/Y'),
                ])
                ->columns(2)
                ->columnSpanFull(),

            Section::make('Calculated Amounts')
                ->description('These are auto-calculated based on member balances and fund rules. Click "Calculate" after selecting member and claim type.')
                ->schema([
                    TextInput::make('member_accumulation')->label('Member Accumulation')->numeric()->prefix('$')->default(0),
                    TextInput::make('company_accumulation')->label('Company Accumulation')->numeric()->prefix('$')->default(0),
                    TextInput::make('total_interest')->label('Total Interest')->numeric()->prefix('$')->default(0),
                    TextInput::make('total_accumulation')->label('Total Accumulation')->numeric()->prefix('$')->default(0),
                    TextInput::make('tax_amount')->label('Total Tax')->numeric()->prefix('$')->default(0),
                    TextInput::make('income_tax')->label('Income Tax (PAYE)')->numeric()->prefix('$')->default(0),
                    TextInput::make('withdrawal_levy')->label('Withdrawal Levy')->numeric()->prefix('$')->default(0),
                    TextInput::make('cash_portion')->label('Net Cash Portion')->numeric()->prefix('$')->default(0),
                    TextInput::make('transfer_portion')->label('Transfer to Preservation')->numeric()->prefix('$')->default(0),
                    TextInput::make('pension_purchase')->label('Pension Purchase')->numeric()->prefix('$')->default(0),
                    TextInput::make('gla_benefit')->label('GLA Benefit (Death Only)')->numeric()->prefix('$')->default(0),
                ])
                ->columns(3)
                ->columnSpanFull(),

            Section::make('Status & Notes')
                ->schema([
                    Select::make('status')
                        ->options([
                            'pending' => 'Pending',
                            'approved' => 'Approved',
                            'paid' => 'Paid',
                            'rejected' => 'Rejected',
                        ])
                        ->default('pending')
                        ->required(),
                    Textarea::make('notes')->rows(3)->columnSpanFull(),
                ])
                ->columns(2)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('#')->sortable(),
                TextColumn::make('member.member_no')->label('Member No')->sortable()->searchable(),
                TextColumn::make('member.full_name')->label('Member Name')->searchable(['name', 'surname']),
                TextColumn::make('pensionFund.name')->label('Fund'),
                TextColumn::make('claim_type')
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'withdrawal' => 'Withdrawal',
                        'retirement' => 'Retirement',
                        'early_retirement' => 'Early Retirement',
                        'late_retirement' => 'Late Retirement',
                        'retrenchment' => 'Retrenchment',
                        'death' => 'Death',
                        default => $state,
                    })
                    ->badge()
                    ->colors([
                        'info' => 'withdrawal',
                        'success' => fn ($state) => in_array($state, ['retirement', 'early_retirement', 'late_retirement']),
                        'warning' => 'retrenchment',
                        'danger' => 'death',
                    ]),
                TextColumn::make('total_accumulation')->money('USD')->label('Total'),
                TextColumn::make('cash_portion')->money('USD')->label('Cash'),
                TextColumn::make('claim_date')->date('d/m/Y')->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->colors([
                        'warning' => 'pending',
                        'success' => 'approved',
                        'primary' => 'paid',
                        'danger' => 'rejected',
                    ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('claim_type')
                    ->options([
                        'withdrawal' => 'Withdrawal',
                        'retirement' => 'Retirement',
                        'early_retirement' => 'Early Retirement',
                        'late_retirement' => 'Late Retirement',
                        'retrenchment' => 'Retrenchment',
                        'death' => 'Death',
                    ]),
                SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'approved' => 'Approved',
                        'paid' => 'Paid',
                        'rejected' => 'Rejected',
                    ]),
                SelectFilter::make('pension_fund_id')
                    ->label('Pension Fund')
                    ->relationship('pensionFund', 'name'),
            ])
            ->actions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('calculate')
                    ->label('Calculate')
                    ->icon('heroicon-o-calculator')
                    ->color('info')
                    ->visible(fn ($record) => $record->status === 'pending')
                    ->action(function (ProcessingClaim $record) {
                        $service = new BenefitCalculationService();
                        $result = $service->calculate($record->member, $record->claim_type);
                        $record->update($result);
                        \Filament\Notifications\Notification::make()
                            ->title('Benefits calculated successfully')
                            ->success()
                            ->send();
                    }),
                Action::make('approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn ($record) => $record->status === 'pending')
                    ->action(fn (ProcessingClaim $record) => $record->update([
                        'status' => 'approved',
                        'approved_by' => Auth::id(),
                    ])),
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
            'index' => Pages\ListProcessingClaims::route('/'),
            'create' => Pages\CreateProcessingClaim::route('/create'),
            'edit' => Pages\EditProcessingClaim::route('/{record}/edit'),
        ];
    }
}
