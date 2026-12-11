import gsap from 'gsap';

export default function playBatSignal(overlay, onComplete) {
    const beam = overlay.querySelector('.bat-beam');
    const disc = overlay.querySelector('.bat-disc');
    const emblem = overlay.querySelector('.bat-emblem');

    if (!beam || !disc || !emblem) {
        onComplete?.();
        return;
    }

    gsap.set(overlay, { opacity: 1 });
    gsap.set(beam, { opacity: 0, rotation: -18, scaleY: 0.65, svgOrigin: '56 340' });
    gsap.set(disc, { opacity: 0, scale: 0.5, x: -45, svgOrigin: '210 148' });
    gsap.set(emblem, { opacity: 0, scale: 0.6, x: -45, svgOrigin: '210 148' });

    const tl = gsap.timeline({
        onComplete: () => onComplete?.(),
    });

    tl.to(beam, { opacity: 0.95, rotation: 0, scaleY: 1, duration: 0.92, ease: 'power2.out' }, 0)
        .to(disc, { opacity: 0.96, scale: 1.06, x: 0, duration: 0.9, ease: 'power2.out' }, 0.15)
        .to(emblem, { opacity: 1, scale: 1.06, x: 0, duration: 0.65, ease: 'power3.out' }, 0.55)
        .to([disc, emblem], { scale: 1.12, duration: 0.45, ease: 'sine.inOut' }, 1.3)
        .to(overlay, { opacity: 0, duration: 0.58, ease: 'power2.in' }, 1.92);
}
