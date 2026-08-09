<?php

namespace App\Services;

use App\Models\AnonymousCrush;
use App\Models\Like;
use App\Models\Matche;
use App\Models\Message;
use App\Models\Pass;
use App\Models\Payment;
use App\Models\Report;
use App\Models\Review;
use App\Models\User;

/**
 * Export des données personnelles (RGPD art. 15 & 20 — droit d'accès et
 * portabilité).
 *
 * La suppression de compte existait déjà ; il manquait le pendant : pouvoir
 * repartir avec ses données. Le format est du JSON structuré — lisible par un
 * humain et réimportable par une machine, ce qu'exige la portabilité.
 *
 * ── Frontière assumée ──
 * On n'exporte QUE ce dont l'utilisateur est la source. Les messages reçus, les
 * profils des personnes qui l'ont liké, l'identité d'un expéditeur de crush non
 * révélé : ce sont les données d'autrui. Les inclure violerait leur vie privée
 * et transformerait l'export en outil d'extraction. Les conversations sont donc
 * exportées côté « mes messages », avec le prénom de l'interlocuteur seulement.
 */
class DataExportService
{
    public function export(User $user): array
    {
        return [
            'export' => [
                'genere_le'    => now()->toIso8601String(),
                'format'       => 'Campus Crush — export RGPD v1',
                'avertissement' => "Cet export ne contient que les données dont vous êtes la source. "
                    . "Les messages et profils d'autres utilisateurs ne sont pas inclus, "
                    . "car ce sont leurs données personnelles.",
            ],
            'compte'        => $this->account($user),
            'profil'        => $this->profile($user),
            'abonnement'    => $this->subscription($user),
            'paiements'     => $this->payments($user),
            'activite'      => $this->activity($user),
            'conversations' => $this->conversations($user),
            'crushs_envoyes'=> $this->sentCrushes($user),
            'avis'          => $this->review($user),
            'parrainage'    => $this->referrals($user),
            'signalements_emis' => $this->reports($user),
        ];
    }

    /** Nom de fichier daté, sans caractère problématique selon l'OS. */
    public function filename(User $user): string
    {
        return sprintf('campus-crush-donnees-%d-%s.json', $user->id, now()->format('Y-m-d'));
    }

    private function account(User $user): array
    {
        return [
            'id'                  => $user->id,
            'nom'                 => $user->name,
            'email'               => $user->email,
            'email_verifie_le'    => $user->email_verified_at?->toIso8601String(),
            'inscrit_le'          => $user->created_at?->toIso8601String(),
            'slug_public'         => $user->slug,
            'code_parrainage'     => $user->referral_code,
            'serie_jours'         => $user->streak_days,
            'derniere_connexion'  => $user->last_login_date?->toDateString(),
            'ia_debloquee'        => (bool) $user->ai_chat_unlocked,
        ];
    }

    private function profile(User $user): ?array
    {
        $p = $user->profile;
        if (! $p) return null;

        return [
            'age'          => $p->age,
            'genre'        => $p->gender,
            'ufr'          => $p->ufr,
            'promotion'    => $p->promotion,
            'niveau'       => $p->level,
            'bio'          => $p->bio,
            'centres_interet' => $p->interests_array,
            'universite'   => $p->university_name,
            'badge'        => $p->badge,
            'photo_url'    => $p->photo_url,
            'cree_le'      => $p->created_at?->toIso8601String(),
            'modifie_le'   => $p->updated_at?->toIso8601String(),
        ];
    }

    private function subscription(User $user): ?array
    {
        $s = $user->subscription;
        if (! $s) return null;

        return [
            'statut'        => $s->status,
            'montant'       => $s->amount,
            'debut'         => $s->starts_at?->toIso8601String(),
            'fin'           => $s->ends_at?->toIso8601String(),
            'fin_essai'     => $s->trial_ends_at?->toIso8601String(),
        ];
    }

    private function payments(User $user): array
    {
        return Payment::where('user_id', $user->id)
            ->orderBy('created_at')
            ->get()
            ->map(fn ($p) => [
                'date'    => $p->created_at?->toIso8601String(),
                'montant' => $p->amount,
                'statut'  => $p->status,
                'moyen'   => $p->payment_method,
                'note'    => $p->notes,
            ])->all();
    }

    private function activity(User $user): array
    {
        return [
            'profils_likes'   => Like::where('user_id', $user->id)->count(),
            'profils_passes'  => Pass::where('user_id', $user->id)->count(),
            'likes_recus'     => Like::where('liked_user_id', $user->id)->count(),
            'matchs'          => Matche::forUser($user->id)->count(),
            'messages_envoyes'=> Message::where('sender_id', $user->id)->count(),
        ];
    }

    /**
     * Uniquement les messages écrits PAR l'utilisateur. Le fil de son
     * interlocuteur appartient à ce dernier.
     */
    private function conversations(User $user): array
    {
        $matches = Matche::forUser($user->id)->with(['user1', 'user2'])->get();

        return $matches->map(function (Matche $m) use ($user) {
            $other = $m->getOtherUser($user->id);

            return [
                'match_id'       => $m->id,
                'avec'           => $other?->name,
                'match_le'       => $m->created_at?->toIso8601String(),
                'mes_messages'   => Message::where('match_id', $m->id)
                    ->where('sender_id', $user->id)
                    ->orderBy('created_at')
                    ->get()
                    ->map(fn ($msg) => [
                        'date'    => $msg->created_at?->toIso8601String(),
                        'contenu' => $msg->message,
                    ])->all(),
            ];
        })->all();
    }

    private function sentCrushes(User $user): array
    {
        return AnonymousCrush::where('sender_id', $user->id)
            ->orderBy('created_at')
            ->get()
            ->map(fn ($c) => [
                'date'        => $c->created_at?->toIso8601String(),
                'destinataire'=> $c->target_identifier,
                'message'     => $c->message,
                'revele'      => (bool) $c->is_revealed,
            ])->all();
    }

    private function review(User $user): ?array
    {
        $r = Review::where('user_id', $user->id)->first();
        if (! $r) return null;

        return [
            'note'       => $r->rating,
            'commentaire'=> $r->comment,
            'statut'     => $r->status,
            'date'       => $r->created_at?->toIso8601String(),
        ];
    }

    private function referrals(User $user): array
    {
        return [
            'parraine_par' => $user->referredBy?->name,
            'filleuls'     => $user->referrals()->with('referred')->get()
                ->map(fn ($r) => [
                    'prenom'    => $r->referred?->name,
                    'date'      => $r->created_at?->toIso8601String(),
                    'recompense'=> (bool) $r->rewarded,
                ])->all(),
        ];
    }

    /** Signalements émis — pas ceux reçus (ils appartiennent au signalant). */
    private function reports(User $user): array
    {
        return Report::where('reporter_id', $user->id)
            ->orderBy('created_at')
            ->get()
            ->map(fn ($r) => [
                'date'   => $r->created_at?->toIso8601String(),
                'motif'  => $r->reason,
                'statut' => $r->status,
            ])->all();
    }
}
