<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('components.pwa-meta')
    <meta name="theme-color" content="#0f0d2e">

    {{-- Les pages qui définissent @section('title') l'affichent ; les autres
         gardent le nom de l'app. Avant, toutes les vues étendant ce layout
         s'appelaient « Laravel » dans l'onglet et dans les partages. --}}
    <title>@hasSection('title')@yield('title') · @endif{{ config('app.name', 'Campus Crush') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700;800;900&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">

    {{-- Le design system vit dans resources/css/app.css (compilé par Vite). --}}

    @stack('styles')
</head>

<body>
    {{-- Flash messages --}}
    @if(session('success'))
    <div id="flash-success" class="fixed top-6 left-1/2 -translate-x-1/2 z-[100] cc-fade-up">
        <div class="cc-surface-raised rounded-2xl px-6 py-3 flex items-center gap-3">
            <span class="w-2 h-2 bg-green-400 rounded-full animate-pulse"></span>
            <span class="text-sm font-medium">{{ session('success') }}</span>
        </div>
    </div>
    <script>setTimeout(() => document.getElementById('flash-success')?.remove(), 3500);</script>
    @endif

    @if(session('error'))
    <div id="flash-error" class="fixed top-6 left-1/2 -translate-x-1/2 z-[100] cc-fade-up">
        <div class="cc-surface-raised rounded-2xl px-6 py-3 flex items-center gap-3 border-red-500/20">
            <span class="w-2 h-2 bg-red-400 rounded-full animate-pulse"></span>
            <span class="text-sm font-medium">{{ session('error') }}</span>
        </div>
    </div>
    <script>setTimeout(() => document.getElementById('flash-error')?.remove(), 3500);</script>
    @endif

    <main>
        @yield('content')
    </main>

    @stack('scripts')
    @include('components.pwa-install-banner')
    
    @auth
    @include('components.push-notifications')
    @include('components.ai-chat-fab')
@endauth
</body>
</html>
