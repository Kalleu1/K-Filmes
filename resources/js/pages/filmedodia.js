import Toast from '../components/toastComp/Toast';

export default function initFilmeDoDia() {
    const page = document.getElementById('filme-dia-page');
    if (!page) return;

    const form = document.getElementById('filmeDoDiaForm');
    if (!form) return;

    const urls = {
        sortear: page.dataset.sortearUrl,
        aleatorios: page.dataset.aleatoriosUrl,
    };

    const ui = getUIElements();
    let isDrawing = false;

    const sourceRadios = form.querySelectorAll('input[name="fonte"]');
    const dropdownBiblioteca = document.getElementById('dropdownBiblioteca');
    const dropdownTmdb = document.getElementById('dropdownTmdb');
    const dropdownColecao = document.getElementById('dropdownColecao');
    const generoInput = document.getElementById('generoInput');
    const colecaoInput = document.getElementById('colecaoInput');

    function toggleSource() {
        const activeRadio = form.querySelector('input[name="fonte"]:checked');
        const activeSource = activeRadio ? activeRadio.value : 'biblioteca';

        if (activeSource === 'tmdb') {
            if (dropdownBiblioteca) dropdownBiblioteca.style.display = 'none';
            if (dropdownTmdb) dropdownTmdb.style.display = 'inline-block';
            if (dropdownColecao) dropdownColecao.style.display = 'none';
            updateHiddenGenre(dropdownTmdb);
        } else {
            if (dropdownBiblioteca) dropdownBiblioteca.style.display = 'inline-block';
            if (dropdownTmdb) dropdownTmdb.style.display = 'none';
            if (dropdownColecao) {
                dropdownColecao.style.display = activeSource === 'colecao' ? 'inline-block' : 'none';
            }
            updateHiddenGenre(dropdownBiblioteca);
        }
    }

    function updateHiddenGenre(dropdownContainer) {
        if (!dropdownContainer || !generoInput) return;
        const activeOption = dropdownContainer.querySelector('.filter-select-option.active');
        if (activeOption) {
            generoInput.value = activeOption.dataset.value ?? '';
        }
    }

    sourceRadios.forEach(radio => {
        radio.addEventListener('change', toggleSource);
    });

    // Handle Custom Dropdown Toggles
    const filterBtns = Array.from(form.querySelectorAll('.filter-btn'));
    filterBtns.forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            const filterType = btn.dataset.filter;
            const menu = form.querySelector(`.filter-menu[data-menu="${filterType}"]`);
            if (!menu) return;

            const isAlreadyActive = menu.classList.contains('active');

            form.querySelectorAll('.filter-menu').forEach(m => {
                if (m !== menu) m.classList.remove('active');
            });
            filterBtns.forEach(b => {
                if (b !== btn) b.classList.remove('active');
            });

            if (!isAlreadyActive) {
                menu.classList.add('active');
                btn.classList.add('active');
            } else {
                menu.classList.remove('active');
                btn.classList.remove('active');
            }
        });
    });

    // Close menus on click outside
    document.addEventListener('click', () => {
        form.querySelectorAll('.filter-menu').forEach(m => m.classList.remove('active'));
        filterBtns.forEach(b => b.classList.remove('active'));
    });

    // Option selection (Gênero & Coleção)
    const optionBtns = Array.from(form.querySelectorAll('.filter-select-option'));
    optionBtns.forEach(opt => {
        opt.addEventListener('click', (e) => {
            e.stopPropagation();
            const value = opt.dataset.value ?? '';
            const targetInputId = opt.dataset.targetInput || 'generoInput';
            const targetInput = document.getElementById(targetInputId) || (targetInputId === 'colecaoInput' ? colecaoInput : generoInput);

            if (targetInput) {
                targetInput.value = value;
            }

            const menu = opt.closest('.filter-menu');
            if (menu) {
                menu.querySelectorAll('.filter-select-option').forEach(o => o.classList.remove('active'));
                opt.classList.add('active');
                menu.classList.remove('active');
            }

            const filterType = menu ? menu.dataset.menu : null;
            if (filterType) {
                const btn = form.querySelector(`.filter-btn[data-filter="${filterType}"]`);
                if (btn) {
                    btn.classList.remove('active');
                    const labelEl = btn.querySelector('.filter-label');
                    if (labelEl) {
                        labelEl.textContent = opt.dataset.label || labelEl.dataset.defaultLabel || labelEl.textContent;
                    }
                }
            }
        });
    });

    toggleSource();

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (isDrawing) return;
        isDrawing = true;

        if (ui.submitBtn) {
            ui.submitBtn.disabled = true;
            ui.submitBtn.innerHTML = '<i class="fa-solid fa-dice fa-spin" aria-hidden="true"></i> <span>Sorteando...</span>';
        }

        try {
            await handleSubmit(form, ui, urls);
        } finally {
            isDrawing = false;
            if (ui.submitBtn) {
                ui.submitBtn.disabled = false;
                ui.submitBtn.innerHTML = '<i class="fa-solid fa-dice" aria-hidden="true"></i> <span>Sortear Filme</span>';
            }
        }
    });
}

/* =========================
   HANDLER PRINCIPAL
========================= */

