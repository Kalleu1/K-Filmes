export function initSagaOstPlayer(page, runner) {
    const ostBtn = page?.querySelector('#btn-saga-ost');
    const ostAudio = page?.querySelector('#saga-ost-audio');
    if (!ostBtn || !ostAudio) return;

    let isPlaying = false;
    let fadeTimer = null;
    let energyRaf = null;

    const stopAudioPulse = () => {
        if (energyRaf !== null) {
            cancelAnimationFrame(energyRaf);
            energyRaf = null;
        }
        runner?.setAudioEnergy(0);
    };

    const startAudioPulse = () => {
        if (!runner || energyRaf !== null) return;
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
                onDone?.();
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
                console.warn('Não foi possível reproduzir o tema da saga:', err);
                updateBtnState(false);
                stopAudioPulse();
            }
        } else {
            updateBtnState(false);
            stopAudioPulse();
            fadeVolumeTo(0, 350, () => ostAudio.pause());
        }
    });
}
