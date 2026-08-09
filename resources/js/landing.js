/**
 * Animations de la landing (home.blade.php).
 *
 * GSAP + ScrollTrigger sont désormais importés depuis node_modules et bundlés
 * par Vite, au lieu d'être chargés depuis cdnjs. On gagne la version verrouillée
 * par package-lock, le tree-shaking, et surtout : plus de script tiers à
 * autoriser dans la CSP.
 *
 * Le code ci-dessous conserve ses garde-fous d'origine (`prefers-reduced-motion`,
 * fallback si GSAP manque) : le « waouh » ne doit jamais coûter l'accessibilité.
 */
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

// Les blocs d'animation ci-dessous testent `window.gsap` (héritage du chargement
// CDN) : on garde l'API globale plutôt que de réécrire chaque test.
window.gsap = gsap;
window.ScrollTrigger = ScrollTrigger;

function initLanding() {
const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const supportsHover = window.matchMedia('(hover: hover)').matches;

if (prefersReducedMotion) {
    document.querySelectorAll('.reveal, .scale-in').forEach(el => el.classList.add('is-visible'));
    return;
}

if (window.gsap && window.ScrollTrigger) {
    gsap.registerPlugin(ScrollTrigger);
    gsap.config({ nullTargetWarn: false });

    // ── Reveal — replaces IntersectionObserver, scrubbed easing ──
    gsap.utils.toArray('.reveal').forEach((el) => {
        const i = parseFloat(el.style.getPropertyValue('--i')) || 0;
        gsap.to(el, {
            opacity: 1,
            y: 0,
            duration: 0.9,
            delay: Math.min(i * 0.06, 0.4),
            ease: 'expo.out',
            scrollTrigger: { trigger: el, start: 'top 88%', toggleActions: 'play none none none' },
        });
    });

    gsap.utils.toArray('.scale-in').forEach((el) => {
        gsap.to(el, {
            opacity: 1,
            scale: 1,
            duration: 1.1,
            ease: 'expo.out',
            scrollTrigger: { trigger: el, start: 'top 85%' },
        });
    });

    // ── Hero parallax: orbs scrub with scroll ──
    gsap.utils.toArray('[data-parallax]').forEach((orb) => {
        const speed = parseFloat(orb.dataset.parallax) || 0.3;
        gsap.to(orb, {
            y: () => -window.innerHeight * speed,
            ease: 'none',
            scrollTrigger: {
                trigger: '#hero', start: 'top top', end: 'bottom top', scrub: 0.6,
            },
        });
    });

    // ── Phone: lifts + scales subtly during hero scroll ──
    const phoneTarget = document.querySelector('[data-parallax-tilt]');
    if (phoneTarget) {
        gsap.to(phoneTarget, {
            y: -60, scale: 0.94, ease: 'none',
            scrollTrigger: {
                trigger: '#hero', start: 'top top', end: 'bottom top', scrub: 0.5,
            },
        });
    }

    // ── Sticky cards: scale + opacity drive ──
    gsap.utils.toArray('.sticky-card').forEach((card) => {
        gsap.fromTo(card,
            { opacity: 0.3, scale: 0.94 },
            {
                opacity: 1, scale: 1, ease: 'power2.out',
                scrollTrigger: { trigger: card, start: 'top 80%', end: 'top 40%', scrub: true },
            },
        );
    });

    // ── Number tickers (stats) ──
    gsap.utils.toArray('.ticker').forEach((el) => {
        const target = el.textContent.trim();
        const num = parseInt(target.replace(/[^\d]/g, ''), 10);
        if (!Number.isFinite(num)) return;
        const suffix = target.replace(/[\d\s]/g, '');
        const obj = { v: 0 };
        gsap.to(obj, {
            v: num,
            duration: 1.6,
            ease: 'power3.out',
            onUpdate: () => { el.textContent = Math.round(obj.v).toLocaleString('fr-FR') + suffix; },
            scrollTrigger: { trigger: el, start: 'top 90%', once: true },
        });
    });

    // ── Word-reveal hero (keynote-style line drop-in) ──
    gsap.utils.toArray('.word-reveal > span').forEach((span, i) => {
        gsap.to(span, {
            y: 0,
            duration: 1,
            delay: 0.1 + i * 0.08,
            ease: 'expo.out',
        });
    });

    // ── Phone tilt on cursor (3D) ──
    if (phoneTarget && supportsHover) {
        const inner = phoneTarget.querySelector('.phone-wrap');
        const qx = gsap.quickTo(inner, 'rotationY', { duration: 0.6, ease: 'expo.out' });
        const qy = gsap.quickTo(inner, 'rotationX', { duration: 0.6, ease: 'expo.out' });
        phoneTarget.addEventListener('mousemove', (e) => {
            const rect = phoneTarget.getBoundingClientRect();
            const cx = rect.left + rect.width / 2;
            const cy = rect.top + rect.height / 2;
            qx(((e.clientX - cx) / rect.width) * 12);
            qy(((e.clientY - cy) / rect.height) * -10);
        });
        phoneTarget.addEventListener('mouseleave', () => { qx(0); qy(0); });
        gsap.set(inner, { transformPerspective: 1000, transformStyle: 'preserve-3d' });
    }

    // ── Magnetic CTA buttons ──
    if (supportsHover) {
        document.querySelectorAll('.cc-btn-primary').forEach((btn) => {
            btn.classList.add('magnetic');
            const qx = gsap.quickTo(btn, 'x', { duration: 0.5, ease: 'expo.out' });
            const qy = gsap.quickTo(btn, 'y', { duration: 0.5, ease: 'expo.out' });
            btn.addEventListener('mousemove', (e) => {
                const r = btn.getBoundingClientRect();
                qx((e.clientX - r.left - r.width / 2) * 0.25);
                qy((e.clientY - r.top - r.height / 2) * 0.35);
            });
            btn.addEventListener('mouseleave', () => { qx(0); qy(0); });
        });
    }
} else {
    // Fallback if GSAP fails to load
    document.querySelectorAll('.reveal, .scale-in').forEach(el => el.classList.add('is-visible'));
}

// ── Cursor spotlight (vanilla, doesn't need GSAP) ──
if (supportsHover) {
    document.querySelectorAll('.spotlight-host').forEach((host) => {
        host.addEventListener('mousemove', (e) => {
            const r = host.getBoundingClientRect();
            host.style.setProperty('--mx', (e.clientX - r.left) + 'px');
            host.style.setProperty('--my', (e.clientY - r.top) + 'px');
        });
    });
}

// ── Navbar scroll-state (frosted glass when scrolled) ────
const navbar = document.getElementById('navbar');
if (navbar) {
    const onScroll = () => {
        if (window.scrollY > 20) {
            navbar.style.background = 'rgba(7,5,18,0.78)';
            navbar.style.backdropFilter = 'blur(24px)';
            navbar.style.webkitBackdropFilter = 'blur(24px)';
            navbar.style.borderBottomColor = 'rgba(255,255,255,0.06)';
        } else {
            navbar.style.background = 'rgba(7,5,18,0)';
            navbar.style.backdropFilter = 'none';
            navbar.style.webkitBackdropFilter = 'none';
            navbar.style.borderBottomColor = 'transparent';
        }
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
}
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initLanding);
} else {
    initLanding();
}