async function handleSubmit(form, ui, urls) {
    const formData = new FormData(form);

    if (ui.resultBox) {
        ui.resultBox.classList.add('hidden');
    }

    fadeOutPoster(ui.posterImg);

    try {
        const [filmeSorteado, filmes] = await Promise.all([
            sortearFilme(formData, urls.sortear),
            buscarFilmesAleatorios(formData, urls.aleatorios),
        ]);

        if (!filmeSorteado || filmeSorteado.error) {
            ui.posterImg.classList.remove('animate-fade-out');
            if (filmeSorteado?.toast) {
                Toast.show(filmeSorteado.toast);
            } else {
                Toast.show({
                    type: 'warning',
                    message: filmeSorteado?.error || 'Nenhum filme encontrado com estes filtros.',
                });
            }
            return;
        }

        const trackList = filmes.length
            ? filmes
            : [{ id: filmeSorteado.id, titulo: filmeSorteado.nome, poster: filmeSorteado.poster }];

        montarRoleta(ui.rouletteTrack, trackList, filmeSorteado.poster);
        await animarRoleta(ui);

        mostrarFilmeSorteado(ui, filmeSorteado);
    } catch (err) {
        console.error('Erro ao sortear filme:', err);
        ui.posterImg.classList.remove('animate-fade-out');
        Toast.show({
            type: 'error',
            message: 'Não foi possível sortear um filme agora. Tente novamente.',
        });
    }
}

/* =========================
   FETCH
========================= */

async function sortearFilme(formData, url) {
    const res = await fetch(url, {
        method: 'POST',
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': formData.get('_token'),
        },
        body: formData,
    });

    return res.json();
}

async function buscarFilmesAleatorios(formData, url) {
    const params = new URLSearchParams({
        ano: formData.get('ano') || '',
        diretor: formData.get('diretor') || '',
        genero: formData.get('genero') || '',
        fonte: formData.get('fonte') || 'biblioteca',
        colecao_id: formData.get('colecao_id') || '',
    });

    const res = await fetch(`${url}?${params}`, {
        headers: { 'Accept': 'application/json' },
    });
    const data = await res.json();

    return data.results || [];
}

/* =========================
   UI
========================= */

function getUIElements() {
    return {
        posterImg: document.getElementById('filmePoster'),
        rouletteContainer: document.getElementById('rouletteContainer'),
        rouletteTrack: document.getElementById('rouletteTrack'),
        submitBtn: document.getElementById('btnSortear'),
        resultBox: document.getElementById('filmeSorteadoResult'),
        resultTitle: document.getElementById('filmeSorteadoTitulo'),
        resultLink: document.getElementById('filmeSorteadoLink'),
    };
}

function fadeOutPoster(poster) {
    poster.classList.add('animate-fade-out');
}

function montarRoleta(track, filmes, posterFinal) {
    track.innerHTML = '';

    const repeatedPosters = [];
    for (let i = 0; i < 4; i++) {
        filmes.forEach(filme => {
            repeatedPosters.push(filme.poster);
        });
    }

    repeatedPosters.forEach(posterSrc => {
        track.appendChild(criarPoster(posterSrc));
    });

    track.appendChild(criarPoster(posterFinal));
}

function criarPoster(src) {
    const img = document.createElement('img');
    img.src = src;
    img.className = 'roulette-poster';
    return img;
}

async function animarRoleta({ rouletteContainer, rouletteTrack }) {
    rouletteContainer.style.display = 'flex';
    rouletteTrack.style.transform = 'translateX(0)';
    rouletteTrack.style.transition = 'none';
    void rouletteTrack.offsetWidth;

    await sleep(50);

    const posters = Array.from(rouletteTrack.children);
    if (posters.length === 0) return;

    const posterWidth = posters[0].offsetWidth || 80;
    const gap = 10;
    const N = posters.length;

    const trackWidth = N * posterWidth + (N - 1) * gap;
    const trackCenter = trackWidth / 2;
    const lastElementCenter = (N - 1) * (posterWidth + gap) + posterWidth / 2;
    const distance = lastElementCenter - trackCenter;

    const duracao = 4;

    rouletteTrack.style.transition =
        `transform ${duracao}s cubic-bezier(0.05, 0.9, 0.1, 1)`;

    rouletteTrack.style.transform = `translateX(-${distance}px)`;

    await sleep(duracao * 1000 + 100);

    rouletteContainer.style.display = 'none';
}

function mostrarFilmeSorteado(ui, filme) {
    const targetUrl = filme.fonte === 'biblioteca'
        ? `/filmes/${filme.id}`
        : `/filmes/tmdb/${filme.id}`;

    const pageEl = document.getElementById('filme-dia-page');
    if (pageEl && filme.theme) {
        if (filme.theme.primary) {
            pageEl.style.setProperty('--day-accent-rgb', filme.theme.primary);
        }
        if (filme.theme.secondary) {
            pageEl.style.setProperty('--day-secondary-rgb', filme.theme.secondary);
        }
        pageEl.classList.add('has-drawn-theme');
    }

    ui.posterImg.src = filme.poster;
    ui.posterImg.title = filme.nome;
    ui.posterImg.style.cursor = 'pointer';
    ui.posterImg.onclick = () => {
        window.location.href = targetUrl;
    };

    if (ui.resultBox && ui.resultTitle && ui.resultLink) {
        ui.resultTitle.textContent = filme.nome;
        ui.resultLink.href = targetUrl;
        ui.resultBox.classList.remove('hidden');
    }

    ui.posterImg.classList.remove('animate-fade-out');
    ui.posterImg.classList.add('animate-fade-in');

    setTimeout(() => {
        ui.posterImg.classList.remove('animate-fade-in');
    }, 800);
}

/* =========================
   UTILS
========================= */

function sleep(ms) {
    return new Promise(resolve => setTimeout(resolve, ms));
}
