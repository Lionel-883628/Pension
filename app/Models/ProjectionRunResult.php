<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectionRunResult extends Model
{
    protected $guarded = [];

    public function projectionRun()
    {
        return $this->belongsTo(ProjectionRun::class);
    }

    public function member()
    {
        return $this->belongsTo(Member::class);
    }
}
