import Toast from '../components/toastComp/Toast';

const PRESET_STORAGE_KEY = 'kfilmes_share_preset_v1';

const RATIO_META = {
    '9:16': { slug: '9x16', label: '9:16 • 1080×1920', w: 540, h: 960 },
    '4:5':  { slug: '4x5',  label: '4:5 • 1080×1350',  w: 540, h: 675 },
    '1:1':  { slug: '1x1',  label: '1:1 • 1080×1080',  w: 540, h: 540 },
};

const TOTAL_STEPS = 5;

function showToast(payload, fallbackType = 'info', fallbackMessage = '') {
    if (!payload) {
        if (fallbackMessage) {
            Toast.show({ type: fallbackType, message: fallbackMessage });
        }
        return;
    }

    if (Array.isArray(payload.toasts)) {
        payload.toasts.forEach((toast) => Toast.show(toast));
        return;
    }

    Toast.show(payload);
}

function optimizeUploadedImage(file, maxSide = 1920) {
    return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onerror = () => reject(new Error('Falha ao ler arquivo.'));
        reader.onload = () => {
            const img = new Image();
            img.onerror = () => reject(new Error('Arquivo de imagem inválido.'));
            img.onload = () => {
                const largest = Math.max(img.naturalWidth, img.naturalHeight);
                if (largest <= maxSide && file.size <= 3.5 * 1024 * 1024) {
                    resolve(file);
                    return;
                }

                const scale = Math.min(1, maxSide / largest);
                const canvas = document.createElement('canvas');
                canvas.width = Math.max(1, Math.round(img.naturalWidth * scale));
                canvas.height = Math.max(1, Math.round(img.naturalHeight * scale));
                const ctx = canvas.getContext('2d');
                ctx.imageSmoothingEnabled = true;
                ctx.imageSmoothingQuality = 'high';
                ctx.drawImage(img, 0, 0, canvas.width, canvas.height);

                const mime = file.type === 'image/png' ? 'image/png' : 'image/jpeg';
                canvas.toBlob(
                    (blob) => {
                        if (!blob) {
                            resolve(file);
                            return;
                        }
                        const ext = mime === 'image/png' ? 'png' : 'jpg';
                        resolve(new File([blob], `upload.${ext}`, { type: mime }));
                    },
                    mime,
                    0.92
                );
            };
            img.src = reader.result;
        };
        reader.readAsDataURL(file);
    });
}

async function blobToPngBlob(blob) {
    if (blob.type === 'image/png') return blob;

    return new Promise((resolve, reject) => {
        const url = URL.createObjectURL(blob);
        const img = new Image();
        img.onload = () => {
            const canvas = document.createElement('canvas');
            canvas.width = img.naturalWidth;
            canvas.height = img.naturalHeight;
            canvas.getContext('2d').drawImage(img, 0, 0);
            URL.revokeObjectURL(url);
            canvas.toBlob((pngBlob) => {
                if (pngBlob) resolve(pngBlob);
                else reject(new Error('Falha ao converter para PNG.'));
            }, 'image/png');
        };
        img.onerror = () => {
            URL.revokeObjectURL(url);
            reject(new Error('Falha ao carregar imagem para cópia.'));
        };
        img.src = url;
    });
}

