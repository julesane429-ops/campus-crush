@extends('layouts.app')

@section('title', 'Double authentification')

@section('content')
<div class="cc-bg-main cc-bg-noise min-h-screen flex justify-center">
    <div class="relative z-10 w-full max-w-md text-white px-6 py-8">

        <div class="flex items-center gap-4 mb-8 cc-fade-up">
            <a href="{{ route('settings') }}" class="p-2 rounded-xl cc-surface hover:bg-white/10 transition">
                <svg class="w-5 h-5 text-white/40" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" d="M15 19l-7-7 7-7"/>
                </svg>
            </a>
            <h1 class="text-xl font-bold">Double authentification</h1>
        </div>

        <div class="cc-surface rounded-2xl p-5 mb-4 cc-slide-in">
            <p class="text-sm leading-relaxed mb-4" style="color: var(--cc-text-light)">
                Ajoute un second facteur à ton compte admin. Même si ton mot de passe fuite,
                personne ne peut se connecter sans ton téléphone.
            </p>
            <ol class="text-[13px] space-y-2 list-decimal list-inside" style="color: var(--cc-text-muted)">
                <li>Installe Google Authenticator, Authy ou Aegis.</li>
                <li>Ajoute un compte et saisis la clé ci-dessous.</li>
                <li>Entre le code à 6 chiffres affiché par l'app.</li>
            </ol>
        </div>

        {{-- Clé de configuration --}}
        <div class="cc-surface rounded-2xl p-5 mb-4 cc-slide-in delay-1">
            <p class="text-[11px] uppercase tracking-widest mb-2" style="color: var(--cc-text-muted)">Clé de configuration</p>
            <code class="cc-mono block text-center text-lg font-bold tracking-[0.18em] break-all mb-3"
                  style="color: var(--cc-secondary)">{{ chunk_split($secret, 4, ' ') }}</code>
            <p class="text-[11px] leading-relaxed" style="color: var(--cc-text-muted)">
                Certaines applications acceptent aussi ce lien&nbsp;:
                <span class="break-all">{{ $uri }}</span>
            </p>
        </div>

        {{-- Confirmation --}}
        <form method="POST" action="{{ route('two-factor.confirm') }}" class="cc-surface rounded-2xl p-5 cc-slide-in delay-2">
            @csrf
            <label for="code" class="block text-sm font-semibold mb-2">Code à 6 chiffres</label>
            <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code"
                   maxlength="7" required autofocus
                   class="cc-input cc-mono text-center text-2xl tracking-[0.4em]"
                   placeholder="000000">

            @error('code')
                <p class="text-[12px] mt-2" style="color:#ef4444">{{ $message }}</p>
            @enderror

            <button type="submit" class="cc-btn-primary w-full mt-4">Activer la double authentification</button>
        </form>
    </div>
</div>
@endsection
