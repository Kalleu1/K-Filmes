import gsap from 'gsap';

function playMockingjayWings(overlay, onComplete) {
    const emblem = overlay.querySelector('.mj-emblem');
    const ring = overlay.querySelector('.mj-ring');
    const innerRing = overlay.querySelector('.mj-ring-inner');
    const arrow = overlay.querySelector('.mj-arrow');
    const body = overlay.querySelector('.mj-body');
    const leftWing = overlay.querySelector('.mj-wing--left');
    const rightWing = overlay.querySelector('.mj-wing--right');

    if (!emblem || !ring || !leftWing || !rightWing) {
        onComplete?.();
        return;
    }

    gsap.set(overlay, { opacity: 1 });
    gsap.set(emblem, { scale: 0.9, opacity: 0.95 });
    gsap.set([innerRing, arrow, body], { opacity: 0, scale: 0.85, svgOrigin: '160 160' });
    gsap.set(leftWing, { opacity: 0, scale: 0.42, rotation: 46, svgOrigin: '160 168' });
    gsap.set(rightWing, { opacity: 0, scale: 0.42, rotation: -46, svgOrigin: '160 168' });

    const tl = gsap.timeline({
        onComplete: () => onComplete?.(),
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

function playImfFuseBurn(overlay, onComplete) {
    const svg = overlay.querySelector('.imf-fuse-svg');
    const burnPath = overlay.querySelector('.imf-fuse-burn');
    const trackPath = overlay.querySelector('.imf-fuse-track');
    const spark = overlay.querySelector('.imf-spark');

    if (!svg || !burnPath || !spark) {
        onComplete?.();
        return;
    }

    let totalLen = 620;
    try {
        totalLen = burnPath.getTotalLength() || 620;
    } catch {
        totalLen = 620;
    }

    gsap.set(overlay, { opacity: 1 });
    gsap.set(burnPath, { strokeDasharray: totalLen, strokeDashoffset: totalLen });
    if (trackPath) {
        gsap.set(trackPath, { strokeDasharray: totalLen, strokeDashoffset: 0 });
    }

    const state = { progress: 0 };
    const tl = gsap.timeline({
        onComplete: () => onComplete?.(),
    });

    tl.to(state, {
        progress: 1,
        duration: 1.95,
        ease: 'power1.inOut',
        onUpdate: () => {
            const dash = totalLen * (1 - state.progress);
            burnPath.style.strokeDashoffset = String(dash);
            if (trackPath) {
                trackPath.style.strokeDashoffset = String(-totalLen * state.progress);
            }
            if (typeof burnPath.getPointAtLength === 'function') {
                const pt = burnPath.getPointAtLength(totalLen * state.progress);
                spark.setAttribute('transform', `translate(${pt.x.toFixed(1)}, ${pt.y.toFixed(1)})`);
            }
        },
    })
        .to(spark, { scale: 1.85, duration: 0.22, ease: 'power2.out', transformOrigin: 'center center' }, 1.85)
        .to(overlay, { opacity: 0, scale: 1.06, duration: 0.55, ease: 'power2.in' }, 2.08);
}

function playBondGunbarrel(overlay, onComplete) {
    const svg = overlay.querySelector('.bond-gunbarrel-svg');
    const rifling = overlay.querySelector('.bond-rifling');
    const iris = overlay.querySelector('.bond-iris');

    if (!svg || !rifling || !iris) {
        onComplete?.();
        return;
    }

    gsap.set(overlay, { opacity: 1 });
    gsap.set(svg, { x: '-34vw', opacity: 0.2, scale: 0.88 });
    gsap.set(rifling, { rotation: -22, svgOrigin: '160 160' });
    gsap.set(iris, { scale: 0.85, svgOrigin: '160 160' });

    const tl = gsap.timeline({
        onComplete: () => onComplete?.(),
    });

    tl.to(svg, {
        x: '0vw',
        opacity: 1,
        scale: 1,
        duration: 1.15,
        ease: 'power3.out',
    })
        .to(rifling, { rotation: 18, duration: 1.3, ease: 'power2.out' }, 0.1)
        .to(iris, { scale: 1.18, duration: 0.38, ease: 'back.out(1.7)' }, 1.18)
        .to(svg, { scale: 2.3, opacity: 0, duration: 0.72, ease: 'power2.in' }, 1.85);
}

const INTRO_PLAYERS = {
    'mockingjay-wings': playMockingjayWings,
    'imf-fuse-burn': playImfFuseBurn,
    'bond-gunbarrel': playBondGunbarrel,
};

export function initSagaIntro(page, initialEnabled = true, onComplete = null) {
    if (!page) return false;
    const hero = page.querySelector('.saga-hero');
    const overlay = page.querySelector('[data-saga-intro]');
    if (!overlay) {
        hero?.classList.remove('is-intro-active');
        return false;
    }

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const introName = overlay.dataset.sagaIntro;
    const player = INTRO_PLAYERS[introName];

    if (!initialEnabled || reducedMotion || !player) {
        overlay.remove();
        hero?.classList.remove('is-intro-active');
        return false;
    }

    hero?.classList.add('is-intro-active');

    let finished = false;
    const finish = () => {
        if (finished) return;
        finished = true;
        overlay.remove();
        if (typeof onComplete === 'function') {
            onComplete();
        } else {
            hero?.classList.remove('is-intro-active');
        }
    };

    try {
        player(overlay, finish);
    } catch {
        finish();
        return false;
    }

    return true;
}
