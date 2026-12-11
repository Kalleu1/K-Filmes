import gsap from 'gsap';
import { DrawSVGPlugin } from 'gsap/DrawSVGPlugin';
import { MotionPathPlugin } from 'gsap/MotionPathPlugin';

gsap.registerPlugin(DrawSVGPlugin, MotionPathPlugin);

export default function playLumosSpell(overlay, onComplete) {
    const arc = overlay.querySelector('.lumos-arc');
    const wandTip = overlay.querySelector('.lumos-wand-tip');
    const halo = overlay.querySelector('.lumos-halo');
    const star = overlay.querySelector('.lumos-star');
    const sparks = overlay.querySelectorAll('.lumos-sparks circle');

    if (!arc || !halo || !star) {
        onComplete?.();
        return;
    }

    gsap.set(overlay, { opacity: 1 });
    gsap.set(arc, { drawSVG: '0% 0%', opacity: 0.95 });
    gsap.set(halo, { scale: 0.15, opacity: 0, svgOrigin: '210 158' });
    gsap.set(star, { scale: 0.1, rotation: -24, opacity: 0, svgOrigin: '210 158' });
    if (wandTip) {
        gsap.set(wandTip, { scale: 1, opacity: 1 });
    }
    if (sparks.length > 0) {
        gsap.set(sparks, { scale: 0, opacity: 0, transformOrigin: 'center center' });
    }

    const tl = gsap.timeline({
        onComplete: () => onComplete?.(),
    });

    tl.to(arc, { drawSVG: '0% 44%', duration: 0.36, ease: 'power1.in' }, 0)
        .to(arc, { drawSVG: '100% 100%', opacity: 0, duration: 0.44, ease: 'power1.out' }, 0.36);

    if (wandTip) {
        tl.to(wandTip, {
            duration: 0.72,
            ease: 'power2.inOut',
            motionPath: {
                path: arc,
                align: arc,
                alignOrigin: [0.5, 0.5],
            },
        }, 0)
            .to(wandTip, { scale: 2.2, opacity: 0, duration: 0.2, ease: 'power2.out' }, 0.68);
    }

    tl.to(halo, { scale: 1.25, opacity: 0.95, duration: 0.72, ease: 'power3.out' }, 0.62)
        .to(star, { scale: 1.08, rotation: 0, opacity: 1, duration: 0.62, ease: 'back.out(1.7)' }, 0.66)
        .to(sparks, { scale: 1.35, opacity: 1, stagger: 0.06, duration: 0.42, ease: 'power2.out' }, 0.76)
        .to([halo, star], { scale: 1.45, opacity: 0, duration: 0.65, ease: 'power2.in' }, 1.72)
        .to(overlay, { opacity: 0, duration: 0.48, ease: 'power2.in' }, 1.9);
}
