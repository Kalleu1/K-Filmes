const INTRO_LOADERS = {
    'mockingjay-wings': () => import('./intros/mockingjay-wings'),
    'imf-fuse-burn': () => import('./intros/imf-fuse-burn'),
    'bond-gunbarrel': () => import('./intros/bond-gunbarrel'),
    'night-fury-flight': () => import('./intros/night-fury-flight'),
    'lumos-spell': () => import('./intros/lumos-spell'),
    'lightsaber-ignition': () => import('./intros/lightsaber-ignition'),
    'bat-signal': () => import('./intros/bat-signal'),
    'arrakis-eclipse': () => import('./intros/arrakis-eclipse'),
    'one-ring-fire': () => import('./intros/one-ring-fire'),
    'matrix-pills': () => import('./intros/matrix-pills'),
    'sparrow-compass': () => import('./intros/sparrow-compass'),
    'nublar-amber': () => import('./intros/nublar-amber'),
    'continental-coin': () => import('./intros/continental-coin'),
    'faction-glass-break': () => import('./intros/faction-glass-break'),
    'royal-tiara-wand': () => import('./intros/royal-tiara-wand'),
    'dragon-scroll-chi': () => import('./intros/dragon-scroll-chi'),
    'nos-tachometer-boost': () => import('./intros/nos-tachometer-boost'),
    'nostromo-motion-tracker': () => import('./intros/nostromo-motion-tracker'),
    'citadel-chrome-wheel': () => import('./intros/citadel-chrome-wheel'),
    'scooby-shadow-chase': () => import('./intros/scooby-shadow-chase'),
};

export function initSagaIntro(page, initialEnabled = true, onComplete = null) {
    if (!page) return false;
    const hero = page.querySelector('.saga-hero');
    const overlay = page.querySelector('[data-saga-intro]');
    if (!overlay) {
        hero?.classList.remove('is-intro-active');
        return false;
    }

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const introName = overlay.dataset.sagaIntro;
    const loader = INTRO_LOADERS[introName];

    if (!initialEnabled || reducedMotion || !loader) {
        overlay.remove();
        hero?.classList.remove('is-intro-active');
        return false;
    }

    hero?.classList.add('is-intro-active');

    let finished = false;
    let safetyTimer = null;

    const onSkipInteraction = () => {
        finish();
    };

    const finish = () => {
        if (finished) return;
        finished = true;
        if (safetyTimer) {
            window.clearTimeout(safetyTimer);
            safetyTimer = null;
        }
        hero?.removeEventListener('click', onSkipInteraction);
        overlay.remove();
        if (typeof onComplete === 'function') {
            onComplete();
        } else {
            hero?.classList.remove('is-intro-active');
        }
    };

    // Permite pular a intro com um toque/clique e garante fallback caso a animação trave
    hero?.addEventListener('click', onSkipInteraction, { passive: true });
    safetyTimer = window.setTimeout(finish, 4200);

    loader()
        .then((mod) => {
            if (finished) return;
            if (typeof mod?.default !== 'function') {
                finish();
                return;
            }
            mod.default(overlay, finish);
        })
        .catch(() => finish());

    return true;
}
