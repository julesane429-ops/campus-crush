<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Trace d'une action d'administration.
 *
 * Usage : `AdminLog::record('ban_user', 'user', $user->id, $reason)`.
 * L'appel ne doit JAMAIS faire échouer l'action métier qu'il journalise :
 * si l'écriture du journal casse, on log l'incident et on continue — bannir un
 * harceleur passe avant l'archivage de l'événement.
 */
class AdminLog extends Model
{
    protected $fillable = [
        'admin_id', 'admin_email', 'action',
        'target_type', 'target_id', 'reason', 'context',
        'ip', 'user_agent',
    ];

    protected function casts(): array
    {
        return ['context' => 'array'];
    }

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public static function record(
        string $action,
        ?string $targetType = null,
        ?int $targetId = null,
        ?string $reason = null,
        array $context = [],
    ): ?self {
        try {
            $admin   = Auth::user();
            $request = request();

            return static::create([
                'admin_id'    => $admin?->id,
                'admin_email' => $admin?->email,
                'action'      => $action,
                'target_type' => $targetType,
                'target_id'   => $targetId,
                'reason'      => $reason,
                'context'     => $context ?: null,
                'ip'          => $request?->ip(),
                'user_agent'  => substr((string) $request?->userAgent(), 0, 255),
            ]);
        } catch (\Throwable $e) {
            Log::warning('AdminLog::record a échoué', [
                'action'    => $action,
                'exception' => $e->getMessage(),
            ]);

            return null;
        }
    }
}
