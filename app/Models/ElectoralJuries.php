<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Traits\HasRoles;

class ElectoralJuries extends Model
{
    use LogsActivity;

    protected $fillable = [
        'type_id',
        'table_id',
        'names',
        'identity_document',
        'state',
        'slug'
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['*'])
            ->useLogName('ElectoralJuries')
            ->logOnlyDirty();
    }
}
