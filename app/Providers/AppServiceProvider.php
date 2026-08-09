<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Compatibilité MySQL anciennes versions
        Schema::defaultStringLength(191);

        // Forcer HTTPS en production
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        $this->registerRateLimiters();
        $this->shareAssetVersion();
    }

    /**
     * Empreinte du build front, partagée à toutes les vues sous `$ccAssetVersion`.
     *
     * Sert à enregistrer le service worker sous `/sw.js?v=<empreinte>` : à chaque
     * déploiement l'URL change, donc le navigateur réinstalle le worker au lieu
     * de garder l'ancien (et ses caches) pendant 24 h. Les noms de cache du SW
     * dérivent de ce même paramètre → purge automatique de l'UI précédente.
     */
    private function shareAssetVersion(): void
    {
        // Pas de cache applicatif ici : une entrée persistante (Redis/DB) survivrait
        // au déploiement et re-servirait l'ancienne empreinte, ce qui annulerait
        // tout le mécanisme. Un md5 sur un fichier de ~1 Ko, une fois par requête,
        // est négligeable devant ce risque.
        $manifest = public_path('build/manifest.json');

        view()->share(
            'ccAssetVersion',
            is_file($manifest) ? substr(md5_file($manifest), 0, 8) : 'dev'
        );
    }

    /**
     * Limiteurs nommés utilisés par les routes (`->middleware('throttle:auth')`).
     *
     * Le throttle par IP seul ne protège pas d'un credential stuffing distribué
     * (un attaquant fait tourner les IP). On combine donc deux compteurs :
     *  - par IP  : freine le bruteforce classique d'un seul poste ;
     *  - par email : freine la répartition sur des milliers d'IP contre UN compte.
     */
    private function registerRateLimiters(): void
    {
        RateLimiter::for('auth', fn (Request $request) => [
            Limit::perMinute(5)->by('ip:' . $request->ip()),
            Limit::perMinutes(15, 10)->by('email:' . mb_strtolower((string) $request->input('email'))),
        ]);

        // Réinitialisation de mot de passe : le coût réel est l'envoi d'email.
        RateLimiter::for('password-reset', fn (Request $request) => [
            Limit::perMinute(3)->by('ip:' . $request->ip()),
            Limit::perMinutes(60, 5)->by('email:' . mb_strtolower((string) $request->input('email'))),
        ]);

        // Webhook PayDunya : public par nature. Large pour ne jamais perdre une
        // IPN légitime, assez bas pour qu'un flood ne coûte pas des requêtes DB.
        RateLimiter::for('webhook', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));

        // Défaut API (routes authentifiées) : par token si connecté, sinon par IP.
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)
            ->by($request->user()?->id ?: $request->ip()));
    }
}
