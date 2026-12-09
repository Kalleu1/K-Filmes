import Toast from '../components/toastComp/Toast';

export default function initPersonalMovie() {
    const page = document.querySelector('.movie-page');
    if (!page) return;

    const ui = getUIElements();
    bindEditModal(ui);
    bindDeleteModal(ui);
    bindCollectionsModal(ui);
    bindShare(ui);
    bindRating(ui);
    bindGlobalModalClose(ui);
    bindCloseButtons(ui);
    bindPosterSelector(ui);
    bindBackdropSelector(ui);
}




/* =========================
   UI ELEMENTS
========================= */

function getUIElements() {
    const editModal = document.getElementById('editModal');
    const deleteModal = document.getElementById('deleteModal');
    const collectionsModal = document.getElementById('collectionsModal');

    // procurar rating apenas dentro do modal de edição para evitar conflitos com outras páginas
    const ratingInput = editModal ? editModal.querySelector('#nota') : null;
    const ratingDisplay = editModal ? editModal.querySelector('.rating-display') : null;

    return {
        editModal,
        deleteModal,
        collectionsModal,
        openEditBtn: document.querySelector('[data-action="open-edit-modal"]'),
        openDeleteBtn: document.querySelector('[data-action="open-delete-modal"]'),
        openCollectionsBtn: document.querySelector('[data-action="open-collections-modal"]'),
        openPosterSelectorBtn: document.querySelector('[data-action="open-poster-selector"]'),
        openBackdropSelectorBtn: document.querySelector('[data-action="open-backdrop-selector"]'),
        shareBtn: document.querySelector('[data-action="share-movie"]'),
        ratingInput,
        ratingDisplay
    };


}


/* =========================
   ACTIONS
========================= */

function bindEditModal(ui) {
    if (!ui.openEditBtn || !ui.editModal) return;
    ui.openEditBtn.addEventListener('click', () => openModal(ui.editModal));
}

function bindDeleteModal(ui) {
    if (!ui.openDeleteBtn || !ui.deleteModal) return;
    ui.openDeleteBtn.addEventListener('click', () => openModal(ui.deleteModal));
}

function bindCollectionsModal(ui) {
    if (!ui.openCollectionsBtn || !ui.collectionsModal) return;
    ui.openCollectionsBtn.addEventListener('click', () => openModal(ui.collectionsModal));
}

function bindGlobalModalClose(ui) {
    const modals = [ui.editModal, ui.deleteModal, ui.collectionsModal].filter(Boolean);

    // Clique fora do conteúdo (fechar)
    modals.forEach(modal => {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeModal(modal);
        });
    });

    // ESC para fechar todos
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') modals.forEach(closeModal);
    });
}

function openModal(modal) {
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeModal(modal) {
    if (!modal) return;
    modal.classList.remove('active');
    document.body.style.overflow = '';
}

function bindCloseButtons() {
    // Delegação: fechar o modal correspondente ao botão
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-action="close-modal"]');
        if (!btn) return;
        const modal = btn.closest('.modal-overlay');
        if (modal) closeModal(modal);
    });
}

function bindShare(ui) {
    if (!ui.shareBtn) return;
    const shareUrl = ui.shareBtn.dataset.shareUrl;
    if (!shareUrl) {
        console.warn('Share URL não encontrada no botão');
        return;
    }
    ui.shareBtn.addEventListener('click', () => window.open(shareUrl, '_blank'));
}


/* =========================
   RATING
========================= */

function bindRating(ui) {
    if (!ui.ratingInput || !ui.ratingDisplay) return;

    // inicializar display
    ui.ratingDisplay.textContent = ui.ratingInput.value;

    ui.ratingInput.addEventListener('input', () => {
        // formatar com uma casa decimal
        const v = parseFloat(ui.ratingInput.value);
        ui.ratingDisplay.textContent = Number.isNaN(v) ? ui.ratingInput.value : v.toFixed(1);
    });
}

