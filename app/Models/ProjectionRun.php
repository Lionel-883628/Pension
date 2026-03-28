<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ProjectionRun extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function results()
    {
        return $this->hasMany(ProjectionRunResult::class);
    }
}
