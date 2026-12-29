import SagaWebGLRunner from './sagas/webgl-runner';
import { initSagaIntro } from './sagas/intro-orchestrator';
import { initSagaScrollChoreography, revealSagaHero } from './sagas/scroll-choreography';
import { initSagaOstPlayer } from './sagas/ost-player';

function initSagaRatingCurve(page) {
    const curveSection = page.querySelector('[data-saga-curve]');
    if (!curveSection) return;

    const points = Array.from(curveSection.querySelectorAll('[data-curve-point]'));
    const romanEl = curveSection.querySelector('[data-curve-inspector-roman]');
    const titleEl = curveSection.querySelector('[data-curve-inspector-title]');
    const ratingEl = curveSection.querySelector('[data-curve-inspector-rating]');
    const ratingValueEl = curveSection.querySelector('[data-curve-inspector-rating-value]');

    const selectPoint = (target) => {
        if (!target) return;
        points.forEach((pt) => {
            const active = pt === target;
            pt.classList.toggle('is-selected', active);
            pt.setAttribute('aria-pressed', active ? 'true' : 'false');
        });

        if (romanEl && target.dataset.roman) {
            romanEl.textContent = target.dataset.roman;
        }
        if (titleEl && target.dataset.title) {
            titleEl.textContent = target.dataset.title;
        }
        if (target.dataset.rating) {
            if (ratingValueEl) {
                ratingValueEl.textContent = target.dataset.rating;
            } else if (ratingEl) {
                ratingEl.textContent = target.dataset.rating;
            }
        }
    };

    points.forEach((pt, idx) => {
        pt.addEventListener('pointerenter', () => selectPoint(pt));
        pt.addEventListener('click', () => selectPoint(pt));
        pt.addEventListener('focus', () => selectPoint(pt));
        pt.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                selectPoint(pt);
            } else if (event.key === 'ArrowRight' && points[idx + 1]) {
                event.preventDefault();
                points[idx + 1].focus();
            } else if (event.key === 'ArrowLeft' && points[idx - 1]) {
                event.preventDefault();
                points[idx - 1].focus();
            }
        });
    });

    const scrollWrap = curveSection.querySelector('[data-curve-scroll-wrap]');
    const scroller = curveSection.querySelector('[data-curve-scroll]');
    if (scrollWrap && scroller) {
        const updateOverflow = () => {
            const maxScroll = scroller.scrollWidth - scroller.clientWidth;
            const hasOverflow = maxScroll > 6;
            scrollWrap.classList.toggle('has-overflow-right', hasOverflow && scroller.scrollLeft < maxScroll - 6);
            scrollWrap.classList.toggle('has-overflow-left', hasOverflow && scroller.scrollLeft > 6);
        };
        updateOverflow();
        scroller.addEventListener('scroll', updateOverflow, { passive: true });
        window.addEventListener('resize', updateOverflow, { passive: true });
    }
}

function initSagasPage() {
    const hubPage = document.querySelector('.sagas-hub-page');
    if (hubPage) {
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
    const cleanupOst = initSagaOstPlayer(page, runner);
    initSagaRatingCurve(page);

    window.addEventListener('pagehide', (event) => {
        runner?.pause();
        cleanupOst?.();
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
