<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Vote extends Model
{
    use HasFactory;
    use LogsActivity;

    protected $fillable = [
        'candidate_id',
        'electoral_record_id',
        'quantity',
        'state',
        'slug'
    ];
    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['*'])
            ->useLogName('Vote')
            ->logOnlyDirty();
    }
}
