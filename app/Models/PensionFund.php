<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class PensionFund extends Model
{
    use LogsActivity;

    protected $fillable = [
        'name', 'code', 'description',
        'ee_contribution_rate', 'er_contribution_rate', 'special_fund_rate',
        'interest_rate', 'zim_ee_contribution_rate', 'zim_er_contribution_rate',
        'zim_special_fund_rate', 'zim_interest_rate', 'tax_rate', 'gla_multiplier',
        'retirement_age', 'early_retirement_age',
        'member_number_prefix', 'member_number_next',
        'is_active',
    ];

    protected $casts = [
        'ee_contribution_rate' => 'decimal:2',
        'er_contribution_rate' => 'decimal:2',
        'special_fund_rate' => 'decimal:2',
        'interest_rate' => 'decimal:2',
        'zim_ee_contribution_rate' => 'decimal:2',
        'zim_er_contribution_rate' => 'decimal:2',
        'zim_special_fund_rate' => 'decimal:2',
        'zim_interest_rate' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty();
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(Member::class);
    }

    public function benchmarks(): HasMany
    {
        return $this->hasMany(FundBenchmark::class);
    }

    public function performanceRecords(): HasMany
    {
        return $this->hasMany(FundPerformanceRecord::class);
    }
}
