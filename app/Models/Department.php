<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Traits\HasRoles;

class Department extends Model
{
    use LogsActivity;

    protected $fillable = [
        'name',
        'short_name',
        'state',
        'slug'
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['*'])
            ->useLogName('Department')
            ->logOnlyDirty();
    }

    public function provinces(): HasMany
    {
        return $this->hasMany(Province::class);
    }

    
}
