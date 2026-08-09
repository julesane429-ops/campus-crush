<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ajoute les en-têtes de sécurité HTTP sur les réponses.
 *
 * État de la CSP après la sortie des CDN (Lot 2) :
 *   · plus aucune origine tierce pour les scripts — Tailwind, GSAP, Echo,
 *     Pusher et Chart.js sont bundlés par Vite et servis depuis 'self' ;
 *   · 'unsafe-eval' retiré : c'était le Play CDN de Tailwind qui l'exigeait
 *     (il compile les classes à la volée). Plus de CDN, plus besoin ;
 *   · 'unsafe-inline' reste sur script-src, le temps que les gros écrans
 *     (swipe, chat, admin) sortent leur logique inline vers des modules.
 *     C'est la dernière marche avant une CSP stricte à nonce — chaque vue
 *     migrée rapproche du moment où on pourra le retirer.
 *
 * Les styles gardent 'unsafe-inline' : les vues utilisent massivement
 * `style="..."` (attributs inline), qu'un nonce ne couvre pas de toute façon.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Ne pas altérer les fichiers streamés (téléchargements, images).
        if ($response instanceof \Symfony\Component\HttpFoundation\BinaryFileResponse
            || $response instanceof \Symfony\Component\HttpFoundation\StreamedResponse) {
            return $response;
        }

        foreach ($this->headers($request) as $name => $value) {
            if ($value !== null && ! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }

    /**
     * @return array<string, string|null>
     */
    private function headers(Request $request): array
    {
        return [
            'Content-Security-Policy'   => $this->csp(),
            // Anti-clickjacking (frame-ancestors dans la CSP couvre les
            // navigateurs modernes ; X-Frame-Options couvre les anciens).
            'X-Frame-Options'           => 'SAMEORIGIN',
            'X-Content-Type-Options'    => 'nosniff',
            'Referrer-Policy'           => 'strict-origin-when-cross-origin',
            'X-XSS-Protection'          => '0', // désactivé volontairement (obsolète, faux positifs) — la CSP protège
            'Permissions-Policy'        => 'camera=(self), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()',
            'Cross-Origin-Opener-Policy'   => 'same-origin',
            'Cross-Origin-Resource-Policy' => 'same-site',
            // HSTS : honoré uniquement en HTTPS par les navigateurs (ignoré en local http).
            'Strict-Transport-Security' => $request->secure() ? 'max-age=31536000; includeSubDomains' : null,
        ];
    }

    private function csp(): string
    {
        return implode('; ', [
            "default-src 'self'",
            // Aucune origine tierce : tout le JS vient du build Vite.
            "script-src 'self' 'unsafe-inline'",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://fonts.bunny.net",
            "font-src 'self' data: https://fonts.gstatic.com https://fonts.bunny.net",
            "img-src 'self' data: blob: https:",
            // Pusher : WebSocket du chat temps réel. ui-avatars : avatars par défaut.
            "connect-src 'self' https://*.pusher.com wss://*.pusher.com https://ui-avatars.com",
            "media-src 'self' data:",
            "worker-src 'self' blob:",
            "manifest-src 'self'",
            "frame-ancestors 'self'",
            "form-action 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "upgrade-insecure-requests",
        ]);
    }
}
