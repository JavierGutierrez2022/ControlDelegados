<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Illuminate\Support\Facades\Storage;

class ElectoralRecord extends Model
{
    use HasFactory;
    use LogsActivity;
    protected $appends = ['image_url'];

    protected $fillable = [
        'table_id',
        'image',
        'code',
        'qualified_electors',
        'ballots_in_departmental_amphora',
        'departmental_unused_ballots',
        //candidatos 2da vuelta
        'candidate1_votes',
        'candidate2_votes',
        'valid_votes',
        'blank_votes',
        'null_votes',
        //fin candidatos 2da vuelta
        'valid_votes_women',
        'blank_votes_women',
        'null_votes_women',
        'valid_votes_men',
        'blank_votes_men',
        'null_votes_men',
        'observed',
        'fill',
        'verified',
        'state',
        'slug'
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['*'])
            ->useLogName('ElectoralRecord')
            ->logOnlyDirty();
    }

    public function table()
    {
        return $this->belongsTo(\App\Models\Table::class, 'table_id');
    }

    public function getImageUrlAttribute(): ?string
    {
        if (!$this->image) return null;
        return asset('storage/uploads/' . ltrim($this->image, '/'));
    }
    
}

