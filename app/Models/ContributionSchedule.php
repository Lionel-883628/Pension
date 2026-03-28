<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class ContributionSchedule extends Model
{
    use LogsActivity;

    protected $fillable = [
        'customer_id', 'pension_fund_id', 'uploaded_by', 'upload_type',
        'period_month', 'period_year', 'file_path',
        'status', 'submitted_at', 'approved_by', 'approved_at', 'notes',
        'total_salary_usd', 'total_ee_usd', 'total_er_usd', 'total_special_fund_usd',
        'total_salary_zim', 'total_ee_zim', 'total_er_zim', 'total_special_fund_zim',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'approved_at' => 'datetime',
        'total_salary_usd' => 'decimal:2',
        'total_ee_usd' => 'decimal:2',
        'total_er_usd' => 'decimal:2',
        'total_special_fund_usd' => 'decimal:2',
        'total_salary_zim' => 'decimal:2',
        'total_ee_zim' => 'decimal:2',
        'total_er_zim' => 'decimal:2',
        'total_special_fund_zim' => 'decimal:2',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty();
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function pensionFund(): BelongsTo
    {
        return $this->belongsTo(PensionFund::class);
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function approvedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function contributions(): HasMany
    {
        return $this->hasMany(Contribution::class);
    }

    public function getPeriodLabelAttribute(): string
    {
        $months = ['', 'January', 'February', 'March', 'April', 'May', 'June',
            'July', 'August', 'September', 'October', 'November', 'December'];

        return ($months[$this->period_month] ?? '').' '.$this->period_year;
    }

    public function importContributions(): int
    {
        if (! $this->file_path) {
            return 0;
        }

        // Clean up any existing contributions for this schedule first if re-importing
        $this->contributions()->delete();

        try {
            $filePath = \Illuminate\Support\Facades\Storage::path($this->file_path);
            $import = new \App\Imports\ContributionsImport(
                $this->id,
                $this->pension_fund_id,
                $this->period_month,
                $this->period_year
            );

            \Maatwebsite\Excel\Facades\Excel::import($import, $filePath);

            // Update totals after import
            $this->update([
                'total_salary_usd' => $this->contributions()->sum('salary_usd'),
                'total_ee_usd' => $this->contributions()->sum('ee_contribution_usd'),
                'total_er_usd' => $this->contributions()->sum('er_contribution_usd'),
                'total_special_fund_usd' => $this->contributions()->sum('er_to_special_fund_usd'),
                'total_salary_zim' => $this->contributions()->sum('salary_zim'),
                'total_ee_zim' => $this->contributions()->sum('ee_contribution_zim'),
                'total_er_zim' => $this->contributions()->sum('er_contribution_zim'),
                'total_special_fund_zim' => $this->contributions()->sum('er_to_special_fund_zim'),
            ]);

            $invalidMembers = $import->getInvalidMembers();
            if (! empty($invalidMembers)) {
                $ids = implode(', ', $invalidMembers);
                throw new \RuntimeException("File contains invalid member IDs: {$ids}. Please remove or correct these IDs and reload.");
            }

            return $this->contributions()->count();
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Contribution Import failed for schedule '.$this->id.': '.$e->getMessage());
            throw $e;
        }
    }
}
