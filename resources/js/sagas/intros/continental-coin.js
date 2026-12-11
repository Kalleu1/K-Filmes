import gsap from 'gsap';

export default function playContinentalCoin(overlay, onComplete) {
    const disc = overlay.querySelector('.coin-disc');
    const halo = overlay.querySelector('.coin-neon-halo');
    const sheen = overlay.querySelector('.coin-sheen');

    if (!disc) {
        onComplete?.();
        return;
    }

    gsap.set(overlay, { opacity: 1 });
    gsap.set(disc, { scale: 0.72, scaleX: 1, opacity: 0, svgOrigin: '160 160' });
    if (halo) gsap.set(halo, { scale: 0.5, opacity: 0, svgOrigin: '160 160' });
    if (sheen) gsap.set(sheen, { opacity: 0.1 });

    const tl = gsap.timeline({
        onComplete: () => onComplete?.(),
    });

    if (halo) {
        tl.to(halo, { scale: 1.08, opacity: 0.9, duration: 0.65, ease: 'power2.out' }, 0);
    }

    tl.to(disc, { scale: 1, opacity: 1, duration: 0.45, ease: 'back.out(1.5)' }, 0)
        .to(disc, { scaleX: 0.08, duration: 0.22, ease: 'power1.in' }, 0.48)
        .to(disc, { scaleX: 1, duration: 0.24, ease: 'power1.out' }, 0.7)
        .to(disc, { scaleX: 0.08, duration: 0.2, ease: 'power1.in' }, 0.98)
        .to(disc, { scaleX: 1, duration: 0.26, ease: 'power2.out' }, 1.18);

    if (sheen) {
        tl.to(sheen, { opacity: 0.75, duration: 0.22, ease: 'power2.out' }, 1.44)
            .to(sheen, { opacity: 0.18, duration: 0.28, ease: 'power1.out' }, 1.66);
    }

    tl.to(overlay, { opacity: 0, scale: 1.1, duration: 0.52, ease: 'power2.in' }, 1.88);
}
