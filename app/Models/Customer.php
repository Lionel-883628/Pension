<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Customer extends Model
{
    use LogsActivity;

    protected $fillable = [
        'name', 'registration_number', 'address', 'phone', 'email',
        'contact_person', 'pension_fund_id', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty();
    }

    public function pensionFund(): BelongsTo
    {
        return $this->belongsTo(PensionFund::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(Member::class);
    }

    public function contributionSchedules(): HasMany
    {
        return $this->hasMany(ContributionSchedule::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
