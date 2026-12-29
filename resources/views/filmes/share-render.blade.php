<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;600;700&family=Outfit:wght@400;500;600;700;800&family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
    <title>Compartilhar — {{ $customTitle ?? $filme->nome }}</title>
    <style>{!! $inlineCss ?? '' !!}</style>
</head>
<body class="is-share-render">
    @php
        $useLogo = ($titleStyle ?? 'text') === 'logo' && !empty($logoUrl);
        $ratingVal = (float) ($customRating ?? $filme->nota ?? 0);
        $rounded = (int) round($ratingVal);
        $fullStars = (int) floor($rounded / 2);
        $hasHalfStar = ($rounded % 2 === 1);
        $emptyStars = max(0, 5 - $fullStars - ($hasHalfStar ? 1 : 0));
        $effectiveBgType = ($layout ?? 'minimal') === 'full-poster' ? 'poster' : ($bgType ?? 'backdrop');
        $overlayAlpha = number_format(max(0, min(1, ($overlayDarkness ?? 42) / 100)), 2, '.', '');
        $vignetteAlpha = number_format(max(0, min(1, ($vignette ?? 35) / 100)), 2, '.', '');
        $grainAlpha = number_format(max(0, min(1, ($grain ?? 12) / 100)), 2, '.', '');
    @endphp
    <div
        id="share-preview"
        class="share-preview ratio-{{ $ratioSlug ?? '9x16' }} layout-{{ $layout ?? 'minimal' }} theme-{{ $theme ?? 'movie-backdrop' }} font-{{ $fontFamily ?? 'outfit' }}"
        style="
            --share-primary: {{ $colorThemeData['primary'] ?? '186,192,202' }};
            --share-secondary: {{ $colorThemeData['secondary'] ?? '124,132,146' }};
            --share-dark: {{ $colorThemeData['dark'] ?? '20,22,26' }};
            --share-muted: {{ $colorThemeData['muted'] ?? '98,104,116' }};
            --share-on-primary: {{ $colorThemeData['on_primary'] ?? '15,15,15' }};
            --share-accent: {{ $accentColor ?? '#F59E0B' }};
            --share-overlay-alpha: {{ $overlayAlpha }};
            --share-vignette-alpha: {{ $vignetteAlpha }};
            --share-grain-alpha: {{ $grainAlpha }};
            --poster-scale: {{ $posterScale ?? 1.0 }};
        "
    >
        {{-- Fundo Backdrop / Poster Full-Screen --}}
        <div class="preview-bg-wrapper">
            <img
                src="{{ $backdropUrl }}"
                class="preview-bg-image preview-bg-backdrop"
                alt=""
                aria-hidden="true"
                style="filter: blur({{ $bgBlur ?? 6 }}px) brightness({{ $bgBrightness ?? 0.72 }}) contrast(1.04); {{ $effectiveBgType === 'poster' ? 'display: none;' : 'display: block;' }}"
            >
            <img
                src="{{ $posterUrl }}"
                class="preview-bg-image preview-bg-poster"
                alt=""
                aria-hidden="true"
                style="filter: blur({{ $bgBlur ?? 6 }}px) brightness({{ $bgBrightness ?? 0.72 }}) contrast(1.04); {{ $effectiveBgType === 'poster' ? 'display: block;' : 'display: none;' }}"
            >
        </div>

        {{-- Camadas Globais de Atmosfera (Overlay, Vignette, Film Grain) --}}
        <div class="preview-fx-overlay" aria-hidden="true"></div>
        <div class="preview-fx-vignette" aria-hidden="true"></div>
        <div class="preview-fx-grain" aria-hidden="true"></div>

        {{-- Conteúdo do Card (3 elementos independentes em Canvas Livre) --}}
        <div class="preview-content">
            {{-- Card do Pôster --}}
            <div
                class="preview-poster-card {{ !($showPoster ?? true) ? 'is-hidden' : '' }}"
                style="left: {{ $posterX ?? 50 }}%; top: {{ $posterY ?? 40 }}%; transform: translate(-50%, -50%) scale({{ $posterScale ?? 1.0 }});"
            >
                <img src="{{ $posterUrl }}" class="preview-poster-img" alt="Poster {{ $customTitle ?? $filme->nome }}">
            </div>

            {{-- Logo ou Título --}}
            <div
                class="preview-title-item {{ !($showTitle ?? true) ? 'is-hidden' : '' }}"
                style="left: {{ $titleX ?? 50 }}%; top: {{ $titleY ?? 74 }}%; transform: translate(-50%, -50%) scale({{ $titleScale ?? 1.0 }});"
            >
                @if($useLogo)
                    <div class="preview-logo-wrapper">
                        <img src="{{ $logoUrl }}" class="preview-logo-img" alt="{{ $customTitle ?? $filme->nome }}">
                    </div>
                @else
                    <h2 class="preview-title">{{ $customTitle ?? $filme->nome }}</h2>
                @endif
            </div>

            {{-- Nota / Estrelas --}}
            <div
                class="preview-rating-item {{ !($ratingVal > 0 && ($showRating ?? true)) ? 'is-hidden' : '' }}"
                style="left: {{ $ratingX ?? 50 }}%; top: {{ $ratingY ?? 84 }}%; transform: translate(-50%, -50%) scale({{ $ratingScale ?? 1.0 }});"
            >
                <div class="preview-rating-badge style-{{ $ratingStyle ?? 'number' }} {{ ($hideEmptyStars ?? false) ? 'is-hide-empty-stars' : '' }}">
                    <div class="rating-display-stars {{ ($ratingStyle ?? 'number') === 'number' ? 'hidden' : '' }}">
                        <span class="stars-wrapper">
                            @for($i = 0; $i < $fullStars; $i++)
                                <i class="fa-solid fa-star star-full"></i>
                            @endfor
                            @if($hasHalfStar)
                                <i class="fa-solid fa-star-half-stroke star-half"></i>
                            @endif
                            @for($i = 0; $i < $emptyStars; $i++)
                                <i class="fa-regular fa-star star-empty"></i>
                            @endfor
                        </span>
                    </div>
                    <span class="rating-both-sep {{ ($ratingStyle ?? 'number') === 'both' ? '' : 'hidden' }}">•</span>
                    <div class="rating-display-number {{ ($ratingStyle ?? 'number') === 'stars' ? 'hidden' : '' }}">
                        <i class="fa-solid fa-star star-icon {{ ($ratingStyle ?? 'number') === 'both' ? 'hidden' : '' }}" aria-hidden="true"></i>
                        <span class="rating-value">{{ number_format($ratingVal, 1, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            @if(!empty($colorThemeData['swatches']) && ($showPalette ?? false))
                <div class="preview-palette-strip" aria-label="Paleta de cores do filme">
                    @foreach($colorThemeData['swatches'] as $swatch)
                        <span class="preview-palette-dot" style="background: rgb({{ $swatch }});"></span>
                    @endforeach
                </div>
            @endif

            @if(($showWatermark ?? false) && trim((string) ($watermarkText ?? '')) !== '')
                <div class="preview-watermark">{{ $watermarkText }}</div>
            @endif
        </div>
    </div>
</body>
</html>
