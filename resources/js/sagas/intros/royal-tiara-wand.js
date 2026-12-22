import gsap from 'gsap';
import { DrawSVGPlugin } from 'gsap/DrawSVGPlugin';

gsap.registerPlugin(DrawSVGPlugin);

export default function playRoyalTiaraWand(overlay, onComplete) {
    const halo = overlay.querySelector('.bt-halo');
    const ribbon = overlay.querySelector('.bt-ribbon');
    const crownArch = overlay.querySelector('.bt-crown-arch');
    const heart = overlay.querySelector('.bt-gem-heart');
    const topGem = overlay.querySelector('.bt-gem-top');
    const sparks = overlay.querySelectorAll('.bt-spark');

    if (!crownArch || !ribbon) {
        onComplete?.();
        return;
    }

    gsap.set(overlay, { autoAlpha: 1 });
    gsap.set(ribbon, { drawSVG: '50% 50%', autoAlpha: 1 });
    gsap.set(crownArch, { drawSVG: '0% 0%', fillOpacity: 0 });
    if (halo) gsap.set(halo, { scale: 0.45, autoAlpha: 0, svgOrigin: '180 142' });
    if (heart) gsap.set(heart, { scale: 0, autoAlpha: 0, svgOrigin: '180 134' });
    if (topGem) gsap.set(topGem, { scale: 0, autoAlpha: 0, svgOrigin: '180 74' });
    if (sparks.length > 0) {
        gsap.set(sparks, { scale: 0, rotation: -35, autoAlpha: 0, transformOrigin: '50% 50%' });
    }

    const tl = gsap.timeline({
        onComplete: () => onComplete?.(),
    });

    if (halo) {
        tl.to(halo, { scale: 1.05, autoAlpha: 0.9, duration: 0.75, ease: 'power2.out' }, 0.05);
    }

    tl.to(ribbon, { drawSVG: '0% 100%', duration: 0.62, ease: 'power2.out' }, 0)
        .to(crownArch, { drawSVG: '0% 100%', duration: 0.82, ease: 'power2.inOut' }, 0.16)
        .to(crownArch, { fillOpacity: 1, duration: 0.4, ease: 'sine.out' }, 0.78);

    if (heart) {
        tl.to(heart, { scale: 1, autoAlpha: 1, duration: 0.46, ease: 'back.out(2)' }, 0.64);
    }
    if (topGem) {
        tl.to(topGem, { scale: 1, autoAlpha: 1, duration: 0.38, ease: 'back.out(2)' }, 0.82);
    }
    if (sparks.length > 0) {
        tl.to(sparks, {
            scale: 1,
            rotation: 0,
            autoAlpha: 1,
            duration: 0.48,
            stagger: 0.07,
            ease: 'back.out(2.2)',
        }, 0.76)
            .to(sparks, {
                scale: 1.18,
                autoAlpha: 0.72,
                duration: 0.32,
                yoyo: true,
                repeat: 1,
                ease: 'sine.inOut',
            }, 1.24);
    }

    tl.to(overlay, {
        y: -14,
        scale: 1.08,
        autoAlpha: 0,
        duration: 0.55,
        ease: 'power2.in',
    }, 1.9);
}
