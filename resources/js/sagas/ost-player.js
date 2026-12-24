export function initSagaOstPlayer(page, runner) {
    const ostBtn = page?.querySelector('#btn-saga-ost');
    const ostAudio = page?.querySelector('#saga-ost-audio');
    if (!ostBtn || !ostAudio) return null;

    const defaultLabel = ostBtn.dataset.defaultLabel || 'Tema';
    let isPlaying = false;
    let fadeTimer = null;
    let errorResetTimer = null;
    let energyRaf = null;

    const clearFadeTimer = () => {
        if (fadeTimer) {
            clearInterval(fadeTimer);
            fadeTimer = null;
        }
    };

    const stopAudioPulse = () => {
        if (energyRaf !== null) {
            cancelAnimationFrame(energyRaf);
            energyRaf = null;
        }
        runner?.setAudioEnergy(0);
    };

    const startAudioPulse = () => {
        if (!runner || energyRaf !== null) return;
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

        const start = performance.now();
        const tick = (now) => {
            if (!isPlaying) return;
            const t = (now - start) / 1000;
            const pulse = 0.35 + 0.35 * Math.sin(t * 2.8) + 0.2 * Math.sin(t * 6.1);
            runner.setAudioEnergy(Math.max(0, Math.min(1, pulse)));
            energyRaf = requestAnimationFrame(tick);
        };
        energyRaf = requestAnimationFrame(tick);
    };

    const fadeVolumeTo = (target, durationMs, onDone) => {
        clearFadeTimer();
        const steps = 15;
        const interval = Math.max(16, Math.floor(durationMs / steps));
        const startVol = ostAudio.volume;
        const delta = (target - startVol) / steps;
        let count = 0;

        fadeTimer = setInterval(() => {
            count += 1;
            ostAudio.volume = Math.max(0, Math.min(1, startVol + delta * count));
            if (count >= steps) {
                clearFadeTimer();
                ostAudio.volume = target;
                onDone?.();
            }
        }, interval);
    };

    const updateBtnState = (playing) => {
        isPlaying = playing;
        ostBtn.classList.remove('is-error');
        ostBtn.classList.toggle('is-playing', playing);
        ostBtn.setAttribute('aria-pressed', playing ? 'true' : 'false');
        ostBtn.setAttribute('title', playing ? `Pausar tema: ${defaultLabel}` : `Tocar tema: ${defaultLabel}`);
        const statusText = ostBtn.querySelector('.ost-status-text');
        if (statusText) {
            statusText.textContent = defaultLabel;
        }
    };

    const showPlaybackError = () => {
        clearFadeTimer();
        stopAudioPulse();
        isPlaying = false;
        ostBtn.classList.remove('is-playing');
        ostBtn.classList.add('is-error');
        ostBtn.setAttribute('aria-pressed', 'false');

        const statusText = ostBtn.querySelector('.ost-status-text');
        if (statusText) {
            statusText.textContent = 'Indisponível';
        }

        if (errorResetTimer) {
            window.clearTimeout(errorResetTimer);
        }
        errorResetTimer = window.setTimeout(() => {
            ostBtn.classList.remove('is-error');
            if (!isPlaying && statusText) {
                statusText.textContent = defaultLabel;
            }
        }, 3000);
    };

    ostAudio.addEventListener('ended', () => {
        updateBtnState(false);
        stopAudioPulse();
    });

    ostAudio.addEventListener('error', () => {
        showPlaybackError();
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
                console.warn('Não foi possível reproduzir o tema da saga:', err);
                showPlaybackError();
            }
        } else {
            updateBtnState(false);
            stopAudioPulse();
            fadeVolumeTo(0, 320, () => ostAudio.pause());
        }
    });

    return () => {
        clearFadeTimer();
        if (errorResetTimer) {
            window.clearTimeout(errorResetTimer);
            errorResetTimer = null;
        }
        stopAudioPulse();
        if (!ostAudio.paused) {
            ostAudio.pause();
        }
        updateBtnState(false);
    };
}
