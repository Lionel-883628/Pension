<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FundPerformanceRecord extends Model
{
    protected $fillable = [
        'pension_fund_id', 'fund_portfolio_statement_id', 'fund_benchmark_id',
        'period_month', 'period_year',
        'time_weighted_return', 'money_weighted_return',
        'gross_return', 'net_return', 'benchmark_return', 'alpha',
        'ytd_return', 'one_year_return', 'three_year_annualised', 'sharpe_ratio',
        'fund_value',
    ];

    protected $casts = [
        'time_weighted_return'    => 'decimal:6',
        'money_weighted_return'   => 'decimal:6',
        'gross_return'            => 'decimal:6',
        'net_return'              => 'decimal:6',
        'benchmark_return'        => 'decimal:6',
        'alpha'                   => 'decimal:6',
        'ytd_return'              => 'decimal:6',
        'one_year_return'         => 'decimal:6',
        'three_year_annualised'   => 'decimal:6',
        'sharpe_ratio'            => 'decimal:6',
        'fund_value'              => 'decimal:2',
    ];

    public function pensionFund(): BelongsTo
    {
        return $this->belongsTo(PensionFund::class);
    }

    public function statement(): BelongsTo
    {
        return $this->belongsTo(FundPortfolioStatement::class, 'fund_portfolio_statement_id');
    }

    public function benchmark(): BelongsTo
    {
        return $this->belongsTo(FundBenchmark::class, 'fund_benchmark_id');
    }

    public function getPeriodLabelAttribute(): string
    {
        return date('F', mktime(0, 0, 0, $this->period_month, 1)) . ' ' . $this->period_year;
    }

    /** Outperformed benchmark? */
    public function getOutperformedAttribute(): ?bool
    {
        if ($this->net_return === null || $this->benchmark_return === null) {
            return null;
        }

        return (float) $this->net_return >= (float) $this->benchmark_return;
    }
}
