import gsap from 'gsap';

export default function playSparrowCompass(overlay, onComplete) {
    const dial = overlay.querySelector('.compass-dial');
    const needle = overlay.querySelector('.compass-needle');
    const glow = overlay.querySelector('.compass-glow');

    if (!dial || !needle) {
        onComplete?.();
        return;
    }

    gsap.set(overlay, { opacity: 1 });
    gsap.set(dial, { scale: 0.78, opacity: 0, svgOrigin: '160 160' });
    gsap.set(needle, { rotation: -290, scale: 0.75, opacity: 0, svgOrigin: '160 160' });
    if (glow) {
        gsap.set(glow, { scale: 0.55, opacity: 0, svgOrigin: '160 160' });
    }

    const tl = gsap.timeline({
        onComplete: () => onComplete?.(),
    });

    tl.to(dial, { scale: 1, opacity: 1, duration: 0.65, ease: 'power3.out' }, 0)
        .to(needle, { opacity: 1, scale: 1, duration: 0.4, ease: 'power2.out' }, 0.15)
        .to(needle, { rotation: 465, duration: 0.88, ease: 'power2.inOut' }, 0.2)
        .to(needle, { rotation: 318, duration: 0.45, ease: 'sine.inOut' }, 1.08)
        .to(needle, { rotation: 360, duration: 0.42, ease: 'back.out(1.6)' }, 1.53);

    if (glow) {
        tl.to(glow, { scale: 1.08, opacity: 0.82, duration: 0.65, ease: 'power2.out' }, 0.35)
            .to(glow, { scale: 1.24, opacity: 0.96, duration: 0.36, ease: 'sine.out' }, 1.55);
    }

    tl.to(overlay, { opacity: 0, scale: 1.08, duration: 0.52, ease: 'power2.in' }, 1.98);
}
