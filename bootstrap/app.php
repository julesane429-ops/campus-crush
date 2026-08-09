<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withBroadcasting(
        __DIR__ . '/../routes/channels.php',
        ['middleware' => ['web', 'auth:sanctum']],
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'profile' => \App\Http\Middleware\EnsureProfileExists::class,
            'admin' => \App\Http\Middleware\IsAdmin::class,
            'subscription' => \App\Http\Middleware\CheckSubscription::class,
            'banned' => \App\Http\Middleware\CheckBanned::class,
        ]);

        // En-têtes de sécurité (CSP, HSTS, X-Frame, nosniff…) sur web + api
        $middleware->appendToGroup('web', [
            \App\Http\Middleware\SecurityHeaders::class,
        ]);
        $middleware->appendToGroup('api', [
            \App\Http\Middleware\SecurityHeaders::class,
        ]);

        // Vérifier le ban sur toutes les requêtes web
        $middleware->appendToGroup('web', [
            \App\Http\Middleware\CheckBanned::class,
            \App\Http\Middleware\UpdateLastSeen::class,
            \App\Http\Middleware\UpdateStreak::class,
        ]);

        // Exclure le webhook PayDunya de la vérification CSRF
        $middleware->validateCsrfTokens(except: [
            'webhook/paydunya',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Réponses d'erreur JSON pour l'API (et toute requête Accept: json).
        //
        // Sans ça, une exception non gérée sur /api/* renvoie la page d'erreur
        // Laravel — et si APP_DEBUG traîne à true en prod, la stack trace
        // complète (chemins serveur, requêtes SQL, variables d'env) part au
        // client mobile. Ici on ne laisse sortir un détail technique QUE si
        // APP_DEBUG est explicitement actif.
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null; // rendu HTML habituel pour le web
            }

            // Laravel gère déjà proprement ces cas (422 de validation, 401,
            // 403, 404, 429 avec Retry-After…) : on ne les intercepte pas.
            if ($e instanceof ValidationException || $e instanceof HttpExceptionInterface) {
                return null;
            }

            report($e);

            return response()->json([
                'message' => 'Une erreur est survenue. Réessaie dans un instant.',
                ...(config('app.debug') ? [
                    'exception' => $e::class,
                    'detail'    => $e->getMessage(),
                    'file'      => $e->getFile() . ':' . $e->getLine(),
                ] : []),
            ], 500);
        });
    })->create();
