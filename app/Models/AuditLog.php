<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public const UPDATED_AT = null;
    protected $fillable = ['user_id', 'action', 'entity_type', 'entity_id', 'changes'];
    protected function casts(): array { return ['changes' => 'array']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public static function record(?User $actor, string $action, Model $entity, array $changes = []): self
    {
        return static::create([
            'user_id' => $actor?->id,
            'action' => $action,
            'entity_type' => class_basename($entity),
            'entity_id' => $entity->getKey(),
            'changes' => $changes ?: null,
        ]);
    }
}
