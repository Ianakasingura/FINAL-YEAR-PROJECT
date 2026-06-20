<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecognitionEvent extends Model
{
    protected $fillable = [
        'event_type',
        'actor_id',
        'subject_type',
        'subject_id',
        'event_payload',
    ];

    protected function casts(): array
    {
        return [
            'event_payload' => 'array',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
