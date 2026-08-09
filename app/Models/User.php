<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Attributs assignables en masse.
     *
     * Volontairement absents (privilèges / état payant) : `is_admin`,
     * `is_banned`, `ban_reason`, `ai_chat_unlocked`, `ai_chat_unlocked_at`.
     * Ils ne s'écrivent que via les helpers dédiés plus bas (forceFill), pour
     * qu'aucun `update($request->all())` futur ne puisse les atteindre.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'referral_code',
        'referred_by',
        'streak_days',
        'last_login_date',
        'slug',
        'expo_push_token',
    ];
    protected $hidden = [
        'password',
        'remember_token',
        'is_admin',
        'expo_push_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'is_banned' => 'boolean',
            'streak_days'     => 'integer',
            'last_login_date' => 'date',
            'ai_chat_unlocked' => 'boolean',
            'ai_chat_unlocked_at' => 'datetime',
            // Chiffrés au repos : un dump de base ne suffit pas à générer les
            // codes TOTP ni à réutiliser les codes de secours.
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    // ── Relations ──

    public function profile()
    {
        return $this->hasOne(Profile::class);
    }

    public function likes()
    {
        return $this->hasMany(Like::class);
    }

    public function receivedLikes()
    {
        return $this->hasMany(Like::class, 'liked_user_id');
    }

    public function passes()
    {
        return $this->hasMany(Pass::class);
    }

    public function subscription()
    {
        return $this->hasOne(Subscription::class)->latest();
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function matchesAsUser1()
    {
        return $this->hasMany(\App\Models\Matche::class, 'user1_id');
    }

    public function matchesAsUser2()
    {
        return $this->hasMany(\App\Models\Matche::class, 'user2_id');
    }

    public function matches()
    {
        return \App\Models\Matche::where('user1_id', $this->id)
            ->orWhere('user2_id', $this->id);
    }


    // ── Helpers ──

    public function hasProfile(): bool
    {
        return $this->profile !== null;
    }

    public function isAdmin(): bool
    {
        return $this->is_admin === true;
    }

    public function isBanned(): bool
    {
        return $this->is_banned === true;
    }

    // ── Écritures privilégiées (hors $fillable) ──

    public function ban(?string $reason = null): bool
    {
        return $this->forceFill([
            'is_banned'  => true,
            'ban_reason' => $reason ?: 'Banni par l\'administrateur',
        ])->save();
    }

    public function unban(): bool
    {
        return $this->forceFill(['is_banned' => false, 'ban_reason' => null])->save();
    }

    public function unlockAiChat(): bool
    {
        return $this->forceFill([
            'ai_chat_unlocked'    => true,
            'ai_chat_unlocked_at' => now(),
        ])->save();
    }

    public function promoteToAdmin(): bool
    {
        return $this->forceFill(['is_admin' => true])->save();
    }

    // ── Double authentification (TOTP) ──

    /** Actif seulement une fois le premier code validé (évite de se verrouiller). */
    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    /** La 2FA n'est exigée que des admins : c'est là qu'est le risque. */
    public function requiresTwoFactor(): bool
    {
        return $this->isAdmin() && $this->hasTwoFactorEnabled();
    }

    /**
     * Consomme un code de secours. Chaque code ne sert qu'une fois : on le
     * retire de la liste dès qu'il est accepté.
     */
    public function consumeRecoveryCode(string $code): bool
    {
        $codes = $this->two_factor_recovery_codes ?? [];
        $code  = strtoupper(trim($code));

        foreach ($codes as $i => $stored) {
            if (hash_equals(strtoupper($stored), $code)) {
                unset($codes[$i]);
                $this->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

                return true;
            }
        }

        return false;
    }

    /**
     * Vérifie si l'utilisateur a un abonnement actif (essai ou payé).
     */
    public function hasActiveSubscription(): bool
    {
        $sub = $this->subscription;
        return $sub && $sub->isActive();
    }

    /**
     * Récupère ou crée l'abonnement d'essai.
     */
    public function getOrCreateSubscription(): Subscription
    {
        $sub = $this->subscription;

        if (!$sub) {
            $sub = Subscription::createTrial($this->id);
            $this->load('subscription');
        }

        return $sub;
    }

    public function referrals()
    {
        return $this->hasMany(\App\Models\Referral::class, 'referrer_id');
    }

    public function referredBy()
    {
        return $this->belongsTo(User::class, 'referred_by');
    }

    public function getStreakBadgeAttribute(): string
    {
        $streak = $this->streak_days ?? 0;
        if ($streak >= 100) return '🏆';
        if ($streak >= 30)  return '⚡';
        if ($streak >= 7)   return '🔥';
        if ($streak >= 3)   return '✨';
        return '';
    }
}
