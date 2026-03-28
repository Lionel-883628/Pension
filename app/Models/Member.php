<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Member extends Model implements HasMedia
{
    use SoftDeletes, InteractsWithMedia, LogsActivity;

    protected $fillable = [
        'member_no', 'customer_id', 'pension_fund_id',
        'name', 'surname', 'dob', 'gender', 'id_number',
        'date_joined_company', 'date_joined_fund',
        'address', 'phone_number', 'salary', 'salary_usd', 'salary_zim',
        'status', 'approved_by', 'approved_at',
    ];

    protected $casts = [
        'dob' => 'date',
        'date_joined_company' => 'date',
        'date_joined_fund' => 'date',
        'salary' => 'decimal:2',
        'salary_usd' => 'decimal:2',
        'salary_zim' => 'decimal:2',
        'approved_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($member) {
            if ($member->dob) {
                $age = \Carbon\Carbon::parse($member->dob)->age;
                if ($age < 16 || $age > 60) {
                    throw new \Exception("Member must be between 16 and 60 years old to join the Fund.");
                }
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('documents');
        $this->addMediaCollection('photos')->singleFile();
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function pensionFund(): BelongsTo
    {
        return $this->belongsTo(PensionFund::class);
    }

    public function contributions(): HasMany
    {
        return $this->hasMany(Contribution::class);
    }

    public function balances(): HasMany
    {
        return $this->hasMany(MemberBalance::class);
    }

    public function latestBalance(): HasOne
    {
        return $this->hasOne(MemberBalance::class)->latestOfMany();
    }

    public function claims(): HasMany
    {
        return $this->hasMany(ProcessingClaim::class);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->name} {$this->surname}";
    }

    public function getAgeAttribute(): int
    {
        return $this->dob ? $this->dob->age : 0;
    }

    /**
     * Boot: auto-generate member number on creating.
     */
    protected static function booted(): void
    {
        static::creating(function (Member $member) {
            if (empty($member->member_no)) {
                $fund = PensionFund::find($member->pension_fund_id);
                if ($fund) {
                    $member->member_no = $fund->generateMemberNumber();
                }
            }
        });
    }
}
