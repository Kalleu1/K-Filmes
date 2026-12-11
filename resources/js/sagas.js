import SagaWebGLRunner from './sagas/webgl-runner';
import { initSagaIntro } from './sagas/intro-orchestrator';
import { initSagaScrollChoreography, revealSagaHero } from './sagas/scroll-choreography';
import { initSagaOstPlayer } from './sagas/ost-player';

function initSagasPage() {
    const hubPage = document.querySelector('.sagas-hub-page');
    if (hubPage && hubPage.dataset.hubComplete === '1') {
        import('./sagas/hub-flip').then((m) => m.default(hubPage));
    }

    const page = document.querySelector('.saga-page');
    if (!page) return;

    const storageKey = 'sagas:glslDisabled';
    const glslToggleBtn = document.getElementById('btn-toggle-saga-glsl');
    const canvas = document.getElementById('saga-hero-canvas');
    const initialEnabled = localStorage.getItem(storageKey) !== '1';

    let runner = null;
    if (canvas) {
        runner = new SagaWebGLRunner(canvas, {
            shader: canvas.dataset.shader || 'cinema-grain',
            primaryRgb: canvas.dataset.primaryRgb || '234, 184, 72',
            secondaryRgb: canvas.dataset.secondaryRgb || '124, 168, 224',
            initialEnabled,
        });
    }

    if (glslToggleBtn && runner) {
        const syncToggleUi = (enabled) => {
            glslToggleBtn.classList.toggle('is-active', enabled);
            glslToggleBtn.setAttribute('aria-pressed', enabled ? 'true' : 'false');
            glslToggleBtn.setAttribute('title', enabled ? 'Pausar atmosfera visual' : 'Ativar atmosfera visual');
        };

        syncToggleUi(initialEnabled);

        glslToggleBtn.addEventListener('click', () => {
            const nextState = !runner.isEnabled;
            runner.setEnabled(nextState);
            localStorage.setItem(storageKey, nextState ? '0' : '1');
            syncToggleUi(nextState);
        });
    }

    const hasActiveIntro = initSagaIntro(page, initialEnabled, () => {
        revealSagaHero(page);
    });
    const mm = initSagaScrollChoreography(page, runner, { deferHeroReveal: hasActiveIntro });
    initSagaOstPlayer(page, runner);

    window.addEventListener('pagehide', (event) => {
        runner?.pause();
        if (!event.persisted) {
            mm?.revert();
            runner?.destroy();
        }
    });

    window.addEventListener('pageshow', (event) => {
        if (event.persisted && runner?.isEnabled) {
            runner.start();
        }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initSagasPage);
} else {
    initSagasPage();
}
