<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class AssetManager extends Model
{
    use LogsActivity;

    protected $fillable = [
        'name', 'code', 'contact_person', 'email', 'phone',
        'address', 'license_number', 'license_expiry', 'is_active', 'notes',
    ];

    protected $casts = [
        'is_active'       => 'boolean',
        'license_expiry'  => 'date',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty();
    }

    public function statements(): HasMany
    {
        return $this->hasMany(FundPortfolioStatement::class);
    }
}
