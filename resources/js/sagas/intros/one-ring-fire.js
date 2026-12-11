import gsap from 'gsap';
import { DrawSVGPlugin } from 'gsap/DrawSVGPlugin';

gsap.registerPlugin(DrawSVGPlugin);

export default function playOneRingFire(overlay, onComplete) {
    const svg = overlay.querySelector('.one-ring-svg');
    const band = overlay.querySelector('.ring-band');
    const glow = overlay.querySelector('.ring-glow');
    const fireStroke = overlay.querySelector('.ring-fire-stroke');
    const runes = overlay.querySelector('.ring-runes');
    const runePaths = overlay.querySelectorAll('.ring-runes path');

    if (!svg || !band || !fireStroke || !runes) {
        onComplete?.();
        return;
    }

    gsap.set(overlay, { opacity: 1 });
    gsap.set(band, { scale: 0.78, rotation: -18, opacity: 0, svgOrigin: '170 170' });
    gsap.set(runes, { opacity: 1, scale: 1, svgOrigin: '170 170' });
    gsap.set(fireStroke, { drawSVG: '0% 0%', opacity: 0.95 });
    if (runePaths.length > 0) {
        gsap.set(runePaths, { drawSVG: '0% 0%', opacity: 0 });
    }
    if (glow) {
        gsap.set(glow, { scale: 0.65, opacity: 0, svgOrigin: '170 170' });
    }

    const tl = gsap.timeline({
        onComplete: () => onComplete?.(),
    });

    tl.to(band, { scale: 1, rotation: 0, opacity: 1, duration: 0.82, ease: 'power3.out' }, 0)
        .to(fireStroke, { drawSVG: '0% 100%', duration: 1.05, ease: 'power2.inOut' }, 0.25)
        .to(fireStroke, { drawSVG: '100% 100%', opacity: 0, duration: 0.52, ease: 'power1.out' }, 1.32);

    if (runePaths.length > 0) {
        tl.to(runePaths, {
            drawSVG: '0% 100%',
            opacity: 1,
            duration: 0.58,
            stagger: 0.06,
            ease: 'power2.out',
        }, 0.45);
    }

    if (glow) {
        tl.to(glow, { scale: 1.14, opacity: 0.96, duration: 0.82, ease: 'power2.out' }, 0.45);
    }

    tl.to(svg, { scale: 1.1, opacity: 0, duration: 0.6, ease: 'power2.in' }, 1.95);
}
