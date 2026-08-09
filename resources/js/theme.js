/**
 * Bascule thème clair / sombre.
 *
 * Déplacé depuis le <script> inline de components/pwa-meta.blade.php : un
 * fichier de module au lieu d'inline, c'est ce qui permet de retirer
 * `'unsafe-inline'` de la CSP côté script (voir SecurityHeaders).
 *
 * L'application de la classe `light` AVANT le premier paint reste, elle, un
 * micro-script inline dans <head> (impossible autrement sans flash blanc) —
 * il est couvert par un hash CSP.
 */

const STORAGE_KEY = 'cc_theme';

function buildToggleButton() {
    const btn = document.createElement('button');
    btn.id = 'cc-theme-toggle';
    btn.type = 'button';
    btn.setAttribute('aria-label', 'Changer le thème');
    btn.title = 'Mode clair / sombre';
    btn.innerHTML = `
        <svg class="cc-icon-moon" width="18" height="18" viewBox="0 0 24 24" fill="none"
             stroke="rgba(255,255,255,0.85)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
        </svg>
        <svg class="cc-icon-sun" width="18" height="18" viewBox="0 0 24 24" fill="none"
             stroke="#ff5e6c" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="5"/>
            <line x1="12" y1="1"  x2="12" y2="3"/>
            <line x1="12" y1="21" x2="12" y2="23"/>
            <line x1="4.22"  y1="4.22"  x2="5.64"  y2="5.64"/>
            <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/>
            <line x1="1"  y1="12" x2="3"  y2="12"/>
            <line x1="21" y1="12" x2="23" y2="12"/>
            <line x1="4.22"  y1="19.78" x2="5.64"  y2="18.36"/>
            <line x1="18.36" y1="5.64"  x2="19.78" y2="4.22"/>
        </svg>`;
    return btn;
}

/**
 * Rattrapage des éléments dont le fond sombre est écrit en style inline
 * (pages autonomes non encore migrées vers les variables --cc-*).
 *
 * Dette assumée et documentée : chaque page convertie aux tokens --cc-* peut
 * être retirée de ce filet. Le jour où il n'en reste plus, cette fonction
 * disparaît entièrement.
 */
function patchInlineStyles(isLight) {
    const darkBgPatterns = [
        'rgba(15,13,46',
        'rgba(10,8,22',
        'rgba(26,17,69',
        'rgba(0,0,0,0.92)',
        'rgba(20,15,40',
    ];

    document.querySelectorAll('header, .sticky, [class*="cc-surface"]').forEach((el) => {
        const s = el.getAttribute('style') || '';
        if (!darkBgPatterns.some((p) => s.includes(p))) return;

        if (isLight) {
            el.dataset.origStyle = s;
            el.style.background = 'rgba(255,255,255,0.94)';
            el.style.borderColor = 'rgba(26,17,69,0.07)';
            el.style.boxShadow = '0 2px 16px rgba(255,94,108,0.07)';
        } else if (el.dataset.origStyle !== undefined) {
            el.setAttribute('style', el.dataset.origStyle);
            delete el.dataset.origStyle;
        }
    });

    document.querySelectorAll('[style*="rgba(255,255,255,0.04)"]').forEach((el) => {
        if (isLight) {
            el.dataset.origBg = el.style.background || '';
            el.style.background = 'rgba(255,255,255,0.82)';
        } else if (el.dataset.origBg !== undefined) {
            el.style.background = el.dataset.origBg;
            delete el.dataset.origBg;
        }
    });

    const nav = document.getElementById('cc-bottom-nav');
    if (nav) nav.style.background = isLight ? 'rgba(255,255,255,0.94)' : '';
}

function init() {
    const btn = buildToggleButton();
    document.body.appendChild(btn);

    setTimeout(() => { btn.style.opacity = '1'; }, 400);

    btn.addEventListener('click', () => {
        btn.classList.add('cc-toggling');
        setTimeout(() => btn.classList.remove('cc-toggling'), 380);

        const isLight = document.documentElement.classList.toggle('light');
        localStorage.setItem(STORAGE_KEY, isLight ? 'light' : 'dark');

        const metaTheme = document.querySelector('meta[name="theme-color"]');
        if (metaTheme) metaTheme.content = isLight ? '#fdedf2' : '#ff5e6c';

        patchInlineStyles(isLight);
    });

    if (document.documentElement.classList.contains('light')) {
        patchInlineStyles(true);
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
