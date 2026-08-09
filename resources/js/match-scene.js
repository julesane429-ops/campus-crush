/**
 * « C'est un match ! » — la scène signature.
 *
 * C'est le seul moment de l'app où l'utilisateur reçoit une bonne nouvelle
 * gratuite : il mérite d'être mémorable. Trois couches se superposent, toutes
 * dessinées sur un canvas unique (donc sur le GPU, sans un seul nœud DOM créé) :
 *
 *   1. onde de choc radiale — deux anneaux qui partent du cœur au moment du
 *      contact des deux avatars et s'effacent en s'élargissant ;
 *   2. fontaine de ~150 cœurs — vitesse initiale vers le haut, gravité, traînée,
 *      rotation propre : la physique fait le travail, pas des keyframes ;
 *   3. flash de lumière très bref au point d'impact.
 *
 * Coût : un seul `<canvas>`, une boucle rAF qui s'auto-termine au bout de ~2,6 s
 * (`cancelAnimationFrame` + retrait du canvas). Rien ne tourne en fond après.
 *
 * Accessibilité : sous `prefers-reduced-motion`, la fonction rend un unique halo
 * statique puis s'arrête. Le contenu du popup (photos, titre, boutons) reste
 * entièrement lisible sans la scène — elle est décorative, jamais porteuse
 * d'information.
 */

const HEART_COLORS = ['#ff5e6c', '#ff8a5c', '#ffc145', '#a855f7', '#ffffff'];

const DURATION = 2600;      // ms — durée totale avant nettoyage
const HEART_COUNT = 150;
const RING_COUNT = 2;

