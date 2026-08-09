<?php

namespace App\Http\Controllers;

use App\Models\AdminLog;
use App\Services\TotpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Activation et vérification de la double authentification (comptes admin).
 *
 * Déroulé volontaire en deux temps :
 *   1. `setup` génère un secret et l'enregistre SANS l'activer ;
 *   2. `confirm` n'active la 2FA qu'après un premier code valide.
 * Sans cette confirmation, un admin qui scanne mal le QR se retrouve verrouillé
 * hors de sa propre console.
 */
class TwoFactorController extends Controller
{
    /** Clé de session posée par le login quand un second facteur est attendu. */
    public const PENDING_SESSION_KEY = 'two_factor:pending_user_id';

    public function __construct(private readonly TotpService $totp) {}

    // ── Configuration (utilisateur déjà connecté) ─────────────────────────

    public function setup(Request $request)
    {
        $user = Auth::user();

        // Un secret déjà confirmé ne doit pas être régénéré par un simple
        // rechargement de page : cela invaliderait l'app d'authentification.
        if ($user->hasTwoFactorEnabled()) {
            return view('auth.two-factor-status', ['user' => $user]);
        }

        $secret = $user->two_factor_secret ?: $this->totp->generateSecret();
        $user->forceFill(['two_factor_secret' => $secret])->save();

        return view('auth.two-factor-setup', [
            'secret' => $secret,
            'uri'    => $this->totp->provisioningUri($secret, $user->email),
        ]);
    }

    public function confirm(Request $request)
    {
        $request->validate(['code' => ['required', 'string']]);

        $user = Auth::user();

        if (! $user->two_factor_secret || ! $this->totp->verify($user->two_factor_secret, $request->code)) {
            throw ValidationException::withMessages([
                'code' => 'Code invalide. Vérifie que l\'heure de ton téléphone est automatique.',
            ]);
        }

        $recoveryCodes = $this->generateRecoveryCodes();

        $user->forceFill([
            'two_factor_recovery_codes' => $recoveryCodes,
            'two_factor_confirmed_at'   => now(),
        ])->save();

        AdminLog::record('enable_2fa', 'user', $user->id);

        return view('auth.two-factor-recovery', ['codes' => $recoveryCodes]);
    }

    public function disable(Request $request)
    {
        $request->validate(['password' => ['required', 'current_password']]);

        $user = Auth::user();
        $user->forceFill([
            'two_factor_secret'         => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at'   => null,
        ])->save();

        AdminLog::record('disable_2fa', 'user', $user->id);

        return redirect()->route('settings')->with('success', 'Double authentification désactivée.');
    }

    // ── Challenge à la connexion ──────────────────────────────────────────

    public function challenge(Request $request)
    {
        if (! $request->session()->has(self::PENDING_SESSION_KEY)) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge');
    }

    public function verify(Request $request)
    {
        $request->validate(['code' => ['required', 'string']]);

        $userId = $request->session()->get(self::PENDING_SESSION_KEY);
        if (! $userId) {
            return redirect()->route('login');
        }

        $user = \App\Models\User::find($userId);
        if (! $user) {
            $request->session()->forget(self::PENDING_SESSION_KEY);

            return redirect()->route('login');
        }

        $code = trim($request->code);

        // Un code TOTP fait 6 chiffres ; tout le reste est tenté comme code de
        // secours (format XXXX-XXXX).
        $ok = strlen(preg_replace('/\D/', '', $code)) === 6
            ? $this->totp->verify($user->two_factor_secret, $code)
            : $user->consumeRecoveryCode($code);

        if (! $ok) {
            AdminLog::record('2fa_failed', 'user', $user->id);

            throw ValidationException::withMessages(['code' => 'Code invalide.']);
        }

        $request->session()->forget(self::PENDING_SESSION_KEY);
        Auth::login($user, (bool) $request->session()->pull('two_factor:remember', false));
        // Nouvel ID de session après élévation de privilège : bloque la fixation
        // de session (un ID connu avant l'authentification ne vaut plus rien).
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    /**
     * 8 codes de secours à usage unique, affichés une seule fois.
     * Format XXXX-XXXX : lisible à voix haute, recopiable sans ambiguïté.
     */
    private function generateRecoveryCodes(): array
    {
        return collect(range(1, 8))
            ->map(fn () => strtoupper(Str::random(4) . '-' . Str::random(4)))
            ->all();
    }
}
