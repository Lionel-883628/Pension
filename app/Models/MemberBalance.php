<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemberBalance extends Model
{
    protected $fillable = [
        'member_id',
        'opening_member_balance', 'opening_company_balance',
        'accumulated_ee_contributions', 'accumulated_er_contributions',
        'interest_ee', 'interest_er',
        'balance_date', 'period_year',
    ];

    protected $casts = [
        'opening_member_balance' => 'decimal:2',
        'opening_company_balance' => 'decimal:2',
        'accumulated_ee_contributions' => 'decimal:2',
        'accumulated_er_contributions' => 'decimal:2',
        'interest_ee' => 'decimal:2',
        'interest_er' => 'decimal:2',
        'balance_date' => 'date',
    ];

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function getTotalMemberAccumulationAttribute(): float
    {
        return $this->opening_member_balance + $this->accumulated_ee_contributions + $this->interest_ee;
    }

    public function getTotalCompanyAccumulationAttribute(): float
    {
        return $this->opening_company_balance + $this->accumulated_er_contributions + $this->interest_er;
    }

    public function getTotalAccumulationAttribute(): float
    {
        return $this->total_member_accumulation + $this->total_company_accumulation;
    }
}
