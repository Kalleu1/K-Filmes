import gsap from 'gsap';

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

    let trailLen = 900;
    try {
        trailLen = trail.getTotalLength() || 900;
    } catch {
        trailLen = 900;
    }

    gsap.set(overlay, { opacity: 1 });
    gsap.set(trail, { strokeDasharray: trailLen, strokeDashoffset: trailLen, opacity: 0.9 });
    if (burst) {
        gsap.set(burst, { scale: 0.25, opacity: 0, svgOrigin: '450 129' });
    }

    // Silhueta pequena e distante cruzando horizontalmente de ponta a ponta como um jato
    gsap.set(dragon, { x: -70, y: 132, rotation: -1, scale: 0.72, opacity: 1 });
    gsap.set(nearWing, { scaleY: 1, svgOrigin: '0 0' });
    gsap.set(farWing, { scaleY: 0.85, svgOrigin: '0 0' });

    const tl = gsap.timeline({
        onComplete: () => onComplete?.(),
    });

    tl.to(dragon, {
        x: 970,
        y: 126,
        duration: 1.35,
        ease: 'power1.inOut',
    }, 0)
        .to(trail, {
            strokeDashoffset: 0,
            duration: 1.3,
            ease: 'power1.inOut',
        }, 0.04)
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
        tl.to(burst, { scale: 1.45, opacity: 0.85, duration: 0.22, ease: 'power2.out' }, 0.6)
            .to(burst, { scale: 2.1, opacity: 0, duration: 0.42, ease: 'power2.out' }, 0.82);
    }

    tl.to(trail, { opacity: 0, duration: 0.55, ease: 'power2.out' }, 1.15)
        .to(overlay, { opacity: 0, duration: 0.35, ease: 'power2.in' }, 1.65);
}
