<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecognitionAlert extends Model
{
    public const STATUS_NEW = 'new';
    public const STATUS_REVIEWING = 'reviewing';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_ARCHIVED = 'archived';

    protected $fillable = [
        'recognition_detection_id',
        'known_person_id',
        'status',
        'risk_level',
        'message',
        'reviewed_by',
        'reviewed_at',
        'incident_case_id',
        'review_notes',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function detection(): BelongsTo
    {
        return $this->belongsTo(RecognitionDetection::class, 'recognition_detection_id');
    }

    public function knownPerson(): BelongsTo
    {
        return $this->belongsTo(KnownPerson::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function incidentCase(): BelongsTo
    {
        return $this->belongsTo(IncidentCase::class);
    }
}
