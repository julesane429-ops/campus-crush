<!doctype html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('components.pwa-meta')
    <title>Campus Crush</title>
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/match-scene.js'])
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * {
            font-family: 'Figtree', sans-serif;
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            -webkit-tap-highlight-color: transparent;
        }

        html,
        body {
            height: 100%;
            overflow: hidden;
            touch-action: pan-y;
        }

        body {
            background: radial-gradient(120% 80% at 50% -10%, #1a1145 0%, #0f0d2e 55%, #120f38 100%);
        }

        /* ═══ CARD STACK ═══ */
        .card-stack {
            position: relative;
            width: 100%;
            max-width: 340px;
            aspect-ratio: 3/4.2;
            margin: 0 auto;
            /* Sans perspective sur le parent, un rotateY n'est qu'un
               aplatissement : c'est elle qui rend l'inclinaison volumétrique. */
            perspective: 1100px;
        }

        /* Reflet spéculaire : une bande lumineuse qui balaie la carte selon
           l'angle du doigt. Le décalage est piloté en JS via --gloss (-1 → 1),
           ce qui donne l'impression d'une surface vitrée qui capte la lumière
           plutôt qu'une image plate qui bouge. */
        .swipe-card::after {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: inherit;
            pointer-events: none;
            opacity: var(--gloss-opacity, 0);
            background: linear-gradient(
                calc(105deg + var(--gloss, 0) * 25deg),
                transparent 35%,
                rgba(255, 255, 255, 0.16) calc(50% + var(--gloss, 0) * 26%),
                transparent 65%
            );
            transition: opacity 0.35s ease;
        }

        .swipe-card {
            position: absolute;
            inset: 0;
            border-radius: 24px;
            overflow: hidden;
            will-change: transform, opacity;
            touch-action: none;
            cursor: grab;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.4), 0 0 0 1px rgba(255, 255, 255, 0.05);
        }

        .swipe-card:active {
            cursor: grabbing;
        }

        .swipe-card.card-behind-1 {
            transform: scale(0.95) translateY(12px);
            opacity: 0.7;
            pointer-events: none;
            filter: brightness(0.7);
        }

        .swipe-card.card-behind-2 {
            transform: scale(0.90) translateY(24px);
            opacity: 0.4;
            pointer-events: none;
            filter: brightness(0.5);
        }

        .swipe-card.card-behind-1,
        .swipe-card.card-behind-2 {
            transition: transform 0.4s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.4s ease, filter 0.4s ease;
        }

        /* Card exit animations */
        .swipe-card.exit-left {
            transition: transform 0.45s cubic-bezier(0.2, 0.8, 0.2, 1), opacity 0.4s ease;
            transform: translateX(-140%) rotate(-18deg) !important;
            opacity: 0 !important;
        }

        .swipe-card.exit-right {
            transition: transform 0.45s cubic-bezier(0.2, 0.8, 0.2, 1), opacity 0.4s ease;
            transform: translateX(140%) rotate(18deg) !important;
            opacity: 0 !important;
        }

        /* Spring back */
        .swipe-card.spring-back {
            transition: transform 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        /* Skeleton shimmer */
        @keyframes shimmer {
            0% { background-position: -400px 0; }
            100% { background-position: 400px 0; }
        }
        .skeleton-card {
            position: absolute; inset: 0; border-radius: 24px; overflow: hidden;
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.05);
        }
        .skeleton-card.sk-behind { transform: scale(0.95) translateY(12px); opacity: 0.5; }
        .skeleton-shine {
            background: linear-gradient(90deg, rgba(255,255,255,0) 0%, rgba(255,255,255,0.04) 40%, rgba(255,255,255,0.08) 50%, rgba(255,255,255,0.04) 60%, rgba(255,255,255,0) 100%);
            background-size: 800px 100%;
            animation: shimmer 1.8s ease-in-out infinite;
            position: absolute; inset: 0;
        }
        .sk-bar {
            border-radius: 8px;
            background: rgba(255,255,255,0.06);
        }

        /* Card gradient overlay */
        .card-gradient {
            background: linear-gradient(0deg, rgba(0, 0, 0, 0.85) 0%, rgba(0, 0, 0, 0.4) 35%, rgba(0, 0, 0, 0.05) 60%, transparent 100%);
        }

        /* Swipe stamps */
        .stamp {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) scale(0.5);
            opacity: 0;
            transition: opacity 0.15s, transform 0.15s;
            pointer-events: none;
            z-index: 10;
        }

        .stamp-like {
            color: #22c55e;
            border: 4px solid #22c55e;
        }

        .stamp-nope {
            color: #ef4444;
            border: 4px solid #ef4444;
        }

        .stamp.visible {
            opacity: 1;
            transform: translate(-50%, -50%) scale(1);
        }

        /* ═══ SURFACES ═══ */
        .cc-surface {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.06);
            backdrop-filter: blur(24px);
        }

        .cc-gradient-text {
            background: linear-gradient(135deg, #ff5e6c, #ff8a5c, #ffc145);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* ═══ ACTION BUTTONS ═══ */
        .action-btn {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s cubic-bezier(0.22, 1, 0.36, 1);
            flex-shrink: 0;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        }

        .action-btn:active {
            transform: scale(0.88);
        }

        .action-btn-pass {
            background: rgba(239, 68, 68, 0.12);
            border: 2px solid rgba(239, 68, 68, 0.25);
        }

        .action-btn-pass:active {
            background: rgba(239, 68, 68, 0.25);
        }

        .action-btn-like {
            background: rgba(34, 197, 94, 0.12);
            border: 2px solid rgba(34, 197, 94, 0.25);
        }

        .action-btn-like:active {
            background: rgba(34, 197, 94, 0.25);
        }

        .action-btn-filter {
            background: rgba(255, 255, 255, 0.06);
            border: 2px solid rgba(255, 255, 255, 0.08);
            width: 44px;
            height: 44px;
        }

        /* ═══ ORBS ═══ */
        .orb {
            position: fixed;
            border-radius: 50%;
            filter: blur(80px);
            pointer-events: none;
            opacity: 0.1;
        }

        /* ═══ ANIMATIONS ═══ */
        @keyframes fadeUp {
            from {
                opacity: 0;
                transform: translateY(16px);
            }

            to {
                opacity: 1;
                transform: none;
            }
        }

        .fade-up {
            animation: fadeUp 0.5s ease both;
        }

        @keyframes matchPop {
            0% {
                transform: scale(0.3);
                opacity: 0;
            }

            50% {
                transform: scale(1.08);
            }

            100% {
                transform: scale(1);
                opacity: 1;
            }
        }

        .match-pop {
            animation: matchPop 0.5s cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        @keyframes confetti {
            0% {
                transform: translateY(0) rotate(0);
                opacity: 1;
            }

            100% {
                transform: translateY(-80px) rotate(360deg);
                opacity: 0;
            }
        }

        /* ═══ EMPTY STATE ═══ */
        .empty-float {
            animation: emptyFloat 4s ease-in-out infinite;
        }

        @keyframes emptyFloat {

            0%,
            100% {
                transform: translateY(0);
            }

            50% {
                transform: translateY(-12px);
            }
        }

        /* ═══ FILTER MODAL ═══ */
        .modal-overlay {
            transition: opacity 0.3s ease;
        }

        .modal-content {
            transition: transform 0.3s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.3s ease;
        }

        /* Safe area */
        .safe-bottom {
            padding-bottom: max(env(safe-area-inset-bottom, 0px), 8px);
        }

        @keyframes matchReveal {
            0% {
                opacity: 0;
            }

            100% {
                opacity: 1;
            }
        }

        @keyframes photoSlideLeft {
            0% {
                opacity: 0;
                transform: translateX(-40px) scale(0.85) rotate(-4deg);
            }

            100% {
                opacity: 1;
                transform: translateX(0) scale(1) rotate(-4deg);
            }
        }

        @keyframes photoSlideRight {
            0% {
                opacity: 0;
                transform: translateX(40px) scale(0.85) rotate(4deg);
            }

            100% {
                opacity: 1;
                transform: translateX(0) scale(1) rotate(4deg);
            }
        }

        @keyframes heartBounce {
            0% {
                opacity: 0;
                transform: translate(-50%, -50%) scale(0);
            }

            60% {
                transform: translate(-50%, -50%) scale(1.3);
            }

            80% {
                transform: translate(-50%, -50%) scale(0.9);
            }

            100% {
                opacity: 1;
                transform: translate(-50%, -50%) scale(1);
            }
        }

        @keyframes titleSlide {
            0% {
                opacity: 0;
                transform: translateY(20px);
            }

            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes confettiDrop {
            0% {
                transform: translateY(-20px) rotate(0deg);
                opacity: 1;
            }

            100% {
                transform: translateY(100vh) rotate(720deg);
                opacity: 0;
            }
        }

        /* Trajectoires en arc + battement : cf. app.css (ccMatchArc*, ccMatchHeartbeat) */
        .match-photo-left {
            animation: ccMatchArcLeft 0.62s cubic-bezier(0.22, 1, 0.36, 1) 0.15s both;
        }

        .match-photo-right {
            animation: ccMatchArcRight 0.62s cubic-bezier(0.22, 1, 0.36, 1) 0.15s both;
        }

        .match-heart {
            animation:
                heartBounce 0.6s cubic-bezier(0.22, 1, 0.36, 1) 0.5s both,
                ccMatchHeartbeat 2.6s ease-in-out 1.3s infinite;
        }

        .match-title {
            animation: titleSlide 0.5s cubic-bezier(0.22, 1, 0.36, 1) 0.65s both;
        }

        .match-btns {
            animation: titleSlide 0.5s cubic-bezier(0.22, 1, 0.36, 1) 0.8s both;
        }

        .confetti-piece {
            position: fixed;
            top: -10px;
            width: 8px;
            height: 8px;
            border-radius: 2px;
            pointer-events: none;
            z-index: 9999;
            animation: confettiDrop linear both;
        }
    </style>

</head>

<body class="h-full text-white overflow-hidden">

    <div class="orb" style="width:280px;height:280px;background:#ff5e6c;top:-80px;right:-80px;"></div>
    <div class="orb" style="width:220px;height:220px;background:#a855f7;bottom:-60px;left:-60px;"></div>

    <div class="h-full w-full flex flex-col max-w-md mx-auto relative">

        {{-- ═══════════════════════════════ --}}
        {{-- HEADER --}}
        {{-- ═══════════════════════════════ --}}
        <header class="flex items-center justify-between px-4 pt-3 pb-2 flex-shrink-0 fade-up" style="padding-top: max(env(safe-area-inset-top, 12px), 12px);">
            <a href="{{ route('profile.show') }}" class="relative w-9 h-9 rounded-full overflow-hidden border-2 border-white/10 flex-shrink-0">
                <img src="{{ $user->profile->photo_url }}" class="w-full h-full object-cover" alt="{{ e($user->name) }}" width="36" height="36" loading="eager" decoding="async">
                @if(($user->streak_days ?? 0) >= 3)
                <span class="absolute -bottom-0.5 -right-0.5 text-[10px] leading-none">{{ $user->streak_badge }}</span>
                @endif
            </a>

            <div class="flex items-center gap-1.5">
                <span class="text-lg">🔥</span>
                <h1 class="text-lg font-bold cc-gradient-text">Campus Crush</h1>
            </div>

            <div class="flex items-center gap-1">
                @include('components.notification-bell')
                <a href="{{ route('matches') }}" class="relative p-2 rounded-xl hover:bg-white/5 transition">
                    <svg class="w-5 h-5 text-white/50" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z" />
                    </svg>
                    <?php $unread = $messagesCount ?? 0; ?>
                    <?php if ($unread > 0): ?>
                        <span id="unread-badge" class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] bg-[#ff5e6c] text-[10px] font-bold rounded-full flex items-center justify-center px-1"><?php echo $unread; ?></span>
                    <?php endif; ?>
                </a>
            </div>
        </header>
        @include('components.daily-match')
        {{-- ═══════════════════════════════ --}}
        {{-- CARD AREA --}}
        {{-- ═══════════════════════════════ --}}
        <main class="flex-1 flex items-center justify-center px-4 overflow-hidden relative" id="card-area">

            {{-- ── EMPTY STATE ── --}}
            <div id="empty-state" class="hidden absolute inset-0 flex flex-col items-center justify-center text-center px-8">

                {{-- Illustration + accroche : composant partagé (6 écrans) --}}
                <div class="cc-empty-art mb-6" aria-hidden="true">
                    <svg viewBox="0 0 160 120" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect x="44" y="34" width="72" height="72" rx="14"
                              stroke="currentColor" stroke-opacity=".22" stroke-width="2" stroke-dasharray="6 6" fill="none"/>
                        <rect x="52" y="26" width="56" height="16" rx="8" fill="currentColor" fill-opacity=".08"/>
                        <path d="M104 22a13 13 0 1 0 12 12 10 10 0 0 1-12-12z" fill="#ffc145" fill-opacity=".85"/>
                        <circle cx="60" cy="70" r="2.5" fill="#ff5e6c" opacity=".55"/>
                        <circle cx="80" cy="82" r="2" fill="#a855f7" opacity=".5"/>
                        <circle cx="98" cy="66" r="2" fill="#ffc145" opacity=".5"/>
                    </svg>
                </div>

                <h3 class="text-2xl font-extrabold text-white/80 mb-2">Tu as tout swipé !</h3>
                <p class="text-white/30 text-sm leading-relaxed mb-8 max-w-[230px]">
                    De nouveaux étudiants rejoignent Campus Crush chaque jour.<br>Reviens ce soir.
                </p>

                {{-- Actions --}}
                <div class="flex flex-col gap-3 w-full max-w-[260px]">

                    {{-- Élargir les filtres --}}
                    <button onclick="document.getElementById('filter-modal').classList.remove('hidden')"
                        class="empty-action-btn flex items-center gap-3 px-5 py-3.5 rounded-2xl text-left transition-all duration-200 active:scale-95"
                        style="background: rgba(255,94,108,0.08); border: 1px solid rgba(255,94,108,0.15);">
                        <span class="text-xl">🎯</span>
                        <div>
                            <p class="text-sm font-semibold text-white/80">Élargis tes filtres</p>
                            <p class="text-[11px] text-white/30">Découvre plus de profils</p>
                        </div>
                    </button>

                    {{-- Inviter un ami --}}
                    <a href="{{ route('referral.index') }}"
                        class="empty-action-btn flex items-center gap-3 px-5 py-3.5 rounded-2xl text-left transition-all duration-200 active:scale-95"
                        style="background: rgba(168,85,247,0.08); border: 1px solid rgba(168,85,247,0.15);">
                        <span class="text-xl">👥</span>
                        <div>
                            <p class="text-sm font-semibold text-white/80">Invite tes amis</p>
                            <p class="text-[11px] text-white/30">+7 jours premium offerts</p>
                        </div>
                    </a>

                    {{-- Voir ses matchs --}}
                    <a href="{{ route('matches') }}"
                        class="empty-action-btn flex items-center gap-3 px-5 py-3.5 rounded-2xl text-left transition-all duration-200 active:scale-95"
                        style="background: rgba(255,193,69,0.08); border: 1px solid rgba(255,193,69,0.15);">
                        <span class="text-xl">💬</span>
                        <div>
                            <p class="text-sm font-semibold text-white/80">Tes matchs t'attendent</p>
                            <p class="text-[11px] text-white/30">Lance une conversation</p>
                        </div>
                    </a>
                </div>
            </div>

            <style>
                .empty-action-btn:hover {
                    filter: brightness(1.15);
                    transform: translateY(-1px);
                }
            </style>

            {{-- Card stack container --}}
            <div class="card-stack" id="card-stack">
                {{-- Skeleton loading --}}
                <div id="skeleton-loader">
                    <div class="skeleton-card sk-behind">
                        <div class="skeleton-shine"></div>
                    </div>
                    <div class="skeleton-card">
                        <div class="skeleton-shine"></div>
                        <div class="absolute bottom-0 left-0 right-0 p-5">
                            <div class="sk-bar" style="width:55%; height:22px; margin-bottom:10px;"></div>
                            <div class="sk-bar" style="width:35%; height:14px; margin-bottom:14px;"></div>
                            <div class="flex gap-2">
                                <div class="sk-bar" style="width:60px; height:26px; border-radius:999px;"></div>
                                <div class="sk-bar" style="width:50px; height:26px; border-radius:999px;"></div>
                                <div class="sk-bar" style="width:70px; height:26px; border-radius:999px;"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>

        {{-- ═══════════════════════════════ --}}
        {{-- ACTION BUTTONS --}}
        {{-- ═══════════════════════════════ --}}
        <div class="flex-shrink-0 px-6 pb-2 fade-up" style="animation-delay:0.15s">
            <div class="flex items-center justify-center gap-4">
                {{-- Pass --}}
                <button id="btn-pass" class="action-btn action-btn-pass">
                    <svg class="w-7 h-7 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>

                {{-- Undo --}}
                <button id="btn-undo" title="Annuler le dernier swipe"
                    class="action-btn action-btn-filter transition-all duration-200"
                    style="width:46px;height:46px;opacity:0.3;pointer-events:none;"
                    disabled>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5" style="color:#ffc145;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3" />
                    </svg>
                </button>

                {{-- Like --}}
                <button id="btn-like" class="action-btn action-btn-like" style="width:64px;height:64px;">
                    <svg class="w-8 h-8 text-green-400" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z" />
                    </svg>
                </button>

                {{-- Filter --}}
                <button id="open-filter" class="action-btn action-btn-filter">
                    <svg class="w-5 h-5 text-white/40" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" d="M3 4h18M6 12h12M10 20h4" />
                    </svg>
                </button>
            </div>
        </div>

        {{-- ═══════════════════════════════ --}}
        {{-- BOTTOM NAV --}}
        {{-- ═══════════════════════════════ --}}
        @include('components.bottom-nav')
    </div>

    {{-- ── MATCH POPUP IMMERSIF ── --}}
    <div id="match-popup" class="hidden fixed inset-0 z-50 flex flex-col items-center justify-center"
        style="background: rgba(10,8,22,0.96); backdrop-filter: blur(24px); animation: matchReveal 0.3s ease both;">

        {{-- Confettis container --}}
        <div id="confetti-container" class="fixed inset-0 pointer-events-none overflow-hidden z-[9998]"></div>

        {{-- Contenu --}}
        <div class="flex flex-col items-center px-8 w-full max-w-sm">

            {{-- Photos côte à côte --}}
            <div class="relative flex items-center justify-center mb-8" style="height: 160px; width: 100%;">
                {{-- Photo MOI --}}
                <div class="match-photo-left absolute w-28 h-28 rounded-3xl overflow-hidden"
                    style="left: 50%; margin-left: -90px; transform: rotate(-4deg);
                        box-shadow: -8px 8px 30px rgba(0,0,0,0.5), 0 0 0 3px rgba(255,94,108,0.4);">
                    <img src="{{ auth()->user()->profile->photo_url }}"
                        class="w-full h-full object-cover" alt="Moi" width="112" height="112" loading="eager" decoding="async">
                </div>

                {{-- Cœur central --}}
                <div class="match-heart absolute w-12 h-12 rounded-2xl flex items-center justify-center z-10"
                    style="left: 50%; top: 50%; transform: translate(-50%,-50%);
                        background: linear-gradient(135deg,#ff5e6c,#ff8a5c);
                        box-shadow: 0 4px 20px rgba(255,94,108,0.6);">
                    <svg class="w-6 h-6 text-white" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z" />
                    </svg>
                </div>

                {{-- Photo MATCH --}}
                <div class="match-photo-right absolute w-28 h-28 rounded-3xl overflow-hidden"
                    style="left: 50%; margin-left: 18px; transform: rotate(4deg);
                        box-shadow: 8px 8px 30px rgba(0,0,0,0.5), 0 0 0 3px rgba(255,193,69,0.4);">
                    <img id="match-photo" src="" class="w-full h-full object-cover" alt="Match" width="112" height="112" loading="eager" decoding="async">
                </div>
            </div>

            {{-- Texte --}}
            <div class="match-title text-center mb-8">
                <div class="text-xs font-semibold tracking-widest text-white/30 uppercase mb-2">Nouveau match 🎉</div>
                <h2 class="text-4xl font-extrabold mb-2"
                    style="background: linear-gradient(135deg,#ff5e6c,#ffc145); -webkit-background-clip:text; -webkit-text-fill-color:transparent;">
                    C'est un Match !
                </h2>
                <p class="text-white/40 text-sm">
                    Toi et <span id="match-name" class="text-white/80 font-semibold">...</span> vous êtes likés
                </p>
            </div>

            {{-- Boutons --}}
            <div class="match-btns flex flex-col gap-3 w-full">
                <button id="send-message"
                    class="w-full py-4 rounded-2xl font-semibold text-white text-[15px] transition active:scale-95"
                    style="background: linear-gradient(135deg,#ff5e6c,#ff8a5c); box-shadow: 0 8px 30px rgba(255,94,108,0.35);">
                    Envoyer un message 💬
                </button>
                <button id="keep-swiping"
                    class="w-full py-3.5 rounded-2xl font-medium text-white/35 text-sm border transition active:scale-95 hover:bg-white/5"
                    style="border-color: rgba(255,255,255,0.08);">
                    Continuer à swiper
                </button>
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════ --}}
    {{-- FILTER MODAL --}}
    {{-- ═══════════════════════════════ --}}
    <div id="filter-modal" class="hidden fixed inset-0 z-50 flex items-end sm:items-center justify-center">
        <div class="modal-overlay absolute inset-0" style="background:rgba(15,13,46,0.8); backdrop-filter:blur(10px);" onclick="closeFilter()"></div>
        <div class="modal-content relative w-full max-w-md mx-4 mb-4 sm:mb-0 rounded-3xl p-6" style="background: linear-gradient(135deg, rgba(26,17,69,0.98), rgba(15,26,58,0.98)); border: 1px solid rgba(255,255,255,0.08);">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-lg font-bold">Filtres</h2>
                <button onclick="closeFilter()" class="p-2 rounded-xl hover:bg-white/5 transition">
                    <svg class="w-5 h-5 text-white/30" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div class="space-y-4">
                <div>
                    <label class="text-xs text-white/40 font-medium mb-2 block">Université</label>
                    <select id="filter-university" class="w-full px-4 py-3 rounded-xl text-sm text-white outline-none" style="background:rgba(255,255,255,0.06); border:1px solid rgba(255,255,255,0.08);">
                        <option value="" style="color:#000">Toutes</option>
                        @foreach($universities as $uni)
                        <option value="{{ $uni->id }}" style="color:#000">{{ $uni->short_name }} - {{ $uni->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-xs text-white/40 font-medium mb-2 block">UFR</label>
                    <select id="filter-ufr" class="w-full px-4 py-3 rounded-xl text-sm text-white outline-none" style="background:rgba(255,255,255,0.06); border:1px solid rgba(255,255,255,0.08);">
                        <option value="" style="color:#000">Toutes</option>
                        <option value="SAT" style="color:#000">SAT</option>
                        <option value="SJP" style="color:#000">SJP</option>
                        <option value="S2ATA" style="color:#000">S2ATA</option>
                        <option value="LSH" style="color:#000">LSH</option>
                        <option value="SEFS" style="color:#000">SEFS</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-xs text-white/40 font-medium mb-2 block">Âge min</label>
                        <input id="filter-age-min" type="number" placeholder="18" class="w-full px-4 py-3 rounded-xl text-sm text-white placeholder-white/20 outline-none" style="background:rgba(255,255,255,0.06); border:1px solid rgba(255,255,255,0.08);">
                    </div>
                    <div>
                        <label class="text-xs text-white/40 font-medium mb-2 block">Âge max</label>
                        <input id="filter-age-max" type="number" placeholder="30" class="w-full px-4 py-3 rounded-xl text-sm text-white placeholder-white/20 outline-none" style="background:rgba(255,255,255,0.06); border:1px solid rgba(255,255,255,0.08);">
                    </div>
                </div>
            </div>
            <div class="flex gap-3 mt-6">
                <button onclick="resetFilters()" class="flex-1 py-3 rounded-xl text-sm font-medium text-white/40 border border-white/10 hover:bg-white/5 transition">Réinitialiser</button>
                <button onclick="applyFilters()" class="flex-1 py-3 rounded-xl text-sm font-semibold text-white transition" style="background: linear-gradient(135deg, #ff5e6c, #ff8a5c);">Appliquer</button>
            </div>
        </div>
    </div>

    {{-- ── TUTORIAL OVERLAY ── --}}
    <div id="swipe-tutorial"
        class="hidden fixed inset-0 z-[60] flex flex-col items-center justify-center px-4"
        style="background: rgba(10,8,22,0.88); backdrop-filter: blur(8px);"
        onclick="dismissTutorial()">

        {{-- Rangée : [PASSE] [carte] [LIKE] en flex siblings --}}
        <div class="flex items-center justify-center gap-0 mb-10 w-full max-w-sm">

            {{-- Flèche gauche — PASSE --}}
            <div class="flex flex-col items-center gap-2 flex-shrink-0 z-10"
                style="animation: tutArrowLeft 1.4s ease-in-out infinite; min-width: 80px;">
                <div class="flex items-center gap-1.5">
                    <svg class="w-7 h-7 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    <span class="text-sm font-bold text-red-400/80 tracking-wider uppercase">Passe</span>
                </div>
                <span class="text-[10px] text-white/25 font-medium text-center">Swipe<br>à gauche</span>
            </div>

            {{-- Carte fantôme --}}
            <div class="w-44 h-64 rounded-3xl overflow-hidden relative flex-shrink-0 z-0 mx-4"
                style="background: linear-gradient(160deg, #2d1b69, #1a0e4a, #3b1a3a);
                    border: 1px solid rgba(255,255,255,0.08);
                    box-shadow: 0 30px 80px rgba(0,0,0,0.6);
                    pointer-events: none;">
                <div class="absolute inset-0 flex items-center justify-center">
                    <span class="text-5xl opacity-20">👤</span>
                </div>
                <div class="absolute bottom-0 left-0 right-0 h-24"
                    style="background: linear-gradient(to top, rgba(10,8,22,0.95), transparent);">
                </div>
                <div class="absolute bottom-4 left-4 right-4">
                    <p class="text-sm font-bold text-white leading-tight">Aïssatou, 21</p>
                    <p class="text-[10px] text-white/40 mt-0.5">📍 UCAD · Lettres</p>
                </div>
            </div>

            {{-- Flèche droite — LIKE --}}
            <div class="flex flex-col items-center gap-2 flex-shrink-0 z-10"
                style="animation: tutArrowRight 1.4s ease-in-out infinite; min-width: 80px;">
                <div class="flex items-center gap-1.5">
                    <span class="text-sm font-bold text-green-400/80 tracking-wider uppercase">Like</span>
                    <svg class="w-7 h-7 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                </div>
                <span class="text-[10px] text-white/25 font-medium text-center">Swipe<br>à droite</span>
            </div>
        </div>

        {{-- Double-tap hint --}}
        <div class="flex items-center gap-2 mb-6 px-5 py-2.5 rounded-2xl"
            style="background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08);">
            <span class="text-base">👆</span>
            <span class="text-xs text-white/40 font-medium">Double-tap sur la photo pour liker</span>
        </div>

        {{-- CTA dismiss --}}
        <button onclick="event.stopPropagation(); dismissTutorial()"
            class="px-8 py-3.5 rounded-2xl font-semibold text-white text-sm active:scale-95 transition"
            style="background: linear-gradient(135deg, #ff5e6c, #ff8a5c); box-shadow: 0 8px 30px rgba(255,94,108,0.35);">
            C'est parti ! 🔥
        </button>

        <p class="text-[11px] text-white/15 mt-4">Appuie n'importe où pour fermer</p>
    </div>

    <style>
        @keyframes tutArrowLeft {

            0%,
            100% {
                transform: translateX(0);
                opacity: 0.6;
            }

            50% {
                transform: translateX(-8px);
                opacity: 1;
            }
        }

        @keyframes tutArrowRight {

            0%,
            100% {
                transform: translateX(0);
                opacity: 0.6;
            }

            50% {
                transform: translateX(8px);
                opacity: 1;
            }
        }
    </style>

    <script>
        // ═══════════════════════════════════════════
        // DATA
        // ═══════════════════════════════════════════
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        let profiles = @json($profilesForJs ?? []);
        let currentIndex = 0;
        let filters = {};
        let currentMatchId = null;
        let isDragging = false;
        let startX = 0,
            startY = 0,
            currentDragX = 0;
        let activeCard = null;
        let tapStartTime = 0; // double-tap
        let lastTapTime = 0; // double-tap
        let lastSwipedProfile = null; // undo support
        let isLoadingProfiles = false;
        const prefetchedPhotos = new Set();

        const cardStack = document.getElementById('card-stack');
        const emptyState = document.getElementById('empty-state');
        const matchPopup = document.getElementById('match-popup');
        const btnLike = document.getElementById('btn-like');
        const btnPass = document.getElementById('btn-pass');

        // ═══════════════════════════════════════════
        // RENDER CARDS (show up to 3 stacked)
        // ═══════════════════════════════════════════
        function renderCards() {
            // Remove skeleton loader
            const skeleton = document.getElementById('skeleton-loader');
            if (skeleton) skeleton.remove();

            cardStack.innerHTML = '';

            if (currentIndex >= profiles.length) {
                emptyState.classList.remove('hidden');
                maybeLoadAhead();
                return;
            }
            emptyState.classList.add('hidden');

            // Render up to 3 cards (back to front)
            const cardsToShow = Math.min(3, profiles.length - currentIndex);

            for (let i = cardsToShow - 1; i >= 0; i--) {
                const idx = currentIndex + i;
                const p = profiles[idx];
                const card = createCardElement(p, i);
                cardStack.appendChild(card);
            }

            // Attach drag to top card
            activeCard = cardStack.lastElementChild;
            if (activeCard) attachDrag(activeCard);
            prefetchUpcomingPhotos(currentIndex);
            maybeLoadAhead();
        }

        function createCardElement(profile, stackPos) {
            const card = document.createElement('div');
            card.className = 'swipe-card' + (stackPos === 1 ? ' card-behind-1' : stackPos === 2 ? ' card-behind-2' : '');
            card.dataset.userId = profile.id;

            const tags = (profile.tags || []).slice(0, 4).map(t =>
                '<span style="background:rgba(255,255,255,0.12); backdrop-filter:blur(8px); border:1px solid rgba(255,255,255,0.08);" class="px-2.5 py-1 rounded-full text-[10px] text-white/80 font-medium">' + escapeHtml(t) + '</span>'
            ).join('');

            card.innerHTML = `
            <img src="${profile.photo}" alt="" class="absolute inset-0 w-full h-full object-cover" loading="${stackPos === 0 ? 'eager' : 'lazy'}" decoding="async" fetchpriority="${stackPos === 0 ? 'high' : 'low'}" onerror="this.src='https://ui-avatars.com/api/?background=1a1145&color=ff5e6c&bold=true&name=${encodeURIComponent(profile.name)}'">
            <div class="card-gradient absolute inset-0"></div>

            <div class="stamp stamp-like rounded-xl px-5 py-2 font-extrabold text-2xl tracking-widest" style="transform-origin:center; left:30%; top:40%;">LIKE</div>
            <div class="stamp stamp-nope rounded-xl px-5 py-2 font-extrabold text-2xl tracking-widest" style="transform-origin:center; left:55%; top:40%;">NOPE</div>

            <div class="absolute bottom-0 left-0 right-0 p-5">
                <div class="flex items-end justify-between mb-2">
                    <div>
                        <div class="flex items-baseline gap-2">
    <h2 class="text-2xl font-bold text-white leading-none">${escapeHtml(profile.name)}</h2>
    <span class="text-lg text-white/60 font-light">${profile.age}</span>
</div>
${profile.badge === 'queen'
    ? `<span style="display:inline-flex;align-items:center;gap:3px;font-size:10px;font-weight:700;padding:2px 8px;border-radius:20px;background:rgba(255,193,69,0.15);border:1px solid rgba(255,193,69,0.35);color:#ffc145;margin-top:4px;">👑 Campus Queen</span>`
    : profile.badge === 'king'
    ? `<span style="display:inline-flex;align-items:center;gap:3px;font-size:10px;font-weight:700;padding:2px 8px;border-radius:20px;background:rgba(143,199,64,0.15);border:1px solid rgba(143,199,64,0.35);color:#8fc740;margin-top:4px;">🏆 Campus King</span>`
    : ''}
    ${profile.boosted
    ? `<span style="display:inline-flex;align-items:center;gap:3px;font-size:10px;font-weight:700;padding:2px 8px;border-radius:20px;background:rgba(255,193,69,0.15);border:1px solid rgba(255,193,69,0.35);color:#ffc145;margin-top:4px;">🚀 Boosté</span>`
    : ''}
                        <div class="flex items-center gap-1.5 mt-1.5">
                            <svg class="w-3.5 h-3.5 text-white/40" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                            <span class="text-xs text-white/50">${escapeHtml(profile.major || '')} ${profile.year ? '• ' + profile.year : ''}</span>
                        </div>
                        ${profile.university ? '<p class="text-[10px] text-white/30 mt-0.5">🎓 ' + escapeHtml(profile.university) + '</p>' : ''}
                    </div>
                    ${profile.compatibility ? '<div class="flex-shrink-0 px-2.5 py-1 rounded-xl text-[11px] font-semibold" style="background:rgba(255,94,108,0.2); border:1px solid rgba(255,94,108,0.15); color:#ff8a5c;">💜 ' + profile.compatibility + '%</div>' : ''}
                </div>

                ${profile.bio ? '<p class="text-xs text-white/50 leading-relaxed line-clamp-2 mb-2.5">' + escapeHtml(profile.bio) + '</p>' : ''}

                ${tags ? '<div class="flex flex-wrap gap-1.5">' + tags + '</div>' : ''}
            </div>
        `;

            return card;
        }

        // ═══════════════════════════════════════════
        // DRAG / TOUCH HANDLING
        // ═══════════════════════════════════════════
        // Borne une valeur — utilisé pour plafonner l'inclinaison 3D des cartes.
        const clamp = (v, min, max) => Math.min(Math.max(v, min), max);

        function attachDrag(card) {
            card.addEventListener('touchstart', onDragStart, {
                passive: true
            });
            card.addEventListener('mousedown', onDragStart);
        }

        function onDragStart(e) {
            if (!activeCard) return;
            isDragging = true;
            startX = e.type === 'touchstart' ? e.touches[0].clientX : e.clientX;
            startY = e.type === 'touchstart' ? e.touches[0].clientY : e.clientY;
            currentDragX = 0;
            tapStartTime = Date.now();
            activeCard.classList.remove('spring-back');
        }

        function onDragMove(e) {
            if (!isDragging || !activeCard) return;
            const clientX = e.type === 'touchmove' ? e.touches[0].clientX : e.clientX;
            const clientY = e.type === 'touchmove' ? e.touches[0].clientY : e.clientY;
            currentDragX = clientX - startX;
            const dragY = clientY - startY;
            const rotation = currentDragX * 0.08;
            const absX = Math.abs(currentDragX);

            // ── Inclinaison 3D réelle ──
            // rotateY suit l'horizontale (la carte « se tourne » vers la
            // direction du geste), rotateX suit la verticale (elle bascule vers
            // l'avant ou l'arrière). Les angles sont bornés : au-delà d'une
            // dizaine de degrés la photo se déforme et l'effet vire au gadget.
            const tiltY = clamp(currentDragX * 0.05, -12, 12);
            const tiltX = clamp(-dragY * 0.04, -8, 8);

            activeCard.style.transform =
                'translateX(' + currentDragX + 'px) rotate(' + rotation + 'deg)' +
                ' rotateY(' + tiltY + 'deg) rotateX(' + tiltX + 'deg)';

            // Le reflet suit l'angle et n'apparaît qu'une fois la carte engagée.
            activeCard.style.setProperty('--gloss', (tiltY / 12).toFixed(3));
            activeCard.style.setProperty('--gloss-opacity', Math.min(absX / 90, 1).toFixed(3));

            // Show stamps
            const likeStamp = activeCard.querySelector('.stamp-like');
            const nopeStamp = activeCard.querySelector('.stamp-nope');

            if (currentDragX > 40) {
                likeStamp.classList.add('visible');
                nopeStamp.classList.remove('visible');
            } else if (currentDragX < -40) {
                nopeStamp.classList.add('visible');
                likeStamp.classList.remove('visible');
            } else {
                likeStamp.classList.remove('visible');
                nopeStamp.classList.remove('visible');
            }

            // Promote cards behind
            const cards = cardStack.querySelectorAll('.swipe-card');
            const progress = Math.min(absX / 150, 1);
            cards.forEach((c, i) => {
                if (c === activeCard) return;
                if (c.classList.contains('card-behind-1')) {
                    c.style.transform = 'scale(' + (0.95 + 0.05 * progress) + ') translateY(' + (12 - 12 * progress) + 'px)';
                    c.style.opacity = 0.7 + 0.3 * progress;
                    c.style.filter = 'brightness(' + (0.7 + 0.3 * progress) + ')';
                } else if (c.classList.contains('card-behind-2')) {
                    c.style.transform = 'scale(' + (0.90 + 0.05 * progress) + ') translateY(' + (24 - 12 * progress) + 'px)';
                    c.style.opacity = 0.4 + 0.3 * progress;
                    c.style.filter = 'brightness(' + (0.5 + 0.2 * progress) + ')';
                }
            });
        }

        function onDragEnd(fromTouch) {
            if (!isDragging || !activeCard) return;
            isDragging = false;

            if (currentDragX > 100) {
                swipe('right');
            } else if (currentDragX < -100) {
                swipe('left');
            } else {
                // Spring back
                activeCard.classList.add('spring-back');
                activeCard.style.transform = '';
                activeCard.style.setProperty('--gloss', '0');
                activeCard.style.setProperty('--gloss-opacity', '0');
                const likeStamp = activeCard.querySelector('.stamp-like');
                const nopeStamp = activeCard.querySelector('.stamp-nope');
                if (likeStamp) likeStamp.classList.remove('visible');
                if (nopeStamp) nopeStamp.classList.remove('visible');

                // Reset behind cards
                cardStack.querySelectorAll('.card-behind-1').forEach(c => {
                    c.style.transform = '';
                    c.style.opacity = '';
                    c.style.filter = '';
                });
                cardStack.querySelectorAll('.card-behind-2').forEach(c => {
                    c.style.transform = '';
                    c.style.opacity = '';
                    c.style.filter = '';
                });

                // ── Double-tap to like (touch uniquement, évite le double-fire mouseup) ──
                if (fromTouch) {
                    const tapElapsed = Date.now() - tapStartTime;
                    if (Math.abs(currentDragX) < 15 && tapElapsed < 250) {
                        const now = Date.now();
                        if (now - lastTapTime < 350) {
                            // C'est un double-tap → Like !
                            lastTapTime = 0;
                            showDoubleTapHeart(activeCard);
                            const ls = activeCard.querySelector('.stamp-like');
                            if (ls) ls.classList.add('visible');
                            swipe('right');
                            return;
                        }
                        lastTapTime = now;
                    }
                }
            }
        }

        document.addEventListener('mousemove', onDragMove);
        document.addEventListener('touchmove', onDragMove, {
            passive: true
        });
        // On sépare mouseup et touchend pour éviter le double-fire mobile
        // (un tap touch déclenche touchend puis mouseup → onDragEnd appelé 2x en 0ms)
        document.addEventListener('mouseup', () => onDragEnd(false));
        document.addEventListener('touchend', () => onDragEnd(true));

        // ═══════════════════════════════════════════
        // SWIPE ACTION
        // ═══════════════════════════════════════════
        async function swipe(direction) {
            if (!activeCard || currentIndex >= profiles.length) return;
            const profile = profiles[currentIndex];
            const card = activeCard;
            activeCard = null; // prevent double swipe

            // ── Haptique ──────────────────────────────────
            if (navigator.vibrate) {
                if (direction === 'right') navigator.vibrate(12); // like  — pulse court
                else navigator.vibrate(6); // pass  — quasi imperceptible
            }

            // Animate exit
            card.classList.add(direction === 'right' ? 'exit-right' : 'exit-left');

            // API call
            let isMatch = false;
            if (direction === 'right') {
                try {
                    const res = await fetch('/like/' + profile.id, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json'
                        }
                    });
                    const data = await res.json();
                    if (data.match) {
                        isMatch = true;
                        currentMatchId = data.match_id;

                        // Remplir les infos du popup
                        document.getElementById('match-name').textContent = profile.name;
                        document.getElementById('match-photo').src = profile.photo || '';

                        // Haptique
                        if (navigator.vibrate) navigator.vibrate([30, 40, 80]);

                        // Afficher le popup
                        setTimeout(() => {
                            matchPopup.classList.remove('hidden');
                            launchConfetti();
                            // Onde de choc + fontaine de cœurs, déclenchées au
                            // moment exact où les deux avatars se rejoignent
                            // (0,15 s de délai + 0,62 s d'arc ≈ 0,75 s).
                            setTimeout(() => window.ccPlayMatchScene?.(), 750);
                        }, 400);
                    }
                } catch (e) {
                    console.error('Like error:', e);
                }
            } else {
                fetch('/pass/' + profile.id, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    }
                }).catch(() => {});
            }

            // Undo disponible seulement si pas de match
            if (!isMatch) {
                lastSwipedProfile = { ...profile, _direction: direction };
                const btnUndo = document.getElementById('btn-undo');
                if (btnUndo) { btnUndo.disabled = false; btnUndo.style.opacity = '1'; btnUndo.style.pointerEvents = 'auto'; }
            } else {
                lastSwipedProfile = null;
                const btnUndo = document.getElementById('btn-undo');
                if (btnUndo) { btnUndo.disabled = true; btnUndo.style.opacity = '0.3'; btnUndo.style.pointerEvents = 'none'; }
            }

            // Next card after animation
            setTimeout(() => {
                currentIndex++;
                renderCards();
            }, 350);
        }

        // ═══════════════════════════════════════════
        // UNDO — annule le dernier swipe
        // ═══════════════════════════════════════════
        async function undoSwipe() {
            if (!lastSwipedProfile) return;
            const p = lastSwipedProfile;
            lastSwipedProfile = null;
            const btnUndo = document.getElementById('btn-undo');
            if (btnUndo) { btnUndo.disabled = true; btnUndo.style.opacity = '0.3'; btnUndo.style.pointerEvents = 'none'; }

            try {
                await fetch('/swipe/undo/' + p.id, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
                });
            } catch (e) { console.error('Undo error:', e); }

            // Remettre le profil en tête de pile
            currentIndex = Math.max(0, currentIndex - 1);
            profiles.splice(currentIndex, 0, p);
            renderCards();
            if (navigator.vibrate) navigator.vibrate(8);
        }

        // ═══════════════════════════════════════════
        // BUTTON CLICKS
        // ═══════════════════════════════════════════
        btnLike.addEventListener('click', () => {
            if (activeCard) {
                const likeStamp = activeCard.querySelector('.stamp-like');
                if (likeStamp) likeStamp.classList.add('visible');
            }
            swipe('right');
        });

        btnPass.addEventListener('click', () => {
            if (activeCard) {
                const nopeStamp = activeCard.querySelector('.stamp-nope');
                if (nopeStamp) nopeStamp.classList.add('visible');
            }
            swipe('left');
        });

        document.getElementById('btn-undo').addEventListener('click', undoSwipe);

        // ═══════════════════════════════════════════
        // MATCH POPUP
        // ═══════════════════════════════════════════
        document.getElementById('keep-swiping').addEventListener('click', () => {
            matchPopup.classList.add('hidden');
            document.querySelector('.cc-match-canvas')?.remove();
        });
        document.getElementById('send-message').addEventListener('click', () => {
            matchPopup.classList.add('hidden');
            if (currentMatchId) window.location.href = '/messages/' + currentMatchId;
        });

        // ═══════════════════════════════════════
        // CONFETTIS
        // ═══════════════════════════════════════
        function launchConfetti() {
            const container = document.getElementById('confetti-container');
            if (!container) return;
            container.innerHTML = '';

            const colors = ['#ff5e6c', '#ffc145', '#a855f7', '#3b82f6', '#10b981', '#fff'];
            const count = 55;

            for (let i = 0; i < count; i++) {
                const el = document.createElement('div');
                el.className = 'confetti-piece';

                const size = Math.random() * 8 + 5;
                const color = colors[Math.floor(Math.random() * colors.length)];
                const left = Math.random() * 100;
                const delay = Math.random() * 0.8;
                const dur = Math.random() * 1.5 + 1.8;
                const isCirc = Math.random() > 0.5;

                el.style.cssText = `
            width:${size}px; height:${size}px;
            background:${color};
            left:${left}vw;
            border-radius:${isCirc ? '50%' : '2px'};
            animation-duration:${dur}s;
            animation-delay:${delay}s;
            opacity: 0.9;
        `;
                container.appendChild(el);
            }

            // Nettoyer après 4s
            setTimeout(() => {
                container.innerHTML = '';
            }, 4000);
        }
        // ═══════════════════════════════════════════
        // FILTERS
        // ═══════════════════════════════════════════
        document.getElementById('open-filter').addEventListener('click', () => document.getElementById('filter-modal').classList.remove('hidden'));

        function closeFilter() {
            document.getElementById('filter-modal').classList.add('hidden');
        }

        function resetFilters() {
            document.getElementById('filter-ufr').value = '';
            document.getElementById('filter-age-min').value = '';
            document.getElementById('filter-age-max').value = '';
            document.getElementById('filter-university').value = '';
        }

        async function applyFilters() {
            filters = {
                ufr: document.getElementById('filter-ufr').value,
                age_min: document.getElementById('filter-age-min').value,
                age_max: document.getElementById('filter-age-max').value,
                university_id: document.getElementById('filter-university').value,
            };

            currentIndex = 0;
            profiles = [];
            await loadMoreProfiles();
            renderCards();
            closeFilter();
        }

        async function loadMoreProfiles() {
            if (isLoadingProfiles) return;
            isLoadingProfiles = true;
            try {
                const params = new URLSearchParams(filters);
                const res = await fetch('/load-profiles?' + params);
                const data = await res.json();
                if (data.length > 0) {
                    const seen = new Set(profiles.map((p) => p.id));
                    const fresh = data.filter((p) => !seen.has(p.id));
                    profiles.push(...fresh);
                    prefetchUpcomingPhotos(currentIndex);
                }
            } catch (e) {
                console.error('Load error:', e);
            } finally {
                isLoadingProfiles = false;
            }
        }

        function maybeLoadAhead() {
            if (isLoadingProfiles) return;
            const remaining = profiles.length - currentIndex;
            if (remaining > 3) return;
            loadMoreProfiles().then(() => {
                if (currentIndex < profiles.length && cardStack.children.length === 0) renderCards();
            });
        }

        function prefetchUpcomingPhotos(startIndex = currentIndex) {
            profiles.slice(startIndex, startIndex + 6).forEach((profile) => {
                if (!profile.photo || prefetchedPhotos.has(profile.photo)) return;
                prefetchedPhotos.add(profile.photo);
                const img = new Image();
                img.decoding = 'async';
                img.loading = 'eager';
                img.src = profile.photo;
            });
        }

        // ═══════════════════════════════════════════
        // NAV COUNTS
        // ═══════════════════════════════════════════
        async function refreshNavCounts() {
            try {
                const res = await fetch('/nav-counts');
                const data = await res.json();
                const ub = document.getElementById('unread-badge');
                if (ub) {
                    if (data.messages > 0) {
                        ub.textContent = data.messages;
                        ub.classList.remove('hidden');
                    } else {
                        ub.classList.add('hidden');
                    }
                }
            } catch (e) {}
        }
        setInterval(refreshNavCounts, 8000);

        // ═══════════════════════════════════════════
        // HELPERS
        // ═══════════════════════════════════════════
        function escapeHtml(text) {
            if (!text) return '';
            const d = document.createElement('div');
            d.textContent = text;
            return d.innerHTML;
        }

        // ═══════════════════════════════════════════
        // DOUBLE-TAP HEART ANIMATION
        // ═══════════════════════════════════════════
        function showDoubleTapHeart(card) {
            if (!card) return;
            // On positionne le cœur sur le body en fixed pour qu'il reste
            // visible même quand la carte part en exit-right
            const rect = card.getBoundingClientRect();
            const cx = rect.left + rect.width / 2;
            const cy = rect.top + rect.height / 2;

            const heart = document.createElement('div');
            heart.textContent = '❤️';
            heart.style.cssText = [
                'position:fixed',
                `left:${cx}px`,
                `top:${cy}px`,
                'transform:translate(-50%,-50%) scale(0)',
                'font-size:90px',
                'pointer-events:none',
                'z-index:9999',
                'filter:drop-shadow(0 4px 24px rgba(255,94,108,0.75))',
                'transition:transform 0.22s cubic-bezier(0.22,1,0.36,1)',
            ].join(';');
            document.body.appendChild(heart);

            // Entrée
            requestAnimationFrame(() => {
                heart.style.transform = 'translate(-50%,-50%) scale(1)';
                if (navigator.vibrate) navigator.vibrate([10, 30, 15]);
                // Sortie
                setTimeout(() => {
                    heart.style.transition = 'transform 0.2s ease, opacity 0.22s ease';
                    heart.style.transform = 'translate(-50%,-50%) scale(1.15)';
                    heart.style.opacity = '0';
                    setTimeout(() => heart.remove(), 250);
                }, 480);
            });
        }

        // ═══════════════════════════════════════
        // TUTORIAL — premier swipe uniquement
        // ═══════════════════════════════════════
        const TUTORIAL_KEY = 'cc_swipe_tutorial_v1';

        function showTutorial() {
            if (localStorage.getItem(TUTORIAL_KEY)) return; // déjà vu
            if (profiles.length === 0) return; // rien à swiper

            const overlay = document.getElementById('swipe-tutorial');
            overlay.classList.remove('hidden');

            // Petite animation d'entrée
            overlay.style.opacity = '0';
            requestAnimationFrame(() => {
                overlay.style.transition = 'opacity 0.4s ease';
                overlay.style.opacity = '1';
            });
        }

        function dismissTutorial() {
            const overlay = document.getElementById('swipe-tutorial');
            overlay.style.opacity = '0';
            setTimeout(() => overlay.classList.add('hidden'), 350);
            localStorage.setItem(TUTORIAL_KEY, '1');
        }

        // Montrer le tutorial 800ms après le chargement
        // (le temps que l'utilisateur voit la carte)
        setTimeout(showTutorial, 800);

        // ═══════════════════════════════════════════
        // INIT
        // ═══════════════════════════════════════════
        renderCards();
    </script>

    @include('components.pwa-install-banner')
    @auth
    @include('components.push-notifications')
    @include('components.ai-chat-fab')
    @endauth
    @include('components.features-popup')
    @include('components.feature-reminders')

</body>

</html>
