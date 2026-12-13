import gsap from 'gsap';
import { Flip } from 'gsap/Flip';

gsap.registerPlugin(Flip);

function foldText(value) {
    return (value || '')
        .toString()
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .trim();
}

export default function initSagasHubFlip(hubPage) {
    if (!hubPage || hubPage.dataset.hubComplete !== '1') {
        return;
    }

    const cards = Array.from(hubPage.querySelectorAll('[data-hub-card]'));
    if (cards.length === 0) {
        return;
    }

    const scopeLinks = Array.from(hubPage.querySelectorAll('[data-filter-scope]'));
    const categoryLinks = Array.from(hubPage.querySelectorAll('[data-filter-category]'));
    const resetLinks = Array.from(hubPage.querySelectorAll('[data-hub-reset]'));
    const clearBtn = hubPage.querySelector('.sagas-hub-clear-btn');
    const searchForm = hubPage.querySelector('.sagas-hub-search');
    const searchInput = searchForm?.querySelector('input[name="q"]');
    const emptyBox = hubPage.querySelector('[data-hub-empty]');
    const sections = {
        autorais: hubPage.querySelector('[data-hub-section="autorais"]'),
        colecoes: hubPage.querySelector('[data-hub-section="colecoes"]'),
    };
    const counts = {
        autorais: hubPage.querySelector('[data-hub-count="autorais"]'),
        colecoes: hubPage.querySelector('[data-hub-count="colecoes"]'),
    };

    const cardSearchIndex = new Map(
        cards.map((card) => [card, foldText(card.dataset.search || '')])
    );

    let activeScope = 'todos';
    let activeCategory = '';
    let searchQuery = '';

    const prefersReducedMotion = () =>
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const syncUrl = () => {
        const url = new URL(window.location.href);
        url.searchParams.delete('limite_autorais');
        url.searchParams.delete('limite_colecoes');

        if (activeScope && activeScope !== 'todos') {
            url.searchParams.set('tipo', activeScope);
        } else {
            url.searchParams.delete('tipo');
        }

        if (activeCategory) {
            url.searchParams.set('categoria', activeCategory);
        } else {
            url.searchParams.delete('categoria');
        }

        if (searchQuery.trim() !== '') {
            url.searchParams.set('q', searchQuery.trim());
        } else {
            url.searchParams.delete('q');
        }

        window.history.replaceState({}, '', url.toString());
    };

    const syncControls = () => {
        scopeLinks.forEach((link) => {
            link.classList.toggle(
                'sagas-hub-pill--active',
                (link.dataset.filterScope || 'todos') === activeScope
            );
        });

        categoryLinks.forEach((link) => {
            link.classList.toggle(
                'sagas-hub-pill--active',
                (link.dataset.filterCategory || '') === activeCategory
            );
        });

        const hasFilter =
            activeScope !== 'todos' || activeCategory !== '' || searchQuery.trim() !== '';

        if (clearBtn) {
            clearBtn.hidden = !hasFilter;
        }
    };

    const applyFilter = ({ animate = true } = {}) => {
        gsap.killTweensOf(cards);
        const shouldAnimate = animate && !prefersReducedMotion();
        const flipState = shouldAnimate ? Flip.getState(cards) : null;
        const normalizedQuery = foldText(searchQuery);

        const visibleByScope = {
            autorais: 0,
            colecoes: 0,
        };
        const visibleCards = [];

        cards.forEach((card) => {
            const cardScope = card.dataset.hubCard || '';
            const cardCategory = card.dataset.category || '';
            const haystack = cardSearchIndex.get(card) || '';

            const matchesScope = activeScope === 'todos' || cardScope === activeScope;
            const matchesCategory = activeCategory === '' || cardCategory === activeCategory;
            const matchesSearch = normalizedQuery === '' || haystack.includes(normalizedQuery);
            const isVisible = matchesScope && matchesCategory && matchesSearch;

            card.classList.toggle('is-filtered-out', !isVisible);

            if (isVisible) {
                visibleCards.push(card);
                if (cardScope in visibleByScope) {
                    visibleByScope[cardScope] += 1;
                }
            }
        });

        Object.entries(visibleByScope).forEach(([scopeKey, count]) => {
            if (counts[scopeKey]) {
                counts[scopeKey].textContent = String(count);
            }
            if (sections[scopeKey]) {
                sections[scopeKey].hidden = count === 0;
            }
        });

        const totalVisible = visibleByScope.autorais + visibleByScope.colecoes;
        if (emptyBox) {
            emptyBox.hidden = totalVisible > 0;
        }

        syncControls();
        syncUrl();

        if (flipState) {
            Flip.from(flipState, {
                duration: 0.42,
                ease: 'power2.out',
                stagger: 0.018,
                prune: true,
                onEnter: (elements) =>
                    gsap.fromTo(
                        elements,
                        { autoAlpha: 0, scale: 0.95 },
                        {
                            autoAlpha: 1,
                            scale: 1,
                            duration: 0.3,
                            ease: 'power2.out',
                            overwrite: true,
                            clearProps: 'transform,opacity,visibility',
                        }
                    ),
                onLeave: (elements) =>
                    gsap.to(elements, {
                        autoAlpha: 0,
                        scale: 0.96,
                        duration: 0.2,
                        ease: 'power1.in',
                        overwrite: true,
                    }),
                onComplete: () => {
                    if (visibleCards.length > 0) {
                        gsap.set(visibleCards, { clearProps: 'transform,opacity,visibility' });
                    }
                },
            });
        } else if (visibleCards.length > 0) {
            gsap.set(visibleCards, { clearProps: 'transform,opacity,visibility' });
        }
    };

    scopeLinks.forEach((link) => {
        link.addEventListener('click', (event) => {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }
            event.preventDefault();
            const nextScope = link.dataset.filterScope || 'todos';
            if (nextScope === activeScope) {
                return;
            }
            activeScope = nextScope;
            link.scrollIntoView?.({ behavior: 'smooth', inline: 'center', block: 'nearest' });
            applyFilter({ animate: true });
        });
    });

    categoryLinks.forEach((link) => {
        link.addEventListener('click', (event) => {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }
            event.preventDefault();
            const nextCategory = link.dataset.filterCategory || '';
            if (nextCategory === activeCategory) {
                return;
            }
            activeCategory = nextCategory;
            link.scrollIntoView?.({ behavior: 'smooth', inline: 'center', block: 'nearest' });
            applyFilter({ animate: true });
        });
    });

    resetLinks.forEach((link) => {
        link.addEventListener('click', (event) => {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }
            event.preventDefault();
            activeScope = 'todos';
            activeCategory = '';
            searchQuery = '';
            if (searchInput) {
                searchInput.value = '';
            }
            applyFilter({ animate: true });
        });
    });

    let searchDebounceTimer = null;
    if (searchInput) {
        searchInput.addEventListener('input', () => {
            window.clearTimeout(searchDebounceTimer);
            searchDebounceTimer = window.setTimeout(() => {
                searchQuery = searchInput.value;
                applyFilter({ animate: true });
            }, 140);
        });
    }

    if (searchForm) {
        searchForm.addEventListener('submit', (event) => {
            event.preventDefault();
            window.clearTimeout(searchDebounceTimer);
            searchQuery = searchInput ? searchInput.value : '';
            applyFilter({ animate: true });
        });
    }
}
