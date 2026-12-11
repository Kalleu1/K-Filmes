import gsap from 'gsap';

export default function playLightsaberIgnition(overlay, onComplete) {
    const hilt = overlay.querySelector('.saber-hilt');
    const blade = overlay.querySelector('.saber-blade');
    const flash = overlay.querySelector('.saber-flash');

    if (!hilt || !blade) {
        onComplete?.();
        return;
    }

    gsap.set(overlay, { opacity: 1 });
    gsap.set(hilt, { x: -24, opacity: 0 });
    gsap.set(blade, { scaleX: 0, opacity: 0, svgOrigin: '160 80' });
    if (flash) {
        gsap.set(flash, { scale: 0.2, opacity: 0, svgOrigin: '164 80' });
    }

    const tl = gsap.timeline({
        onComplete: () => onComplete?.(),
    });

    tl.to(hilt, { x: 0, opacity: 1, duration: 0.45, ease: 'power2.out' }, 0);

    if (flash) {
        tl.to(flash, { scale: 1.5, opacity: 1, duration: 0.16, ease: 'power2.out' }, 0.42)
            .to(flash, { scale: 0.85, opacity: 0.35, duration: 0.4, ease: 'power2.out' }, 0.58);
    }

    tl.to(blade, {
        scaleX: 1,
        opacity: 1,
        duration: 0.36,
        ease: 'power3.out',
    }, 0.44)
        .to(blade, {
            opacity: 0.88,
            duration: 0.12,
            repeat: 4,
            yoyo: true,
            ease: 'sine.inOut',
        }, 0.85)
        .to(overlay, {
            opacity: 0,
            scale: 1.05,
            duration: 0.55,
            ease: 'power2.in',
        }, 1.82);
}
