import gsap from 'gsap';

export default function playNublarAmber(overlay, onComplete) {
    const svg = overlay.querySelector('.gate-svg');
    const leftDoor = overlay.querySelector('.gate-door--left');
    const rightDoor = overlay.querySelector('.gate-door--right');
    const leftFlame = overlay.querySelector('.gate-flame--left');
    const rightFlame = overlay.querySelector('.gate-flame--right');
    const light = overlay.querySelector('.gate-light');

    if (!svg || !leftDoor || !rightDoor) {
        onComplete?.();
        return;
    }

    gsap.set(overlay, { opacity: 1 });
    gsap.set(svg, { scale: 0.94, opacity: 0, svgOrigin: '240 160' });
    gsap.set([leftDoor, rightDoor], { x: 0 });
    if (leftFlame) gsap.set(leftFlame, { x: 108, y: 126, scale: 0.4, opacity: 0 });
    if (rightFlame) gsap.set(rightFlame, { x: 372, y: 126, scale: 0.4, opacity: 0 });
    if (light) gsap.set(light, { scale: 0.45, opacity: 0, svgOrigin: '240 192' });

    const tl = gsap.timeline({
        onComplete: () => onComplete?.(),
    });

    tl.to(svg, { scale: 1, opacity: 1, duration: 0.58, ease: 'power2.out' }, 0);

    if (leftFlame && rightFlame) {
        tl.to([leftFlame, rightFlame], { scale: 1.05, opacity: 1, duration: 0.42, ease: 'back.out(1.6)' }, 0.25)
            .to([leftFlame, rightFlame], { scale: 0.9, duration: 0.18, repeat: 4, yoyo: true, ease: 'sine.inOut' }, 0.7);
    }

    if (light) {
        tl.to(light, { scale: 1.12, opacity: 0.95, duration: 0.95, ease: 'power2.out' }, 0.6);
    }

    tl.to(leftDoor, { x: -56, duration: 1.05, ease: 'power2.inOut' }, 0.58)
        .to(rightDoor, { x: 56, duration: 1.05, ease: 'power2.inOut' }, 0.58)
        .to(svg, { scale: 1.18, opacity: 0, duration: 0.62, ease: 'power2.in' }, 1.88);
}
