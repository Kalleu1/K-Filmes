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
        gsap.set(topBar, { opacity: 0, y: -10 });
    }
    if (heroItems.length > 0) {
        gsap.set(heroItems, { opacity: 0, y: 22 });
    }

    hero?.classList.remove('is-intro-active');

    if (topBar) {
        gsap.to(topBar, {
            opacity: 1,
            y: 0,
            duration: 0.5,
            ease: 'power2.out',
            clearProps: 'transform,opacity',
        });
    }

    if (heroItems.length > 0) {
        gsap.to(heroItems, {
            y: 0,
            opacity: 1,
            duration: 0.85,
            stagger: 0.09,
            ease: 'power3.out',
            clearProps: 'transform,opacity',
        });
    }
}

export function initSagaScrollChoreography(page, runner, options = {}) {
    if (!page) return;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    if (options.deferHeroReveal !== true) {
        revealSagaHero(page);
    }

    const hero = page.querySelector('.saga-hero');
    if (hero) {
        const backdropImg = hero.querySelector('.saga-hero-backdrop');
        ScrollTrigger.create({
            trigger: hero,
            start: 'top top',
            end: 'bottom top',
            scrub: true,
            onUpdate: (self) => {
                if (runner) {
                    runner.setScrollProgress(self.progress);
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
