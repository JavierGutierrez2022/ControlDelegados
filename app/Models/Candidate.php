<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Traits\HasRoles;

class Candidate extends Model
{
    use LogsActivity;

    protected $fillable = [
        'position_id',
        'name',
        'gender',
        'photo',
        'state',
        'slug',
        'quantity',
        'percentage'
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['*'])
            ->useLogName('Candidate')
            ->logOnlyDirty();
    }
}
