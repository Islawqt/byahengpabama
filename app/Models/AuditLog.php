<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    public const KEEP_MONTHS = 12;

    protected $fillable = ['user_id', 'user_name', 'action', 'target', 'ip'];

    /** Write one line: who (the signed-in user, or a name for failed sign-ins), what, on what. */
    public static function record(string $action, ?string $target = null, ?User $user = null): void
    {
        $user ??= auth()->user();
        static::create([
            'user_id' => $user?->id,
            'user_name' => $user?->name,
            'action' => $action,
            'target' => $target ? mb_substr($target, 0, 160) : null,
            'ip' => request()?->ip(),
        ]);
        if (random_int(1, 50) === 1) {
            static::where('created_at', '<', now()->subMonths(self::KEEP_MONTHS))->delete();
        }
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
