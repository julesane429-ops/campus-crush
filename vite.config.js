import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                // Chargés sur toutes les pages
                'resources/css/app.css',
                'resources/js/app.js',
                // Chargés à la demande par les vues qui en ont besoin
                'resources/js/landing.js',       // GSAP + ScrollTrigger (home)
                'resources/js/chat-realtime.js', // Echo + Pusher (chat)
                'resources/js/admin-charts.js',  // Chart.js (admin/analytics)
                'resources/js/match-scene.js',   // scène signature « C'est un match »
            ],
            refresh: true,
        }),
    ],
    build: {
        // Les pages autonomes chargent chacune leur entrée : on veut des chunks
        // partagés (vendor) plutôt que dupliquer laravel-echo dans chaque bundle.
        chunkSizeWarningLimit: 700,
    },
});
