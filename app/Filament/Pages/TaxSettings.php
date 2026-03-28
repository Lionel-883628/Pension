<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Models\TaxBand;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TaxSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\UnitEnum|null $navigationGroup = 'Settings';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-receipt-percent';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.tax-settings';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'tax_free_retirement_fraction' => Setting::get('tax_free_retirement_fraction', '0.333333'),
            'tax_free_retrenchment_base' => Setting::get('tax_free_retrenchment_base', '10000'),
            'tax_free_retrenchment_max' => Setting::get('tax_free_retrenchment_max', '37500'),
            'cash_withdrawal_levy_rate' => Setting::get('cash_withdrawal_levy_rate', '0.005'),
            'death_benefit_salary_multiplier' => Setting::get('death_benefit_salary_multiplier', '2'),
            'tax_bands' => TaxBand::orderBy('lower_limit')->get()->toArray(),
        ]);
    }

    public function form(Schema $form): Schema
    {
        return $form
            ->schema([
                Section::make('ZIMRA Tax Rule Calculations')
                    ->description('These values dictate how tax and levies are calculated for claim processing.')
                    ->schema([
                        TextInput::make('tax_free_retirement_fraction')
                            ->label('Tax-Free Retirement Fraction')
                            ->helperText('Portion of total accumulation exempt from tax on normal retirement (e.g. 0.333333 for 1/3).')
                            ->numeric()
                            ->required(),

                        TextInput::make('tax_free_retrenchment_base')
                            ->label('Retrenchment Exemption Base ($ / ZiG)')
                            ->helperText('The flat exempt amount if greater than 1/3 of the package (e.g., 10000).')
                            ->numeric()
                            ->required(),

                        TextInput::make('tax_free_retrenchment_max')
                            ->label('Retrenchment Exemption Cap ($ / ZiG)')
                            ->helperText('The absolute maximum exempt amount for early withdrawal/retrenchment (e.g., 37500).')
                            ->numeric()
                            ->required(),

                        TextInput::make('cash_withdrawal_levy_rate')
                            ->label('Withdrawal Levy Rate')
                            ->helperText('The rate applied on all cash withdrawals (e.g., 0.005 for 0.5%).')
                            ->numeric()
                            ->required(),

                        TextInput::make('death_benefit_salary_multiplier')
                            ->label('Death Benefit Salary Multiplier')
                            ->helperText('Multiplied by annual salary for death benefit lump sum (e.g., 2).')
                            ->numeric()
                            ->required(),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),

                Section::make('PAYE Tax Bands (for Withdrawals)')
                    ->description('Define the tax bands used for calculating PAYE on withdrawal benefits.')
                    ->schema([
                        Repeater::make('tax_bands')
                            ->schema([
                                TextInput::make('lower_limit')->numeric()->required()->label('Lower Limit (>)'),
                                TextInput::make('upper_limit')->numeric()->label('Upper Limit (<=)')->helperText('Leave empty for the highest band'),
                                TextInput::make('rate')->numeric()->required()->suffix('%')->label('Rate (%)'),
                            ])
                            ->columns(3)
                            ->defaultItems(1)
                            ->itemLabel(fn (array $state): ?string => ($state['lower_limit'] ?? '') . ' - ' . ($state['upper_limit'] ?? 'Infinite')),
                    ])->columnSpanFull(),
            ])
            ->statePath('data');
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Save Settings')
                ->submit('save')
                ->color('primary'),
        ];
    }

    public function save(): void
    {
        $data = $this->form->getState();

        Setting::set('tax_free_retirement_fraction', $data['tax_free_retirement_fraction']);
        Setting::set('tax_free_retrenchment_base', $data['tax_free_retrenchment_base']);
        Setting::set('tax_free_retrenchment_max', $data['tax_free_retrenchment_max']);
        Setting::set('cash_withdrawal_levy_rate', $data['cash_withdrawal_levy_rate']);
        Setting::set('death_benefit_salary_multiplier', $data['death_benefit_salary_multiplier']);

        // Save tax bands
        TaxBand::truncate();
        foreach ($data['tax_bands'] as $band) {
            TaxBand::create([
                'lower_limit' => $band['lower_limit'],
                'upper_limit' => $band['upper_limit'] ?: null,
                'rate' => $band['rate'],
            ]);
        }

        Notification::make()
            ->title('Settings Saved')
            ->success()
            ->send();
    }
}