export default function initShare() {
    const studioRoot = document.querySelector('.share-studio-page');
    const preview = document.getElementById('share-preview');
    if (!studioRoot || !preview) return;

    const defaults = {
        posterUrl: studioRoot.dataset.defaultPoster || '',
        backdropUrl: studioRoot.dataset.defaultBackdrop || '',
        logoUrl: studioRoot.dataset.defaultLogo || '',
        title: studioRoot.dataset.defaultTitle || '',
        rating: parseFloat(studioRoot.dataset.defaultRating || '0') || 0,
        accent: (studioRoot.dataset.defaultAccent || '#F59E0B').toUpperCase(),
        titleStyle: studioRoot.dataset.defaultTitleStyle || 'text',
    };

    const state = {
        step: 1,
        ratio: '9:16',
        layout: 'minimal',
        theme: 'movie-backdrop',
        fontFamily: 'outfit',
        accentColor: defaults.accent,
        bgType: 'backdrop',
        bgBlur: 6,
        bgBrightness: 0.72,
        overlayDarkness: 42,
        vignette: 35,
        grain: 12,
        posterX: 50,
        posterY: 40,
        posterScale: 1.0,
        titleX: 50,
        titleY: 74,
        titleScale: 1.0,
        ratingX: 50,
        ratingY: 84,
        ratingScale: 1.0,
        hasManualPositions: false,
        titleStyle: (defaults.titleStyle === 'logo' && defaults.logoUrl) ? 'logo' : 'text',
        customTitle: defaults.title,
        showPoster: true,
        showTitle: true,
        showRating: defaults.rating > 0,
        ratingStyle: 'number',
        hideEmptyStars: false,
        customRating: defaults.rating,
        showPalette: false,
        showWatermark: false,
        watermarkText: 'K-Filmes',
        exportFormat: 'png',
        safeZone: false,
        logoUrl: defaults.logoUrl,
    };

    // Arquivos locais temporários (upload do dispositivo)
    let uploadedPosterFile = null;
    let uploadedBackdropFile = null;
    let uploadedPosterObjectUrl = null;
    let uploadedBackdropObjectUrl = null;

    // Estado da imagem gerada
    let generatedImageUrl = null;
    let generatedImageBlob = null;
    let generatedFilename = 'kfilmes-share.png';
    let generatedFormat = 'png';
    let hasGenerated = false;
    let isDirty = false;
    let lastPreShareToastAt = 0;
    let currentPreviewScale = 0.5;
    let selectedItem = null;

    const isMobile = /Android|iPhone|iPad/i.test(navigator.userAgent);

    // Referências do DOM
    const progressFill = document.getElementById('studio-progress-fill');
    const stepBtns = document.querySelectorAll('.studio-step-btn');
    const stepPanels = document.querySelectorAll('.studio-step-panel');
    const btnStepPrev = document.getElementById('btn-step-prev');
    const btnStepNext = document.getElementById('btn-step-next');

    const resText = document.getElementById('studio-res-text');
    const exportSummaryRatio = document.getElementById('export-summary-ratio');
    const exportSummaryFormat = document.getElementById('export-summary-format');
    const dirtyNote = document.getElementById('studio-dirty-note');
    const dragHint = document.getElementById('canvas-drag-hint');
    const safeZoneEl = document.getElementById('preview-safe-zone');
    const btnSafeZone = document.getElementById('btn-toggle-safe-zone');
    const stagePanel = document.getElementById('studio-stage-panel');
    const stageViewport = document.getElementById('studio-stage-viewport');
    const previewSlot = document.getElementById('studio-preview-slot');
    const btnFullscreen = document.getElementById('btn-fullscreen-preview');
    const snapGuideX = document.getElementById('snap-guide-x');
    const snapGuideY = document.getElementById('snap-guide-y');

    const dragPosterCard = document.getElementById('drag-poster-card');
    const dragTitleCard = document.getElementById('drag-title-card');
    const dragRatingCard = document.getElementById('drag-rating-card');

    const form = document.getElementById('share-form');
    const loading = document.getElementById('page-loading');
    const submitBtn = document.getElementById('btn-generate-share');

    const btnCopyImage = document.getElementById('btn-copy-image');
    const btnDownloadAgain = document.getElementById('btn-download-again');
    const btnNativeShare = document.getElementById('btn-native-share');
    const btnInstagram = document.getElementById('btn-instagram');
    const btnWhatsapp = document.getElementById('btn-whatsapp');
    const btnTwitter = document.getElementById('btn-twitter');

    // Hidden inputs do form
    const hidden = {
        ratio: document.getElementById('share-ratio-input'),
        layout: document.getElementById('share-layout-input'),
        theme: document.getElementById('share-theme-input'),
        fontFamily: document.getElementById('share-font-input'),
        accentColor: document.getElementById('share-accent-input'),
        customBackdrop: document.getElementById('share-custom-backdrop-input'),
        customPoster: document.getElementById('share-custom-poster-input'),
        customLogo: document.getElementById('share-custom-logo-input'),
        posterX: document.getElementById('share-poster-x-input'),
        posterY: document.getElementById('share-poster-y-input'),
        posterScale: document.getElementById('share-poster-scale-input'),
        titleX: document.getElementById('share-title-x-input'),
        titleY: document.getElementById('share-title-y-input'),
        titleScale: document.getElementById('share-title-scale-input'),
        ratingX: document.getElementById('share-rating-x-input'),
        ratingY: document.getElementById('share-rating-y-input'),
        ratingScale: document.getElementById('share-rating-scale-input'),
        bgType: document.getElementById('share-bg-type-input'),
        bgBlur: document.getElementById('share-bg-blur-input'),
        bgBrightness: document.getElementById('share-bg-brightness-input'),
        overlayDarkness: document.getElementById('share-overlay-darkness-input'),
        vignette: document.getElementById('share-vignette-input'),
        grain: document.getElementById('share-grain-input'),
        titleStyle: document.getElementById('share-title-style-input'),
        customTitle: document.getElementById('share-custom-title-hidden'),
        showPoster: document.getElementById('share-show-poster-input'),
        showTitle: document.getElementById('share-show-title-input'),
        showRating: document.getElementById('share-show-rating-input'),
        showPalette: document.getElementById('share-show-palette-input'),
        ratingStyle: document.getElementById('share-rating-style-input'),
        hideEmptyStars: document.getElementById('share-hide-empty-stars-input'),
        customRating: document.getElementById('share-custom-rating-hidden'),
        showWatermark: document.getElementById('share-show-watermark-input'),
        watermarkText: document.getElementById('share-watermark-hidden'),
        exportFormat: document.getElementById('share-export-format-input'),
    };

    // Mostrar botão de compartilhamento nativo se suportado pelo navegador
    const supportsNativeFileShare = typeof navigator.share === 'function' && typeof navigator.canShare === 'function';
    if (btnNativeShare && supportsNativeFileShare) {
        btnNativeShare.classList.remove('hidden');
    }

    function markDirty() {
        if (!hasGenerated) return;
        isDirty = true;
        dirtyNote?.classList.remove('hidden');
    }

    function setShareActionsEnabled(enabled) {
        [btnCopyImage, btnDownloadAgain, btnNativeShare, btnInstagram, btnWhatsapp, btnTwitter].forEach((btn) => {
            if (btn) btn.disabled = !enabled;
        });
    }

    function notifyGenerateFirst() {
        const now = Date.now();
        if (now - lastPreShareToastAt < 1200) return;
        lastPreShareToastAt = now;
        Toast.show({
            type: 'info',
            message: 'Gere a imagem antes de copiar ou compartilhar.',
            timeout: 2500,
        });
    }

    // ==========================================
    // WIZARD (5 ETAPAS)
    // ==========================================
    function goToStep(stepNum) {
        const target = Math.max(1, Math.min(TOTAL_STEPS, Number(stepNum) || 1));
        state.step = target;

        stepBtns.forEach((btn) => {
            const n = Number(btn.dataset.step);
            const active = n === target;
            btn.classList.toggle('is-active', active);
            btn.classList.toggle('is-completed', n < target);
            btn.setAttribute('aria-selected', active ? 'true' : 'false');
        });

        stepPanels.forEach((panel) => {
            const active = Number(panel.dataset.stepPanel) === target;
            panel.classList.toggle('is-active', active);
        });

        if (progressFill) {
            progressFill.style.width = `${(target / TOTAL_STEPS) * 100}%`;
        }

        if (btnStepPrev) btnStepPrev.disabled = target <= 1;
        if (btnStepNext) {
            btnStepNext.classList.toggle('hidden', target >= TOTAL_STEPS);
        }
    }

    stepBtns.forEach((btn) => {
        btn.addEventListener('click', () => goToStep(btn.dataset.step));
    });
    btnStepPrev?.addEventListener('click', () => goToStep(state.step - 1));
    btnStepNext?.addEventListener('click', () => goToStep(state.step + 1));

    // ==========================================
    // SINCRONIZAÇÃO COMPLETA DO PREVIEW E FORM
    // ==========================================
    function renderStarsHtml(rating10) {
        const rounded = Math.round(Math.max(0, Math.min(10, rating10)));
        const full = Math.floor(rounded / 2);
        const hasHalf = rounded % 2 === 1;
        const empty = Math.max(0, 5 - full - (hasHalf ? 1 : 0));

        let html = '';
        for (let i = 0; i < full; i++) html += '<i class="fa-solid fa-star star-full"></i>';
        if (hasHalf) html += '<i class="fa-solid fa-star-half-stroke star-half"></i>';
        for (let i = 0; i < empty; i++) html += '<i class="fa-regular fa-star star-empty"></i>';
        return html;
    }

    function formatRatingPtBr(value) {
        return Number(value || 0).toFixed(1).replace('.', ',');
    }

    function getDefaultCoordsForRatio(ratio, layout) {
        if (ratio === '4:5') {
            return {
                posterX: 50,
                posterY: 38,
                titleX: 50,
                titleY: layout === 'minimal' ? 75 : 78,
                ratingX: 50,
                ratingY: layout === 'minimal' ? 86 : 88,
            };
        }
        if (ratio === '1:1') {
            return {
                posterX: 50,
                posterY: 36,
                titleX: 50,
                titleY: layout === 'minimal' ? 74 : 76,
                ratingX: 50,
                ratingY: layout === 'minimal' ? 86 : 88,
            };
        }
        return {
            posterX: 50,
            posterY: 40,
            titleX: 50,
            titleY: layout === 'minimal' ? 74 : 78,
            ratingX: 50,
            ratingY: layout === 'minimal' ? 84 : 88,
        };
    }

    function updateItemUiScales() {
        const items = [
            [dragPosterCard, state.posterScale],
            [dragTitleCard, state.titleScale],
            [dragRatingCard, state.ratingScale],
        ];
        items.forEach(([el, itemScale]) => {
            if (!el) return;
            const inv = 1 / Math.max(0.15, currentPreviewScale * Math.max(0.25, itemScale));
            el.style.setProperty('--ui-inv-scale', inv.toFixed(4));
        });
    }

    function setSelectedItem(type) {
        selectedItem = type;
        dragPosterCard?.classList.toggle('is-selected', type === 'poster');
        dragTitleCard?.classList.toggle('is-selected', type === 'title');
        dragRatingCard?.classList.toggle('is-selected', type === 'rating');
    }

    function fitPreviewToStage() {
        if (!stageViewport || !previewSlot) return;
        const ratioMeta = RATIO_META[state.ratio] || RATIO_META['9:16'];
        const availW = Math.max(120, stageViewport.clientWidth - 20);
        const availH = Math.max(160, stageViewport.clientHeight - 20);
        const scale = Math.max(0.18, Math.min(availW / ratioMeta.w, availH / ratioMeta.h, 1.35));

        currentPreviewScale = scale;
        previewSlot.style.setProperty('--card-w', `${ratioMeta.w}px`);
        previewSlot.style.setProperty('--card-h', `${ratioMeta.h}px`);
        previewSlot.style.setProperty('--preview-scale', scale.toFixed(4));
        updateItemUiScales();
    }

    if (typeof ResizeObserver === 'function' && stageViewport) {
        new ResizeObserver(() => fitPreviewToStage()).observe(stageViewport);
    }
    window.addEventListener('resize', fitPreviewToStage);

    function setFullscreen(open) {
        if (!stagePanel || !btnFullscreen) return;
        stagePanel.classList.toggle('is-fullscreen', open);
        btnFullscreen.classList.toggle('active', open);
        btnFullscreen.setAttribute('aria-pressed', open ? 'true' : 'false');
        btnFullscreen.innerHTML = open
            ? '<i class="fa-solid fa-compress"></i> Fechar'
            : '<i class="fa-solid fa-expand"></i> Ampliar';
        requestAnimationFrame(() => fitPreviewToStage());
    }

    btnFullscreen?.addEventListener('click', () => {
        setFullscreen(!stagePanel?.classList.contains('is-fullscreen'));
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && stagePanel?.classList.contains('is-fullscreen')) {
            setFullscreen(false);
        }
    });

    function syncPreviewAndInputs() {
        const ratioMeta = RATIO_META[state.ratio] || RATIO_META['9:16'];

        // Classes principais do card
        preview.className = `share-preview ratio-${ratioMeta.slug} layout-${state.layout} theme-${state.theme} font-${state.fontFamily}`;

        // Variáveis CSS globais de atmosfera
        preview.style.setProperty('--share-accent', state.accentColor);
        preview.style.setProperty('--share-overlay-alpha', (state.overlayDarkness / 100).toFixed(2));
        preview.style.setProperty('--share-vignette-alpha', (state.vignette / 100).toFixed(2));
        preview.style.setProperty('--share-grain-alpha', (state.grain / 100).toFixed(2));
        preview.style.setProperty('--poster-scale', state.posterScale.toFixed(2));

        // Badge de resolução e resumo
        if (resText) resText.textContent = ratioMeta.label;
        if (exportSummaryRatio) exportSummaryRatio.textContent = ratioMeta.label;
        if (exportSummaryFormat) {
            exportSummaryFormat.textContent = state.exportFormat === 'jpg' ? 'JPG COMPACTO' : 'PNG HD';
        }

        // Fundo backdrop/poster + filtros em TODOS os layouts
        const effectiveBgType = state.layout === 'full-poster' ? 'poster' : state.bgType;
        const bgBackdropImg = preview.querySelector('.preview-bg-backdrop');
        const bgPosterImg = preview.querySelector('.preview-bg-poster');
        const filterStr = `blur(${state.bgBlur}px) brightness(${state.bgBrightness}) contrast(1.04)`;

        if (bgBackdropImg) {
            bgBackdropImg.style.filter = filterStr;
            bgBackdropImg.style.display = effectiveBgType === 'poster' ? 'none' : 'block';
        }
        if (bgPosterImg) {
            bgPosterImg.style.filter = filterStr;
            bgPosterImg.style.display = effectiveBgType === 'poster' ? 'block' : 'none';
        }

        // Posicionamento livre universal dos 3 elementos independentes
        if (dragPosterCard) {
            dragPosterCard.classList.toggle('is-hidden', !state.showPoster);
            dragPosterCard.style.left = `${state.posterX}%`;
            dragPosterCard.style.top = `${state.posterY}%`;
            dragPosterCard.style.transform = `translate(-50%, -50%) scale(${state.posterScale})`;
        }

        if (dragTitleCard) {
            dragTitleCard.classList.toggle('is-hidden', !state.showTitle);
            dragTitleCard.style.left = `${state.titleX}%`;
            dragTitleCard.style.top = `${state.titleY}%`;
            dragTitleCard.style.transform = `translate(-50%, -50%) scale(${state.titleScale})`;
        }

        const canShowRating = state.showRating && state.customRating > 0;
        if (dragRatingCard) {
            dragRatingCard.classList.toggle('is-hidden', !canShowRating);
            dragRatingCard.style.left = `${state.ratingX}%`;
            dragRatingCard.style.top = `${state.ratingY}%`;
            dragRatingCard.style.transform = `translate(-50%, -50%) scale(${state.ratingScale})`;
        }

        safeZoneEl?.classList.toggle('hidden', !state.safeZone);
        if (btnSafeZone) {
            btnSafeZone.classList.toggle('active', state.safeZone);
            btnSafeZone.setAttribute('aria-pressed', state.safeZone ? 'true' : 'false');
        }

        // Título / Logo
        const effectiveTitleStyle = (state.titleStyle === 'logo' && state.logoUrl) ? 'logo' : 'text';
        const logoWrapper = preview.querySelector('.preview-logo-wrapper');
        const logoImg = preview.querySelector('.preview-logo-img');
        const titleEl = preview.querySelector('.preview-title');

        if (logoImg && state.logoUrl && logoImg.getAttribute('src') !== state.logoUrl) {
            logoImg.src = state.logoUrl;
        }
        if (titleEl) {
            titleEl.textContent = state.customTitle || defaults.title;
            titleEl.classList.toggle('hidden', effectiveTitleStyle === 'logo');
        }
        if (logoWrapper) {
            logoWrapper.classList.toggle('hidden', effectiveTitleStyle !== 'logo');
        }

        // Nota & Estrelas
        const ratingBadge = document.getElementById('preview-rating-badge');
        const starsWrap = document.getElementById('preview-stars-wrapper');
        const ratingValEl = document.getElementById('preview-rating-value');
        const ratingStarsDiv = ratingBadge?.querySelector('.rating-display-stars');
        const ratingNumDiv = ratingBadge?.querySelector('.rating-display-number');
        const ratingBothSep = ratingBadge?.querySelector('.rating-both-sep');
        const ratingStarIcon = ratingNumDiv?.querySelector('.star-icon');

        if (ratingBadge) {
            ratingBadge.className = `preview-rating-badge style-${state.ratingStyle}${state.hideEmptyStars ? ' is-hide-empty-stars' : ''}`;
        }
        if (starsWrap) starsWrap.innerHTML = renderStarsHtml(state.customRating);
        if (ratingValEl) ratingValEl.textContent = formatRatingPtBr(state.customRating);
        if (ratingStarsDiv) ratingStarsDiv.classList.toggle('hidden', state.ratingStyle === 'number');
        if (ratingNumDiv) ratingNumDiv.classList.toggle('hidden', state.ratingStyle === 'stars');
        if (ratingBothSep) ratingBothSep.classList.toggle('hidden', state.ratingStyle !== 'both');
        if (ratingStarIcon) ratingStarIcon.classList.toggle('hidden', state.ratingStyle === 'both');

        updateItemUiScales();

        // Paleta & Watermark
        const paletteStrip = document.getElementById('preview-palette-strip');
        if (paletteStrip) {
            paletteStrip.style.display = state.showPalette ? '' : 'none';
        }
        const watermarkEl = document.getElementById('preview-watermark');
        if (watermarkEl) {
            const txt = state.watermarkText.trim();
            watermarkEl.textContent = txt;
            watermarkEl.style.display = state.showWatermark && txt !== '' ? '' : 'none';
        }

        // Sincronizar UI dos controles
        document.querySelectorAll('[data-ratio]').forEach((b) => b.classList.toggle('is-selected', b.dataset.ratio === state.ratio));
        document.querySelectorAll('[data-layout]').forEach((b) => b.classList.toggle('is-selected', b.dataset.layout === state.layout));
        document.querySelectorAll('.theme-btn[data-theme]').forEach((b) => b.classList.toggle('selected', b.dataset.theme === state.theme));
        document.querySelectorAll('[data-font]').forEach((b) => b.classList.toggle('active', b.dataset.font === state.fontFamily));
        document.querySelectorAll('[data-export-format]').forEach((b) => b.classList.toggle('is-selected', b.dataset.exportFormat === state.exportFormat));

        document.querySelectorAll('.accent-dot-btn').forEach((b) => {
            b.classList.toggle('active', (b.dataset.accentHex || '').toUpperCase() === state.accentColor.toUpperCase());
        });
        const accentPicker = document.getElementById('share-accent-color-picker');
        const accentLabel = document.getElementById('share-accent-hex-label');
        if (accentPicker) accentPicker.value = state.accentColor;
        if (accentLabel) accentLabel.textContent = state.accentColor.toUpperCase();

        document.getElementById('btn-bg-type-backdrop')?.classList.toggle('active', state.bgType === 'backdrop');
        document.getElementById('btn-bg-type-poster')?.classList.toggle('active', state.bgType === 'poster');
        document.getElementById('btn-title-style-logo')?.classList.toggle('active', effectiveTitleStyle === 'logo');
        document.getElementById('btn-title-style-text')?.classList.toggle('active', effectiveTitleStyle === 'text');
        document.getElementById('btn-toggle-title')?.classList.toggle('active', state.showTitle);
        document.getElementById('btn-toggle-rating')?.classList.toggle('active', state.showRating);
        document.querySelectorAll('[data-action="toggle-poster"]').forEach((btn) => {
            btn.classList.toggle('active', state.showPoster);
            btn.textContent = state.showPoster ? 'On' : 'Off';
            btn.setAttribute('aria-pressed', state.showPoster ? 'true' : 'false');
        });
        document.getElementById('btn-rating-style-number')?.classList.toggle('active', state.ratingStyle === 'number');
        document.getElementById('btn-rating-style-stars')?.classList.toggle('active', state.ratingStyle === 'stars');
        document.getElementById('btn-rating-style-both')?.classList.toggle('active', state.ratingStyle === 'both');

        const btnHideEmpty = document.getElementById('btn-hide-empty-stars');
        if (btnHideEmpty) {
            btnHideEmpty.classList.toggle('active', state.hideEmptyStars);
            btnHideEmpty.textContent = state.hideEmptyStars ? 'On' : 'Off';
            btnHideEmpty.setAttribute('aria-pressed', state.hideEmptyStars ? 'true' : 'false');
        }
        const btnPalette = document.getElementById('btn-toggle-palette');
        if (btnPalette) {
            btnPalette.classList.toggle('active', state.showPalette);
            btnPalette.textContent = state.showPalette ? 'On' : 'Off';
            btnPalette.setAttribute('aria-pressed', state.showPalette ? 'true' : 'false');
        }
        const btnWm = document.getElementById('btn-toggle-watermark');
        if (btnWm) {
            btnWm.classList.toggle('active', state.showWatermark);
            btnWm.textContent = state.showWatermark ? 'On' : 'Off';
            btnWm.setAttribute('aria-pressed', state.showWatermark ? 'true' : 'false');
        }

        const titleScaleLabel = document.getElementById('title-scale-label');
        if (titleScaleLabel) {
            titleScaleLabel.textContent = effectiveTitleStyle === 'logo' ? 'Tamanho da Logo' : 'Tamanho do Título';
        }

        // Badges numéricos dos sliders
        const setText = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
        setText('poster-scale-value', `${Math.round(state.posterScale * 100)}%`);
        setText('title-scale-value', `${Math.round(state.titleScale * 100)}%`);
        setText('rating-scale-value', `${Math.round(state.ratingScale * 100)}%`);
        setText('bg-blur-value', `${Math.round(state.bgBlur)}px`);
        setText('bg-brightness-value', `${Math.round(state.bgBrightness * 100)}%`);
        setText('overlay-darkness-value', `${Math.round(state.overlayDarkness)}%`);
        setText('vignette-value', `${Math.round(state.vignette)}%`);
        setText('grain-value', `${Math.round(state.grain)}%`);
        setText('custom-rating-value', formatRatingPtBr(state.customRating));

        // Sincronizar valores dos sliders e inputs de texto
        const setVal = (id, val) => { const el = document.getElementById(id); if (el && String(el.value) !== String(val)) el.value = val; };
        setVal('share-poster-scale-slider', state.posterScale);
        setVal('share-title-scale-slider', state.titleScale);
        setVal('share-rating-scale-slider', state.ratingScale);
        setVal('share-bg-blur-slider', state.bgBlur);
        setVal('share-bg-brightness-slider', state.bgBrightness);
        setVal('share-overlay-darkness-slider', state.overlayDarkness);
        setVal('share-vignette-slider', state.vignette);
        setVal('share-grain-slider', state.grain);
        setVal('share-custom-rating-slider', state.customRating.toFixed(1));
        setVal('share-custom-title-input', state.customTitle);
        setVal('share-watermark-input', state.watermarkText);

        // Hidden inputs do form
        if (hidden.ratio) hidden.ratio.value = state.ratio;
        if (hidden.layout) hidden.layout.value = state.layout;
        if (hidden.theme) hidden.theme.value = state.theme;
        if (hidden.fontFamily) hidden.fontFamily.value = state.fontFamily;
        if (hidden.accentColor) hidden.accentColor.value = state.accentColor;
        if (hidden.customLogo) hidden.customLogo.value = state.logoUrl || '';
        if (hidden.posterX) hidden.posterX.value = state.posterX.toFixed(2);
        if (hidden.posterY) hidden.posterY.value = state.posterY.toFixed(2);
        if (hidden.posterScale) hidden.posterScale.value = state.posterScale.toFixed(2);
        if (hidden.titleX) hidden.titleX.value = state.titleX.toFixed(2);
        if (hidden.titleY) hidden.titleY.value = state.titleY.toFixed(2);
        if (hidden.titleScale) hidden.titleScale.value = state.titleScale.toFixed(2);
        if (hidden.ratingX) hidden.ratingX.value = state.ratingX.toFixed(2);
        if (hidden.ratingY) hidden.ratingY.value = state.ratingY.toFixed(2);
        if (hidden.ratingScale) hidden.ratingScale.value = state.ratingScale.toFixed(2);
        if (hidden.bgType) hidden.bgType.value = state.bgType;
        if (hidden.bgBlur) hidden.bgBlur.value = Math.round(state.bgBlur);
        if (hidden.bgBrightness) hidden.bgBrightness.value = state.bgBrightness.toFixed(2);
        if (hidden.overlayDarkness) hidden.overlayDarkness.value = Math.round(state.overlayDarkness);
        if (hidden.vignette) hidden.vignette.value = Math.round(state.vignette);
        if (hidden.grain) hidden.grain.value = Math.round(state.grain);
        if (hidden.titleStyle) hidden.titleStyle.value = effectiveTitleStyle;
        if (hidden.customTitle) hidden.customTitle.value = state.customTitle;
        if (hidden.showPoster) hidden.showPoster.value = state.showPoster ? '1' : '0';
        if (hidden.showTitle) hidden.showTitle.value = state.showTitle ? '1' : '0';
        if (hidden.showRating) hidden.showRating.value = state.showRating ? '1' : '0';
        if (hidden.showPalette) hidden.showPalette.value = state.showPalette ? '1' : '0';
        if (hidden.ratingStyle) hidden.ratingStyle.value = state.ratingStyle;
        if (hidden.hideEmptyStars) hidden.hideEmptyStars.value = state.hideEmptyStars ? '1' : '0';
        if (hidden.customRating) hidden.customRating.value = state.customRating.toFixed(1);
        if (hidden.showWatermark) hidden.showWatermark.value = state.showWatermark ? '1' : '0';
        if (hidden.watermarkText) hidden.watermarkText.value = state.watermarkText;
        if (hidden.exportFormat) hidden.exportFormat.value = state.exportFormat;

        fitPreviewToStage();
    }

    function updateState(patch, shouldMarkDirty = true) {
        Object.assign(state, patch);
        syncPreviewAndInputs();
        if (shouldMarkDirty) markDirty();
    }

    // ==========================================
    // LISTENERS DAS 5 ETAPAS
    // ==========================================
    document.querySelectorAll('[data-ratio]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const newRatio = btn.dataset.ratio;
            const patch = { ratio: newRatio };
            if (!state.hasManualPositions) {
                Object.assign(patch, getDefaultCoordsForRatio(newRatio, state.layout));
            }
            updateState(patch);
        });
    });

    document.querySelectorAll('[data-layout]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const newLayout = btn.dataset.layout;
            const coords = getDefaultCoordsForRatio(state.ratio, newLayout);

            if (newLayout === 'full-poster') {
                updateState({
                    layout: newLayout,
                    showPoster: false,
                    bgType: 'poster',
                    bgBlur: 0,
                    bgBrightness: 0.92,
                    hasManualPositions: false,
                    ...coords,
                });
            } else if (newLayout === 'custom-canvas') {
                updateState({
                    layout: newLayout,
                    showPoster: false,
                    bgType: 'backdrop',
                    bgBlur: 0,
                    bgBrightness: 0.88,
                    hasManualPositions: false,
                    ...coords,
                });
            } else {
                updateState({
                    layout: newLayout,
                    showPoster: true,
                    bgType: 'backdrop',
                    bgBlur: 6,
                    bgBrightness: 0.72,
                    hasManualPositions: false,
                    ...coords,
                });
            }
        });
    });

    document.querySelectorAll('.theme-btn[data-theme]').forEach((btn) => {
        btn.addEventListener('click', () => updateState({ theme: btn.dataset.theme }));
    });

    document.querySelectorAll('[data-font]').forEach((btn) => {
        btn.addEventListener('click', () => updateState({ fontFamily: btn.dataset.font }));
    });

    document.querySelectorAll('[data-export-format]').forEach((btn) => {
        btn.addEventListener('click', () => updateState({ exportFormat: btn.dataset.exportFormat }));
    });

    document.querySelectorAll('.accent-dot-btn').forEach((btn) => {
        btn.addEventListener('click', () => updateState({ accentColor: (btn.dataset.accentHex || '#F59E0B').toUpperCase() }));
    });

    document.getElementById('share-accent-color-picker')?.addEventListener('input', (e) => {
        updateState({ accentColor: e.target.value.toUpperCase() });
    });

    btnSafeZone?.addEventListener('click', () => {
        updateState({ safeZone: !state.safeZone }, false);
    });

    document.getElementById('btn-bg-type-backdrop')?.addEventListener('click', () => updateState({ bgType: 'backdrop' }));
    document.getElementById('btn-bg-type-poster')?.addEventListener('click', () => updateState({ bgType: 'poster' }));

    document.getElementById('btn-title-style-logo')?.addEventListener('click', () => updateState({ titleStyle: 'logo' }));
    document.getElementById('btn-title-style-text')?.addEventListener('click', () => updateState({ titleStyle: 'text' }));
    document.getElementById('btn-toggle-title')?.addEventListener('click', () => updateState({ showTitle: !state.showTitle }));
    document.querySelectorAll('[data-action="toggle-poster"]').forEach((btn) => {
        btn.addEventListener('click', () => updateState({ showPoster: !state.showPoster }));
    });
    document.getElementById('btn-toggle-rating')?.addEventListener('click', () => updateState({ showRating: !state.showRating }));
    document.getElementById('btn-rating-style-number')?.addEventListener('click', () => updateState({ ratingStyle: 'number' }));
    document.getElementById('btn-rating-style-stars')?.addEventListener('click', () => updateState({ ratingStyle: 'stars' }));
    document.getElementById('btn-rating-style-both')?.addEventListener('click', () => updateState({ ratingStyle: 'both' }));
    document.getElementById('btn-hide-empty-stars')?.addEventListener('click', () => updateState({ hideEmptyStars: !state.hideEmptyStars }));
    document.getElementById('btn-toggle-palette')?.addEventListener('click', () => updateState({ showPalette: !state.showPalette }));
    document.getElementById('btn-toggle-watermark')?.addEventListener('click', () => updateState({ showWatermark: !state.showWatermark }));

    const bindSlider = (id, key) => {
        document.getElementById(id)?.addEventListener('input', (e) => {
            updateState({ [key]: parseFloat(e.target.value) });
        });
    };

    bindSlider('share-poster-scale-slider', 'posterScale');
    bindSlider('share-title-scale-slider', 'titleScale');
    bindSlider('share-rating-scale-slider', 'ratingScale');
    bindSlider('share-bg-blur-slider', 'bgBlur');
    bindSlider('share-bg-brightness-slider', 'bgBrightness');
    bindSlider('share-overlay-darkness-slider', 'overlayDarkness');
    bindSlider('share-vignette-slider', 'vignette');
    bindSlider('share-grain-slider', 'grain');
    bindSlider('share-custom-rating-slider', 'customRating');

    document.getElementById('share-custom-title-input')?.addEventListener('input', (e) => {
        updateState({ customTitle: e.target.value });
    });

    document.getElementById('share-watermark-input')?.addEventListener('input', (e) => {
        updateState({ watermarkText: e.target.value });
    });

    // Fallback para texto caso a logo oficial falhe ao carregar
    const previewLogoImg = preview.querySelector('.preview-logo-img');
    previewLogoImg?.addEventListener('error', () => {
        if (state.titleStyle === 'logo') {
            updateState({ titleStyle: 'text' }, false);
        }
    });

    // ==========================================
    // GALERIA TMDB EM ALTA RESOLUÇÃO (w780 / original)
    // ==========================================
    function applyBackdropPreviewUrl(url) {
        const bgBackdropImg = preview.querySelector('.preview-bg-backdrop');
        if (bgBackdropImg) bgBackdropImg.src = url;
        const themeSwatch = document.querySelector('.theme-btn[data-theme="movie-backdrop"] .theme-swatch');
        if (themeSwatch) themeSwatch.style.backgroundImage = `url('${url}')`;
    }

    function applyPosterPreviewUrl(url) {
        const posterImg = preview.querySelector('.preview-poster-img');
        const bgPosterImg = preview.querySelector('.preview-bg-poster');
        if (posterImg) posterImg.src = url;
        if (bgPosterImg) bgPosterImg.src = url;
    }

    const editBackdropBtn = document.querySelector('[data-action="open-share-backdrop-selector"]');
    editBackdropBtn?.addEventListener('click', () => {
        const tmdbId = editBackdropBtn.dataset.tmdbId;
        if (!tmdbId || typeof window.ArtworkSelector !== 'function') return;

        new window.ArtworkSelector().open({
            tmdbId,
            type: 'all',
            current: '',
            onConfirm: (selectedPath) => {
                if (!selectedPath) return;
                const clean = selectedPath.startsWith('/') ? selectedPath : `/${selectedPath}`;
                const fullUrl = selectedPath.startsWith('http')
                    ? selectedPath
                    : `https://image.tmdb.org/t/p/original${clean}`;

                uploadedBackdropFile = null;
                if (uploadedBackdropObjectUrl) {
                    URL.revokeObjectURL(uploadedBackdropObjectUrl);
                    uploadedBackdropObjectUrl = null;
                }
                updateUploadBadges();

                applyBackdropPreviewUrl(fullUrl);
                if (hidden.customBackdrop) hidden.customBackdrop.value = fullUrl;
                markDirty();
                Toast.show({ type: 'success', message: 'Backdrop HD atualizado!', timeout: 2500 });
            },
        });
    });

    const editPosterBtn = document.querySelector('[data-action="open-share-poster-selector"]');
    editPosterBtn?.addEventListener('click', () => {
        const tmdbId = editPosterBtn.dataset.tmdbId;
        if (!tmdbId || typeof window.ArtworkSelector !== 'function') return;

        new window.ArtworkSelector().open({
            tmdbId,
            type: 'poster',
            current: '',
            onConfirm: (selectedPath) => {
                if (!selectedPath) return;
                const clean = selectedPath.startsWith('/') ? selectedPath : `/${selectedPath}`;
                const fullUrl = selectedPath.startsWith('http')
                    ? selectedPath
                    : `https://image.tmdb.org/t/p/w780${clean}`;

                uploadedPosterFile = null;
                if (uploadedPosterObjectUrl) {
                    URL.revokeObjectURL(uploadedPosterObjectUrl);
                    uploadedPosterObjectUrl = null;
                }
                updateUploadBadges();

                applyPosterPreviewUrl(fullUrl);
                if (hidden.customPoster) hidden.customPoster.value = fullUrl;
                markDirty();
                Toast.show({ type: 'success', message: 'Pôster HD atualizado!', timeout: 2500 });
            },
        });
    });

    document.querySelectorAll('[data-action="open-share-logo-selector"]').forEach((logoBtn) => {
        logoBtn.addEventListener('click', () => {
            const tmdbId = logoBtn.dataset.tmdbId;
            if (!tmdbId || typeof window.ArtworkSelector !== 'function') return;

            new window.ArtworkSelector().open({
                tmdbId,
                type: 'logo',
                current: state.logoUrl,
                onConfirm: (selectedPath, selectedArtwork) => {
                    if (!selectedPath && !selectedArtwork?.preview_url) return;

                    let fullUrl = selectedArtwork?.preview_url || '';
                    if (selectedPath) {
                        const clean = selectedPath.startsWith('/') ? selectedPath : `/${selectedPath}`;
                        fullUrl = selectedPath.startsWith('http')
                            ? selectedPath
                            : `https://image.tmdb.org/t/p/original${clean}`;
                    }

                    updateState({ logoUrl: fullUrl, titleStyle: 'logo', showTitle: true });
                    Toast.show({ type: 'success', message: 'Logo HD atualizada!', timeout: 2500 });
                },
            });
        });
    });

    // ==========================================
    // UPLOAD LOCAL (OTIMIZADO EM MEMÓRIA)
    // ==========================================
    const uploadPosterInput = document.getElementById('upload-poster-input');
    const uploadBackdropInput = document.getElementById('upload-backdrop-input');
    const uploadPosterStatus = document.getElementById('upload-poster-status');
    const uploadBackdropStatus = document.getElementById('upload-backdrop-status');
    const labelUploadPoster = document.getElementById('label-upload-poster');
    const labelUploadBackdrop = document.getElementById('label-upload-backdrop');
    const uploadRestoreWrap = document.getElementById('upload-restore-wrap');

    function updateUploadBadges() {
        const hasAny = Boolean(uploadedPosterFile || uploadedBackdropFile);
        uploadRestoreWrap?.classList.toggle('hidden', !hasAny);
        labelUploadPoster?.classList.toggle('has-file', Boolean(uploadedPosterFile));
        labelUploadBackdrop?.classList.toggle('has-file', Boolean(uploadedBackdropFile));
        if (uploadPosterStatus) {
            uploadPosterStatus.textContent = uploadedPosterFile ? 'Imagem própria ativa' : 'JPG, PNG ou WebP';
        }
        if (uploadBackdropStatus) {
            uploadBackdropStatus.textContent = uploadedBackdropFile ? 'Imagem própria ativa' : 'JPG, PNG ou WebP';
        }
    }

    uploadPosterInput?.addEventListener('change', async (e) => {
        const rawFile = e.target.files?.[0];
        if (!rawFile) return;

        try {
            const optimized = await optimizeUploadedImage(rawFile, 1920);
            if (uploadedPosterObjectUrl) URL.revokeObjectURL(uploadedPosterObjectUrl);
            uploadedPosterFile = optimized;
            uploadedPosterObjectUrl = URL.createObjectURL(optimized);
            applyPosterPreviewUrl(uploadedPosterObjectUrl);
            updateUploadBadges();
            markDirty();
            Toast.show({ type: 'success', message: 'Pôster personalizado carregado!', timeout: 2500 });
        } catch {
            Toast.show({ type: 'error', message: 'Não foi possível ler a imagem enviada.', timeout: 3500 });
        } finally {
            e.target.value = '';
        }
    });

    uploadBackdropInput?.addEventListener('change', async (e) => {
        const rawFile = e.target.files?.[0];
        if (!rawFile) return;

        try {
            const optimized = await optimizeUploadedImage(rawFile, 1920);
            if (uploadedBackdropObjectUrl) URL.revokeObjectURL(uploadedBackdropObjectUrl);
            uploadedBackdropFile = optimized;
            uploadedBackdropObjectUrl = URL.createObjectURL(optimized);
            applyBackdropPreviewUrl(uploadedBackdropObjectUrl);
            updateUploadBadges();
            markDirty();
            Toast.show({ type: 'success', message: 'Fundo personalizado carregado!', timeout: 2500 });
        } catch {
            Toast.show({ type: 'error', message: 'Não foi possível ler a imagem enviada.', timeout: 3500 });
        } finally {
            e.target.value = '';
        }
    });

    document.getElementById('btn-restore-media')?.addEventListener('click', () => {
        uploadedPosterFile = null;
        uploadedBackdropFile = null;
        if (uploadedPosterObjectUrl) {
            URL.revokeObjectURL(uploadedPosterObjectUrl);
            uploadedPosterObjectUrl = null;
        }
        if (uploadedBackdropObjectUrl) {
            URL.revokeObjectURL(uploadedBackdropObjectUrl);
            uploadedBackdropObjectUrl = null;
        }
        if (hidden.customPoster) hidden.customPoster.value = '';
        if (hidden.customBackdrop) hidden.customBackdrop.value = '';
        applyPosterPreviewUrl(defaults.posterUrl);
        applyBackdropPreviewUrl(defaults.backdropUrl);
        updateUploadBadges();
        markDirty();
        Toast.show({ type: 'info', message: 'Mídia original restaurada.', timeout: 2200 });
    });

    // ==========================================
    // DRAG UNIVERSAL + RESIZE PELAS BORDAS/CANTOS + SNAP
    // ==========================================
    function hideSnapGuides() {
        snapGuideX?.classList.remove('is-visible');
        snapGuideY?.classList.remove('is-visible');
    }

    function getSnapTargets(activeType) {
        const xs = [50];
        const ys = [50];

        if (activeType !== 'poster' && state.showPoster) {
            xs.push(state.posterX);
            ys.push(state.posterY);
        }
        if (activeType !== 'title' && state.showTitle) {
            xs.push(state.titleX);
            ys.push(state.titleY);
        }
        if (activeType !== 'rating' && state.showRating && state.customRating > 0) {
            xs.push(state.ratingX);
            ys.push(state.ratingY);
        }

        return { xs, ys };
    }

    const SCALE_CONFIG = {
        poster: { key: 'posterScale', slider: 'share-poster-scale-slider', valSpan: 'poster-scale-value', hiddenInput: 'posterScale', min: 0.3, max: 2.2 },
        title:  { key: 'titleScale',  slider: 'share-title-scale-slider',  valSpan: 'title-scale-value',  hiddenInput: 'titleScale',  min: 0.35, max: 2.8 },
        rating: { key: 'ratingScale', slider: 'share-rating-scale-slider', valSpan: 'rating-scale-value', hiddenInput: 'ratingScale', min: 0.4, max: 2.8 },
    };

    function initCanvasItem(el, type) {
        if (!el) return;
        let isDragging = false;
        let isResizing = false;
        let resizeDir = null;
        let resizeStart = null;
        const SNAP_THRESHOLD = 2.2;

        function getCoords(e) {
            const rect = preview.getBoundingClientRect();
            const clientX = e.touches ? e.touches[0].clientX : e.clientX;
            const clientY = e.touches ? e.touches[0].clientY : e.clientY;
            let xPct = Math.max(4, Math.min(96, ((clientX - rect.left) / rect.width) * 100));
            let yPct = Math.max(4, Math.min(96, ((clientY - rect.top) / rect.height) * 100));

            const { xs, ys } = getSnapTargets(type);
            let snapX = null;
            let snapY = null;

            for (const tx of xs) {
                if (Math.abs(xPct - tx) <= SNAP_THRESHOLD) {
                    xPct = tx;
                    snapX = tx;
                    break;
                }
            }
            for (const ty of ys) {
                if (Math.abs(yPct - ty) <= SNAP_THRESHOLD) {
                    yPct = ty;
                    snapY = ty;
                    break;
                }
            }

            return { xPct, yPct, snapX, snapY };
        }

        // Redimensionar puxando bordas (n/s/e/w) ou cantos (nw/ne/sw/se)
        el.querySelectorAll('[data-resize-dir]').forEach((handle) => {
            handle.addEventListener('pointerdown', (e) => {
                e.stopPropagation();
                e.preventDefault();
                setSelectedItem(type);
                isResizing = true;
                resizeDir = handle.dataset.resizeDir;
                el.classList.add('is-resizing');

                const rect = el.getBoundingClientRect();
                const cfg = SCALE_CONFIG[type];
                resizeStart = {
                    centerX: rect.left + rect.width / 2,
                    centerY: rect.top + rect.height / 2,
                    startX: e.clientX,
                    startY: e.clientY,
                    startScale: state[cfg.key],
                };

                if (e.pointerId !== undefined && handle.setPointerCapture) {
                    try { handle.setPointerCapture(e.pointerId); } catch {}
                }
            });

            handle.addEventListener('pointermove', (e) => {
                if (!isResizing || !resizeStart) return;
                e.stopPropagation();
                const cfg = SCALE_CONFIG[type];
                const { centerX, centerY, startX, startY, startScale } = resizeStart;

                let factor = 1;
                if (resizeDir === 'e' || resizeDir === 'w') {
                    const startDist = Math.max(10, Math.abs(startX - centerX));
                    const curDist = Math.max(10, Math.abs(e.clientX - centerX));
                    factor = curDist / startDist;
                } else if (resizeDir === 'n' || resizeDir === 's') {
                    const startDist = Math.max(10, Math.abs(startY - centerY));
                    const curDist = Math.max(10, Math.abs(e.clientY - centerY));
                    factor = curDist / startDist;
                } else {
                    const startDist = Math.max(12, Math.hypot(startX - centerX, startY - centerY));
                    const curDist = Math.max(12, Math.hypot(e.clientX - centerX, e.clientY - centerY));
                    factor = curDist / startDist;
                }

                const newScale = Math.max(cfg.min, Math.min(cfg.max, startScale * factor));
                state[cfg.key] = newScale;

                const posX = type === 'poster' ? state.posterX : (type === 'title' ? state.titleX : state.ratingX);
                const posY = type === 'poster' ? state.posterY : (type === 'title' ? state.titleY : state.ratingY);
                el.style.transform = `translate(-50%, -50%) scale(${newScale})`;
                el.style.left = `${posX}%`;
                el.style.top = `${posY}%`;

                const inv = 1 / Math.max(0.15, currentPreviewScale * Math.max(0.25, newScale));
                el.style.setProperty('--ui-inv-scale', inv.toFixed(4));

                const sliderEl = document.getElementById(cfg.slider);
                if (sliderEl) sliderEl.value = newScale.toFixed(2);
                const valEl = document.getElementById(cfg.valSpan);
                if (valEl) valEl.textContent = `${Math.round(newScale * 100)}%`;
                if (hidden[cfg.hiddenInput]) hidden[cfg.hiddenInput].value = newScale.toFixed(2);

                markDirty();
            });

            const endResize = (e) => {
                if (!isResizing) return;
                isResizing = false;
                resizeDir = null;
                resizeStart = null;
                el.classList.remove('is-resizing');
                if (e.pointerId !== undefined && handle.releasePointerCapture) {
                    try { handle.releasePointerCapture(e.pointerId); } catch {}
                }
            };

            handle.addEventListener('pointerup', endResize);
            handle.addEventListener('pointercancel', endResize);
        });

        // Arrastar o elemento livremente
        el.addEventListener('pointerdown', (e) => {
            if (e.target.closest('[data-resize-dir]')) return;
            e.stopPropagation();
            e.preventDefault();
            setSelectedItem(type);
            isDragging = true;
            el.classList.add('is-dragging');
            if (e.pointerId !== undefined && el.setPointerCapture) {
                try { el.setPointerCapture(e.pointerId); } catch {}
            }
        });

        window.addEventListener('pointermove', (e) => {
            if (!isDragging) return;
            const { xPct, yPct, snapX, snapY } = getCoords(e);

            if (snapGuideX) {
                if (snapX !== null) {
                    snapGuideX.style.left = `${snapX}%`;
                    snapGuideX.classList.add('is-visible');
                } else {
                    snapGuideX.classList.remove('is-visible');
                }
            }
            if (snapGuideY) {
                if (snapY !== null) {
                    snapGuideY.style.top = `${snapY}%`;
                    snapGuideY.classList.add('is-visible');
                } else {
                    snapGuideY.classList.remove('is-visible');
                }
            }

            state.hasManualPositions = true;
            if (type === 'poster') {
                state.posterX = xPct;
                state.posterY = yPct;
                el.style.left = `${xPct}%`;
                el.style.top = `${yPct}%`;
                el.style.transform = `translate(-50%, -50%) scale(${state.posterScale})`;
                if (hidden.posterX) hidden.posterX.value = xPct.toFixed(2);
                if (hidden.posterY) hidden.posterY.value = yPct.toFixed(2);
            } else if (type === 'title') {
                state.titleX = xPct;
                state.titleY = yPct;
                el.style.left = `${xPct}%`;
                el.style.top = `${yPct}%`;
                el.style.transform = `translate(-50%, -50%) scale(${state.titleScale})`;
                if (hidden.titleX) hidden.titleX.value = xPct.toFixed(2);
                if (hidden.titleY) hidden.titleY.value = yPct.toFixed(2);
            } else {
                state.ratingX = xPct;
                state.ratingY = yPct;
                el.style.left = `${xPct}%`;
                el.style.top = `${yPct}%`;
                el.style.transform = `translate(-50%, -50%) scale(${state.ratingScale})`;
                if (hidden.ratingX) hidden.ratingX.value = xPct.toFixed(2);
                if (hidden.ratingY) hidden.ratingY.value = yPct.toFixed(2);
            }
            markDirty();
        });

        const endDrag = (e) => {
            if (!isDragging) return;
            isDragging = false;
            el.classList.remove('is-dragging');
            hideSnapGuides();
            if (e.pointerId !== undefined && el.releasePointerCapture) {
                try { el.releasePointerCapture(e.pointerId); } catch {}
            }
        };

        window.addEventListener('pointerup', endDrag);
        window.addEventListener('pointercancel', endDrag);
    }

    initCanvasItem(dragPosterCard, 'poster');
    initCanvasItem(dragTitleCard, 'title');
    initCanvasItem(dragRatingCard, 'rating');

    // Deselecionar ao clicar no fundo do preview ou fora dele
    preview.addEventListener('pointerdown', (e) => {
        if (!e.target.closest('.canvas-item')) {
            setSelectedItem(null);
        }
    });
    document.addEventListener('pointerdown', (e) => {
        if (selectedItem && !e.target.closest('#share-preview')) {
            setSelectedItem(null);
        }
    });

    // Resets
    document.getElementById('btn-reset-positions')?.addEventListener('click', () => {
        const coords = getDefaultCoordsForRatio(state.ratio, state.layout);
        updateState({
            ...coords,
            posterScale: 1.0,
            titleScale: 1.0,
            ratingScale: 1.0,
            hasManualPositions: false,
        });
        Toast.show({ type: 'info', message: 'Posições e tamanhos resetados.', timeout: 2000 });
    });

    document.getElementById('btn-reset-all')?.addEventListener('click', () => {
        const coords = getDefaultCoordsForRatio('9:16', 'minimal');
        updateState({
            ratio: '9:16',
            layout: 'minimal',
            theme: 'movie-backdrop',
            fontFamily: 'outfit',
            accentColor: defaults.accent,
            bgType: 'backdrop',
            bgBlur: 6,
            bgBrightness: 0.72,
            overlayDarkness: 42,
            vignette: 35,
            grain: 12,
            ...coords,
            posterScale: 1.0,
            titleScale: 1.0,
            ratingScale: 1.0,
            hasManualPositions: false,
            titleStyle: (defaults.titleStyle === 'logo' && defaults.logoUrl) ? 'logo' : 'text',
            customTitle: defaults.title,
            showPoster: true,
            showTitle: true,
            showRating: defaults.rating > 0,
            ratingStyle: 'number',
            hideEmptyStars: false,
            customRating: defaults.rating,
            showPalette: false,
            showWatermark: false,
            watermarkText: 'K-Filmes',
            exportFormat: 'png',
            safeZone: false,
        });
        Toast.show({ type: 'info', message: 'Todos os ajustes voltaram ao padrão.', timeout: 2200 });
    });

    // ==========================================
    // PRESET FAVORITO (localStorage)
    // ==========================================
    const presetStatusBadge = document.getElementById('preset-status-badge');

    function updatePresetBadge() {
        const hasPreset = Boolean(localStorage.getItem(PRESET_STORAGE_KEY));
        if (presetStatusBadge) {
            presetStatusBadge.textContent = hasPreset ? 'Salvo' : 'Nenhum';
        }
    }

    function savePreset() {
        const preset = {
            ratio: state.ratio,
            layout: state.layout,
            theme: state.theme,
            fontFamily: state.fontFamily,
            bgType: state.bgType,
            bgBlur: state.bgBlur,
            bgBrightness: state.bgBrightness,
            overlayDarkness: state.overlayDarkness,
            vignette: state.vignette,
            grain: state.grain,
            ratingStyle: state.ratingStyle,
            hideEmptyStars: state.hideEmptyStars,
            showPoster: state.showPoster,
            showTitle: state.showTitle,
            showRating: state.showRating,
            showPalette: state.showPalette,
            showWatermark: state.showWatermark,
            watermarkText: state.watermarkText,
            exportFormat: state.exportFormat,
        };
        localStorage.setItem(PRESET_STORAGE_KEY, JSON.stringify(preset));
        updatePresetBadge();
        Toast.show({ type: 'success', message: 'Preset favorito salvo neste navegador!', timeout: 2600 });
    }

    function loadPresetIfExists() {
        try {
            const raw = localStorage.getItem(PRESET_STORAGE_KEY);
            if (!raw) return;
            const parsed = JSON.parse(raw);
            if (!parsed || typeof parsed !== 'object') return;

            const allowedKeys = [
                'ratio', 'layout', 'theme', 'fontFamily', 'bgType',
                'bgBlur', 'bgBrightness', 'overlayDarkness', 'vignette', 'grain',
                'ratingStyle', 'hideEmptyStars', 'showPoster', 'showTitle', 'showRating',
                'showPalette', 'showWatermark', 'watermarkText', 'exportFormat',
            ];
            allowedKeys.forEach((key) => {
                if (Object.prototype.hasOwnProperty.call(parsed, key)) {
                    state[key] = parsed[key];
                }
            });
            // Não forçar nota exibida se o filme não tiver nota
            if (defaults.rating <= 0) {
                state.showRating = false;
            }
        } catch {
            // Ignora preset corrompido
        }
    }

    document.getElementById('btn-save-preset')?.addEventListener('click', savePreset);
    document.getElementById('btn-clear-preset')?.addEventListener('click', () => {
        localStorage.removeItem(PRESET_STORAGE_KEY);
        updatePresetBadge();
        Toast.show({ type: 'info', message: 'Preset salvo foi removido.', timeout: 2200 });
    });

    // ==========================================
    // GERAÇÃO, DOWNLOAD, CÓPIA E COMPARTILHAMENTO
    // ==========================================
    function triggerDownload(url, filename) {
        const link = document.createElement('a');
        link.href = url;
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }

    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        syncPreviewAndInputs();

        loading?.classList.remove('hidden');
        if (submitBtn) submitBtn.disabled = true;
        setShareActionsEnabled(false);

        const formData = new FormData(form);
        if (uploadedPosterFile) formData.append('uploaded_poster', uploadedPosterFile);
        if (uploadedBackdropFile) formData.append('uploaded_backdrop', uploadedBackdropFile);

        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const res = await fetch(form.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    Accept: 'application/json',
                },
            });

            let data = {};
            try {
                data = await res.json();
            } catch {
                data = {};
            }

            if (!res.ok || !data.success) {
                showToast(data.toast, 'error', data.error || 'Não foi possível gerar a imagem agora.');
                return;
            }

            generatedImageUrl = data.url;
            generatedFormat = data.format || state.exportFormat;
            generatedFilename = data.filename || `kfilmes-share.${generatedFormat}`;
            hasGenerated = true;
            isDirty = false;
            dirtyNote?.classList.add('hidden');

            // Pré-carrega o Blob em memória para permitir cópia/compartilhamento imediato no gesto do clique
            try {
                const imgRes = await fetch(generatedImageUrl);
                if (imgRes.ok) {
                    generatedImageBlob = await imgRes.blob();
                }
            } catch {
                generatedImageBlob = null;
            }

            setShareActionsEnabled(true);
            showToast(data.toast, 'success', 'Imagem gerada com sucesso!');
            triggerDownload(generatedImageUrl, generatedFilename);
        } catch {
            Toast.show({
                type: 'error',
                message: 'Erro de conexão ao gerar a imagem.',
                timeout: 4500,
            });
        } finally {
            if (submitBtn) submitBtn.disabled = false;
            loading?.classList.add('hidden');
        }
    });

    btnDownloadAgain?.addEventListener('click', () => {
        if (!generatedImageUrl) {
            notifyGenerateFirst();
            return;
        }
        triggerDownload(generatedImageUrl, generatedFilename);
    });

    btnCopyImage?.addEventListener('click', async () => {
        if (!generatedImageUrl) {
            notifyGenerateFirst();
            return;
        }

        if (!navigator.clipboard || typeof window.ClipboardItem !== 'function') {
            Toast.show({ type: 'warning', message: 'Seu navegador não suporta copiar imagem automaticamente. Use "Baixar Novamente".', timeout: 3500 });
            return;
        }

        try {
            let blob = generatedImageBlob;
            if (!blob) {
                const r = await fetch(generatedImageUrl);
                blob = await r.blob();
                generatedImageBlob = blob;
            }
            const pngBlob = await blobToPngBlob(blob);
            await navigator.clipboard.write([new ClipboardItem({ 'image/png': pngBlob })]);
            Toast.show({ type: 'success', message: 'Imagem copiada! Agora é só dar Ctrl+V.', timeout: 2800 });
        } catch {
            Toast.show({ type: 'error', message: 'Não foi possível copiar a imagem neste navegador.', timeout: 3200 });
        }
    });

    btnNativeShare?.addEventListener('click', async () => {
        if (!generatedImageUrl) {
            notifyGenerateFirst();
            return;
        }

        try {
            let blob = generatedImageBlob;
            if (!blob) {
                const r = await fetch(generatedImageUrl);
                blob = await r.blob();
                generatedImageBlob = blob;
            }
            const mime = blob.type || (generatedFormat === 'jpg' ? 'image/jpeg' : 'image/png');
            const file = new File([blob], generatedFilename, { type: mime });

            if (!navigator.canShare || !navigator.canShare({ files: [file] })) {
                triggerDownload(generatedImageUrl, generatedFilename);
                return;
            }

            await navigator.share({
                files: [file],
                title: state.customTitle || defaults.title,
            });
        } catch (err) {
            if (err && err.name !== 'AbortError') {
                Toast.show({ type: 'info', message: 'Use o botão "Baixar Novamente" para salvar a imagem.', timeout: 2800 });
            }
        }
    });

    btnInstagram?.addEventListener('click', () => {
        if (!generatedImageUrl) {
            notifyGenerateFirst();
            return;
        }
        if (isMobile) {
            window.location.href = 'instagram://story-camera';
        } else {
            window.open('https://www.instagram.com/', '_blank', 'noopener');
            Toast.show({ type: 'info', message: 'No PC, envie a imagem pelo celular ou use o botão Copiar Imagem.', timeout: 3200 });
        }
    });

    btnWhatsapp?.addEventListener('click', () => {
        if (!generatedImageUrl) {
            notifyGenerateFirst();
            return;
        }
        const url = isMobile
            ? 'whatsapp://send?text='
            : 'https://web.whatsapp.com/send?text=';
        window.open(url, '_blank', 'noopener');
    });

    btnTwitter?.addEventListener('click', () => {
        if (!generatedImageUrl) {
            notifyGenerateFirst();
            return;
        }
        window.open('https://twitter.com/intent/tweet?text=', '_blank', 'noopener');
    });

    // Inicialização
    loadPresetIfExists();
    Object.assign(state, getDefaultCoordsForRatio(state.ratio, state.layout));
    updatePresetBadge();
    syncPreviewAndInputs();
    goToStep(1);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initShare());
} else {
    initShare();
}
