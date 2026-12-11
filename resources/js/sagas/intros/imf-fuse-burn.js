import gsap from 'gsap';

export default function playImfFuseBurn(overlay, onComplete) {
    const svg = overlay.querySelector('.imf-fuse-svg');
    const burnPath = overlay.querySelector('.imf-fuse-burn');
    const trackPath = overlay.querySelector('.imf-fuse-track');
    const spark = overlay.querySelector('.imf-spark');

    if (!svg || !burnPath || !spark) {
        onComplete?.();
        return;
    }

    let totalLen = 620;
    try {
        totalLen = burnPath.getTotalLength() || 620;
    } catch {
        totalLen = 620;
    }

    gsap.set(overlay, { opacity: 1 });
    gsap.set(burnPath, { strokeDasharray: totalLen, strokeDashoffset: totalLen });
    if (trackPath) {
        gsap.set(trackPath, { strokeDasharray: totalLen, strokeDashoffset: 0 });
    }

    const state = { progress: 0 };
    const tl = gsap.timeline({
        onComplete: () => onComplete?.(),
    });

    tl.to(state, {
        progress: 1,
        duration: 1.95,
        ease: 'power1.inOut',
        onUpdate: () => {
            const point = typeof burnPath.getPointAtLength === 'function'
                ? burnPath.getPointAtLength(totalLen * state.progress)
                : null;
            const dash = totalLen * (1 - state.progress);

            burnPath.style.strokeDashoffset = String(dash);
            if (trackPath) {
                trackPath.style.strokeDashoffset = String(-totalLen * state.progress);
            }
            if (point) {
                spark.setAttribute('transform', `translate(${point.x.toFixed(1)}, ${point.y.toFixed(1)})`);
            }
        },
    })
        .to(spark, { scale: 1.85, duration: 0.22, ease: 'power2.out', transformOrigin: 'center center' }, 1.85)
        .to(overlay, { opacity: 0, scale: 1.06, duration: 0.55, ease: 'power2.in' }, 2.08);
}
