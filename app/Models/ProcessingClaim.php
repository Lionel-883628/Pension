<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class ProcessingClaim extends Model
{
    use LogsActivity;

    protected $fillable = [
        'member_id', 'pension_fund_id', 'claim_type',
        'claim_date', 'effective_date',
        'member_accumulation', 'company_accumulation',
        'total_interest', 'total_accumulation',
        'tax_amount', 'income_tax', 'withdrawal_levy', 'cash_portion', 'transfer_portion', 'pension_purchase',
        'gla_benefit', 'status', 'processed_by', 'approved_by', 'notes',
    ];

    protected $casts = [
        'claim_date' => 'date',
        'effective_date' => 'date',
        'member_accumulation' => 'decimal:2',
        'company_accumulation' => 'decimal:2',
        'total_interest' => 'decimal:2',
        'total_accumulation' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'income_tax' => 'decimal:2',
        'withdrawal_levy' => 'decimal:2',
        'cash_portion' => 'decimal:2',
        'transfer_portion' => 'decimal:2',
        'pension_purchase' => 'decimal:2',
        'gla_benefit' => 'decimal:2',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty();
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function pensionFund(): BelongsTo
    {
        return $this->belongsTo(PensionFund::class);
    }

    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function getClaimTypeLabelAttribute(): string
    {
        return match ($this->claim_type) {
            'withdrawal' => 'Withdrawal (Resignation/Dismissal)',
            'retirement' => 'Normal Retirement',
            'early_retirement' => 'Early Retirement',
            'late_retirement' => 'Late Retirement',
            'retrenchment' => 'Retrenchment',
            'death' => 'Death Benefit',
            default => $this->claim_type,
        };
    }
}
