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

function syncPillAria(link, isActive) {
    link.classList.toggle('sagas-hub-pill--active', isActive);
    if (isActive) {
        link.setAttribute('aria-current', 'true');
    } else {
        link.removeAttribute('aria-current');
    }
}

function setupPillsOverflowHints(hubPage) {
    const scrollers = Array.from(hubPage.querySelectorAll('[data-pills-scroll]'));
    if (scrollers.length === 0) {
        return;
    }

    const updateScroller = (scroller) => {
        const wrap = scroller.closest('.sagas-hub-pills-wrap');
        if (!wrap) return;

        const maxScroll = scroller.scrollWidth - scroller.clientWidth;
        const hasOverflow = maxScroll > 6;
        const isAtStart = scroller.scrollLeft <= 6;
        const isAtEnd = scroller.scrollLeft >= maxScroll - 6;

        wrap.classList.toggle('has-overflow-right', hasOverflow && !isAtEnd);
        wrap.classList.toggle('has-overflow-left', hasOverflow && !isAtStart);
    };

    scrollers.forEach((scroller) => {
        updateScroller(scroller);
        scroller.addEventListener('scroll', () => updateScroller(scroller), { passive: true });
    });

    window.addEventListener('resize', () => {
        scrollers.forEach(updateScroller);
    }, { passive: true });
}

