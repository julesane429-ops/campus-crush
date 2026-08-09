@extends('layouts.app')

@section('title', 'Confidentialité')

@section('content')
<div class="cc-bg-main cc-bg-noise min-h-screen flex justify-center">
    <div class="relative z-10 w-full max-w-md flex flex-col text-white px-6 py-8">

        <div class="flex items-center gap-4 mb-8 cc-fade-up">
            <a href="{{ route('settings') }}" class="p-2 rounded-xl cc-surface hover:bg-white/10 transition">
                <svg class="w-5 h-5 text-white/40" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" d="M15 19l-7-7 7-7"/>
                </svg>
            </a>
            <h1 class="text-xl font-bold">Confidentialité</h1>
        </div>

        <div class="cc-surface rounded-2xl p-5 mb-4 cc-slide-in">
            <p class="text-sm leading-relaxed" style="color: var(--cc-text-light)">
                Campus Crush respecte ta vie privée. Tes données personnelles ne sont jamais partagées
                avec des tiers. Seuls les étudiants que tu as matchés peuvent voir ton profil complet
                et t'envoyer des messages.
            </p>
        </div>

        {{-- Métadonnées des photos --}}
        <div class="cc-surface rounded-2xl p-5 mb-4 cc-slide-in delay-1">
            <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0"
                     style="background: rgba(34,197,94,0.12)">
                    <svg class="w-4 h-4" fill="none" stroke="#22c55e" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div>
                    <h2 class="text-sm font-semibold mb-1">Tes photos sont nettoyées</h2>
                    <p class="text-[12px] leading-relaxed" style="color: var(--cc-text-muted)">
                        Chaque photo envoyée est ré-encodée sur nos serveurs. Cela supprime
                        toutes les métadonnées&nbsp;— <strong>y compris la position GPS</strong> que
                        ton téléphone enregistre dans les photos. Personne ne peut savoir où
                        elle a été prise.
                    </p>
                </div>
            </div>
        </div>

        {{-- Export RGPD --}}
        <div class="cc-surface rounded-2xl p-5 mb-4 cc-slide-in delay-2">
            <div class="flex items-start gap-3 mb-4">
                <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0"
                     style="background: rgba(255,193,69,0.12)">
                    <svg class="w-4 h-4" fill="none" stroke="#ffc145" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/>
                    </svg>
                </div>
                <div>
                    <h2 class="text-sm font-semibold mb-1">Télécharger mes données</h2>
                    <p class="text-[12px] leading-relaxed" style="color: var(--cc-text-muted)">
                        Récupère un fichier JSON avec ton compte, ton profil, ton activité,
                        tes messages envoyés, tes crushs et tes paiements.
                        Les messages et profils des autres étudiants ne sont pas inclus&nbsp;:
                        ce sont leurs données.
                    </p>
                </div>
            </div>
            <a href="{{ route('settings.data-export') }}" class="cc-btn-primary block text-center text-sm no-underline">
                Télécharger mes données
            </a>
        </div>

        {{-- Suppression --}}
        <div class="cc-surface rounded-2xl p-5 cc-slide-in delay-3">
            <h2 class="text-sm font-semibold mb-1">Supprimer mon compte</h2>
            <p class="text-[12px] leading-relaxed mb-4" style="color: var(--cc-text-muted)">
                La suppression est définitive&nbsp;: profil, photos, matchs et messages sont
                effacés. Pense à télécharger tes données avant.
            </p>
            <a href="{{ route('profile.edit') }}" class="cc-btn-ghost inline-block text-sm no-underline">
                Aller à la suppression
            </a>
        </div>

        <p class="text-[11px] text-center mt-6" style="color: var(--cc-text-muted)">
            <a href="{{ route('legal.privacy') }}" class="underline">Politique de confidentialité</a>
            ·
            <a href="{{ route('legal.terms') }}" class="underline">CGU</a>
        </p>
    </div>
</div>
@endsection
