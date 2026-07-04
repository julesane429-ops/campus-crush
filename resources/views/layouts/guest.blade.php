<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        @include('components.pwa-meta')
        <meta name="theme-color" content="#0f0d2e">

        <title>{{ config('app.name', 'Campus Crush') }}</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700;800;900&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>
            :root {
                --cc-bg: #0f0d2e; --cc-card: #14113a;
                --cc-surface: rgba(255,255,255,0.05); --cc-field: rgba(255,255,255,0.06);
                --cc-border: rgba(255,255,255,0.10); --cc-text: #ffffff;
                --cc-text-muted: rgba(255,255,255,0.52);
                --cc-grad-bg: radial-gradient(120% 80% at 50% -10%, #1a1145 0%, #0f0d2e 55%, #120f38 100%);
            }
            * { font-family: 'Figtree', system-ui, -apple-system, sans-serif; }
            body { background: var(--cc-grad-bg); background-attachment: fixed; color: var(--cc-text); -webkit-font-smoothing: antialiased; }
            .cc-gradient-text {
                background: linear-gradient(135deg, #ff5e6c, #ff8a5c 55%, #ffc145);
                -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;
            }
            .cc-input {
                width: 100%; padding: 14px 16px; background: var(--cc-field);
                border: 1.5px solid var(--cc-border); border-radius: 12px; color: var(--cc-text);
                font-size: 15px; transition: all .3s; outline: none;
            }
            .cc-input::placeholder { color: var(--cc-text-muted); }
            .cc-input:focus {
                border-color: #ff5e6c; box-shadow: 0 0 0 4px rgba(255,94,108,0.15);
                background: rgba(255,255,255,0.08);
            }
            .cc-btn-primary {
                background: linear-gradient(135deg,#ff5e6c,#ff8a5c); color:#fff; font-weight:800;
                border:0; border-radius:50px; padding:13px 26px; cursor:pointer;
                box-shadow:0 8px 22px rgba(255,94,108,0.4); transition: all .3s cubic-bezier(0.4,0,0.2,1);
            }
            .cc-btn-primary:hover { transform: translateY(-2px); box-shadow:0 12px 32px rgba(255,94,108,0.3); }
            .cc-btn-primary:active { transform: translateY(0) scale(0.98); }
        </style>
    </head>
    <body class="antialiased">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-8 sm:pt-0 px-4">
            <a href="/" class="flex items-center gap-3 mb-8">
                <span class="w-11 h-11 rounded-[13px] flex items-center justify-center text-xl"
                      style="background:linear-gradient(135deg,#ff5e6c,#ff8a5c 55%,#ffc145);box-shadow:0 8px 22px rgba(255,94,108,0.4)">💘</span>
                <span class="text-2xl font-black tracking-tight">Campus <span class="cc-gradient-text">Crush</span></span>
            </a>

            <div class="w-full sm:max-w-md px-7 py-8 rounded-[24px]"
                 style="background:var(--cc-card);border:1px solid var(--cc-border);box-shadow:0 20px 50px rgba(0,0,0,0.28)">
                {{ $slot }}
            </div>

            <p class="mt-8 text-xs" style="color:var(--cc-text-muted)">Ton crush est peut-être en amphi B. 💫</p>
        </div>
    </body>
</html>
