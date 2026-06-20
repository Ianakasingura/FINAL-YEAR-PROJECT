<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KnownPerson extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'known_persons';

    // Status constants (keep for other parts of the system)
    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';
    public const STATUS_ARCHIVED = 'archived';

    // Risk level constants (keep for other parts)
    public const RISK_LOW = 'low';
    public const RISK_MEDIUM = 'medium';
    public const RISK_HIGH = 'high';
    public const RISK_CRITICAL = 'critical';

    protected $fillable = [
        'reference_number',
        'full_name',
        'date_of_birth',
        'sex',
        'nationality',
        'phone',
        'national_id',
        'passport_number',
        'aliases',
        'risk_level',
        'status',
        'consent_reference',
        'notes',
        'primary_image_path',
        'face_template',
        'created_by',
        'enrolled_at',
    ];

    protected function casts(): array
    {
        return [
            'enrolled_at' => 'datetime',
            'date_of_birth' => 'date',
            'deleted_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function faceImages(): HasMany
    {
        return $this->hasMany(PersonFaceImage::class);
    }

    public function detections(): HasMany
    {
        return $this->hasMany(RecognitionDetection::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(RecognitionAlert::class);
    }
}