function prefersReducedMotion() {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

/** Trace un cœur centré sur (0,0), de « rayon » s, dans le contexte courant. */
function heartPath(ctx, s) {
    ctx.beginPath();
    ctx.moveTo(0, s * 0.35);
    ctx.bezierCurveTo(-s * 1.1, -s * 0.45, -s * 0.5, -s * 1.25, 0, -s * 0.55);
    ctx.bezierCurveTo(s * 0.5, -s * 1.25, s * 1.1, -s * 0.45, 0, s * 0.35);
    ctx.closePath();
}

function makeCanvas() {
    const canvas = document.createElement('canvas');
    canvas.className = 'cc-match-canvas';
    canvas.setAttribute('aria-hidden', 'true');
    const dpr = Math.min(window.devicePixelRatio || 1, 2);
    canvas.width = window.innerWidth * dpr;
    canvas.height = window.innerHeight * dpr;
    canvas.style.width = window.innerWidth + 'px';
    canvas.style.height = window.innerHeight + 'px';
    const ctx = canvas.getContext('2d');
    ctx.scale(dpr, dpr);
    return { canvas, ctx };
}

/**
 * Joue la scène. Le point d'origine est déduit de l'élément `.match-heart`
 * (le cœur entre les deux avatars) pour que l'onde parte exactement du contact.
 *
 * @param {object}  [opts]
 * @param {Element} [opts.originEl] élément dont le centre sert d'origine
 * @returns {function} annulation immédiate (utile si l'utilisateur ferme le popup)
 */
export function playMatchScene(opts = {}) {
    const originEl = opts.originEl || document.querySelector('.match-heart');
    const rect = originEl?.getBoundingClientRect();
    const ox = rect ? rect.left + rect.width / 2 : window.innerWidth / 2;
    const oy = rect ? rect.top + rect.height / 2 : window.innerHeight / 2.6;

    const { canvas, ctx } = makeCanvas();
    document.body.appendChild(canvas);

    let raf = 0;
    let safety = 0;
    let fini = false;

    /**
     * Retrait du canvas — idempotent et garanti.
     *
     * Le nettoyage ne doit PAS dépendre de la boucle d'animation : un onglet
     * mis en arrière-plan suspend `requestAnimationFrame`, et la dernière frame
     * (celle qui appelle cleanup) n'arrive alors jamais. Un canvas plein écran
     * resterait dans le DOM jusqu'à la navigation suivante. D'où le filet
     * `setTimeout` ci-dessous, qui lui continue de courir : quoi qu'il arrive à
     * rAF, la scène se démonte.
     */
    const cleanup = () => {
        if (fini) return;
        fini = true;
        cancelAnimationFrame(raf);
        clearTimeout(safety);
        canvas.remove();
        window.removeEventListener('resize', cleanup);
        document.removeEventListener('visibilitychange', onHidden);
    };

    // Onglet masqué : personne ne regarde, on démonte tout de suite plutôt que
    // de laisser une scène figée réapparaître au retour.
    const onHidden = () => { if (document.hidden) cleanup(); };
    document.addEventListener('visibilitychange', onHidden);

    // Mouvement réduit : un halo, pas de boucle d'animation.
    if (prefersReducedMotion()) {
        const g = ctx.createRadialGradient(ox, oy, 0, ox, oy, 180);
        g.addColorStop(0, 'rgba(255,94,108,0.35)');
        g.addColorStop(1, 'rgba(255,94,108,0)');
        ctx.fillStyle = g;
        ctx.fillRect(0, 0, window.innerWidth, window.innerHeight);
        setTimeout(cleanup, 900);
        return cleanup;
    }

    // ── Particules ────────────────────────────────────────────────────────
    // Fontaine : angle concentré vers le haut (−140° à −40°), vitesse variable.
    const hearts = Array.from({ length: HEART_COUNT }, () => {
        const angle = (-140 + Math.random() * 100) * (Math.PI / 180);
        const speed = 260 + Math.random() * 520;
        return {
            x: ox + (Math.random() - 0.5) * 40,
            y: oy + (Math.random() - 0.5) * 20,
            vx: Math.cos(angle) * speed,
            vy: Math.sin(angle) * speed,
            size: 5 + Math.random() * 9,
            rot: Math.random() * Math.PI * 2,
            vrot: (Math.random() - 0.5) * 7,
            color: HEART_COLORS[(Math.random() * HEART_COLORS.length) | 0],
            delay: Math.random() * 260,
        };
    });

    const GRAVITY = 900;   // px/s² — assez fort pour que la fontaine retombe vite
    const DRAG = 0.86;     // par seconde : freine surtout l'horizontale

    let start = 0;
    let last = 0;

    function frame(now) {
        if (!start) start = now;
        const elapsed = now - start;
        const dt = Math.min((now - (last || now)) / 1000, 0.05);
        last = now;

        ctx.clearRect(0, 0, window.innerWidth, window.innerHeight);

        // ── 1. Onde de choc ──
        for (let i = 0; i < RING_COUNT; i++) {
            const t = (elapsed - i * 130) / 900;
            if (t <= 0 || t >= 1) continue;
            const eased = 1 - Math.pow(1 - t, 3);   // expo.out
            ctx.beginPath();
            ctx.arc(ox, oy, eased * (window.innerWidth * 0.75), 0, Math.PI * 2);
            ctx.strokeStyle = `rgba(255,94,108,${(1 - t) * 0.55})`;
            ctx.lineWidth = (1 - t) * 6 + 1;
            ctx.stroke();
        }

        // ── 2. Flash d'impact (200 premières ms) ──
        if (elapsed < 200) {
            const a = (1 - elapsed / 200) * 0.5;
            const g = ctx.createRadialGradient(ox, oy, 0, ox, oy, 220);
            g.addColorStop(0, `rgba(255,220,190,${a})`);
            g.addColorStop(1, 'rgba(255,220,190,0)');
            ctx.fillStyle = g;
            ctx.fillRect(0, 0, window.innerWidth, window.innerHeight);
        }

        // ── 3. Fontaine de cœurs ──
        for (const h of hearts) {
            if (elapsed < h.delay) continue;

            h.vx *= Math.pow(DRAG, dt);
            h.vy += GRAVITY * dt;
            h.x += h.vx * dt;
            h.y += h.vy * dt;
            h.rot += h.vrot * dt;

            // Fondu sur le dernier tiers, pour éviter une disparition sèche.
            const life = (elapsed - h.delay) / (DURATION - h.delay);
            const alpha = life > 0.65 ? Math.max(0, 1 - (life - 0.65) / 0.35) : 1;
            if (alpha <= 0) continue;

            ctx.save();
            ctx.translate(h.x, h.y);
            ctx.rotate(h.rot);
            ctx.globalAlpha = alpha;
            ctx.fillStyle = h.color;
            heartPath(ctx, h.size);
            ctx.fill();
            ctx.restore();
        }

        if (elapsed < DURATION) {
            raf = requestAnimationFrame(frame);
        } else {
            cleanup();
        }
    }

    raf = requestAnimationFrame(frame);

    // Filet : +400 ms de marge sur la durée nominale. Si la boucle s'est
    // terminée normalement, cleanup a déjà annulé ce timer.
    safety = setTimeout(cleanup, DURATION + 400);

    // Un redimensionnement en pleine scène désaligne le canvas : on l'abandonne
    // plutôt que de tout recalculer pour 2 secondes d'animation.
    window.addEventListener('resize', cleanup, { once: true });

    return cleanup;
}

// Exposé en global : les vues Blade (script inline classique) l'appellent au
// moment où le popup s'ouvre.
window.ccPlayMatchScene = playMatchScene;
