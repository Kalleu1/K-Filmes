import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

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
            duration: 0.85,
            stagger: 0.09,
            ease: 'power3.out',
            clearProps: 'transform,opacity,visibility',
        });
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

        const chapters = page.querySelectorAll('.saga-chapter-item');
        if (chapters.length > 0) {
            gsap.set(chapters, { y: 24, autoAlpha: 0 });
            ScrollTrigger.batch(chapters, {
                start: 'top 88%',
                once: true,
                onEnter: (batch) => {
                    gsap.to(batch, {
                        y: 0,
                        autoAlpha: 1,
                        duration: 0.6,
                        stagger: 0.08,
                        ease: 'power2.out',
                        overwrite: true,
                        clearProps: 'transform,visibility',
                    });
                },
            });
        }
    });

    // Parallax do backdrop apenas em tablet/desktop para evitar repaints durante scroll no mobile
    mm.add('(min-width: 768px) and (prefers-reduced-motion: no-preference)', () => {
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
    });

    return mm;
}
