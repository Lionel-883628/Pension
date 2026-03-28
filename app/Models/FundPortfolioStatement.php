<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class FundPortfolioStatement extends Model
{
    use LogsActivity;

    protected $fillable = [
        'pension_fund_id', 'asset_manager_id',
        'period_month', 'period_year', 'statement_date', 'received_date',
        'opening_fund_value', 'closing_fund_value', 'contributions_received',
        'withdrawals_paid', 'investment_income', 'management_fees', 'net_asset_value',
        'equities_value', 'bonds_value', 'property_value', 'cash_value',
        'money_market_value', 'alternatives_value', 'offshore_value', 'other_assets_value',
        'gross_return', 'net_return', 'benchmark_return',
        'source_file_name', 'source_file_type', 'source_file_path',
        'status', 'notes', 'uploaded_by', 'approved_by', 'approved_at',
    ];

    protected $casts = [
        'statement_date'        => 'date',
        'received_date'         => 'date',
        'approved_at'           => 'datetime',
        'opening_fund_value'    => 'decimal:2',
        'closing_fund_value'    => 'decimal:2',
        'contributions_received'=> 'decimal:2',
        'withdrawals_paid'      => 'decimal:2',
        'investment_income'     => 'decimal:2',
        'management_fees'       => 'decimal:2',
        'net_asset_value'       => 'decimal:2',
        'equities_value'        => 'decimal:2',
        'bonds_value'           => 'decimal:2',
        'property_value'        => 'decimal:2',
        'cash_value'            => 'decimal:2',
        'money_market_value'    => 'decimal:2',
        'alternatives_value'    => 'decimal:2',
        'offshore_value'        => 'decimal:2',
        'other_assets_value'    => 'decimal:2',
        'gross_return'          => 'decimal:4',
        'net_return'            => 'decimal:4',
        'benchmark_return'      => 'decimal:4',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty();
    }

    public function pensionFund(): BelongsTo
    {
        return $this->belongsTo(PensionFund::class);
    }

    public function assetManager(): BelongsTo
    {
        return $this->belongsTo(AssetManager::class);
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function performanceRecord(): HasOne
    {
        return $this->hasOne(FundPerformanceRecord::class);
    }

    /** Total of all asset classes */
    public function getTotalAllocatedAttribute(): float
    {
        return (float) ($this->equities_value + $this->bonds_value + $this->property_value
            + $this->cash_value + $this->money_market_value + $this->alternatives_value
            + $this->offshore_value + $this->other_assets_value);
    }

    public function getPeriodLabelAttribute(): string
    {
        return date('F', mktime(0, 0, 0, $this->period_month, 1)) . ' ' . $this->period_year;
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'approved' => 'success',
            'verified' => 'info',
            default    => 'warning',
        };
    }
}
