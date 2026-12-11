import gsap from 'gsap';
import { CustomEase } from 'gsap/CustomEase';
import { CustomWiggle } from 'gsap/CustomWiggle';

gsap.registerPlugin(CustomEase, CustomWiggle);

export default function playNublarAmber(overlay, onComplete) {
    const svg = overlay.querySelector('.gate-svg');
    const leftDoor = overlay.querySelector('.gate-door--left');
    const rightDoor = overlay.querySelector('.gate-door--right');
    const leftFlame = overlay.querySelector('.gate-flame--left');
    const rightFlame = overlay.querySelector('.gate-flame--right');
    const light = overlay.querySelector('.gate-light');

    if (!svg || !leftDoor || !rightDoor) {
        onComplete?.();
        return;
    }

    const trexTremor = CustomWiggle.create('trexTremor', { wiggles: 6, type: 'easeOut' });

    gsap.set(overlay, { opacity: 1 });
    gsap.set(svg, { scale: 0.94, opacity: 0, svgOrigin: '240 160' });
    gsap.set([leftDoor, rightDoor], { x: 0 });
    if (leftFlame) gsap.set(leftFlame, { x: 108, y: 126, scale: 0.4, opacity: 0 });
    if (rightFlame) gsap.set(rightFlame, { x: 372, y: 126, scale: 0.4, opacity: 0 });
    if (light) gsap.set(light, { scale: 0.45, opacity: 0, svgOrigin: '240 192' });

    const tl = gsap.timeline({
        onComplete: () => onComplete?.(),
    });

    tl.to(svg, { scale: 1, opacity: 1, duration: 0.52, ease: 'power2.out' }, 0)
        // Dois impactos sísmicos pesados simulando passos do T-Rex antes do portão abrir
        .to(svg, { y: 4.5, duration: 0.34, ease: trexTremor }, 0.22)
        .to(svg, { y: 5.5, duration: 0.36, ease: trexTremor }, 0.64);

    if (leftFlame && rightFlame) {
        tl.to([leftFlame, rightFlame], { scale: 1.08, opacity: 1, duration: 0.38, ease: 'back.out(1.6)' }, 0.24)
            .to([leftFlame, rightFlame], { scale: 0.88, duration: 0.18, repeat: 4, yoyo: true, ease: 'sine.inOut' }, 0.68);
    }

    if (light) {
        tl.to(light, { scale: 1.15, opacity: 0.96, duration: 0.95, ease: 'power2.out' }, 0.72);
    }

    tl.to(leftDoor, { x: -56, duration: 1.02, ease: 'power2.inOut' }, 0.72)
        .to(rightDoor, { x: 56, duration: 1.02, ease: 'power2.inOut' }, 0.72)
        .to(svg, { scale: 1.18, opacity: 0, duration: 0.6, ease: 'power2.in' }, 1.98);
}
