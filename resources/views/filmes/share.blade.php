@extends('layouts.base')

@section('header')
    @include('components.header')
@endsection

@push('styles')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;600;700&family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
    @vite('resources/css/pages/share.css')
@endpush

@push('scripts')
    @vite('resources/js/pages/share.js')
@endpush

@section('content')
@php
    $accentHex = $defaultAccentHex ?? '#F59E0B';
    $initialRating = $filme->nota !== null ? (float) $filme->nota : 0.0;
    $roundedInit = (int) round($initialRating);
    $fullStarsInit = (int) floor($roundedInit / 2);
    $hasHalfStarInit = ($roundedInit % 2 === 1);
    $emptyStarsInit = max(0, 5 - $fullStarsInit - ($hasHalfStarInit ? 1 : 0));
    $swatches = $colorThemeData['swatches'] ?? [];
@endphp

<div
    class="share-studio-page"
    style="--studio-accent-rgb: {{ $colorThemeData['primary'] ?? '245, 158, 11' }};"
    data-default-poster="{{ $posterUrl }}"
    data-default-backdrop="{{ $backdropUrl }}"
    data-default-logo="{{ $logoUrl ?? '' }}"
    data-default-title="{{ $filme->nome }}"
    data-default-rating="{{ number_format($initialRating, 1, '.', '') }}"
    data-default-accent="{{ $accentHex }}"
    data-default-title-style="{{ $defaultTitleStyle }}"
