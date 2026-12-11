import gsap from 'gsap';

export default function playArrakisEclipse(overlay, onComplete) {
    const corona = overlay.querySelector('.dune-corona');
    const disc = overlay.querySelector('.dune-disc');
    const ring = overlay.querySelector('.dune-ring');
    const eyes = overlay.querySelector('.dune-eyes');
    const horizon = overlay.querySelector('.dune-horizon');

    if (!corona || !disc || !ring || !eyes) {
        onComplete?.();
        return;
    }

    gsap.set(overlay, { opacity: 1 });
    gsap.set(corona, { scale: 0.4, opacity: 0, svgOrigin: '240 136' });
    gsap.set(disc, { x: -34, scale: 0.92, opacity: 0, svgOrigin: '240 136' });
    gsap.set(ring, { scale: 0.86, opacity: 0, svgOrigin: '240 136' });
    gsap.set(eyes, { opacity: 0, scale: 0.78, svgOrigin: '240 136' });
    if (horizon) {
        gsap.set(horizon, { opacity: 0, y: 18 });
    }

    const tl = gsap.timeline({
        onComplete: () => onComplete?.(),
    });

    if (horizon) {
        tl.to(horizon, { opacity: 1, y: 0, duration: 0.7, ease: 'power2.out' }, 0);
    }

    tl.to(corona, { scale: 1.08, opacity: 0.96, duration: 0.9, ease: 'power2.out' }, 0.05)
        .to(disc, { x: 0, scale: 1, opacity: 1, duration: 1.0, ease: 'power3.out' }, 0.12)
        .to(ring, { scale: 1, opacity: 0.92, duration: 0.72, ease: 'power2.out' }, 0.45)
        .to(eyes, { opacity: 1, scale: 1.05, duration: 0.55, ease: 'back.out(1.5)' }, 0.88)
        .to(corona, { scale: 1.24, opacity: 0.72, duration: 0.55, ease: 'sine.out' }, 1.25)
        .to(overlay, { opacity: 0, scale: 1.06, duration: 0.6, ease: 'power2.in' }, 1.88);
}
