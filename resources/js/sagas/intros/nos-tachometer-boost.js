import gsap from 'gsap';
import { DrawSVGPlugin } from 'gsap/DrawSVGPlugin';

gsap.registerPlugin(DrawSVGPlugin);

export default function playNosTachometerBoost(overlay, onComplete) {
    const activeArc = overlay.querySelector('.nos-dial-active');
    const needle = overlay.querySelector('.nos-needle');
    const shiftLight = overlay.querySelector('.nos-shift-light');
    const plumes = overlay.querySelectorAll('.nos-plume');

    if (!activeArc || !needle) {
        onComplete?.();
        return;
    }

    gsap.set(overlay, { autoAlpha: 1 });
    gsap.set(activeArc, { drawSVG: '0% 0%' });
    gsap.set(needle, { rotation: -122, svgOrigin: '210 158' });
    if (shiftLight) gsap.set(shiftLight, { scale: 0.8, autoAlpha: 0.25, svgOrigin: '210 86' });
    if (plumes.length > 0) {
        gsap.set(plumes[0], { scaleX: 0, autoAlpha: 0, svgOrigin: '128 188' });
        if (plumes[1]) gsap.set(plumes[1], { scaleX: 0, autoAlpha: 0, svgOrigin: '292 188' });
    }

    const tl = gsap.timeline({
        onComplete: () => onComplete?.(),
    });

    // Aceleração 1ª -> 2ª -> Redline + Disparo de Nitro
    tl.to(needle, { rotation: 18, duration: 0.42, ease: 'power2.out' }, 0)
        .to(activeArc, { drawSVG: '0% 56%', duration: 0.42, ease: 'power2.out' }, 0)
        .to(needle, { rotation: -14, duration: 0.14, ease: 'power1.inOut' }, 0.42)
        .to(activeArc, { drawSVG: '0% 44%', duration: 0.14, ease: 'power1.inOut' }, 0.42)
        .to(needle, { rotation: 120, duration: 0.56, ease: 'power3.inOut' }, 0.56)
        .to(activeArc, { drawSVG: '0% 100%', duration: 0.56, ease: 'power3.inOut' }, 0.56)
        .to(needle, {
            rotation: 113,
            duration: 0.06,
            repeat: 5,
            yoyo: true,
            ease: 'none',
        }, 1.12);

    if (shiftLight) {
        tl.to(shiftLight, {
            scale: 1.85,
            autoAlpha: 1,
            fill: '#ffffff',
            duration: 0.16,
            ease: 'power2.out',
        }, 1.08);
    }

    if (plumes.length > 0) {
        tl.to(plumes, {
            scaleX: 1.18,
            autoAlpha: 0.95,
            duration: 0.34,
            ease: 'expo.out',
        }, 1.1)
            .to(plumes, {
                scaleX: 1.45,
                autoAlpha: 0,
                duration: 0.42,
                ease: 'power2.out',
            }, 1.44);
    }

    tl.to(overlay, {
        scale: 1.18,
        autoAlpha: 0,
        duration: 0.45,
        ease: 'power3.in',
    }, 1.62);
}
