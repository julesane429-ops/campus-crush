@props([
    // Choisit l'illustration. Un variant inconnu retombe sur 'default'.
    'variant' => 'default',
    'title'   => 'Rien par ici',
    'text'    => null,
    'ctaLabel'=> null,
    'ctaHref' => null,
])

{{--
    État vide unifié — 6 écrans partagent ce composant (matchs, likes, deck,
    notifications, crushs, recherche).

    Pourquoi une illustration SVG plutôt qu'un emoji : l'emoji change de dessin
    selon l'OS (et rend souvent en noir et blanc sur Android bas de gamme), donc
    l'écran le plus fréquemment vu par un nouvel utilisateur était aussi le moins
    maîtrisé visuellement. Ces SVG sont inline (pas de requête réseau), utilisent
    les tokens --cc-* (donc suivent le mode clair) et pèsent ~1 Ko chacun.

    Un état vide n'est pas une erreur : ton chaleureux + une action claire, jamais
    un cul-de-sac.
--}}

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center py-16 text-center']) }}>
    <div class="cc-empty-art mb-6" aria-hidden="true">
        @switch($variant)
            @case('no-matches')
                {{-- Deux cartes qui se rapprochent, un cœur pointillé au milieu --}}
                <svg viewBox="0 0 160 120" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <linearGradient id="es-a" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0%" stop-color="#ff5e6c" stop-opacity=".85"/>
                            <stop offset="100%" stop-color="#ff8a5c" stop-opacity=".45"/>
                        </linearGradient>
                        <linearGradient id="es-b" x1="1" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#a855f7" stop-opacity=".7"/>
                            <stop offset="100%" stop-color="#6366f1" stop-opacity=".35"/>
                        </linearGradient>
                    </defs>
                    <rect x="14" y="26" width="52" height="72" rx="12" fill="url(#es-a)" transform="rotate(-8 40 62)"/>
                    <rect x="94" y="26" width="52" height="72" rx="12" fill="url(#es-b)" transform="rotate(8 120 62)"/>
                    <path d="M80 74c-9-8-15-13-15-19a7 7 0 0 1 12-5 7 7 0 0 1 12 5c0 6-6 11-15 19z"
                          stroke="#ffc145" stroke-width="2.5" stroke-dasharray="4 4" fill="none" stroke-linejoin="round"/>
                    <circle cx="80" cy="30" r="2.5" fill="#ffc145" opacity=".8"/>
                    <circle cx="66" cy="18" r="1.8" fill="#ff5e6c" opacity=".6"/>
                    <circle cx="96" cy="20" r="1.8" fill="#a855f7" opacity=".6"/>
                </svg>
                @break

            @case('no-likes')
                {{-- Une enveloppe-cœur en attente + étincelles --}}
                <svg viewBox="0 0 160 120" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <linearGradient id="es-c" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0%" stop-color="#ff5e6c" stop-opacity=".8"/>
                            <stop offset="100%" stop-color="#ffc145" stop-opacity=".4"/>
                        </linearGradient>
                    </defs>
                    <rect x="36" y="38" width="88" height="60" rx="12" fill="url(#es-c)"/>
                    <path d="M36 50l44 28 44-28" stroke="#0f0d2e" stroke-opacity=".35" stroke-width="3" fill="none" stroke-linejoin="round"/>
                    <path d="M80 42c-7-6-12-10-12-15a5.5 5.5 0 0 1 9.5-4 5.5 5.5 0 0 1 9.5 4c0 5-5 9-12 15z" fill="#ff5e6c"/>
                    <circle cx="30" cy="30" r="2.5" fill="#ffc145" opacity=".7"/>
                    <circle cx="132" cy="34" r="2" fill="#a855f7" opacity=".7"/>
                    <circle cx="124" cy="102" r="2" fill="#ff5e6c" opacity=".5"/>
                </svg>
                @break

            @case('deck-empty')
                {{-- Pile de cartes terminée, croissant de lune : « reviens demain » --}}
                <svg viewBox="0 0 160 120" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <rect x="44" y="34" width="72" height="72" rx="14"
                          stroke="currentColor" stroke-opacity=".22" stroke-width="2" stroke-dasharray="6 6" fill="none"/>
                    <rect x="52" y="26" width="56" height="16" rx="8" fill="currentColor" fill-opacity=".08"/>
                    <path d="M104 22a13 13 0 1 0 12 12 10 10 0 0 1-12-12z" fill="#ffc145" fill-opacity=".85"/>
                    <circle cx="60" cy="70" r="2.5" fill="#ff5e6c" opacity=".55"/>
                    <circle cx="80" cy="82" r="2" fill="#a855f7" opacity=".5"/>
                    <circle cx="98" cy="66" r="2" fill="#ffc145" opacity=".5"/>
                </svg>
                @break

            @case('no-notifications')
                {{-- Cloche au repos --}}
                <svg viewBox="0 0 160 120" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M80 26a20 20 0 0 1 20 20v18l8 12H52l8-12V46a20 20 0 0 1 20-20z"
                          fill="currentColor" fill-opacity=".10" stroke="currentColor" stroke-opacity=".28" stroke-width="2.5" stroke-linejoin="round"/>
                    <path d="M72 84a8 8 0 0 0 16 0" stroke="currentColor" stroke-opacity=".28" stroke-width="2.5" stroke-linecap="round"/>
                    <path d="M108 34c3-4 5-8 5-12M118 44c4-2 7-5 9-9" stroke="#ffc145" stroke-opacity=".6" stroke-width="2.5" stroke-linecap="round"/>
                    <circle cx="80" cy="20" r="3.5" fill="#ff5e6c"/>
                </svg>
                @break

            @case('no-crush')
                {{-- Avion en papier et traînée de cœurs --}}
                <svg viewBox="0 0 160 120" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M132 24L94 96l-10-28-28-10 76-34z" fill="#ff5e6c" fill-opacity=".8"/>
                    <path d="M132 24L84 68l10 28 38-72z" fill="#ff8a5c" fill-opacity=".55"/>
                    <path d="M28 92c10-2 18-8 22-16" stroke="#ffc145" stroke-opacity=".55" stroke-width="2.5"
                          stroke-linecap="round" stroke-dasharray="5 6"/>
                    <path d="M34 74c-4-3-6-5-6-8a3 3 0 0 1 5.5-1.6A3 3 0 0 1 39 66c0 3-2 5-5 8z" fill="#ff5e6c" opacity=".7"/>
                </svg>
                @break

            @case('no-results')
                {{-- Loupe au-dessus d'une silhouette de campus --}}
                <svg viewBox="0 0 160 120" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M28 98h104M40 98V74h16v24M64 98V62h18v36M90 98V70h14v28M112 98V80h12v18"
                          stroke="currentColor" stroke-opacity=".22" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                    <circle cx="88" cy="46" r="22" stroke="#ff5e6c" stroke-opacity=".8" stroke-width="3" fill="none"/>
                    <path d="M104 62l14 14" stroke="#ff5e6c" stroke-opacity=".8" stroke-width="3" stroke-linecap="round"/>
                    <path d="M88 52c-5-4-8-7-8-11a4 4 0 0 1 7-2.8A4 4 0 0 1 96 41c0 4-3 7-8 11z" fill="#ffc145" opacity=".8"/>
                </svg>
                @break

            @default
                <svg viewBox="0 0 160 120" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="80" cy="60" r="34" fill="currentColor" fill-opacity=".07"
                            stroke="currentColor" stroke-opacity=".2" stroke-width="2" stroke-dasharray="6 6"/>
                    <path d="M80 74c-10-9-17-14-17-21a8 8 0 0 1 13.5-5.6A8 8 0 0 1 97 53c0 7-7 12-17 21z" fill="#ff5e6c" fill-opacity=".7"/>
                </svg>
        @endswitch
    </div>

    <h3 class="text-lg font-bold mb-2" style="color: var(--cc-text)">{{ $title }}</h3>

    @if($text)
        <p class="text-sm max-w-[270px] leading-relaxed mb-7" style="color: var(--cc-text-muted)">{!! $text !!}</p>
    @endif

    @if($ctaLabel && $ctaHref)
        <a href="{{ $ctaHref }}" class="cc-btn-primary inline-block text-sm no-underline">{{ $ctaLabel }}</a>
    @endif

    {{ $slot }}
</div>
