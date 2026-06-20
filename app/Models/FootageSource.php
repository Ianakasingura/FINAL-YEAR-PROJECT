<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FootageSource extends Model
{
    protected $fillable = [
        'title',
        'source_type',
        'source_path',
        'original_filename',
        'location',
        'recorded_at',
        'lighting_condition',
        'camera_distance',
        'status',
        'notes',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'recorded_at' => 'datetime',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function recognitionJobs(): HasMany
    {
        return $this->hasMany(RecognitionJob::class);
    }
}
