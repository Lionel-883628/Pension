<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Contribution extends Model
{
    protected $fillable = [
        'member_id', 'contribution_schedule_id', 'pension_fund_id',
        'salary', 'salary_usd', 'salary_zim',
        'ee_contribution', 'ee_contribution_usd', 'ee_contribution_zim',
        'er_contribution', 'er_contribution_usd', 'er_contribution_zim',
        'er_to_special_fund', 'er_special_fund_usd', 'er_special_fund_zim',
        'total_er_contribution_usd', 'total_er_contribution_zim',
        'interest_amount_usd', 'interest_amount_zim',
        'accumulated_with_interest_usd', 'accumulated_without_interest_usd',
        'accumulated_with_interest_zim', 'accumulated_without_interest_zim',
        'period_month', 'period_year',
    ];

    protected $casts = [
        'salary' => 'decimal:2',
        'salary_usd' => 'decimal:2',
        'salary_zim' => 'decimal:2',
        'ee_contribution' => 'decimal:2',
        'ee_contribution_usd' => 'decimal:2',
        'ee_contribution_zim' => 'decimal:2',
        'er_contribution' => 'decimal:2',
        'er_contribution_usd' => 'decimal:2',
        'er_contribution_zim' => 'decimal:2',
        'er_to_special_fund' => 'decimal:2',
        'er_special_fund_usd' => 'decimal:2',
        'er_special_fund_zim' => 'decimal:2',
        'total_er_contribution_usd' => 'decimal:2',
        'total_er_contribution_zim' => 'decimal:2',
        'interest_amount_usd' => 'decimal:2',
        'interest_amount_zim' => 'decimal:2',
        'accumulated_with_interest_usd' => 'decimal:2',
        'accumulated_without_interest_usd' => 'decimal:2',
        'accumulated_with_interest_zim' => 'decimal:2',
        'accumulated_without_interest_zim' => 'decimal:2',
    ];

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function contributionSchedule(): BelongsTo
    {
        return $this->belongsTo(ContributionSchedule::class);
    }

    public function pensionFund(): BelongsTo
    {
        return $this->belongsTo(PensionFund::class);
    }
}
