/**
 * Módulo Descobrir
 */

if ('scrollRestoration' in history) {
    history.scrollRestoration = 'manual';
}

const DiscoverState = {
    getSelectedMovie() {
        return sessionStorage.getItem('discover:selectedMovie');
    },
    getSavedCollection() {
        return sessionStorage.getItem('discover:collection');
    },
    getSavedSectionKey() {
        return sessionStorage.getItem('discover:sectionKey');
    },
    save(movieId, collectionId, sectionKey) {
        sessionStorage.setItem('discover:selectedMovie', movieId || '');
        sessionStorage.setItem('discover:collection', collectionId || '');
        sessionStorage.setItem('discover:sectionKey', sectionKey || '');
    },
    clear() {
        sessionStorage.removeItem('discover:selectedMovie');
        sessionStorage.removeItem('discover:collection');
        sessionStorage.removeItem('discover:sectionKey');
    }
};

document.addEventListener('DOMContentLoaded', () => {
    const discoverPage = document.querySelector('.discover-page');
    if (!discoverPage) return;

    const initImageFadeIn = (img) => {
        if (img.complete) {
            img.classList.add('loaded');
        } else {
            img.addEventListener('load', () => {
                img.classList.add('loaded');
            });
            img.addEventListener('error', () => {
                img.classList.add('loaded');
            });
        }
    };

    // 1. Configurar carrosséis e setas (usando classes, sem sobrescrever CSS hover inline)
    const carouselUpdaters = [];
    const carousels = document.querySelectorAll('.collection-carousel-wrapper');

    carousels.forEach(wrapper => {
        const carousel = wrapper.querySelector('.collection-carousel');
        const prevBtn = wrapper.querySelector('.carousel-control.prev');
        const nextBtn = wrapper.querySelector('.carousel-control.next');

        if (carousel && prevBtn && nextBtn) {
            const scrollAmount = 480;

            prevBtn.addEventListener('click', () => {
                carousel.scrollBy({ left: -scrollAmount, behavior: 'smooth' });
            });

            nextBtn.addEventListener('click', () => {
                carousel.scrollBy({ left: scrollAmount, behavior: 'smooth' });
            });

            const toggleButtons = () => {
                const scrollLeft = carousel.scrollLeft;
                const maxScrollLeft = carousel.scrollWidth - carousel.clientWidth;

                prevBtn.classList.toggle('is-hidden', scrollLeft <= 5);
                nextBtn.classList.toggle('is-hidden', scrollLeft >= maxScrollLeft - 5);
            };

            carousel.addEventListener('scroll', toggleButtons);
            window.addEventListener('resize', toggleButtons);
            carouselUpdaters.push(toggleButtons);

            setTimeout(toggleButtons, 150);
        }
    });

    const refreshAllCarousels = () => {
        carouselUpdaters.forEach(fn => fn());
    };

    // 2. Toggle "Ocultar assistidos" na página principal
    const hideWatchedBtn = document.getElementById('btn-discover-hide-watched');
    if (hideWatchedBtn) {
        const storageKey = 'discover:hideWatched';

        const applyHideWatched = (enabled) => {
            discoverPage.classList.toggle('discover-page--hide-watched', enabled);
            hideWatchedBtn.classList.toggle('active', enabled);
            hideWatchedBtn.setAttribute('aria-pressed', enabled ? 'true' : 'false');

            const label = hideWatchedBtn.querySelector('span');
            if (label) {
                label.textContent = enabled ? 'Mostrando só inéditos' : 'Ocultar assistidos';
            }

            requestAnimationFrame(refreshAllCarousels);
        };

        const initialEnabled = localStorage.getItem(storageKey) === '1';
        if (initialEnabled) {
            applyHideWatched(true);
        }

        hideWatchedBtn.addEventListener('click', () => {
            const nextState = !discoverPage.classList.contains('discover-page--hide-watched');
            localStorage.setItem(storageKey, nextState ? '1' : '0');
            applyHideWatched(nextState);
        });
    }

    // 3. Seletor de ordenação na página de coleção
    const sortSelect = document.getElementById('discover-collection-sort');
    if (sortSelect) {
        sortSelect.addEventListener('change', () => {
            const url = new URL(window.location.href);
            const value = sortSelect.value;

            if (!value || value === 'default') {
                url.searchParams.delete('sort');
            } else {
                url.searchParams.set('sort', value);
            }
            url.searchParams.delete('page');

            window.location.href = url.toString();
        });
    }

    // 4. Monitoramento de carregamento de imagens para fade-in suave
    const moviePosters = document.querySelectorAll('.discover-page .filme-poster');
    moviePosters.forEach(initImageFadeIn);

    // 5. Salvar ID do filme, coleção e seção exata ao clicar em um card
    document.addEventListener('click', (event) => {
        const card = event.target.closest('[data-movie-id]');
        if (card) {
            const movieId = card.getAttribute('data-movie-id');
            if (movieId) {
                const collectionPage = document.querySelector('.discover-collection-page');
                const collectionId = collectionPage ? collectionPage.dataset.collectionId : '';
                const sectionEl = card.closest('.discover-section[data-section-key]');
                const sectionKey = sectionEl ? sectionEl.dataset.sectionKey : '';
                DiscoverState.save(movieId, collectionId, sectionKey);
            }
        }
    });

    // 6. Fluxo de Restauração baseada no Filme Selecionado e Paginação Infinita
    const gridContainer = document.querySelector('.discover-movies-grid');
    const collectionPage = document.querySelector('.discover-collection-page');

    if (gridContainer && collectionPage) {
        const collectionId = collectionPage.dataset.collectionId;
        const totalPages = parseInt(collectionPage.dataset.totalPages, 10) || 1;
        const currentSort = collectionPage.dataset.sort || 'default';
        const hideWatched = collectionPage.dataset.hideWatched === '1';

        const MAX_RESTORE_PAGES = 5;
        let restoredPagesCount = 0;
        let currentPage = parseInt(collectionPage.dataset.currentPage, 10) || 1;
        let isLoading = false;

        const selectedMovieId = DiscoverState.getSelectedMovie();
        const savedCollection = DiscoverState.getSavedCollection();
        const isReturning = Boolean(selectedMovieId && savedCollection === collectionId);

        const loader = document.createElement('div');
        loader.className = 'discover-loader';
        loader.innerHTML = '<div class="spinner"></div>';
        gridContainer.parentNode.appendChild(loader);

        const buildNextPageUrl = (nextPage) => {
            const params = new URLSearchParams();
            params.set('page', String(nextPage));
            if (currentSort && currentSort !== 'default') {
                params.set('sort', currentSort);
            }
            if (hideWatched) {
                params.set('hide_watched', '1');
            }

            return `/descobrir/colecao/${encodeURIComponent(collectionId)}?${params.toString()}`;
        };

        const loadNextPage = (onComplete) => {
            if (currentPage >= totalPages) {
                if (onComplete) onComplete();
                return;
            }

            isLoading = true;
            loader.classList.add('loading');

            const nextPage = currentPage + 1;

            fetch(buildNextPageUrl(nextPage), {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
                .then(response => {
                    if (!response.ok) throw new Error('Falha no carregamento dos dados.');
                    return response.json();
                })
                .then(data => {
                    if (data.html && data.html.trim() !== '') {
                        const tempDiv = document.createElement('div');
                        tempDiv.innerHTML = data.html;

                        while (tempDiv.firstElementChild) {
                            const child = tempDiv.firstElementChild;
                            gridContainer.appendChild(child);

                            const poster = child.querySelector('.filme-poster');
                            if (poster) {
                                initImageFadeIn(poster);
                            }
                        }
                    }

                    currentPage = data.page || nextPage;
                    collectionPage.dataset.currentPage = String(currentPage);

                    if (currentPage >= totalPages) {
                        loader.style.display = 'none';
                    }

                    if (onComplete) onComplete();
                })
                .catch(error => {
                    console.error('Erro na paginação progressiva:', error);
                    if (onComplete) onComplete();
                })
                .finally(() => {
                    isLoading = false;
                    loader.classList.remove('loading');
                });
        };

        const initObserver = () => {
            if (currentPage >= totalPages) {
                loader.style.display = 'none';
                return;
            }

            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting && !isLoading && currentPage < totalPages) {
                        loadNextPage();
                    }
                });
            }, {
                root: null,
                rootMargin: '250px',
                threshold: 0.1
            });

            observer.observe(loader);
        };

        const scrollToSelectedMovie = () => {
            const element = document.querySelector(`[data-movie-id="${selectedMovieId}"]`);
            if (element) {
                element.scrollIntoView({
                    block: 'center',
                    behavior: 'instant'
                });
                DiscoverState.clear();
                return true;
            }
            return false;
        };

        const restorePages = () => {
            if (scrollToSelectedMovie()) {
                initObserver();
                return;
            }

            if (currentPage < totalPages && restoredPagesCount < MAX_RESTORE_PAGES) {
                restoredPagesCount += 1;
                loadNextPage(() => {
                    restorePages();
                });
            } else {
                DiscoverState.clear();
                initObserver();
            }
        };

        if (isReturning) {
            restorePages();
        } else {
            DiscoverState.clear();
            initObserver();
        }
    } else {
        const selectedMovieId = DiscoverState.getSelectedMovie();
        const savedCollection = DiscoverState.getSavedCollection();
        const savedSectionKey = DiscoverState.getSavedSectionKey();

        if (selectedMovieId && !savedCollection) {
            let element = null;
            if (savedSectionKey) {
                element = document.querySelector(
                    `.discover-section[data-section-key="${CSS.escape(savedSectionKey)}"] [data-movie-id="${CSS.escape(selectedMovieId)}"]`
                );
            }
            if (!element) {
                element = document.querySelector(`[data-movie-id="${CSS.escape(selectedMovieId)}"]`);
            }

            if (element) {
                element.scrollIntoView({
                    block: 'center',
                    behavior: 'instant'
                });
            }
        }
        DiscoverState.clear();
    }
});
