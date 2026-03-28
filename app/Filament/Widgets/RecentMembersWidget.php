<?php

namespace App\Filament\Widgets;

use App\Models\Member;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Filament\Tables\Columns\TextColumn;

class RecentMembersWidget extends BaseWidget
{
    protected static ?string $heading = 'Recently Added Members';
    protected static ?int $sort = 6;
    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Member::query()->latest()->limit(10)
            )
            ->columns([
                TextColumn::make('member_no')->label('Member No'),
                TextColumn::make('name'),
                TextColumn::make('surname'),
                TextColumn::make('customer.name')->label('Company'),
                TextColumn::make('pensionFund.name')->label('Fund'),
                TextColumn::make('salary')->money('USD'),
                TextColumn::make('status')
                    ->badge()
                    ->colors([
                        'warning' => 'pending',
                        'success' => 'approved',
                        'danger' => 'rejected',
                    ]),
                TextColumn::make('created_at')->label('Added')->since(),
            ])
            ->paginated(false);
    }
}
