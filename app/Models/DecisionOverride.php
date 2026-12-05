<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DecisionOverride extends Model
{
    protected $fillable = [
        'actor_id', 'actor_role', 'module', 'entity_type', 'entity_id',
        'warning_code', 'message', 'reason', 'context_json',
    ];

    protected $casts = ['context_json' => 'array'];

    public function actor() { return $this->belongsTo(User::class, 'actor_id'); }

    /** PR-05: catat setiap keputusan yang melewati peringatan. */
    public static function record(
        string $module, string $entityType, ?int $entityId,
        string $warningCode, string $message, string $reason, array $context = []
    ): self {
        return static::create([
            'actor_id'     => auth()->id(),
            'actor_role'   => auth()->user()?->role,
            'module'       => $module,
            'entity_type'  => $entityType,
            'entity_id'    => $entityId,
            'warning_code' => $warningCode,
            'message'      => $message,
            'reason'       => $reason,
            'context_json' => $context,
        ]);
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new \RuntimeException('Jejak keputusan bersifat append-only.'));
        static::deleting(fn () => throw new \RuntimeException('Jejak keputusan bersifat append-only.'));
    }
}