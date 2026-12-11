import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import SagaWebGLStage from './sagas/webgl-stage';

gsap.registerPlugin(ScrollTrigger);

function initSagaLab() {
    const page = document.querySelector('.saga-lab-page');
    if (!page) return;

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const canvas = document.getElementById('saga-hero-canvas');
    const hero = page.querySelector('.saga-hero');
    const shaderToggleBtn = document.getElementById('btn-toggle-shader');
    const shaderBadge = document.getElementById('saga-shader-status');

    // 1. WebGL GLSL Stage
    let stage = null;
    if (canvas) {
        stage = new SagaWebGLStage(canvas, {
            shader: canvas.dataset.shader || 'lumos-mist',
            primaryRgb: canvas.dataset.primaryRgb || '234, 184, 72',
            secondaryRgb: canvas.dataset.secondaryRgb || '124, 168, 224',
            onStatusChange: (status) => {
                if (!shaderBadge) return;
                const labels = {
                    active: 'GLSL Ativo',
                    'static-reduced-motion': 'Movimento Reduzido',
                    'paused-by-user': 'GLSL Pausado',
                    'fallback-no-webgl': 'Sem WebGL',
                };
                shaderBadge.textContent = labels[status] || status;
            },
        });
    }

    if (shaderToggleBtn && stage) {
        let enabled = true;
        shaderToggleBtn.addEventListener('click', () => {
            enabled = !enabled;
            stage.setEnabled(enabled);
            shaderToggleBtn.classList.toggle('active', enabled);
            shaderToggleBtn.setAttribute('aria-pressed', enabled ? 'true' : 'false');
            const label = shaderToggleBtn.querySelector('span');
            if (label) {
                label.textContent = enabled ? 'Shader GLSL: ON' : 'Shader GLSL: OFF';
            }
        });
    }

    // 2. GSAP + ScrollTrigger Choreography
    if (!reducedMotion) {
        const heroItems = page.querySelectorAll('[data-hero-animate]');
        if (heroItems.length > 0) {
            gsap.fromTo(
                heroItems,
                { y: 22, opacity: 0 },
                {
                    y: 0,
                    opacity: 1,
                    duration: 0.85,
                    stagger: 0.09,
                    ease: 'power3.out',
                    clearProps: 'transform',
                }
            );
        }

        if (hero) {
            const backdropImg = hero.querySelector('.saga-hero-backdrop');
            ScrollTrigger.create({
                trigger: hero,
                start: 'top top',
                end: 'bottom top',
                scrub: true,
                onUpdate: (self) => {
                    if (stage) {
                        stage.setScrollProgress(self.progress);
                    }
                    if (backdropImg) {
                        gsap.set(backdropImg, {
                            yPercent: self.progress * 14,
                            scale: 1.04 + self.progress * 0.06,
                        });
                    }
                },
            });
        }

        const railFill = page.querySelector('.saga-timeline-rail-fill');
        const timeline = page.querySelector('.saga-timeline');
        if (railFill && timeline) {
            gsap.fromTo(
                railFill,
                { scaleY: 0 },
                {
                    scaleY: 1,
                    ease: 'none',
                    scrollTrigger: {
                        trigger: timeline,
                        start: 'top 75%',
                        end: 'bottom 80%',
                        scrub: 0.4,
                    },
                }
            );
        }

        const chapters = page.querySelectorAll('.saga-chapter-item');
        chapters.forEach((item) => {
            gsap.fromTo(
                item,
                { y: 26, opacity: 0 },
                {
                    y: 0,
                    opacity: 1,
                    duration: 0.65,
                    ease: 'power2.out',
                    clearProps: 'transform',
                    scrollTrigger: {
                        trigger: item,
                        start: 'top 88%',
                        once: true,
                    },
                }
            );
        });
    }

    // 3. Corner Soundtrack Toggle (100% on-demand, zero autoplay, no crossOrigin)
    const ostBtn = document.getElementById('btn-saga-ost');
    const ostAudio = document.getElementById('saga-ost-audio');
    if (ostBtn && ostAudio) {
        let isPlaying = false;
        let fadeTimer = null;
        let energyRaf = null;

        const stopAudioPulse = () => {
            if (energyRaf !== null) {
                cancelAnimationFrame(energyRaf);
                energyRaf = null;
            }
            if (stage) {
                stage.setAudioEnergy(0);
            }
        };

        const startAudioPulse = () => {
            if (!stage || energyRaf !== null) return;
            const start = performance.now();
            const tick = (now) => {
                if (!isPlaying) return;
                const t = (now - start) / 1000;
                const pulse = 0.35 + 0.35 * Math.sin(t * 2.8) + 0.2 * Math.sin(t * 6.1);
                stage.setAudioEnergy(Math.max(0, Math.min(1, pulse)));
                energyRaf = requestAnimationFrame(tick);
            };
            energyRaf = requestAnimationFrame(tick);
        };

        const fadeVolumeTo = (target, durationMs, onDone) => {
            if (fadeTimer) clearInterval(fadeTimer);
            const steps = 15;
            const interval = Math.max(16, Math.floor(durationMs / steps));
            const startVol = ostAudio.volume;
            const delta = (target - startVol) / steps;
            let count = 0;

            fadeTimer = setInterval(() => {
                count += 1;
                ostAudio.volume = Math.max(0, Math.min(1, startVol + delta * count));
                if (count >= steps) {
                    clearInterval(fadeTimer);
                    fadeTimer = null;
                    ostAudio.volume = target;
                    if (onDone) onDone();
                }
            }, interval);
        };

        const updateBtnState = (playing) => {
            isPlaying = playing;
            ostBtn.classList.toggle('is-playing', playing);
            ostBtn.setAttribute('aria-pressed', playing ? 'true' : 'false');
            const statusText = ostBtn.querySelector('.ost-status-text');
            if (statusText) {
                statusText.textContent = playing ? 'Tocando tema' : 'Ouvir tema';
            }
        };

        ostAudio.addEventListener('ended', () => {
            updateBtnState(false);
            stopAudioPulse();
        });

        ostBtn.addEventListener('click', async () => {
            if (!isPlaying) {
                try {
                    ostAudio.volume = 0;
                    await ostAudio.play();
                    updateBtnState(true);
                    fadeVolumeTo(0.75, 550);
                    startAudioPulse();
                } catch (err) {
                    console.warn('Não foi possível reproduzir o tema:', err);
                    updateBtnState(false);
                    stopAudioPulse();
                }
            } else {
                updateBtnState(false);
                stopAudioPulse();
                fadeVolumeTo(0, 350, () => {
                    ostAudio.pause();
                });
            }
        });
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initSagaLab);
} else {
    initSagaLab();
}
