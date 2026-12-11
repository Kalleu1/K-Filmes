import gsap from 'gsap';
import { DrawSVGPlugin } from 'gsap/DrawSVGPlugin';
import { MotionPathPlugin } from 'gsap/MotionPathPlugin';

gsap.registerPlugin(DrawSVGPlugin, MotionPathPlugin);

export default function playNightFuryFlight(overlay, onComplete) {
    const dragon = overlay.querySelector('.nf-dragon');
    const nearWing = overlay.querySelector('.nf-wing--near');
    const farWing = overlay.querySelector('.nf-wing--far');
    const trail = overlay.querySelector('.nf-trail');
    const burst = overlay.querySelector('.nf-plasma-burst');

    if (!dragon || !nearWing || !farWing || !trail) {
        onComplete?.();
        return;
    }

    gsap.set(overlay, { opacity: 1 });
    gsap.set(trail, { drawSVG: '0% 0%', opacity: 0.92 });
    if (burst) {
        gsap.set(burst, { scale: 0.25, opacity: 0, svgOrigin: '450 129' });
    }

    // Mantém a silhueta pequena e distante estilo jato percorrendo o arco rasante
    gsap.set(dragon, { scale: 0.72, opacity: 1 });
    gsap.set(nearWing, { scaleY: 1, svgOrigin: '0 0' });
    gsap.set(farWing, { scaleY: 0.85, svgOrigin: '0 0' });

    const tl = gsap.timeline({
        onComplete: () => onComplete?.(),
    });

    tl.to(dragon, {
        duration: 1.38,
        ease: 'power1.inOut',
        motionPath: {
            path: trail,
            align: trail,
            alignOrigin: [0.5, 0.5],
            autoRotate: true,
        },
    }, 0)
        .to(trail, { drawSVG: '0% 30%', duration: 0.36, ease: 'power1.in' }, 0)
        .to(trail, { drawSVG: '70% 100%', duration: 0.88, ease: 'none' }, 0.36)
        .to(trail, { drawSVG: '100% 100%', opacity: 0, duration: 0.32, ease: 'power1.out' }, 1.24)
        .to(nearWing, {
            scaleY: -0.78,
            duration: 0.19,
            repeat: 5,
            yoyo: true,
            ease: 'sine.inOut',
        }, 0.02)
        .to(farWing, {
            scaleY: -0.72,
            duration: 0.19,
            repeat: 5,
            yoyo: true,
            ease: 'sine.inOut',
        }, 0.06);

    if (burst) {
        tl.to(burst, { scale: 1.45, opacity: 0.85, duration: 0.22, ease: 'power2.out' }, 0.62)
            .to(burst, { scale: 2.1, opacity: 0, duration: 0.42, ease: 'power2.out' }, 0.84);
    }

    tl.to(overlay, { opacity: 0, duration: 0.34, ease: 'power2.in' }, 1.56);
}
