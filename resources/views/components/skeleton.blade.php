@props([
    // 'card' (deck de swipe) · 'list' (matchs, likes) · 'profile' · 'text'
    'type'  => 'list',
    'count' => 3,
])

{{--
    Squelettes de chargement — jamais de spinner plein écran.

    Un spinner dit « attends » ; un squelette dit « voilà ce qui arrive, et où ».
    La forme réservée évite aussi le saut de mise en page quand les données
    arrivent (CLS), ce qui compte autant que la perception de vitesse.

    Le shimmer est une seule animation de `background-position` (composée par le
    GPU), pas une opacité qui clignote : pas de repaint par frame, et il se coupe
    tout seul sous `prefers-reduced-motion` (cf. app.css).
--}}

<div {{ $attributes->merge(['class' => 'cc-skeleton-wrap']) }} aria-hidden="true">
    @switch($type)
        @case('card')
            <div class="cc-sk cc-sk-card">
                <div class="cc-sk-shine"></div>
                <div class="cc-sk-card-footer">
                    <div class="cc-sk-bar" style="width: 55%; height: 18px;"></div>
                    <div class="cc-sk-bar" style="width: 35%; height: 12px;"></div>
                </div>
            </div>
            @break

        @case('profile')
            <div class="cc-sk cc-sk-profile">
                <div class="cc-sk-shine"></div>
                <div class="cc-sk-avatar"></div>
                <div class="cc-sk-bar" style="width: 45%; height: 18px;"></div>
                <div class="cc-sk-bar" style="width: 65%; height: 12px;"></div>
                <div class="cc-sk-bar" style="width: 80%; height: 12px;"></div>
            </div>
            @break

        @case('text')
            @for($i = 0; $i < $count; $i++)
                <div class="cc-sk cc-sk-line">
                    <div class="cc-sk-shine"></div>
                    <div class="cc-sk-bar" style="width: {{ [90, 75, 60][$i % 3] }}%; height: 12px;"></div>
                </div>
            @endfor
            @break

        @default
            @for($i = 0; $i < $count; $i++)
                <div class="cc-sk cc-sk-row">
                    <div class="cc-sk-shine"></div>
                    <div class="cc-sk-avatar cc-sk-avatar-sm"></div>
                    <div class="cc-sk-row-text">
                        <div class="cc-sk-bar" style="width: 40%; height: 14px;"></div>
                        <div class="cc-sk-bar" style="width: 70%; height: 11px;"></div>
                    </div>
                </div>
            @endfor
    @endswitch
</div>
