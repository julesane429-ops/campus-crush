@extends('layouts.app')

@section('title', 'Codes de secours')

@section('content')
<div class="cc-bg-main cc-bg-noise min-h-screen flex justify-center">
    <div class="relative z-10 w-full max-w-md text-white px-6 py-8">

        <h1 class="text-xl font-bold mb-2 cc-fade-up">Codes de secours</h1>
        <p class="text-sm mb-6 cc-fade-up delay-1" style="color: var(--cc-text-muted)">
            La double authentification est active. Note ces codes maintenant&nbsp;:
            <strong style="color: var(--cc-text)">ils ne seront plus jamais affichés</strong>.
            Chacun ne fonctionne qu'une seule fois et remplace le code du téléphone.
        </p>

        <div class="cc-surface rounded-2xl p-5 mb-6 cc-slide-in">
            <div class="grid grid-cols-2 gap-3">
                @foreach($codes as $code)
                    <code class="cc-mono text-center text-sm py-2 rounded-lg"
                          style="background: var(--cc-field); color: var(--cc-secondary)">{{ $code }}</code>
                @endforeach
            </div>
        </div>

        <a href="{{ route('admin.dashboard') }}" class="cc-btn-primary block text-center no-underline">
            J'ai noté mes codes
        </a>
    </div>
</div>
@endsection
