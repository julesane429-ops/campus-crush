@extends('layouts.app')

@section('title', 'Vérification en deux étapes')

@section('content')
<div class="cc-bg-main cc-bg-noise min-h-screen flex items-center justify-center">
    <div class="relative z-10 w-full max-w-sm text-white px-6">

        <div class="text-center mb-8 cc-fade-up">
            <div class="w-14 h-14 rounded-2xl mx-auto mb-4 flex items-center justify-center"
                 style="background: var(--cc-gradient-1); box-shadow: 0 8px 22px rgba(255,94,108,0.4)">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
            </div>
            <h1 class="text-xl font-bold mb-1">Vérification en deux étapes</h1>
            <p class="text-sm" style="color: var(--cc-text-muted)">
                Saisis le code affiché par ton application d'authentification.
            </p>
        </div>

        <form method="POST" action="{{ route('two-factor.verify') }}" class="cc-surface rounded-2xl p-5 cc-slide-in">
            @csrf
            <input name="code" type="text" inputmode="numeric" autocomplete="one-time-code"
                   maxlength="9" required autofocus
                   class="cc-input cc-mono text-center text-2xl tracking-[0.35em]"
                   placeholder="000000">

            @error('code')
                <p class="text-[12px] mt-2 text-center" style="color:#ef4444">{{ $message }}</p>
            @enderror

            <button type="submit" class="cc-btn-primary w-full mt-4">Vérifier</button>

            <p class="text-[11px] text-center mt-4" style="color: var(--cc-text-muted)">
                Téléphone perdu&nbsp;? Saisis l'un de tes codes de secours
                (format <span class="cc-mono">XXXX-XXXX</span>) dans le même champ.
            </p>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="text-center mt-5">
            @csrf
            <button type="submit" class="text-[12px] underline" style="color: var(--cc-text-muted)">
                Annuler et revenir à la connexion
            </button>
        </form>
    </div>
</div>
@endsection
