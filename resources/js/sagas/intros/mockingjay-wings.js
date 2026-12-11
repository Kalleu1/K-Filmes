import gsap from 'gsap';
import { DrawSVGPlugin } from 'gsap/DrawSVGPlugin';
import { MorphSVGPlugin } from 'gsap/MorphSVGPlugin';

gsap.registerPlugin(DrawSVGPlugin, MorphSVGPlugin);

export default function playMockingjayWings(overlay, onComplete) {
    const emblem = overlay.querySelector('.mj-emblem');
    const ring = overlay.querySelector('.mj-ring');
    const innerRing = overlay.querySelector('.mj-ring-inner');
    const arrow = overlay.querySelector('.mj-arrow');
    const body = overlay.querySelector('.mj-body');
    const bodyPath = overlay.querySelector('.mj-body-path');
    const eye = overlay.querySelector('.mj-eye');
    const flameSeed = overlay.querySelector('#mj-flame-seed');
    const leftWing = overlay.querySelector('.mj-wing--left');
    const rightWing = overlay.querySelector('.mj-wing--right');

    if (!emblem || !ring || !leftWing || !rightWing) {
        onComplete?.();
        return;
    }

    const finalBodyD = bodyPath?.getAttribute('d') || null;
    const seedD = flameSeed?.getAttribute('d') || null;

    gsap.set(overlay, { opacity: 1 });
    gsap.set(emblem, { scale: 0.9, opacity: 0.95 });
    gsap.set(ring, { drawSVG: '0% 0%' });
    gsap.set([innerRing, arrow], { opacity: 0, scale: 0.85, svgOrigin: '160 160' });
    gsap.set(leftWing, { opacity: 0, scale: 0.42, rotation: 46, svgOrigin: '160 168' });
    gsap.set(rightWing, { opacity: 0, scale: 0.42, rotation: -46, svgOrigin: '160 168' });

    if (bodyPath && finalBodyD && seedD) {
        bodyPath.setAttribute('d', seedD);
        gsap.set(body, { opacity: 0, scale: 0.75, svgOrigin: '160 160' });
        if (eye) gsap.set(eye, { opacity: 0 });
    } else if (body) {
        gsap.set(body, { opacity: 0, scale: 0.85, svgOrigin: '160 160' });
    }

    const tl = gsap.timeline({
        onComplete: () => onComplete?.(),
    });

    tl.to(ring, {
        drawSVG: '0% 100%',
        duration: 0.72,
        ease: 'power2.out',
    }, 0)
        .to(innerRing, { opacity: 1, scale: 1, duration: 0.45, ease: 'power2.out' }, 0.22);

    if (bodyPath && finalBodyD && seedD) {
        tl.to(body, { opacity: 1, scale: 1, duration: 0.3, ease: 'power2.out' }, 0.16)
            .to(bodyPath, {
                morphSVG: { shape: finalBodyD, type: 'rotational' },
                duration: 0.56,
                ease: 'power2.inOut',
            }, 0.26);
        if (eye) {
            tl.to(eye, { opacity: 1, duration: 0.2 }, 0.68);
        }
    } else if (body) {
        tl.to(body, { opacity: 1, scale: 1, duration: 0.45, ease: 'back.out(1.6)' }, 0.32);
    }

    tl.to(arrow, { opacity: 1, scale: 1, duration: 0.45, ease: 'back.out(1.6)' }, 0.42)
        .to([leftWing, rightWing], {
            opacity: 1,
            scale: 1,
            rotation: 0,
            duration: 0.95,
            ease: 'power3.out',
        }, 0.58)
        .to(emblem, {
            scale: 1.07,
            duration: 0.45,
            ease: 'sine.out',
        }, 1.42)
        .to(overlay, {
            y: -18,
            scale: 1.14,
            opacity: 0,
            duration: 0.75,
            ease: 'power2.in',
        }, 2.2);
}
