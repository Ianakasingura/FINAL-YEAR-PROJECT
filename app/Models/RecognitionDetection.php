<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RecognitionDetection extends Model
{
    protected $fillable = [
        'recognition_job_id',
        'known_person_id',
        'probe_image_path',
        'frame_timestamp_ms',
        'bbox',
        'score',
        'threshold',
        'matched',
        'status',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'bbox' => 'array',
            'score' => 'float',
            'threshold' => 'float',
            'matched' => 'bool',
            'metadata' => 'array',
        ];
    }

    public function recognitionJob(): BelongsTo
    {
        return $this->belongsTo(RecognitionJob::class);
    }

    public function knownPerson(): BelongsTo
    {
        return $this->belongsTo(KnownPerson::class);
    }

    public function alert(): HasOne
    {
        return $this->hasOne(RecognitionAlert::class);
    }
}
