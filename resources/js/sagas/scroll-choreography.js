import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { SplitText } from 'gsap/SplitText';
import { ScrambleTextPlugin } from 'gsap/ScrambleTextPlugin';

gsap.registerPlugin(ScrollTrigger, SplitText, ScrambleTextPlugin);

const TECH_THEMES = new Set([
    'matrix',
    'missao-impossivel',
    'john-wick',
    'james-bond-007',
    'velozes-e-furiosos',
    'alien',
]);

export function revealSagaHero(page) {
    if (!page) return;
    const hero = page.querySelector('.saga-hero');
    const topBar = page.querySelector('.saga-hero-top-bar');
    const heroItems = page.querySelectorAll('[data-hero-animate]');

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        hero?.classList.remove('is-intro-active');
        return;
    }

    if (topBar) {
        gsap.set(topBar, { autoAlpha: 0, y: -10 });
    }
    if (heroItems.length > 0) {
        gsap.set(heroItems, { autoAlpha: 0, y: 22 });
    }

    hero?.classList.remove('is-intro-active');

    if (topBar) {
        gsap.to(topBar, {
            autoAlpha: 1,
            y: 0,
            duration: 0.5,
            ease: 'power2.out',
            clearProps: 'transform,opacity,visibility',
        });
    }

    if (heroItems.length > 0) {
        gsap.to(heroItems, {
            y: 0,
            autoAlpha: 1,
            duration: 0.82,
            stagger: 0.08,
            ease: 'power3.out',
            clearProps: 'transform,opacity,visibility',
        });
    }

    try {
        const theme = page.dataset.sagaTheme || '';
        const isTech = TECH_THEMES.has(theme);
        const heroTitle = page.querySelector('.saga-hero-title');
        const epigraph = page.querySelector('.saga-hero-epigraph');
        const rankName = page.querySelector('.saga-rank-name');

        if (isTech) {
            const scrambleChars = theme === 'matrix' ? '01#$%&' : 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';

            if (heroTitle && heroTitle.textContent.trim() !== '') {
                const finalTitle = heroTitle.textContent.trim();
                gsap.to(heroTitle, {
                    duration: 0.95,
                    scrambleText: {
                        text: finalTitle,
                        chars: scrambleChars,
                        revealDelay: 0.12,
                    },
                });
            }

            if (rankName && rankName.textContent.trim() !== '') {
                const finalRank = rankName.textContent.trim();
                gsap.to(rankName, {
                    duration: 0.85,
                    delay: 0.16,
                    scrambleText: {
                        text: finalRank,
                        chars: scrambleChars,
                        revealDelay: 0.15,
                    },
                });
            }
        } else if (heroTitle && heroTitle.textContent.trim() !== '') {
            const titleSplit = SplitText.create(heroTitle, {
                type: 'words, chars',
                mask: 'words',
            });
            gsap.from(titleSplit.chars, {
                yPercent: 105,
                autoAlpha: 0,
                duration: 0.55,
                stagger: 0.022,
                ease: 'power3.out',
                onComplete: () => titleSplit.revert(),
            });
        }

        if (epigraph && epigraph.textContent.trim() !== '') {
            const epigraphSplit = SplitText.create(epigraph, { type: 'words' });
            gsap.from(epigraphSplit.words, {
                y: 10,
                autoAlpha: 0,
                duration: 0.45,
                stagger: 0.02,
                delay: 0.12,
                ease: 'power2.out',
                onComplete: () => epigraphSplit.revert(),
            });
        }
    } catch {
        // Fallback seguro: o fade-in base dos [data-hero-animate] já garante total visibilidade
    }
}

export function initSagaScrollChoreography(page, runner, options = {}) {
    if (!page) return null;

    const mm = gsap.matchMedia();

    mm.add('(prefers-reduced-motion: no-preference)', () => {
        if (options.deferHeroReveal !== true) {
            revealSagaHero(page);
        }

        const hero = page.querySelector('.saga-hero');
        if (hero && runner) {
            ScrollTrigger.create({
                trigger: hero,
                start: 'top top',
                end: 'bottom top',
                scrub: true,
                onUpdate: (self) => {
                    runner.setScrollProgress(self.progress);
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

        const chapters = Array.from(page.querySelectorAll('.saga-chapter-item'));
        if (chapters.length > 0) {
            const revealedChapters = new WeakSet();
            const revealBatch = (targets) => {
                const pending = targets.filter((el) => !revealedChapters.has(el));
                if (pending.length === 0) return;

                pending.forEach((el) => revealedChapters.add(el));
                gsap.to(pending, {
                    y: 0,
                    autoAlpha: 1,
                    duration: 0.55,
                    stagger: 0.07,
                    ease: 'power2.out',
                    overwrite: true,
                    clearProps: 'transform,opacity,visibility',
                });
            };

            gsap.set(chapters, { y: 20, autoAlpha: 0 });

            ScrollTrigger.batch(chapters, {
                start: 'top 92%',
                once: true,
                onEnter: (batch) => revealBatch(batch),
            });

            // Fallback resiliente com IntersectionObserver para WebViews/navegadores mobile
            let io = null;
            if ('IntersectionObserver' in window) {
                io = new IntersectionObserver(
                    (entries) => {
                        const visible = entries
                            .filter((entry) => entry.isIntersecting)
                            .map((entry) => entry.target);

                        if (visible.length > 0) {
                            revealBatch(visible);
                            visible.forEach((el) => io?.unobserve(el));
                        }
                    },
                    { rootMargin: '0px 0px 8% 0px', threshold: 0.05 }
                );
                chapters.forEach((el) => io.observe(el));
            }

            const refreshTriggers = () => ScrollTrigger.refresh();
            if (document.readyState !== 'complete') {
                window.addEventListener('load', refreshTriggers, { once: true });
            }
            document.fonts?.ready?.then(refreshTriggers).catch(() => {});

            return () => {
                io?.disconnect();
                window.removeEventListener('load', refreshTriggers);
            };
        }
    });

    mm.add(
        '(min-width: 1024px) and (prefers-reduced-motion: no-preference), (min-width: 768px) and (orientation: landscape) and (prefers-reduced-motion: no-preference)',
        () => {
            const hero = page.querySelector('.saga-hero');
            const backdropImg = hero?.querySelector('.saga-hero-backdrop');
            if (!hero || !backdropImg) return;

            gsap.to(backdropImg, {
                yPercent: 14,
                scale: 1.1,
                ease: 'none',
                scrollTrigger: {
                    trigger: hero,
                    start: 'top top',
                    end: 'bottom top',
                    scrub: true,
                },
            });
        }
    );

    return mm;
}