>
    <div class="share-studio-layout">

        {{-- ======================================================
             PALCO DE PREVIEW AO VIVO (Esquerda no desktop / Topo no mobile)
             ====================================================== --}}
        <aside id="studio-stage-panel" class="studio-stage-panel" aria-label="Preview da imagem">
            <div class="studio-stage-toolbar">
                <span id="studio-res-badge" class="studio-res-badge">
                    <span class="dot" aria-hidden="true"></span>
                    <span id="studio-res-text">9:16 • 1080×1920</span>
                </span>

                <div class="studio-stage-actions">
                    <button type="button" id="btn-toggle-safe-zone" class="studio-chip-btn" aria-pressed="false" title="Mostrar áreas cobertas pelo Instagram/WhatsApp (não sai na imagem final)">
                        <i class="fa-solid fa-border-all"></i> Safe Zone
                    </button>
                    <button type="button" id="btn-fullscreen-preview" class="studio-chip-btn" aria-pressed="false" title="Ampliar preview em tela cheia">
                        <i class="fa-solid fa-expand"></i> Ampliar
                    </button>
                    <button type="button" id="btn-reset-all" class="canvas-reset-btn" title="Restaurar ajustes padrão">
                        <i class="fa-solid fa-rotate-left"></i> Resetar
                    </button>
                </div>
            </div>

            <div id="studio-stage-viewport" class="studio-stage-viewport">
                <div id="studio-preview-slot" class="studio-preview-slot" style="--card-w: 540px; --card-h: 960px; --preview-scale: 0.5;">
                    <div
                        id="share-preview"
                        class="share-preview ratio-9x16 layout-minimal theme-movie-backdrop font-outfit"
                        style="
                            --share-primary: {{ $colorThemeData['primary'] ?? '186,192,202' }};
                            --share-secondary: {{ $colorThemeData['secondary'] ?? '124,132,146' }};
                            --share-dark: {{ $colorThemeData['dark'] ?? '20,22,26' }};
                            --share-muted: {{ $colorThemeData['muted'] ?? '98,104,116' }};
                            --share-on-primary: {{ $colorThemeData['on_primary'] ?? '15,15,15' }};
                            --share-accent: {{ $accentHex }};
                            --share-overlay-alpha: 0.42;
                            --share-vignette-alpha: 0.35;
                            --share-grain-alpha: 0.12;
                            --poster-scale: 1.0;
                        "
                    >
                        {{-- Fundo --}}
                        <div class="preview-bg-wrapper">
                            <img src="{{ $backdropUrl }}" class="preview-bg-image preview-bg-backdrop" alt="" aria-hidden="true" style="filter: blur(6px) brightness(0.72) contrast(1.04); display: block;">
                            <img src="{{ $posterUrl }}" class="preview-bg-image preview-bg-poster" alt="" aria-hidden="true" style="filter: blur(6px) brightness(0.72) contrast(1.04); display: none;">
                        </div>

                        {{-- Camadas Globais de Atmosfera --}}
                        <div class="preview-fx-overlay" aria-hidden="true"></div>
                        <div class="preview-fx-vignette" aria-hidden="true"></div>
                        <div class="preview-fx-grain" aria-hidden="true"></div>

                        {{-- Linhas guia magnéticas (apenas no editor) --}}
                        <div id="snap-guide-x" class="studio-snap-guide-x" aria-hidden="true"></div>
                        <div id="snap-guide-y" class="studio-snap-guide-y" aria-hidden="true"></div>

                        {{-- Safe Zone (apenas no editor) --}}
                        <div id="preview-safe-zone" class="preview-safe-zone hidden" aria-hidden="true">
                            <div class="safe-zone-band safe-zone-top">Área do perfil / Story</div>
                            <div class="safe-zone-band safe-zone-bottom">Área de resposta / ícones</div>
                        </div>

                        {{-- Conteúdo do Card (3 elementos independentes em Canvas Livre) --}}
                        <div class="preview-content">
                            {{-- 1. Pôster --}}
                            <div id="drag-poster-card" class="preview-poster-card canvas-item" data-drag-type="poster" style="left: 50%; top: 40%; transform: translate(-50%, -50%) scale(1);">
                                <img src="{{ $posterUrl }}" class="preview-poster-img" alt="Poster {{ $filme->nome }}" draggable="false">
                                <div class="canvas-item-chrome" aria-hidden="true">
                                    <span class="canvas-resize-edge edge-n" data-resize-dir="n"></span>
                                    <span class="canvas-resize-edge edge-s" data-resize-dir="s"></span>
                                    <span class="canvas-resize-edge edge-e" data-resize-dir="e"></span>
                                    <span class="canvas-resize-edge edge-w" data-resize-dir="w"></span>
                                    <span class="canvas-resize-handle handle-nw" data-resize-dir="nw"></span>
                                    <span class="canvas-resize-handle handle-ne" data-resize-dir="ne"></span>
                                    <span class="canvas-resize-handle handle-sw" data-resize-dir="sw"></span>
                                    <span class="canvas-resize-handle handle-se" data-resize-dir="se"></span>
                                </div>
                            </div>

                            {{-- 2. Logo ou Título --}}
                            <div id="drag-title-card" class="preview-title-item canvas-item" data-drag-type="title" style="left: 50%; top: 74%; transform: translate(-50%, -50%) scale(1);">
                                <div class="preview-logo-wrapper {{ $defaultTitleStyle === 'logo' ? '' : 'hidden' }}">
                                    <img src="{{ $logoUrl ?? '' }}" class="preview-logo-img" alt="{{ $filme->nome }}" draggable="false">
                                </div>
                                <h2 class="preview-title {{ $defaultTitleStyle === 'logo' ? 'hidden' : '' }}">{{ $filme->nome }}</h2>
                                <div class="canvas-item-chrome" aria-hidden="true">
                                    <span class="canvas-resize-edge edge-n" data-resize-dir="n"></span>
                                    <span class="canvas-resize-edge edge-s" data-resize-dir="s"></span>
                                    <span class="canvas-resize-edge edge-e" data-resize-dir="e"></span>
                                    <span class="canvas-resize-edge edge-w" data-resize-dir="w"></span>
                                    <span class="canvas-resize-handle handle-nw" data-resize-dir="nw"></span>
                                    <span class="canvas-resize-handle handle-ne" data-resize-dir="ne"></span>
                                    <span class="canvas-resize-handle handle-sw" data-resize-dir="sw"></span>
                                    <span class="canvas-resize-handle handle-se" data-resize-dir="se"></span>
                                </div>
                            </div>

                            {{-- 3. Nota / Estrelas --}}
                            <div id="drag-rating-card" class="preview-rating-item canvas-item {{ $initialRating > 0 ? '' : 'is-hidden' }}" data-drag-type="rating" style="left: 50%; top: 84%; transform: translate(-50%, -50%) scale(1);">
                                <div id="preview-rating-badge" class="preview-rating-badge style-number">
                                    <div class="rating-display-stars hidden">
                                        <span id="preview-stars-wrapper" class="stars-wrapper">
                                            @for($i = 0; $i < $fullStarsInit; $i++)
                                                <i class="fa-solid fa-star star-full"></i>
                                            @endfor
                                            @if($hasHalfStarInit)
                                                <i class="fa-solid fa-star-half-stroke star-half"></i>
                                            @endif
                                            @for($i = 0; $i < $emptyStarsInit; $i++)
                                                <i class="fa-regular fa-star star-empty"></i>
                                            @endfor
                                        </span>
                                    </div>
                                    <span class="rating-both-sep hidden">•</span>
                                    <div class="rating-display-number">
                                        <i class="fa-solid fa-star star-icon" aria-hidden="true"></i>
                                        <span id="preview-rating-value" class="rating-value">{{ number_format($initialRating, 1, ',', '.') }}</span>
                                    </div>
                                </div>
                                <div class="canvas-item-chrome" aria-hidden="true">
                                    <span class="canvas-resize-edge edge-n" data-resize-dir="n"></span>
                                    <span class="canvas-resize-edge edge-s" data-resize-dir="s"></span>
                                    <span class="canvas-resize-edge edge-e" data-resize-dir="e"></span>
                                    <span class="canvas-resize-edge edge-w" data-resize-dir="w"></span>
                                    <span class="canvas-resize-handle handle-nw" data-resize-dir="nw"></span>
                                    <span class="canvas-resize-handle handle-ne" data-resize-dir="ne"></span>
                                    <span class="canvas-resize-handle handle-sw" data-resize-dir="sw"></span>
                                    <span class="canvas-resize-handle handle-se" data-resize-dir="se"></span>
                                </div>
                            </div>

                            @if(!empty($swatches))
                                <div id="preview-palette-strip" class="preview-palette-strip" aria-label="Paleta de cores do filme" style="display: none;">
                                    @foreach($swatches as $swatch)
                                        <span class="preview-palette-dot" style="background: rgb({{ $swatch }});"></span>
                                    @endforeach
                                </div>
                            @endif

                            <div id="preview-watermark" class="preview-watermark" style="display: none;">K-Filmes</div>
                        </div>
                    </div>
                </div>
            </div>

            <p id="canvas-drag-hint" class="canvas-drag-hint">
                <i class="fa-solid fa-arrows-up-down-left-right"></i>
                Arraste qualquer elemento • Puxe as bordas ou cantos para redimensionar
            </p>
        </aside>

        {{-- ======================================================
             BANCADA DO WIZARD (5 ETAPAS)
             ====================================================== --}}
        <section class="studio-workbench" aria-label="Estúdio de criação da imagem">
            <header class="studio-header">
                <div class="studio-header-top">
                    <span class="studio-eyebrow"><i class="fa-solid fa-clapperboard"></i> Share Studio</span>
                </div>
                <h1 class="studio-movie-title">{{ $filme->nome }}</h1>
                <p class="studio-subtitle">Personalize etapa por etapa e gere sua imagem em alta definição.</p>
            </header>

            {{-- Stepper Guiado --}}
            <div class="studio-stepper-card">
                <div class="studio-progress-track" aria-hidden="true">
                    <div id="studio-progress-fill" class="studio-progress-fill"></div>
                </div>
                <nav class="studio-stepper" role="tablist" aria-label="Etapas do estúdio">
                    <button type="button" class="studio-step-btn is-active" data-step="1" role="tab" aria-selected="true">
                        <span class="studio-step-num">1</span>
                        <span class="studio-step-label">Formato</span>
                    </button>
                    <button type="button" class="studio-step-btn" data-step="2" role="tab" aria-selected="false">
                        <span class="studio-step-num">2</span>
                        <span class="studio-step-label">Mídia</span>
                    </button>
                    <button type="button" class="studio-step-btn" data-step="3" role="tab" aria-selected="false">
                        <span class="studio-step-num">3</span>
                        <span class="studio-step-label">Estilo</span>
                    </button>
                    <button type="button" class="studio-step-btn" data-step="4" role="tab" aria-selected="false">
                        <span class="studio-step-num">4</span>
                        <span class="studio-step-label">Ficha</span>
                    </button>
                    <button type="button" class="studio-step-btn" data-step="5" role="tab" aria-selected="false">
                        <span class="studio-step-num">5</span>
                        <span class="studio-step-label">Exportar</span>
                    </button>
                </nav>
            </div>

            {{-- ==================== ETAPA 1: FORMATO & LAYOUT ==================== --}}
            <div class="studio-step-panel is-active" data-step-panel="1" role="tabpanel">
                <div class="studio-card">
                    <h2 class="studio-card-title"><i class="fa-solid fa-crop-simple"></i> Proporção da imagem</h2>
                    <p class="studio-card-desc">Escolha o formato ideal para onde vai compartilhar.</p>
                    <div class="studio-option-grid">
                        <button type="button" class="studio-option-card is-selected" data-ratio="9:16" data-ratio-slug="9x16" data-export-label="1080×1920">
                            <span class="ratio-glyph ratio-glyph-9x16" aria-hidden="true"></span>
                            <strong>9:16 Story</strong>
                            <small>1080×1920</small>
                        </button>
                        <button type="button" class="studio-option-card" data-ratio="4:5" data-ratio-slug="4x5" data-export-label="1080×1350">
                            <span class="ratio-glyph ratio-glyph-4x5" aria-hidden="true"></span>
                            <strong>4:5 Retrato</strong>
                            <small>1080×1350</small>
                        </button>
                        <button type="button" class="studio-option-card" data-ratio="1:1" data-ratio-slug="1x1" data-export-label="1080×1080">
                            <span class="ratio-glyph ratio-glyph-1x1" aria-hidden="true"></span>
                            <strong>1:1 Quadrado</strong>
                            <small>1080×1080</small>
                        </button>
                    </div>
                </div>

                <div class="studio-card">
                    <h2 class="studio-card-title"><i class="fa-solid fa-layer-group"></i> Composição inicial</h2>
                    <p class="studio-card-desc">Todos os modos são <strong>Canvas Livre</strong>: arraste pôster, logo/título ou nota e puxe as bordas para redimensionar.</p>
                    <div class="studio-option-grid">
                        <button type="button" class="studio-option-card is-selected" data-layout="minimal">
                            <span class="layout-glyph"><i class="fa-solid fa-rectangle-list"></i></span>
                            <strong>Com Pôster</strong>
                            <small>Pôster + fundo desfocado</small>
                        </button>
                        <button type="button" class="studio-option-card" data-layout="full-poster">
                            <span class="layout-glyph"><i class="fa-solid fa-expand"></i></span>
                            <strong>Tela Cheia</strong>
                            <small>Pôster HD no fundo</small>
                        </button>
                        <button type="button" class="studio-option-card" data-layout="custom-canvas">
                            <span class="layout-glyph"><i class="fa-solid fa-film"></i></span>
                            <strong>Cena Limpa</strong>
                            <small>Backdrop HD livre</small>
                        </button>
                    </div>
                </div>
            </div>

            {{-- ==================== ETAPA 2: MÍDIA & ENQUADRAMENTO ==================== --}}
            <div class="studio-step-panel" data-step-panel="2" role="tabpanel">
                <div class="studio-card">
                    <div class="studio-card-header">
                        <h2 class="studio-card-title"><i class="fa-solid fa-image"></i> Fonte do fundo</h2>
                        <div class="canvas-toggle-group">
                            <button type="button" id="btn-bg-type-backdrop" class="canvas-toggle-btn active" data-type="backdrop">
                                <i class="fa-solid fa-film"></i> Backdrop
                            </button>
                            <button type="button" id="btn-bg-type-poster" class="canvas-toggle-btn" data-type="poster">
                                <i class="fa-solid fa-file-image"></i> Pôster
                            </button>
                        </div>
                    </div>
                    <p class="studio-card-desc">As imagens do TMDB são carregadas em alta resolução (pôster <code>w780</code>, backdrop e logo <code>original</code>).</p>
                </div>

                @if($filme->tmdb_id)
                <div class="studio-card">
                    <h2 class="studio-card-title"><i class="fa-solid fa-photo-film"></i> Galeria oficial TMDB</h2>
                    <div class="studio-media-grid">
                        <button type="button" class="studio-media-btn" data-action="open-share-backdrop-selector" data-tmdb-id="{{ $filme->tmdb_id }}">
                            <i class="fa-solid fa-camera"></i>
                            <span>Trocar Backdrop<small>Cenas e banners HD</small></span>
                        </button>
                        <button type="button" class="studio-media-btn" data-action="open-share-poster-selector" data-tmdb-id="{{ $filme->tmdb_id }}">
                            <i class="fa-solid fa-file-image"></i>
                            <span>Trocar Pôster<small>Inclui sem título</small></span>
                        </button>
                        @if(!empty($logoUrl))
                        <button type="button" class="studio-media-btn" data-action="open-share-logo-selector" data-tmdb-id="{{ $filme->tmdb_id }}">
                            <i class="fa-solid fa-wand-magic-sparkles"></i>
                            <span>Trocar Logo<small>{{ $logosCount ?? 1 }} opções</small></span>
                        </button>
                        @endif
                    </div>
                </div>
                @endif

                <div class="studio-card">
                    <div class="studio-card-header">
                        <h2 class="studio-card-title"><i class="fa-solid fa-upload"></i> Upload do seu dispositivo</h2>
                        <div id="upload-restore-wrap" class="studio-inline-actions hidden">
                            <button type="button" id="btn-restore-media" class="canvas-reset-btn">
                                <i class="fa-solid fa-rotate-left"></i> Restaurar original
                            </button>
                        </div>
                    </div>
                    <p class="studio-card-desc">Use uma foto, frame ou pôster próprio. A imagem é otimizada no navegador e não altera o filme salvo.</p>
                    <div class="studio-media-grid">
                        <label id="label-upload-poster" class="studio-media-btn is-upload">
                            <i class="fa-solid fa-cloud-arrow-up"></i>
                            <span>Subir Pôster<small id="upload-poster-status">JPG, PNG ou WebP</small></span>
                            <input type="file" id="upload-poster-input" accept="image/jpeg,image/png,image/webp">
                        </label>
                        <label id="label-upload-backdrop" class="studio-media-btn is-upload">
                            <i class="fa-solid fa-panorama"></i>
                            <span>Subir Fundo/Cena<small id="upload-backdrop-status">JPG, PNG ou WebP</small></span>
                            <input type="file" id="upload-backdrop-input" accept="image/jpeg,image/png,image/webp">
                        </label>
                    </div>
                </div>

                <div class="studio-card">
                    <div class="studio-card-header">
                        <h2 class="studio-card-title"><i class="fa-solid fa-up-right-and-down-left-from-center"></i> Enquadramento</h2>
                        <button type="button" id="btn-reset-positions" class="canvas-reset-btn">
                            <i class="fa-solid fa-rotate-left"></i> Resetar posições
                        </button>
                    </div>
                    <div class="studio-switch-row">
                        <span>
                            <strong>Exibir pôster no card</strong>
                            <small>Desligue para deixar apenas o fundo, título/logo e nota.</small>
                        </span>
                        <button type="button" class="canvas-toggle-btn active" data-action="toggle-poster" aria-pressed="true">On</button>
                    </div>
                    <div class="studio-control-list">
                        <div class="canvas-control-item">
                            <div class="canvas-control-label-row">
                                <label for="share-poster-scale-slider" class="canvas-control-label">
                                    <i class="fa-solid fa-expand"></i> Tamanho do Pôster
                                </label>
                                <span id="poster-scale-value" class="canvas-control-val">100%</span>
                            </div>
                            <input type="range" id="share-poster-scale-slider" min="0.3" max="2.2" step="0.02" value="1.0" class="canvas-slider">
                        </div>
                    </div>
                    <p id="canvas-position-tip" class="studio-card-desc">
                        Você pode arrastar o pôster, a logo/título e a nota diretamente no preview — e puxar as bordas ou cantos para aumentar ou diminuir.
                    </p>
                </div>
            </div>

            {{-- ==================== ETAPA 3: ESTILO & ATMOSFERA ==================== --}}
            <div class="studio-step-panel" data-step-panel="3" role="tabpanel">
                <div class="studio-card">
                    <h2 class="studio-card-title"><i class="fa-solid fa-palette"></i> Tema de fundo</h2>
                    <div class="studio-theme-grid">
                        <button type="button" class="theme-btn selected" data-theme="movie-backdrop">
                            <span class="theme-swatch" style="background-image: url('{{ $backdropUrl }}');"><i class="fa-solid fa-image"></i></span>
                            <span class="theme-name">Backdrop</span>
                        </button>
                        <button type="button" class="theme-btn" data-theme="movie-palette">
                            <span class="theme-swatch" style="background: linear-gradient(135deg, rgb({{ $colorThemeData['primary'] ?? '186,192,202' }}), rgb({{ $colorThemeData['secondary'] ?? '124,132,146' }}));"><i class="fa-solid fa-palette"></i></span>
                            <span class="theme-name">Paleta</span>
                        </button>
                        <button type="button" class="theme-btn" data-theme="noir">
                            <span class="theme-swatch" style="background: linear-gradient(180deg, #111, #6b6a6a);"></span>
                            <span class="theme-name">Noir</span>
                        </button>
                        <button type="button" class="theme-btn" data-theme="deep-blue">
                            <span class="theme-swatch" style="background: linear-gradient(180deg, #0b1a2d, #1e3a5f);"></span>
                            <span class="theme-name">Azul</span>
                        </button>
                        <button type="button" class="theme-btn" data-theme="amber-gold">
                            <span class="theme-swatch" style="background: linear-gradient(180deg, #2b1d07, #664614);"></span>
                            <span class="theme-name">Âmbar</span>
                        </button>
                        <button type="button" class="theme-btn" data-theme="emerald-night">
                            <span class="theme-swatch" style="background: linear-gradient(180deg, #071814, #0e3a2b);"></span>
                            <span class="theme-name">Emerald</span>
                        </button>
                        <button type="button" class="theme-btn" data-theme="crimson-velvet">
                            <span class="theme-swatch" style="background: linear-gradient(180deg, #2a0b12, #7a1f2b);"></span>
                            <span class="theme-name">Crimson</span>
                        </button>
                        <button type="button" class="theme-btn" data-theme="golden-hour">
                            <span class="theme-swatch" style="background: linear-gradient(180deg, #3d3b07, #787510);"></span>
                            <span class="theme-name">Golden</span>
                        </button>
                        <button type="button" class="theme-btn" data-theme="quiet-light">
                            <span class="theme-swatch" style="background: linear-gradient(180deg, #bd3bab, #9443ca);"></span>
                            <span class="theme-name">Bloom</span>
                        </button>
                    </div>
                </div>

                <div class="studio-card">
                    <h2 class="studio-card-title"><i class="fa-solid fa-droplet"></i> Cor de destaque (estrelas e detalhes)</h2>
                    <div class="studio-accent-row">
                        @foreach($swatches as $swatch)
                            @php
                                $sParts = array_map('trim', explode(',', $swatch));
                                $sHex = count($sParts) === 3
                                    ? sprintf('#%02X%02X%02X', max(0, min(255, (int) $sParts[0])), max(0, min(255, (int) $sParts[1])), max(0, min(255, (int) $sParts[2])))
                                    : '#F59E0B';
                            @endphp
                            <button
                                type="button"
                                class="accent-dot-btn {{ strtoupper($sHex) === strtoupper($accentHex) ? 'active' : '' }}"
                                data-accent-hex="{{ $sHex }}"
                                style="background: {{ $sHex }};"
                                title="Usar cor {{ $sHex }}"
                                aria-label="Usar cor {{ $sHex }}"
                            ></button>
                        @endforeach
                        <button type="button" class="accent-dot-btn" data-accent-hex="#F59E0B" style="background: #F59E0B;" title="Âmbar K-Filmes" aria-label="Âmbar K-Filmes"></button>
                        <button type="button" class="accent-dot-btn" data-accent-hex="#FFFFFF" style="background: #FFFFFF;" title="Branco puro" aria-label="Branco puro"></button>
                        <label class="studio-color-picker">
                            <input type="color" id="share-accent-color-picker" value="{{ $accentHex }}">
                            <span id="share-accent-hex-label">{{ $accentHex }}</span>
                        </label>
                    </div>
                </div>

                <div class="studio-card">
                    <h2 class="studio-card-title"><i class="fa-solid fa-font"></i> Tipografia</h2>
                    <div class="studio-font-grid">
                        <button type="button" class="font-choice-btn font-outfit active" data-font="outfit">
                            <span class="font-sample">Aa</span>
                            <small>Moderna</small>
                        </button>
                        <button type="button" class="font-choice-btn font-serif" data-font="serif">
                            <span class="font-sample">Aa</span>
                            <small>Editorial</small>
                        </button>
                        <button type="button" class="font-choice-btn font-mono" data-font="mono">
                            <span class="font-sample">Aa</span>
                            <small>Cinema Mono</small>
                        </button>
                    </div>
                </div>

                <div class="studio-card">
                    <h2 class="studio-card-title"><i class="fa-solid fa-sliders"></i> Efeitos e atmosfera</h2>
                    <div class="studio-switch-row">
                        <span>
                            <strong>Exibir pôster no card</strong>
                            <small>Desligue para deixar apenas o fundo, título/logo e nota.</small>
                        </span>
                        <button type="button" class="canvas-toggle-btn active" data-action="toggle-poster" aria-pressed="true">On</button>
                    </div>
                    <div class="studio-control-list">
                        <div class="canvas-control-item">
                            <div class="canvas-control-label-row">
                                <label for="share-bg-blur-slider" class="canvas-control-label"><i class="fa-solid fa-droplet"></i> Desfoque do Fundo</label>
                                <span id="bg-blur-value" class="canvas-control-val">6px</span>
                            </div>
                            <input type="range" id="share-bg-blur-slider" min="0" max="24" step="1" value="6" class="canvas-slider">
                        </div>

                        <div class="canvas-control-item">
                            <div class="canvas-control-label-row">
                                <label for="share-bg-brightness-slider" class="canvas-control-label"><i class="fa-solid fa-sun"></i> Brilho do Fundo</label>
                                <span id="bg-brightness-value" class="canvas-control-val">72%</span>
                            </div>
                            <input type="range" id="share-bg-brightness-slider" min="0.3" max="1.4" step="0.02" value="0.72" class="canvas-slider">
                        </div>

                        <div class="canvas-control-item">
                            <div class="canvas-control-label-row">
                                <label for="share-overlay-darkness-slider" class="canvas-control-label"><i class="fa-solid fa-circle-half-stroke"></i> Escurecimento (Overlay)</label>
                                <span id="overlay-darkness-value" class="canvas-control-val">42%</span>
                            </div>
                            <input type="range" id="share-overlay-darkness-slider" min="0" max="90" step="1" value="42" class="canvas-slider">
                        </div>

                        <div class="canvas-control-item">
                            <div class="canvas-control-label-row">
                                <label for="share-vignette-slider" class="canvas-control-label"><i class="fa-regular fa-circle"></i> Vignette nas Bordas</label>
                                <span id="vignette-value" class="canvas-control-val">35%</span>
                            </div>
                            <input type="range" id="share-vignette-slider" min="0" max="100" step="1" value="35" class="canvas-slider">
                        </div>

                        <div class="canvas-control-item">
                            <div class="canvas-control-label-row">
                                <label for="share-grain-slider" class="canvas-control-label"><i class="fa-solid fa-film"></i> Film Grain</label>
                                <span id="grain-value" class="canvas-control-val">12%</span>
                            </div>
                            <input type="range" id="share-grain-slider" min="0" max="60" step="1" value="12" class="canvas-slider">
                        </div>
                    </div>
                </div>
            </div>

            {{-- ==================== ETAPA 4: FICHA & NOTA ==================== --}}
            <div class="studio-step-panel" data-step-panel="4" role="tabpanel">
                <div class="studio-card">
                    <div class="studio-card-header">
                        <h2 class="studio-card-title"><i class="fa-solid fa-heading"></i> Título</h2>
                        <div class="canvas-toggle-group">
                            <button type="button" id="btn-toggle-title" class="canvas-toggle-btn active">
                                <i class="fa-solid fa-eye"></i> Exibir
                            </button>
                            @if(!empty($logoUrl))
                                <button type="button" id="btn-title-style-logo" class="canvas-toggle-btn {{ $defaultTitleStyle === 'logo' ? 'active' : '' }}" data-title-style="logo">Logo</button>
                                <button type="button" id="btn-title-style-text" class="canvas-toggle-btn {{ $defaultTitleStyle === 'text' ? 'active' : '' }}" data-title-style="text">Texto</button>
                            @endif
                        </div>
                    </div>

                    <div class="studio-field">
                        <label for="share-custom-title-input">Texto do título (apenas para esta imagem)</label>
                        <input type="text" id="share-custom-title-input" class="studio-input" value="{{ $filme->nome }}" maxlength="120" placeholder="{{ $filme->nome }}">
                    </div>

                    <div class="canvas-control-item">
                        <div class="canvas-control-label-row">
                            <label for="share-title-scale-slider" class="canvas-control-label">
                                <i class="fa-solid fa-text-height"></i>
                                <span id="title-scale-label">{{ $defaultTitleStyle === 'logo' ? 'Tamanho da Logo' : 'Tamanho do Título' }}</span>
                            </label>
                            <span id="title-scale-value" class="canvas-control-val">100%</span>
                        </div>
                        <input type="range" id="share-title-scale-slider" min="0.35" max="2.8" step="0.02" value="1.0" class="canvas-slider">
                    </div>
                </div>

                <div class="studio-card">
                    <div class="studio-card-header">
                        <h2 class="studio-card-title"><i class="fa-solid fa-star"></i> Nota & Estrelas</h2>
                        <button type="button" id="btn-toggle-rating" class="canvas-toggle-btn {{ $initialRating > 0 ? 'active' : '' }}">
                            <i class="fa-solid fa-eye"></i> Exibir
                        </button>
                    </div>

                    <div class="canvas-toggle-group">
                        <button type="button" id="btn-rating-style-number" class="canvas-toggle-btn active" data-style="number">
                            <i class="fa-solid fa-star"></i> Número
                        </button>
                        <button type="button" id="btn-rating-style-stars" class="canvas-toggle-btn" data-style="stars">
                            <i class="fa-solid fa-ellipsis"></i> 5 Estrelas
                        </button>
                        <button type="button" id="btn-rating-style-both" class="canvas-toggle-btn" data-style="both">
                            <i class="fa-solid fa-layer-group"></i> Completo
                        </button>
                    </div>

                    <div class="studio-switch-row">
                        <span>
                            <strong>Ocultar estrelas vazias</strong>
                            <small>Mostra apenas as estrelas preenchidas nos modos Estrelas e Completo.</small>
                        </span>
                        <button type="button" id="btn-hide-empty-stars" class="canvas-toggle-btn" aria-pressed="false">Off</button>
                    </div>

                    <div class="studio-switch-row">
                        <span>
                            <strong>Exibir pôster no card</strong>
                            <small>Desligue para deixar apenas o fundo, título/logo e nota.</small>
                        </span>
                        <button type="button" class="canvas-toggle-btn active" data-action="toggle-poster" aria-pressed="true">On</button>
                    </div>
                    <div class="studio-control-list">
                        <div class="canvas-control-item">
                            <div class="canvas-control-label-row">
                                <label for="share-custom-rating-slider" class="canvas-control-label"><i class="fa-solid fa-pen"></i> Nota exibida (temporária)</label>
                                <span id="custom-rating-value" class="canvas-control-val">{{ number_format($initialRating, 1, ',', '.') }}</span>
                            </div>
                            <input type="range" id="share-custom-rating-slider" min="0" max="10" step="0.5" value="{{ number_format($initialRating, 1, '.', '') }}" class="canvas-slider">
                        </div>

                        <div class="canvas-control-item">
                            <div class="canvas-control-label-row">
                                <label for="share-rating-scale-slider" class="canvas-control-label"><i class="fa-solid fa-up-right-and-down-left-from-center"></i> Tamanho da Nota</label>
                                <span id="rating-scale-value" class="canvas-control-val">100%</span>
                            </div>
                            <input type="range" id="share-rating-scale-slider" min="0.4" max="2.8" step="0.02" value="1.0" class="canvas-slider">
                        </div>
                    </div>
                </div>

                <div class="studio-card">
                    <h2 class="studio-card-title"><i class="fa-solid fa-signature"></i> Extras do card</h2>
                    <div class="studio-switch-row">
                        <span>
                            <strong>Card do pôster central</strong>
                            <small>Exibe ou oculta o pôster na frente do fundo.</small>
                        </span>
                        <button type="button" class="canvas-toggle-btn active" data-action="toggle-poster" aria-pressed="true">On</button>
                    </div>
                    @if(!empty($swatches))
                    <div class="studio-switch-row">
                        <span>
                            <strong>Faixa de paleta do filme</strong>
                            <small>Círculos com as cores predominantes do pôster.</small>
                        </span>
                        <button type="button" id="btn-toggle-palette" class="canvas-toggle-btn" aria-pressed="false">Off</button>
                    </div>
                    @endif

                    <div class="studio-switch-row">
                        <span>
                            <strong>Assinatura no rodapé</strong>
                            <small>Exibe um texto discreto na base do card.</small>
                        </span>
                        <button type="button" id="btn-toggle-watermark" class="canvas-toggle-btn" aria-pressed="false">Off</button>
                    </div>

                    <div class="studio-field">
                        <label for="share-watermark-input">Texto da assinatura</label>
                        <input type="text" id="share-watermark-input" class="studio-input" value="K-Filmes" maxlength="50" placeholder="K-Filmes ou @seuusuario">
                    </div>
                </div>
            </div>

            {{-- ==================== ETAPA 5: FINALIZAR & EXPORTAR ==================== --}}
            <div class="studio-step-panel" data-step-panel="5" role="tabpanel">
                <div class="studio-card">
                    <h2 class="studio-card-title"><i class="fa-solid fa-download"></i> Exportar imagem</h2>

                    <div class="studio-export-summary">
                        <span id="export-summary-ratio" class="studio-summary-pill">9:16 • 1080×1920</span>
                        <span id="export-summary-format" class="studio-summary-pill">PNG HD</span>
                    </div>

                    <div class="studio-format-grid">
                        <button type="button" class="studio-option-card is-selected" data-export-format="png">
                            <strong>PNG</strong>
                            <small>Qualidade máxima HD</small>
                        </button>
                        <button type="button" class="studio-option-card" data-export-format="jpg">
                            <strong>JPG</strong>
                            <small>Arquivo mais leve</small>
                        </button>
                    </div>

                    <p id="studio-dirty-note" class="studio-dirty-note hidden">
                        <i class="fa-solid fa-circle-info"></i>
                        Você alterou o card depois da última geração — gere novamente para atualizar o arquivo.
                    </p>

                    <form id="share-form" method="POST" data-loading action="{{ route('filme.share.generate', $filme->id) }}">
                        @csrf
                        <input type="hidden" name="ratio" id="share-ratio-input" value="9:16">
                        <input type="hidden" name="layout" id="share-layout-input" value="minimal">
                        <input type="hidden" name="theme" id="share-theme-input" value="movie-backdrop">
                        <input type="hidden" name="font_family" id="share-font-input" value="outfit">
                        <input type="hidden" name="accent_color" id="share-accent-input" value="{{ $accentHex }}">
                        <input type="hidden" name="custom_backdrop_url" id="share-custom-backdrop-input" value="">
                        <input type="hidden" name="custom_poster_url" id="share-custom-poster-input" value="">
                        <input type="hidden" name="custom_logo_url" id="share-custom-logo-input" value="{{ $logoUrl ?? '' }}">
                        <input type="hidden" name="poster_x" id="share-poster-x-input" value="50">
                        <input type="hidden" name="poster_y" id="share-poster-y-input" value="40">
                        <input type="hidden" name="poster_scale" id="share-poster-scale-input" value="1.0">
                        <input type="hidden" name="title_x" id="share-title-x-input" value="50">
                        <input type="hidden" name="title_y" id="share-title-y-input" value="74">
                        <input type="hidden" name="title_scale" id="share-title-scale-input" value="1.0">
                        <input type="hidden" name="rating_x" id="share-rating-x-input" value="50">
                        <input type="hidden" name="rating_y" id="share-rating-y-input" value="84">
                        <input type="hidden" name="rating_scale" id="share-rating-scale-input" value="1.0">
                        <input type="hidden" name="bg_type" id="share-bg-type-input" value="backdrop">
                        <input type="hidden" name="bg_blur" id="share-bg-blur-input" value="6">
                        <input type="hidden" name="bg_brightness" id="share-bg-brightness-input" value="0.72">
                        <input type="hidden" name="overlay_darkness" id="share-overlay-darkness-input" value="42">
                        <input type="hidden" name="vignette" id="share-vignette-input" value="35">
                        <input type="hidden" name="grain" id="share-grain-input" value="12">
                        <input type="hidden" name="title_style" id="share-title-style-input" value="{{ $defaultTitleStyle }}">
                        <input type="hidden" name="custom_title" id="share-custom-title-hidden" value="{{ $filme->nome }}">
                        <input type="hidden" name="show_poster" id="share-show-poster-input" value="1">
                        <input type="hidden" name="show_title" id="share-show-title-input" value="1">
                        <input type="hidden" name="show_rating" id="share-show-rating-input" value="{{ $initialRating > 0 ? '1' : '0' }}">
                        <input type="hidden" name="show_palette" id="share-show-palette-input" value="0">
                        <input type="hidden" name="rating_style" id="share-rating-style-input" value="number">
                        <input type="hidden" name="hide_empty_stars" id="share-hide-empty-stars-input" value="0">
                        <input type="hidden" name="custom_rating" id="share-custom-rating-hidden" value="{{ number_format($initialRating, 1, '.', '') }}">
                        <input type="hidden" name="show_watermark" id="share-show-watermark-input" value="0">
                        <input type="hidden" name="watermark_text" id="share-watermark-hidden" value="K-Filmes">
                        <input type="hidden" name="export_format" id="share-export-format-input" value="png">

                        <button type="submit" id="btn-generate-share" class="studio-primary-btn">
                            <i class="fa-solid fa-wand-magic-sparkles"></i> Gerar &amp; Baixar Imagem
                        </button>
                    </form>
                </div>

                <div class="studio-card">
                    <h2 class="studio-card-title"><i class="fa-solid fa-share-nodes"></i> Compartilhar</h2>
                    <div class="share-actions-grid">
                        <button type="button" id="btn-copy-image" class="share-btn" disabled>
                            <i class="fa-regular fa-copy"></i> Copiar Imagem
                        </button>
                        <button type="button" id="btn-download-again" class="share-btn" disabled>
                            <i class="fa-solid fa-arrow-down"></i> Baixar Novamente
                        </button>
                        <button type="button" id="btn-native-share" class="share-btn hidden" disabled>
                            <i class="fa-solid fa-share-from-square"></i> Compartilhar Arquivo
                        </button>
                        <button type="button" id="btn-instagram" class="share-btn insta" disabled>
                            <i class="fa-brands fa-instagram"></i> Instagram
                        </button>
                        <button type="button" id="btn-whatsapp" class="share-btn whatsapp" disabled>
                            <i class="fa-brands fa-whatsapp"></i> WhatsApp
                        </button>
                        <button type="button" id="btn-twitter" class="share-btn twitter" disabled>
                            <i class="fa-brands fa-x-twitter"></i> Twitter / X
                        </button>
                    </div>
                    <p class="share-actions-hint">Gere a imagem acima para liberar cópia e compartilhamento.</p>
                </div>

                <div class="studio-card">
                    <div class="studio-card-header">
                        <h2 class="studio-card-title"><i class="fa-solid fa-bookmark"></i> Meu Preset Favorito</h2>
                        <span id="preset-status-badge" class="canvas-control-val">Nenhum</span>
                    </div>
                    <p class="studio-card-desc">Salve seu formato, layout, tema, fonte, efeitos e toggles preferidos neste navegador para aplicar automaticamente nos próximos filmes.</p>
                    <div class="studio-inline-actions">
                        <button type="button" id="btn-save-preset" class="canvas-toggle-btn active">
                            <i class="fa-solid fa-floppy-disk"></i> Salvar Preset
                        </button>
                        <button type="button" id="btn-clear-preset" class="canvas-toggle-btn">
                            <i class="fa-regular fa-trash-can"></i> Limpar Preset
                        </button>
                    </div>
                </div>
            </div>

            {{-- Navegação Inferior do Wizard --}}
            <div class="studio-nav-footer">
                <button type="button" id="btn-step-prev" class="studio-nav-btn" disabled>
                    <i class="fa-solid fa-arrow-left"></i> Etapa anterior
                </button>
                <button type="button" id="btn-step-next" class="studio-nav-btn is-next">
                    Próxima etapa <i class="fa-solid fa-arrow-right"></i>
                </button>
            </div>
        </section>
    </div>

    <x-loading-overlay id="page-loading" text="Gerando sua imagem em alta definição..." />
</div>

<x-poster-selector />
@endsection
