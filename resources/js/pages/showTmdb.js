import Toast from '../components/toastComp/Toast';

// resources/js/pages/movieDetails.js
export default function initMovieDetails() {
    const page = document.getElementById('movie-details-page');
    if (!page) return;

    const ui = getUIElements();

    bindWatchedModal(ui);
    bindDeleteModal(ui);
    bindCollectionsModal(ui);
    bindTrailerModal(ui);
    bindCloseButtons(ui);
    bindRating(ui);
    bindPosterSelector(ui);
    bindCastCarousel(page);
}


function getUIElements() {
    const watchedModal = document.getElementById('watchedModal');
    const deleteModal = document.getElementById('deleteModal');
    const collectionsModal = document.getElementById('collectionsModal');
    const trailerModal = document.getElementById('trailerModal');
    const trailerIframe = document.getElementById('trailerIframe');

    return {
        watchedModal,
        deleteModal,
        collectionsModal,
        trailerModal,
        trailerIframe,

        openWatchedBtn: document.querySelector('[data-action="open-watched-modal"]'),
        openDeleteBtn: document.querySelector('[data-action="open-delete-modal"]'),
        openCollectionsBtn: document.querySelector('[data-action="open-collections-modal"]'),
        openTrailerBtn: document.querySelector('[data-action="open-trailer-modal"]'),
        openPosterSelectorBtn: document.querySelector('[data-action="open-poster-selector"]'),

        closeBtns: document.querySelectorAll('[data-action="close-modal"]'),


        // buscar o input/label de nota dentro do modal (evita colisão com outro modal)
        ratingInput: watchedModal ? watchedModal.querySelector('#nota') : document.getElementById('nota'),
        // preferir o display tmdb, com fallback para a versão sem prefixo
        ratingDisplay: (watchedModal && (watchedModal.querySelector('.tmdb-rating-display') || watchedModal.querySelector('.rating-display'))) 
                        || document.querySelector('.tmdb-rating-display') 
                        || document.querySelector('.rating-display'),
    };
}

function openModal(modal) {
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeModal(modal) {
    if (!modal) return;
    modal.classList.remove('active');
    document.body.style.overflow = 'auto';

    if (modal.id === 'trailerModal') {
        const iframe = modal.querySelector('#trailerIframe');
        if (iframe) {
            iframe.src = '';
        }
    }
}

function bindWatchedModal(ui) {
    if (!ui.openWatchedBtn || !ui.watchedModal) return;

    ui.openWatchedBtn.addEventListener('click', () => {
        openModal(ui.watchedModal);
    });

    bindOverlayClose(ui.watchedModal);
}

function bindDeleteModal(ui) {
    if (!ui.openDeleteBtn || !ui.deleteModal) return;

    ui.openDeleteBtn.addEventListener('click', () => {
        openModal(ui.deleteModal);
    });

    bindOverlayClose(ui.deleteModal);
}

function bindCollectionsModal(ui) {
    if (!ui.openCollectionsBtn || !ui.collectionsModal) return;

    ui.openCollectionsBtn.addEventListener('click', () => {
        openModal(ui.collectionsModal);
    });

    bindOverlayClose(ui.collectionsModal);
}

function bindTrailerModal(ui) {
    if (!ui.openTrailerBtn || !ui.trailerModal) return;

    ui.openTrailerBtn.addEventListener('click', () => {
        const embedUrl = ui.openTrailerBtn.dataset.trailerUrl;
        if (ui.trailerIframe && embedUrl) {
            ui.trailerIframe.src = embedUrl;
        }
        openModal(ui.trailerModal);
    });

    bindOverlayClose(ui.trailerModal);
}

function bindOverlayClose(modal) {
    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            closeModal(modal);
        }
    });
}

function bindCloseButtons(ui) {
    ui.closeBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            closeModal(ui.watchedModal);
            closeModal(ui.deleteModal);
            closeModal(ui.collectionsModal);
            closeModal(ui.trailerModal);
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeModal(ui.watchedModal);
            closeModal(ui.deleteModal);
            closeModal(ui.collectionsModal);
            closeModal(ui.trailerModal);
        }
    });
}

function bindRating(ui) {
    if (!ui.ratingInput || !ui.ratingDisplay) return;

    ui.ratingInput.addEventListener('input', () => {
        ui.ratingDisplay.textContent = ui.ratingInput.value;
    });
}

function bindPosterSelector(ui) {
    if (!ui.openPosterSelectorBtn) return;

    ui.openPosterSelectorBtn.addEventListener('click', () => {
        const tmdbId = ui.openPosterSelectorBtn.dataset.tmdbId;
        const currentPoster = ui.openPosterSelectorBtn.dataset.currentPoster;
        const filmeId = ui.openPosterSelectorBtn.dataset.filmeId;

        if (!tmdbId || !filmeId) return;

        const selector = new window.PosterSelector();
        selector.open(tmdbId, currentPoster, (selectedPosterPath) => {
            fetch(`/filmes/${filmeId}/update-poster`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    poster_path: selectedPosterPath
                })
            })
            .then(res => {
                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                return res.json();
            })
            .then(data => {
                if (data.success && data.new_url) {
                    const img = document.querySelector('.tmdb-movie-poster');
                    if (img) {
                        img.src = data.new_url;
                    }
                    ui.openPosterSelectorBtn.dataset.currentPoster = selectedPosterPath;
                    window.location.reload();
                }
            })
            .catch(err => {
                console.error('Erro ao atualizar o pôster:', err);
                Toast.show({
                    type: 'error',
                    message: 'Erro ao salvar o pôster.',
                });
            });
        });
    });
}

function bindCastCarousel(page) {
    const wrapper = page.querySelector('.tmdb-cast-carousel-wrapper');
    if (!wrapper) return;

    const list = wrapper.querySelector('.tmdb-cast-list');
    const prevBtn = wrapper.querySelector('.tmdb-cast-nav.prev');
    const nextBtn = wrapper.querySelector('.tmdb-cast-nav.next');
    if (!list || !prevBtn || !nextBtn) return;

    const updateButtons = () => {
        const maxScroll = list.scrollWidth - list.clientWidth;
        prevBtn.classList.toggle('is-hidden', list.scrollLeft <= 2);
        nextBtn.classList.toggle('is-hidden', maxScroll <= 2 || list.scrollLeft >= maxScroll - 2);
    };

    prevBtn.addEventListener('click', () => {
        const step = Math.max(240, list.clientWidth * 0.75);
        list.scrollBy({ left: -step, behavior: 'smooth' });
    });

    nextBtn.addEventListener('click', () => {
        const step = Math.max(240, list.clientWidth * 0.75);
        list.scrollBy({ left: step, behavior: 'smooth' });
    });

    list.addEventListener('scroll', updateButtons, { passive: true });
    window.addEventListener('resize', updateButtons);
    requestAnimationFrame(updateButtons);
}