export default function initSagasHubFlip(hubPage) {
    if (!hubPage) {
        return;
    }

    setupPillsOverflowHints(hubPage);

    if (hubPage.dataset.hubComplete !== '1') {
        return;
    }

    const cards = Array.from(hubPage.querySelectorAll('[data-hub-card]'));
    if (cards.length === 0) {
        return;
    }

    hubPage.classList.add('is-live-filter');

    const scopeLinks = Array.from(hubPage.querySelectorAll('[data-filter-scope]'));
    const statusLinks = Array.from(hubPage.querySelectorAll('[data-filter-status]'));
    const categoryLinks = Array.from(hubPage.querySelectorAll('[data-filter-category]'));
    const resetLinks = Array.from(hubPage.querySelectorAll('[data-hub-reset]'));
    const clearBtn = hubPage.querySelector('.sagas-hub-clear-btn');
    const searchForm = hubPage.querySelector('.sagas-hub-search');
    const searchInput = searchForm?.querySelector('input[name="q"]');
    const searchClearBtn = hubPage.querySelector('[data-hub-search-clear]');
    const emptyBox = hubPage.querySelector('[data-hub-empty]');
    const liveStatus = hubPage.querySelector('[data-hub-live-status]');
    const tmdbLink = hubPage.querySelector('[data-hub-tmdb-link]');
    const tmdbLabel = hubPage.querySelector('[data-hub-tmdb-label]');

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

    let activeScope = hubPage.dataset.initialScope || 'todos';
    let activeCategory = hubPage.dataset.initialCategory || '';
    let activeStatus = hubPage.dataset.initialStatus || 'todos';
    let searchQuery = hubPage.dataset.initialQuery ?? (searchInput ? searchInput.value : '');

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

        if (activeStatus && activeStatus !== 'todos') {
            url.searchParams.set('status', activeStatus);
        } else {
            url.searchParams.delete('status');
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

    const syncTmdbBridge = () => {
        if (!tmdbLink) return;
        const trimmed = searchQuery.trim();
        const searchUrl = tmdbLink.dataset.searchUrl || '';
        const fallbackUrl = tmdbLink.dataset.fallbackUrl || searchUrl;

        if (trimmed !== '' && searchUrl) {
            const target = new URL(searchUrl, window.location.origin);
            target.searchParams.set('q', trimmed);
            tmdbLink.href = target.toString();
            if (tmdbLabel) {
                tmdbLabel.textContent = `Buscar “${trimmed}” na TMDB`;
            }
        } else {
            tmdbLink.href = fallbackUrl;
            if (tmdbLabel) {
                tmdbLabel.textContent = 'Buscar franquia na TMDB';
            }
        }
    };

    const syncControls = () => {
        scopeLinks.forEach((link) => {
            syncPillAria(link, (link.dataset.filterScope || 'todos') === activeScope);
        });

        statusLinks.forEach((link) => {
            syncPillAria(link, (link.dataset.filterStatus || 'todos') === activeStatus);
        });

        categoryLinks.forEach((link) => {
            syncPillAria(link, (link.dataset.filterCategory || '') === activeCategory);
        });

        const trimmedQuery = searchQuery.trim();
        if (searchClearBtn) {
            searchClearBtn.hidden = trimmedQuery === '';
        }

        const hasFilter =
            activeScope !== 'todos' ||
            activeStatus !== 'todos' ||
            activeCategory !== '' ||
            trimmedQuery !== '';

        if (clearBtn) {
            clearBtn.hidden = !hasFilter;
        }

        syncTmdbBridge();
    };

    const matchesProgressFilter = (cardState) => {
        if (activeStatus === 'andamento') {
            return cardState === 'in_progress';
        }
        if (activeStatus === 'concluidas') {
            return cardState === 'completed';
        }
        return true;
    };

    const announceStatus = (autoraisCount, colecoesCount) => {
        if (!liveStatus) return;
        const total = autoraisCount + colecoesCount;
        if (total === 0) {
            liveStatus.textContent = 'Nenhum universo ou coleção encontrado com os filtros atuais.';
            return;
        }
        liveStatus.textContent = `Exibindo ${autoraisCount} ${
            autoraisCount === 1 ? 'universo autoral' : 'universos autorais'
        } e ${colecoesCount} ${
            colecoesCount === 1 ? 'coleção icônica' : 'coleções icônicas'
        }.`;
    };

    const applyFilter = ({ animate = true, announce = false } = {}) => {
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
            const cardProgress = card.dataset.progressState || 'not_started';
            const haystack = cardSearchIndex.get(card) || '';

            const matchesScope = activeScope === 'todos' || cardScope === activeScope;
            const matchesCategory = activeCategory === '' || cardCategory === activeCategory;
            const matchesStatus = matchesProgressFilter(cardProgress);
            const matchesSearch = normalizedQuery === '' || haystack.includes(normalizedQuery);
            const isVisible = matchesScope && matchesCategory && matchesStatus && matchesSearch;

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

        if (announce) {
            announceStatus(visibleByScope.autorais, visibleByScope.colecoes);
        }

        if (flipState) {
            Flip.from(flipState, {
                duration: 0.38,
                ease: 'power2.out',
                stagger: 0.016,
                prune: true,
                onEnter: (elements) =>
                    gsap.fromTo(
                        elements,
                        { autoAlpha: 0, scale: 0.96 },
                        {
                            autoAlpha: 1,
                            scale: 1,
                            duration: 0.28,
                            ease: 'power2.out',
                            overwrite: true,
                            clearProps: 'transform,opacity,visibility',
                        }
                    ),
                onLeave: (elements) =>
                    gsap.to(elements, {
                        autoAlpha: 0,
                        scale: 0.96,
                        duration: 0.18,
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

    const scrollPillIntoView = (link) => {
        link.scrollIntoView?.({
            behavior: prefersReducedMotion() ? 'auto' : 'smooth',
            inline: 'center',
            block: 'nearest',
        });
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
            scrollPillIntoView(link);
            applyFilter({ animate: true, announce: true });
        });
    });

    statusLinks.forEach((link) => {
        link.addEventListener('click', (event) => {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }
            event.preventDefault();
            const clickedStatus = link.dataset.filterStatus || 'todos';
            activeStatus = clickedStatus === activeStatus ? 'todos' : clickedStatus;
            scrollPillIntoView(link);
            applyFilter({ animate: true, announce: true });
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
            scrollPillIntoView(link);
            applyFilter({ animate: true, announce: true });
        });
    });

    resetLinks.forEach((link) => {
        link.addEventListener('click', (event) => {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }
            event.preventDefault();
            activeScope = 'todos';
            activeStatus = 'todos';
            activeCategory = '';
            searchQuery = '';
            if (searchInput) {
                searchInput.value = '';
            }
            applyFilter({ animate: true, announce: true });
        });
    });

    if (searchClearBtn && searchInput) {
        searchClearBtn.addEventListener('click', () => {
            window.clearTimeout(searchDebounceTimer);
            searchInput.value = '';
            searchQuery = '';
            applyFilter({ animate: true, announce: true });
            searchInput.focus();
        });
    }

    let searchDebounceTimer = null;
    if (searchInput) {
        searchInput.addEventListener('input', () => {
            if (searchClearBtn) {
                searchClearBtn.hidden = searchInput.value.trim() === '';
            }
            window.clearTimeout(searchDebounceTimer);
            searchDebounceTimer = window.setTimeout(() => {
                searchQuery = searchInput.value;
                applyFilter({ animate: true, announce: true });
            }, 140);
        });
    }

    if (searchForm) {
        searchForm.addEventListener('submit', (event) => {
            event.preventDefault();
            window.clearTimeout(searchDebounceTimer);
            searchQuery = searchInput ? searchInput.value : '';
            applyFilter({ animate: true, announce: true });
        });
    }

    syncControls();
}
