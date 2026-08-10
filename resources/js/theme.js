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

/* ═══════════════════════════════════════════════════════════════════════
   Filet de lisibilité du mode clair
   ═══════════════════════════════════════════════════════════════════════
   Le CSS corrige les classes connues (`text-white/40`, boutons, accents).
   Restent trois sources qu'une feuille de style ne peut pas atteindre :
   les couleurs en attribut `style="color:…"`, les blocs `<style>` propres à
   une page, et les couleurs de marque tierces (le vert WhatsApp, par exemple).

   Plutôt que de recenser chaque cas, on MESURE : pour chaque texte, on calcule
   le contraste réel contre le fond réellement peint, et on n'intervient que
   s'il passe sous 4,5:1 alors que le texte est plus clair que son fond. La
   correction assombrit la couleur d'origine à teinte constante — le vert
   WhatsApp reste vert, l'ambre reste ambre.
   ═══════════════════════════════════════════════════════════════════════ */

const CONTRASTE_MIN = 4.5;
const CONTRASTE_MIN_GRAND = 3;

function versRgb(couleur) {
    const m = couleur.match(/rgba?\(([^)]+)\)/);
    if (!m) return null;
    const p = m[1].split(',').map((v) => parseFloat(v));
    return { r: p[0], g: p[1], b: p[2], a: p.length > 3 ? p[3] : 1 };
}

const canal = (c) => {
    c /= 255;
    return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
};
const luminance = (c) => 0.2126 * canal(c.r) + 0.7152 * canal(c.g) + 0.0722 * canal(c.b);
const fusion = (fg, bg) => ({
    r: fg.r * fg.a + bg.r * (1 - fg.a),
    g: fg.g * fg.a + bg.g * (1 - fg.a),
    b: fg.b * fg.a + bg.b * (1 - fg.a),
    a: 1,
});
const contraste = (a, b) => {
    const l1 = luminance(a), l2 = luminance(b);
    return (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05);
};

/**
 * Fond réellement peint derrière l'élément, ou null si indéterminable.
 *
 * Les dégradés sont RÉSOLUS, pas ignorés : le fond de page est lui-même un
 * dégradé, donc s'en abstenir revenait à ne jamais rien corriger. On extrait
 * les arrêts de couleur et on retient le pire cas — celui qui donne le plus
 * faible contraste avec le texte —, sinon on déclarerait lisible un libellé
 * qui ne l'est que sur une moitié du dégradé.
 *
 * Seul `url(...)` fait abandonner : derrière une photo, le CSS ne dit rien de
 * ce qui est réellement peint (c'est le cas des cartes de swipe, déjà exclues).
 */
function fondEffectif(el, texte) {
    const pile = [];
    for (let n = el; n && n.nodeType === 1; n = n.parentElement) {
        const cs = getComputedStyle(n);
        const bi = cs.backgroundImage;

        if (bi && bi !== 'none') {
            if (bi.includes('url(')) return null;

            const arrets = (bi.match(/rgba?\([^)]+\)/g) || []).map(versRgb).filter(Boolean);
            if (arrets.length) {
                const pleins = arrets.map((a) => fusion(a, { r: 255, g: 255, b: 255, a: 1 }));

                // Clair ou sombre ? On tranche sur la luminance MOYENNE des
                // arrêts, pas sur le pire d'entre eux. Un bouton violet plein
                // (moyenne 0,26) est reconnu comme sombre et laissé au CSS ;
                // une puce en dégradé corail pâle (moyenne 0,55) est bien
                // traitée comme un fond clair. Juger sur le seul arrêt le plus
                // sombre confondait les deux.
                const moyenne = pleins.reduce((t, p) => t + luminance(p), 0) / pleins.length;
                if (moyenne < 0.5) return null;

                // Fond clair : on retient l'arrêt le plus défavorable au texte.
                let pire = null, min = Infinity;
                for (const p of pleins) {
                    const c = contraste(fusion(texte, p), p);
                    if (c < min) { min = c; pire = p; }
                }
                pile.push(pire);
                break;
            }
        }

        const c = versRgb(cs.backgroundColor);
        if (c && c.a > 0) pile.push(c);
        if (c && c.a === 1) break;
    }

    let bg = { r: 255, g: 255, b: 255, a: 1 };
    for (let i = pile.length - 1; i >= 0; i--) bg = fusion(pile[i], bg);
    return bg;
}

/** Assombrit une couleur à teinte constante jusqu'à atteindre la cible. */
function assombrir(couleur, fond, cible) {
    let f = 1;
    for (let i = 0; i < 40; i++) {
        const essai = { r: couleur.r * f, g: couleur.g * f, b: couleur.b * f, a: 1 };
        if (contraste(essai, fond) >= cible) return essai;
        f -= 0.025;
        if (f <= 0.05) break;
    }
    return { r: 20, g: 14, b: 45, a: 1 };
}

