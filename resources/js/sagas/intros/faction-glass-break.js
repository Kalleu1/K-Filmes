import gsap from 'gsap';

export default function playFactionGlassBreak(overlay, onComplete) {
    const svg = overlay.querySelector('.divergent-svg');
    const ring = overlay.querySelector('.div-ring');
    const nodes = overlay.querySelectorAll('.div-node');
    const cracks = overlay.querySelectorAll('.div-crack');
    const glow = overlay.querySelector('.div-impact-glow');

    if (!svg || !ring || cracks.length === 0) {
        onComplete?.();
        return;
    }

    gsap.set(overlay, { opacity: 1 });
    gsap.set(ring, { scale: 0.8, opacity: 0, svgOrigin: '210 160' });
    if (nodes.length > 0) {
        gsap.set(nodes, { scale: 0.2, opacity: 0, transformOrigin: 'center center' });
    }
    if (glow) {
        gsap.set(glow, { scale: 0.2, opacity: 0, svgOrigin: '210 160' });
    }

    cracks.forEach((crack) => {
        let len = 180;
        try {
            len = crack.getTotalLength() || 180;
        } catch {
            len = 180;
        }
        gsap.set(crack, { strokeDasharray: len, strokeDashoffset: len, opacity: 0.95 });
    });

    const tl = gsap.timeline({
        onComplete: () => onComplete?.(),
    });

    tl.to(ring, { scale: 1, opacity: 1, duration: 0.55, ease: 'power2.out' }, 0);

    if (nodes.length > 0) {
        tl.to(nodes, { scale: 1, opacity: 1, stagger: 0.08, duration: 0.34, ease: 'back.out(1.7)' }, 0.2);
    }

    if (glow) {
        tl.to(glow, { scale: 1.25, opacity: 0.95, duration: 0.32, ease: 'power2.out' }, 0.85)
            .to(glow, { scale: 1.55, opacity: 0.35, duration: 0.5, ease: 'power2.out' }, 1.18);
    }

    tl.to(cracks, {
        strokeDashoffset: 0,
        duration: 0.52,
        stagger: 0.03,
        ease: 'power3.out',
    }, 0.88)
        .to(svg, { x: 4, duration: 0.05, repeat: 3, yoyo: true, ease: 'none' }, 0.92)
        .to(svg, { scale: 1.12, opacity: 0, duration: 0.55, ease: 'power2.in' }, 1.82);
}
