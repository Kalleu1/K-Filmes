import gsap from 'gsap';
import { DrawSVGPlugin } from 'gsap/DrawSVGPlugin';

gsap.registerPlugin(DrawSVGPlugin);

export default function playCitadelChromeWheel(overlay, onComplete) {
    const wheel = overlay.querySelector('.mm-wheel');
    const outerRim = overlay.querySelector('.mm-rim-outer');
    const spokes = overlay.querySelector('.mm-spokes');
    const skull = overlay.querySelector('.mm-skull');
    const leftFlame = overlay.querySelector('.mm-flame--left');
    const rightFlame = overlay.querySelector('.mm-flame--right');

    if (!wheel || !outerRim) {
        onComplete?.();
        return;
    }

    gsap.set(overlay, { autoAlpha: 1 });
    gsap.set(outerRim, { drawSVG: '0% 0%' });
    if (spokes) gsap.set(spokes, { drawSVG: '0% 0%' });
    gsap.set(wheel, { scale: 0.78, rotation: -48, svgOrigin: '190 150' });
    if (skull) gsap.set(skull, { scale: 0.4, autoAlpha: 0, svgOrigin: '190 146' });
    if (leftFlame) gsap.set(leftFlame, { scale: 0.2, autoAlpha: 0, svgOrigin: '132 152' });
    if (rightFlame) gsap.set(rightFlame, { scale: 0.2, autoAlpha: 0, svgOrigin: '248 152' });

    const tl = gsap.timeline({
        onComplete: () => onComplete?.(),
    });

    tl.to(outerRim, { drawSVG: '0% 100%', duration: 0.62, ease: 'power2.out' }, 0)
        .to(wheel, { scale: 1, rotation: 0, duration: 0.78, ease: 'back.out(1.6)' }, 0.08);

    if (spokes) {
        tl.to(spokes, { drawSVG: '0% 100%', duration: 0.45, ease: 'power2.out' }, 0.3);
    }

    if (skull) {
        tl.to(skull, { scale: 1, autoAlpha: 1, duration: 0.42, ease: 'back.out(2)' }, 0.44);
    }

    // Vibração bruta de ignição V8 + explosão lateral de fogo
    tl.to(wheel, {
        x: '+=2.5',
        y: '-=1.5',
        duration: 0.045,
        repeat: 9,
        yoyo: true,
        ease: 'none',
    }, 0.86);

    if (leftFlame && rightFlame) {
        tl.to([leftFlame, rightFlame], {
            scale: 1.22,
            autoAlpha: 0.96,
            duration: 0.32,
            ease: 'expo.out',
        }, 0.88)
            .to([leftFlame, rightFlame], {
                scale: 1.5,
                autoAlpha: 0,
                duration: 0.45,
                ease: 'power2.out',
            }, 1.24);
    }

    tl.to(overlay, {
        scale: 1.18,
        autoAlpha: 0,
        duration: 0.46,
        ease: 'power2.in',
    }, 1.56);
}