function corrigerLisibilite(isLight) {
    const PANNEAUX_SOMBRES = '#features-overlay, #features-card, #promo-popup, #promo-card, '
        + '#swipe-tutorial, #match-popup, .swipe-card, .liker-card';

    document.querySelectorAll('body *').forEach((el) => {
        if (!isLight) {
            if (el.dataset.ccFix !== undefined) {
                el.style.removeProperty('color');
                if (el.dataset.ccFix) el.style.color = el.dataset.ccFix;
                delete el.dataset.ccFix;
            }
            return;
        }

        if (el.dataset.ccFix !== undefined) return;
        if (el.closest(PANNEAUX_SOMBRES)) return;

        // Uniquement les éléments qui portent eux-mêmes du texte.
        let aDuTexte = false;
        for (const n of el.childNodes) {
            if (n.nodeType === 3 && n.textContent.trim().length > 1) { aDuTexte = true; break; }
        }
        if (!aDuTexte) return;

        const cs = getComputedStyle(el);
        // Texte en dégradé (-webkit-text-fill-color transparent) : traité en CSS.
        if (cs.webkitTextFillColor === 'rgba(0, 0, 0, 0)') return;

        const fg = versRgb(cs.color);
        const bg = fondEffectif(el, fg);
        if (!fg || !bg) return;

        // On n'intervient que sur FOND CLAIR. Assombrir un texte posé sur une
        // surface sombre le rendrait moins lisible, pas plus.
        //
        // (Une version précédente testait « le texte est-il plus clair que son
        // fond ? ». C'était faux : l'ambre #ffc145 est plus sombre qu'un fond
        // rose pâle tout en n'offrant que 1,4:1. Le critère n'est pas le sens
        // de l'écart, c'est sa taille.)
        if (luminance(bg) < 0.5) return;

        const fgPlein = fusion(fg, bg);

        const taille = parseFloat(cs.fontSize);
        const gras = parseInt(cs.fontWeight, 10) >= 700;
        const grand = taille >= 24 || (taille >= 18.66 && gras);
        const cible = grand ? CONTRASTE_MIN_GRAND : CONTRASTE_MIN;

        if (contraste(fgPlein, bg) >= cible) return;

        // +0,4 de marge : le dégradé réellement peint sous le texte n'est pas
        // exactement l'arrêt retenu, viser pile la cible laissait des libellés
        // à 4,3:1 au lieu de 4,5:1.
        const corrigee = assombrir(fgPlein, bg, cible + 0.4);
        el.dataset.ccFix = el.style.color || '';
        // `important` : les surcharges du mode clair sont elles-mêmes en
        // !important, un style inline ordinaire perdrait contre elles.
        el.style.setProperty(
            'color',
            `rgb(${Math.round(corrigee.r)},${Math.round(corrigee.g)},${Math.round(corrigee.b)})`,
            'important',
        );
    });
}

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

    /**
     * Panneaux qui restent volontairement sombres en mode clair.
     *
     * C'est ici que naissait le pire bug du thème clair : ces overlays portent
     * du texte blanc écrit en dur dans le HTML (34 occurrences rien que dans
     * features-popup). En éclaircissant leur fond, on obtenait du blanc sur
     * blanc — un texte à 1,03:1, littéralement invisible. On les laisse donc
     * en verre sombre, comme les cartes de swipe.
     */
    const RESTENT_SOMBRES = '#features-overlay, #features-card, #promo-popup, #promo-card, '
        + '#swipe-tutorial, #match-popup, .swipe-card, .liker-card';

    document.querySelectorAll('header, .sticky, [class*="cc-surface"]').forEach((el) => {
        if (el.closest(RESTENT_SOMBRES)) return;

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
        if (el.closest(RESTENT_SOMBRES)) return;

        if (isLight) {
            el.dataset.origBg = el.style.background || '';
            el.style.background = 'rgba(255,255,255,0.82)';
        } else if (el.dataset.origBg !== undefined) {
            el.style.background = el.dataset.origBg;
            delete el.dataset.origBg;
        }
    });

    // NB : la correction des couleurs de texte inline vivait ici, par motif
    // (« si la couleur contient 255,255,255, la remplacer »). Elle est
    // supprimée : elle repeignait aussi les libellés blancs posés sur des CTA
    // à dégradé violet, qui étaient parfaitement lisibles. corrigerLisibilite()
    // fait le même travail en MESURANT le contraste réel, donc sans se tromper
    // de cible.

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
        // Après le patch des fonds : le filet mesure le fond FINAL, pas celui d'avant.
        corrigerLisibilite(isLight);
    });

    if (document.documentElement.classList.contains('light')) {
        patchInlineStyles(true);
        corrigerLisibilite(true);
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
