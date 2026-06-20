<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class RecognitionJob extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'job_number',
        'footage_source_id',
        'source_type',
        'status',
        'threshold',
        'frames_processed',
        'detections_count',
        'error_message',
        'created_by',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'threshold' => 'float',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function footageSource(): BelongsTo
    {
        return $this->belongsTo(FootageSource::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function detections(): HasMany
    {
        return $this->hasMany(RecognitionDetection::class);
    }

    public function alerts(): HasManyThrough
    {
        return $this->hasManyThrough(
            RecognitionAlert::class,
            RecognitionDetection::class,
            'recognition_job_id',
            'recognition_detection_id'
        );
    }
}