function bindPosterSelector(ui) {
    if (!ui.openPosterSelectorBtn) return;

    ui.openPosterSelectorBtn.addEventListener('click', () => {
        const tmdbId = ui.openPosterSelectorBtn.dataset.tmdbId;
        const currentPoster = ui.openPosterSelectorBtn.dataset.currentPoster;
        const filmeId = ui.openPosterSelectorBtn.dataset.filmeId;

        if (!tmdbId || !filmeId) return;


        const selector = new window.ArtworkSelector();
        selector.open({
            tmdbId: tmdbId,
            type: 'poster',
            current: currentPoster,
            onConfirm: (selectedPosterPath) => {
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
                        const img = document.querySelector('.hero-poster');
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
            }
        });
    });
}

function bindBackdropSelector(ui) {
    if (!ui.openBackdropSelectorBtn) return;

    ui.openBackdropSelectorBtn.addEventListener('click', () => {
        const tmdbId = ui.openBackdropSelectorBtn.dataset.tmdbId;
        const currentBackdrop = ui.openBackdropSelectorBtn.dataset.currentBackdrop;
        const filmeId = ui.openBackdropSelectorBtn.dataset.filmeId;

        if (!tmdbId || !filmeId) return;

        const selector = new window.ArtworkSelector();
        selector.open({
            tmdbId: tmdbId,
            type: 'backdrop',
            current: currentBackdrop,
            onConfirm: (selectedBackdropPath) => {
                fetch(`/filmes/${filmeId}/update-backdrop`, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        backdrop_path: selectedBackdropPath
                    })
                })
                .then(res => {
                    if (!res.ok) throw new Error(`HTTP ${res.status}`);
                    return res.json();
                })
                .then(data => {
                    if (data.success && data.new_url) {
                        const heroSec = document.querySelector('.movie-hero');
                        if (heroSec) {
                            heroSec.style.backgroundImage = `url('${data.new_url}')`;
                        }
                        const moviePage = document.querySelector('.movie-page');
                        if (moviePage && data.theme) {
                            applyMovieTheme(moviePage, data.theme);
                        }
                        ui.openBackdropSelectorBtn.dataset.currentBackdrop = selectedBackdropPath;
                        Toast.show({
                            type: 'success',
                            message: 'Fundo atualizado com sucesso!',
                        });
                    }
                })
                .catch(err => {
                    console.error('Erro ao atualizar o backdrop:', err);
                    Toast.show({
                        type: 'error',
                        message: 'Erro ao salvar o backdrop.',
                    });
                });
            }
        });
    });
}

function applyMovieTheme(moviePage, theme) {
    if (!moviePage || !theme) return;

    if (theme.primary) {
        moviePage.style.setProperty('--accent-rgb', theme.primary);
    }
    if (theme.secondary) {
        moviePage.style.setProperty('--accent-secondary-rgb', theme.secondary);
    }
    if (theme.dark) {
        moviePage.style.setProperty('--accent-dark-rgb', theme.dark);
    }
    if (theme.muted) {
        moviePage.style.setProperty('--accent-muted-rgb', theme.muted);
    }
    if (theme.on_primary) {
        moviePage.style.setProperty('--accent-on-primary-rgb', theme.on_primary);
    }
    if (theme.dark) {
        const hex = rgbStringToHex(theme.dark);
        if (hex) {
            document.querySelector('meta[name="theme-color"]')?.setAttribute('content', hex);
        }
    }
}

function rgbStringToHex(rgb) {
    if (typeof rgb !== 'string') return null;
    const match = rgb.trim().match(/^(\d{1,3}),(\d{1,3}),(\d{1,3})$/);
    if (!match) return null;

    const channels = [Number(match[1]), Number(match[2]), Number(match[3])];
    if (channels.some((c) => c < 0 || c > 255)) return null;

    return `#${channels.map((c) => c.toString(16).padStart(2, '0')).join('')}`;
}

