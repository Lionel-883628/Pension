<?php

namespace App\Filament\Customer\Widgets;

use App\Models\Contribution;
use App\Models\ContributionSchedule;
use App\Models\Member;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class CustomerStatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $user = Auth::user();
        $customerId = $user?->customer_id;

        if (! $customerId) {
            return [];
        }

        $totalMembers = Member::where('customer_id', $customerId)
            ->where('status', 'approved')
            ->count();

        $pendingMembers = Member::where('customer_id', $customerId)
            ->where('status', 'pending')
            ->count();

        $ytdContributionsEE = Contribution::whereHas('member', function ($query) use ($customerId) {
            $query->where('customer_id', $customerId);
        })
            ->where('period_year', now()->year)
            ->sum('ee_contribution');

        $ytdContributionsER = Contribution::whereHas('member', function ($query) use ($customerId) {
            $query->where('customer_id', $customerId);
        })
            ->where('period_year', now()->year)
            ->sum('er_contribution');

        $ytdTotal = $ytdContributionsEE + $ytdContributionsER;

        $pendingSchedules = ContributionSchedule::where('customer_id', $customerId)
            ->whereIn('status', ['draft', 'submitted'])
            ->count();

        return [
            Stat::make('Our Active Members', number_format($totalMembers))
                ->description("{$pendingMembers} awaiting approval")
                ->descriptionIcon('heroicon-m-users')
                ->color('success')
                ->chart([7, 3, 4, 5, 6, 3, 5]),
            Stat::make('Total YTD Contributions', '$'.number_format($ytdTotal, 2))
                ->description('Combined EE & ER')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('primary')
                ->chart([3, 5, 6, 7, 4, 8, 9]),
            Stat::make('Pending Schedules', number_format($pendingSchedules))
                ->description('Awaiting processing/approval')
                ->descriptionIcon('heroicon-m-document-text')
                ->color('warning')
                ->chart([2, 4, 1, 3, 5, 2, 4]),
        ];
    }
}
