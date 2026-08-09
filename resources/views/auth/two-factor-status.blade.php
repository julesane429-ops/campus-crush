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
            <div class="flex items-center gap-3 mb-2">
                <span class="w-2 h-2 rounded-full bg-green-400"></span>
                <span class="text-sm font-semibold">Active depuis le {{ $user->two_factor_confirmed_at->format('d/m/Y') }}</span>
            </div>
            <p class="text-[12px] leading-relaxed" style="color: var(--cc-text-muted)">
                Il te reste {{ count($user->two_factor_recovery_codes ?? []) }} code(s) de secours.
            </p>
        </div>

        <form method="POST" action="{{ route('two-factor.disable') }}" class="cc-surface rounded-2xl p-5 cc-slide-in delay-1">
            @csrf
            @method('DELETE')
            <h2 class="text-sm font-semibold mb-1">Désactiver</h2>
            <p class="text-[12px] leading-relaxed mb-4" style="color: var(--cc-text-muted)">
                Ton compte admin redeviendra protégé par le seul mot de passe.
            </p>
            <input name="password" type="password" required autocomplete="current-password"
                   class="cc-input mb-3" placeholder="Confirme ton mot de passe">
            @error('password')
                <p class="text-[12px] mb-3" style="color:#ef4444">{{ $message }}</p>
            @enderror
            <button type="submit" class="cc-btn-danger w-full">Désactiver la double authentification</button>
        </form>
    </div>
</div>
@endsection
