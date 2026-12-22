import gsap from 'gsap';
import { DrawSVGPlugin } from 'gsap/DrawSVGPlugin';

gsap.registerPlugin(DrawSVGPlugin);

export default function playDragonScrollChi(overlay, onComplete) {
    const aura = overlay.querySelector('.kfp-aura');
    const outerRing = overlay.querySelector('.kfp-ring-outer');
    const innerRing = overlay.querySelector('.kfp-ring-inner');
    const yinYang = overlay.querySelector('.kfp-yinyang');
    const petalsGroup = overlay.querySelector('.kfp-petals');
    const petals = overlay.querySelectorAll('.kfp-petal');

    if (!outerRing || !yinYang) {
        onComplete?.();
        return;
    }

    gsap.set(overlay, { autoAlpha: 1 });
    gsap.set(outerRing, { drawSVG: '0% 0%' });
    if (innerRing) gsap.set(innerRing, { autoAlpha: 0, scale: 0.78, svgOrigin: '170 170' });
    if (aura) gsap.set(aura, { autoAlpha: 0, scale: 0.4, svgOrigin: '170 170' });
    gsap.set(yinYang, { autoAlpha: 0, scale: 0.45, rotation: -160, svgOrigin: '170 170' });
    if (petalsGroup) gsap.set(petalsGroup, { rotation: -45, svgOrigin: '170 170' });
    if (petals.length > 0) gsap.set(petals, { scale: 0, autoAlpha: 0, transformOrigin: '50% 50%' });

    const tl = gsap.timeline({
        onComplete: () => onComplete?.(),
    });

    tl.to(outerRing, { drawSVG: '0% 100%', duration: 0.78, ease: 'power2.inOut' }, 0)
        .to(yinYang, {
            autoAlpha: 1,
            scale: 1,
            rotation: 0,
            duration: 1.05,
            ease: 'power3.out',
        }, 0.14);

    if (innerRing) {
        tl.to(innerRing, {
            autoAlpha: 1,
            scale: 1,
            rotation: 60,
            duration: 0.95,
            ease: 'power2.out',
        }, 0.24);
    }

    if (aura) {
        tl.to(aura, { autoAlpha: 0.92, scale: 1.08, duration: 0.75, ease: 'power2.out' }, 0.32);
    }

    if (petals.length > 0) {
        tl.to(petals, {
            scale: 1,
            autoAlpha: 0.95,
            duration: 0.44,
            stagger: 0.055,
            ease: 'back.out(1.9)',
        }, 0.56);
    }

    if (petalsGroup) {
        tl.to(petalsGroup, {
            rotation: 38,
            scale: 1.12,
            duration: 1.15,
            ease: 'sine.inOut',
        }, 0.56);
    }

    tl.to(overlay, {
        scale: 1.14,
        autoAlpha: 0,
        duration: 0.55,
        ease: 'power2.in',
    }, 1.88);
}
