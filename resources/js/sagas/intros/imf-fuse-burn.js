import gsap from 'gsap';
import { DrawSVGPlugin } from 'gsap/DrawSVGPlugin';
import { MotionPathPlugin } from 'gsap/MotionPathPlugin';

gsap.registerPlugin(DrawSVGPlugin, MotionPathPlugin);

export default function playImfFuseBurn(overlay, onComplete) {
    const svg = overlay.querySelector('.imf-fuse-svg');
    const burnPath = overlay.querySelector('.imf-fuse-burn');
    const trackPath = overlay.querySelector('.imf-fuse-track');
    const spark = overlay.querySelector('.imf-spark');

    if (!svg || !burnPath || !spark) {
        onComplete?.();
        return;
    }

    gsap.set(overlay, { opacity: 1 });
    gsap.set(burnPath, { drawSVG: '0% 0%', opacity: 1 });
    if (trackPath) {
        gsap.set(trackPath, { drawSVG: '0% 100%' });
    }
    gsap.set(spark, { scale: 1, opacity: 1 });

    const tl = gsap.timeline({
        onComplete: () => onComplete?.(),
    });

    if (trackPath) {
        tl.to(trackPath, {
            drawSVG: '100% 100%',
            duration: 1.92,
            ease: 'power1.inOut',
        }, 0);
    }

    tl.to(burnPath, { drawSVG: '0% 24%', duration: 0.44, ease: 'power1.in' }, 0)
        .to(burnPath, { drawSVG: '76% 100%', duration: 1.24, ease: 'none' }, 0.44)
        .to(burnPath, { drawSVG: '100% 100%', duration: 0.28, ease: 'power1.out' }, 1.68)
        .to(spark, {
            duration: 1.92,
            ease: 'power1.inOut',
            motionPath: {
                path: burnPath,
                align: burnPath,
                alignOrigin: [0.5, 0.5],
            },
        }, 0)
        .to(spark, { scale: 1.95, duration: 0.22, ease: 'power2.out', transformOrigin: 'center center' }, 1.84)
        .to(overlay, { opacity: 0, scale: 1.06, duration: 0.52, ease: 'power2.in' }, 2.04);
}
