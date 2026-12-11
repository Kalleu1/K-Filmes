import gsap from 'gsap';

export default function playMatrixPills(overlay, onComplete) {
    const leftHand = overlay.querySelector('.mx-hand--left');
    const rightHand = overlay.querySelector('.mx-hand--right');
    const redPill = overlay.querySelector('.mx-pill--red');
    const bluePill = overlay.querySelector('.mx-pill--blue');
    const flash = overlay.querySelector('.mx-choice-flash');

    if (!leftHand || !rightHand || !redPill || !bluePill) {
        onComplete?.();
        return;
    }

    gsap.set(overlay, { opacity: 1 });
    gsap.set(leftHand, { x: -75, y: 14, opacity: 0 });
    gsap.set(rightHand, { x: 75, y: 14, opacity: 0 });
    gsap.set(redPill, { x: 174, y: 152, rotation: -14, scale: 0.82, opacity: 0 });
    gsap.set(bluePill, { x: 426, y: 152, rotation: 14, scale: 0.82, opacity: 0 });
    if (flash) {
        gsap.set(flash, { scale: 0.25, opacity: 0, svgOrigin: '170 148' });
    }

    const tl = gsap.timeline({
        onComplete: () => onComplete?.(),
    });

    tl.to([leftHand, rightHand], {
        x: 0,
        y: 0,
        opacity: 1,
        duration: 0.88,
        ease: 'power3.out',
    }, 0)
        .to(redPill, {
            scale: 1,
            opacity: 1,
            duration: 0.55,
            ease: 'back.out(1.6)',
        }, 0.42)
        .to(bluePill, {
            scale: 1,
            opacity: 1,
            duration: 0.55,
            ease: 'back.out(1.6)',
        }, 0.42)
        .to(leftHand, { y: -4, duration: 0.5, yoyo: true, repeat: 1, ease: 'sine.inOut' }, 1.0)
        .to(rightHand, { y: -4, duration: 0.5, yoyo: true, repeat: 1, ease: 'sine.inOut' }, 1.06)
        .to(rightHand, { opacity: 0.28, duration: 0.45, ease: 'power2.out' }, 1.58)
        .to(redPill, { scale: 1.24, y: 144, duration: 0.45, ease: 'power2.out' }, 1.58);

    if (flash) {
        tl.to(flash, { scale: 1.45, opacity: 0.92, duration: 0.35, ease: 'power2.out' }, 1.88)
            .to(flash, { scale: 2.1, opacity: 0, duration: 0.48, ease: 'power2.out' }, 2.2);
    }

    tl.to(overlay, { opacity: 0, duration: 0.52, ease: 'power2.in' }, 2.18);
}
