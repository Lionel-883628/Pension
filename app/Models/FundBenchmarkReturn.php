<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FundBenchmarkReturn extends Model
{
    protected $fillable = [
        'fund_benchmark_id', 'period_month', 'period_year',
        'return_rate', 'source', 'notes',
    ];

    protected $casts = [
        'return_rate' => 'decimal:4',
    ];

    public function benchmark(): BelongsTo
    {
        return $this->belongsTo(FundBenchmark::class, 'fund_benchmark_id');
    }

    public function getPeriodLabelAttribute(): string
    {
        return date('M', mktime(0, 0, 0, $this->period_month, 1)) . ' ' . $this->period_year;
    }
}
