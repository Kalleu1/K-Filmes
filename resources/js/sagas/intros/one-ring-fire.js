import gsap from 'gsap';

export default function playOneRingFire(overlay, onComplete) {
    const svg = overlay.querySelector('.one-ring-svg');
    const band = overlay.querySelector('.ring-band');
    const glow = overlay.querySelector('.ring-glow');
    const fireStroke = overlay.querySelector('.ring-fire-stroke');
    const runes = overlay.querySelector('.ring-runes');

    if (!svg || !band || !fireStroke || !runes) {
        onComplete?.();
        return;
    }

    gsap.set(overlay, { opacity: 1 });
    gsap.set(band, { scale: 0.78, rotation: -18, opacity: 0, svgOrigin: '170 170' });
    gsap.set(runes, { opacity: 0, scale: 0.92, svgOrigin: '170 170' });
    gsap.set(fireStroke, { strokeDasharray: 604, strokeDashoffset: 604, opacity: 0.95 });
    if (glow) {
        gsap.set(glow, { scale: 0.65, opacity: 0, svgOrigin: '170 170' });
    }

    const tl = gsap.timeline({
        onComplete: () => onComplete?.(),
    });

    tl.to(band, { scale: 1, rotation: 0, opacity: 1, duration: 0.85, ease: 'power3.out' }, 0)
        .to(fireStroke, { strokeDashoffset: 0, duration: 1.15, ease: 'power2.inOut' }, 0.3)
        .to(runes, { opacity: 1, scale: 1, duration: 0.72, ease: 'power2.out' }, 0.55);

    if (glow) {
        tl.to(glow, { scale: 1.12, opacity: 0.95, duration: 0.8, ease: 'power2.out' }, 0.48);
    }

    tl.to(fireStroke, { opacity: 0, duration: 0.45, ease: 'power1.out' }, 1.55)
        .to(svg, { scale: 1.1, opacity: 0, duration: 0.62, ease: 'power2.in' }, 1.92);
}
