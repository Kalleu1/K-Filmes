import gsap from 'gsap';
import { DrawSVGPlugin } from 'gsap/DrawSVGPlugin';

gsap.registerPlugin(DrawSVGPlugin);

export default function playNostromoMotionTracker(overlay, onComplete) {
    const border = overlay.querySelector('.at-cone-border');
    const arcs = overlay.querySelectorAll('.at-arc');
    const sweep = overlay.querySelector('.at-sweep');
    const blip = overlay.querySelector('.at-blip');
    const blipRing = overlay.querySelector('.at-blip-ring');

    if (!border || !sweep || !blip) {
        onComplete?.();
        return;
    }

    gsap.set(overlay, { autoAlpha: 1 });
    gsap.set(border, { drawSVG: '0% 0%', fillOpacity: 0 });
    gsap.set(arcs, { autoAlpha: 0 });
    gsap.set(sweep, { rotation: -36, autoAlpha: 0, svgOrigin: '170 244' });
    gsap.set(blip, { x: 8, y: 0, autoAlpha: 0 });
    if (blipRing) gsap.set(blipRing, { scale: 0.4, autoAlpha: 0.9, svgOrigin: '188 108' });

    const tl = gsap.timeline({
        onComplete: () => onComplete?.(),
    });

    tl.to(border, { drawSVG: '0% 100%', duration: 0.48, ease: 'power2.out' }, 0)
        .to(border, { fillOpacity: 1, duration: 0.3 }, 0.25)
        .to(arcs, { autoAlpha: 1, duration: 0.3, stagger: 0.08 }, 0.22)
        .to(sweep, { autoAlpha: 1, duration: 0.15 }, 0.32)
        .to(sweep, { rotation: 36, duration: 0.62, ease: 'sine.inOut' }, 0.32)
        .to(sweep, { rotation: -34, duration: 0.58, ease: 'sine.inOut' }, 0.94)
        .to(sweep, { rotation: 34, duration: 0.54, ease: 'sine.inOut' }, 1.52);

    // Três pings do contato Xenomorfo fechando distância até o sensor!
    tl.set(blip, { x: 8, y: 0, autoAlpha: 1 }, 0.62)
        .fromTo(blipRing, { scale: 0.35, autoAlpha: 0.95 }, { scale: 1.55, autoAlpha: 0, duration: 0.42, ease: 'power2.out' }, 0.62)
        .to(blip, { autoAlpha: 0.25, duration: 0.18 }, 0.92)
        .set(blip, { x: -8, y: 46, autoAlpha: 1 }, 1.18)
        .fromTo(blipRing, { scale: 0.35, autoAlpha: 0.95 }, { scale: 1.8, autoAlpha: 0, duration: 0.38, ease: 'power2.out' }, 1.18)
        .to(blip, { autoAlpha: 0.3, duration: 0.14 }, 1.46)
        .set(blip, { x: -16, y: 92, autoAlpha: 1 }, 1.68)
        .fromTo(blipRing, { scale: 0.4, autoAlpha: 1 }, { scale: 2.3, autoAlpha: 0, duration: 0.36, ease: 'power2.out' }, 1.68)
        .to(overlay, {
            scale: 1.12,
            autoAlpha: 0,
            duration: 0.42,
            ease: 'power2.in',
        }, 2.02);
}
