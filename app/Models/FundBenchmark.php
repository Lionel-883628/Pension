<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FundBenchmark extends Model
{
    protected $fillable = [
        'pension_fund_id', 'name', 'code', 'type',
        'description', 'is_primary', 'is_active',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'is_active'  => 'boolean',
    ];

    public function pensionFund(): BelongsTo
    {
        return $this->belongsTo(PensionFund::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(FundBenchmarkReturn::class);
    }

    public function getReturnForPeriod(int $month, int $year): ?float
    {
        $record = $this->returns()
            ->where('period_month', $month)
            ->where('period_year', $year)
            ->first();

        return $record ? (float) $record->return_rate : null;
    }

    public static function typeOptions(): array
    {
        return [
            'cpi'    => 'CPI (Inflation)',
            'index'  => 'Market Index',
            'tbill'  => 'Treasury Bill',
            'custom' => 'Custom / Blended',
        ];
    }
}
