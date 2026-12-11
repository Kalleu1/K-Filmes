import gsap from 'gsap';

export default function playLumosSpell(overlay, onComplete) {
    const arc = overlay.querySelector('.lumos-arc');
    const halo = overlay.querySelector('.lumos-halo');
    const star = overlay.querySelector('.lumos-star');
    const sparks = overlay.querySelectorAll('.lumos-sparks circle');

    if (!arc || !halo || !star) {
        onComplete?.();
        return;
    }

    let arcLen = 280;
    try {
        arcLen = arc.getTotalLength() || 280;
    } catch {
        arcLen = 280;
    }

    gsap.set(overlay, { opacity: 1 });
    gsap.set(arc, { strokeDasharray: arcLen, strokeDashoffset: arcLen, opacity: 0.95 });
    gsap.set(halo, { scale: 0.15, opacity: 0, svgOrigin: '210 158' });
    gsap.set(star, { scale: 0.1, rotation: -24, opacity: 0, svgOrigin: '210 158' });
    if (sparks.length > 0) {
        gsap.set(sparks, { scale: 0, opacity: 0, transformOrigin: 'center center' });
    }

    const tl = gsap.timeline({
        onComplete: () => onComplete?.(),
    });

    tl.to(arc, { strokeDashoffset: 0, duration: 0.72, ease: 'power2.out' }, 0)
        .to(arc, { opacity: 0, duration: 0.45, ease: 'power1.out' }, 0.85)
        .to(halo, { scale: 1.25, opacity: 0.95, duration: 0.72, ease: 'power3.out' }, 0.55)
        .to(star, { scale: 1.08, rotation: 0, opacity: 1, duration: 0.62, ease: 'back.out(1.7)' }, 0.6)
        .to(sparks, { scale: 1.35, opacity: 1, stagger: 0.06, duration: 0.42, ease: 'power2.out' }, 0.72)
        .to([halo, star], { scale: 1.45, opacity: 0, duration: 0.65, ease: 'power2.in' }, 1.68)
        .to(overlay, { opacity: 0, duration: 0.48, ease: 'power2.in' }, 1.85);
}
