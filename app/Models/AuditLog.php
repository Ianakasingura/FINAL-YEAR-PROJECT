<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Throwable;

class AuditLog extends Model
{
    protected $fillable = [
        'user_id',
        'action',
        'entity_type',
        'entity_id',
        'details',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'details' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param array<string,mixed> $details
     */
    public static function record(
        ?User $user,
        string $action,
        ?Model $entity = null,
        array $details = [],
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): void {
        try {
            static::create([
                'user_id' => $user?->id,
                'action' => $action,
                'entity_type' => $entity ? $entity::class : null,
                'entity_id' => $entity?->getKey(),
                'details' => $details === [] ? null : $details,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
            ]);
        } catch (Throwable) {
            // Audit should never block the operator workflow.
        }
    }
}
