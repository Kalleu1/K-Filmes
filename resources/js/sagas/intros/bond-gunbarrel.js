import gsap from 'gsap';

export default function playBondGunbarrel(overlay, onComplete) {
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
