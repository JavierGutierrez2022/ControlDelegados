<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class ElectoralPrecinctUser extends Model
{
    use LogsActivity;

    protected $casts = [
    'enabled'  => 'integer',
    'disabled' => 'integer',
    ];

    protected $fillable = [
        'electoral_precinct_id',
        'user_id',
        'state',
        'slug'
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['*'])
            ->useLogName('ElectoralPrecinctUser')
            ->logOnlyDirty();
    }
}
