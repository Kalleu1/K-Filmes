import gsap from 'gsap';

function playMockingjayWings(overlay) {
    const emblem = overlay.querySelector('.mj-emblem');
    const ring = overlay.querySelector('.mj-ring');
    const innerRing = overlay.querySelector('.mj-ring-inner');
    const arrow = overlay.querySelector('.mj-arrow');
    const body = overlay.querySelector('.mj-body');
    const leftWing = overlay.querySelector('.mj-wing--left');
    const rightWing = overlay.querySelector('.mj-wing--right');

    if (!emblem || !ring || !leftWing || !rightWing) {
        overlay.remove();
        return;
    }

    gsap.set(overlay, { opacity: 1 });
    gsap.set(emblem, { scale: 0.9, opacity: 0.95 });
    gsap.set([innerRing, arrow, body], { opacity: 0, scale: 0.85, svgOrigin: '160 160' });
    gsap.set(leftWing, { opacity: 0, scale: 0.42, rotation: 46, svgOrigin: '160 168' });
    gsap.set(rightWing, { opacity: 0, scale: 0.42, rotation: -46, svgOrigin: '160 168' });

    const tl = gsap.timeline({
        onComplete: () => overlay.remove(),
    });

    tl.to(ring, {
        strokeDashoffset: 0,
        duration: 0.72,
        ease: 'power2.out',
    })
        .to(innerRing, { opacity: 1, scale: 1, duration: 0.45, ease: 'power2.out' }, 0.25)
        .to([body, arrow], { opacity: 1, scale: 1, duration: 0.48, stagger: 0.08, ease: 'back.out(1.6)' }, 0.35)
        .to([leftWing, rightWing], {
            opacity: 1,
            scale: 1,
            rotation: 0,
            duration: 0.95,
            ease: 'power3.out',
        }, 0.55)
        .to(emblem, {
            scale: 1.07,
            duration: 0.45,
            ease: 'sine.out',
        }, 1.38)
        .to(overlay, {
            y: -18,
            scale: 1.14,
            opacity: 0,
            duration: 0.75,
            ease: 'power2.in',
        }, 2.18);
}

const INTRO_PLAYERS = {
    'mockingjay-wings': playMockingjayWings,
};

export function initSagaIntro(page, initialEnabled = true) {
    if (!page) return;
    const overlay = page.querySelector('[data-saga-intro]');
    if (!overlay) return;

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!initialEnabled || reducedMotion) {
        overlay.remove();
        return;
    }

    const introName = overlay.dataset.sagaIntro;
    const player = INTRO_PLAYERS[introName];
    if (!player) {
        overlay.remove();
        return;
    }

    player(overlay);
}
