<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PersonFaceImage extends Model
{
    protected $fillable = [
        'known_person_id',
        'image_path',
        'capture_label',
        'quality_payload',
    ];

    protected function casts(): array
    {
        return [
            'quality_payload' => 'array',
        ];
    }

    public function knownPerson(): BelongsTo
    {
        return $this->belongsTo(KnownPerson::class);
    }
}
