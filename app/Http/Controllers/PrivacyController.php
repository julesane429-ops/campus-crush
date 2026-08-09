<?php

namespace App\Http\Controllers;

use App\Services\DataExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Droits RGPD exercés par l'utilisateur lui-même.
 *
 * La suppression de compte vit déjà dans ProfileController ; ici c'est le droit
 * d'accès et de portabilité (art. 15 & 20) : récupérer ses données en JSON.
 */
class PrivacyController extends Controller
{
    public function __construct(private readonly DataExportService $exporter) {}

    /**
     * Télécharge l'export du compte connecté.
     *
     * Réponse streamée : sur un compte très bavard, l'export peut faire
     * plusieurs Mo — inutile de le construire entièrement en mémoire avant de
     * l'envoyer, et le navigateur commence à télécharger immédiatement.
     */
    public function download(Request $request): StreamedResponse
    {
        $user = Auth::user();
        $data = $this->exporter->export($user);
        $name = $this->exporter->filename($user);

        return response()->streamDownload(function () use ($data) {
            echo json_encode(
                $data,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
        }, $name, [
            'Content-Type'  => 'application/json; charset=utf-8',
            // Un export de données personnelles n'a rien à faire dans un cache
            // partagé ni dans le service worker.
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
