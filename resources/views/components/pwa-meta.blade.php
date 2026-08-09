{{-- PWA Meta Tags - Include dans tous les layouts --}}
<link rel="manifest" href="/manifest.json">
<meta name="theme-color" content="#ff5e6c">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="Campus Crush">
<link rel="apple-touch-icon" href="/images/icons/icon-192x192.png">
<meta name="mobile-web-app-capable" content="yes">
<meta name="application-name" content="Campus Crush">
<meta name="msapplication-TileColor" content="#0f0d2e">
<meta name="msapplication-TileImage" content="/images/icons/icon-144x144.png">

{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- THEME SYSTEM — injecté ici pour couvrir toutes les pages  --}}
{{-- ═══════════════════════════════════════════════════════════ --}}

{{-- 1. Init immédiat (avant le paint) → évite le flash --}}
<script>
(function () {
    var t = localStorage.getItem('cc_theme') || 'dark';
    if (t === 'light') document.documentElement.classList.add('light');
})();
</script>

{{-- 2. Styles du mode clair + 3. bouton de bascule : déplacés dans
       resources/css/app.css et resources/js/theme.js (compilés par Vite).
       Seul l'init pré-paint ci-dessus reste inline : il DOIT s'exécuter
       avant le premier rendu, sinon flash blanc sur fond sombre. --}}

{{-- Service Worker --}}
<script>
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        const authPath = ['/login', '/register', '/forgot-password', '/reset-password'].some(path => location.pathname.startsWith(path));

        if (authPath && 'caches' in window) {
            caches.keys()
                .then(keys => Promise.all(keys.filter(key => key.startsWith('cc-pages')).map(key => caches.delete(key))))
                .catch(() => {});
        }

        // `?v=` = empreinte du build front (AppServiceProvider) : l'URL change à
        // chaque déploiement, donc le navigateur réinstalle le worker et purge
        // les caches de la version précédente au lieu d'attendre 24 h.
        navigator.serviceWorker.register('/sw.js?v={{ $ccAssetVersion ?? 'dev' }}')
            .catch(err => console.warn('SW error:', err));
    });
}
</script>

{{-- Install PWA Banner --}}
<script>
let deferredPrompt;
window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredPrompt = e;
    setTimeout(() => {
        if (!document.getElementById('pwa-install-banner')) return;
        document.getElementById('pwa-install-banner').classList.remove('hidden');
    }, 5000);
});
function installPWA() {
    if (!deferredPrompt) return;
    deferredPrompt.prompt();
    deferredPrompt.userChoice.then((choice) => {
        if (choice.outcome === 'accepted') console.log('🎉 PWA installée');
        deferredPrompt = null;
        document.getElementById('pwa-install-banner')?.classList.add('hidden');
    });
}
</script>
