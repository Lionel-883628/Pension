<?php

namespace App\Filament\Widgets;

use App\Models\Contribution;
use App\Models\Member;
use App\Models\PensionFund;
use App\Models\ProcessingClaim;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        // 1. Members
        $totalMembers = Member::where('status', 'approved')->count();
        $pendingMembers = Member::where('status', 'pending')->count();
        
        // 2. Contributions (YTD)
        $ytdUSD_ER = Contribution::where('period_year', now()->year)->sum('er_contribution_usd');
        $ytdUSD_EE = Contribution::where('period_year', now()->year)->sum('ee_contribution_usd');
        $ytdUSD = $ytdUSD_EE + $ytdUSD_ER;

        $ytdZWL_ER = Contribution::where('period_year', now()->year)->sum('er_contribution_zim');
        $ytdZWL_EE = Contribution::where('period_year', now()->year)->sum('ee_contribution_zim');
        $ytdZWL = $ytdZWL_EE + $ytdZWL_ER;

        // 3. Special Funds (Portfolio KPIs)
        $specialFundUSD = Contribution::sum('er_special_fund_usd');
        $specialFundZWL = Contribution::sum('er_special_fund_zim');

        // 4. Claims & Payouts
        $pendingClaims = ProcessingClaim::where('status', 'pending')->count();
        $totalClaimsPaid = ProcessingClaim::where('status', 'paid')->sum('cash_portion');

        // 5. Total Assets Under Management (AUM) estimation
        $latestBalanceYear = \App\Models\MemberBalance::max('period_year') ?? now()->year;
        $totalAUM_USD = \App\Models\MemberBalance::where('period_year', $latestBalanceYear)->get()->sum(fn($b) => $b->total_accumulation);

        // 6. Dynamic Chart Data (Monthly for Sparklines)
        $monthlyTotals = [];
        for ($i = 1; $i <= 6; $i++) {
            $month = now()->subMonths(6 - $i)->month;
            $year = now()->subMonths(6 - $i)->year;
            $monthlyTotals[] = Contribution::where('period_year', $year)
                ->where('period_month', $month)
                ->sum('ee_contribution_usd') + Contribution::where('period_year', $year)
                ->where('period_month', $month)
                ->sum('er_contribution_usd');
        }

        return [
            Stat::make('Active Membership', number_format($totalMembers))
                ->description("{$pendingMembers} pending approval")
                ->descriptionIcon('heroicon-m-user-group')
                ->color('success')
                ->chart(Member::selectRaw('count(*) as count, date(created_at) as date')->groupBy('date')->orderBy('date')->pluck('count')->toArray()),

            Stat::make('YTD Contrib. (Total)', '$' . number_format($ytdUSD, 2))
                ->value('$' . number_format($ytdUSD, 2) . ' / ZWL ' . number_format($ytdZWL, 0))
                ->description('Employer USD Portion: $' . number_format($ytdUSD_ER, 2))
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('primary')
                ->chart($monthlyTotals),

            Stat::make('Total Special Fund', '$' . number_format($specialFundUSD, 2))
                ->value('$' . number_format($specialFundUSD, 2) . ' / ZWL ' . number_format($specialFundZWL, 0))
                ->description('Accumulated from ER Deductions')
                ->descriptionIcon('heroicon-m-shield-check')
                ->color('emerald'),

            Stat::make('Claims Pipeline', number_format($pendingClaims) . ' Pending')
                ->description('Paid YTD: $' . number_format($totalClaimsPaid, 2))
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning')
                ->chart(ProcessingClaim::selectRaw('count(*) as count, date(created_at) as date')->groupBy('date')->orderBy('date')->pluck('count')->toArray()),

            Stat::make('Est. Total Assets (AUM)', '$' . number_format($totalAUM_USD, 2))
                ->description("Based on {$latestBalanceYear} Statements")
                ->descriptionIcon('heroicon-m-chart-pie')
                ->color('violet')
                ->chart([4, 6, 5, 8, 7, 9, 10]),
        ];
    }
}
