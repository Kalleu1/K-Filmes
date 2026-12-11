@extends('layouts.base')

@section('theme-color', app(\App\Services\ColorThemeService::class)->rgbStringToHex($preset['theme_dark_rgb']))

@section('header')
    @include('components.header')
@endsection

@push('styles')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&display=swap" rel="stylesheet">
    @vite('resources/css/pages/saga-lab.css')
@endpush

@push('scripts')
    @vite('resources/js/saga-lab.js')
@endpush

@section('content')
<div
    class="saga-lab-page"
    data-saga-theme="{{ $activeSlug }}"
    style="
        --saga-accent: {{ $preset['theme_accent_rgb'] }};
        --saga-secondary: {{ $preset['theme_secondary_rgb'] }};
        --saga-dark: {{ $preset['theme_dark_rgb'] }};
    "
>
    {{-- Barra de Laboratório (Local) --}}
    <div class="saga-lab-hud">
        <div class="saga-lab-hud-inner">
            <div class="saga-lab-hud-group">
                <span class="saga-lab-badge">LAB EXPERIMENTAL · GLSL + GSAP</span>
                <div class="saga-lab-pills" role="navigation" aria-label="Escolher universo de teste">
                    @foreach($presets as $slug => $item)
                        <a
                            href="{{ route('dev.saga-lab', ['saga' => $slug, 'sim' => $sim]) }}"
                            class="saga-lab-pill {{ $activeSlug === $slug ? 'is-active' : '' }}"
                        >
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="saga-lab-hud-group saga-lab-hud-controls">
                <div class="saga-lab-pills" role="group" aria-label="Simular progresso">
                    @foreach(['real' => 'Seu progresso', 'half' => 'Simular 50%', 'full' => 'Simular 100%'] as $simKey => $simLabel)
                        <a
                            href="{{ route('dev.saga-lab', ['saga' => $activeSlug, 'sim' => $simKey]) }}"
                            class="saga-lab-pill saga-lab-pill--subtle {{ $sim === $simKey ? 'is-active' : '' }}"
                        >
                            {{ $simLabel }}
                        </a>
                    @endforeach
                </div>

                <button type="button" id="btn-toggle-shader" class="saga-lab-pill saga-lab-pill--toggle active" aria-pressed="true">
                    <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i>
                    <span>Shader GLSL: ON</span>
                </button>
                <span id="saga-shader-status" class="saga-lab-status">Inicializando...</span>
            </div>
        </div>
    </div>

    {{-- HERO MONUMENTAL + CAMADA WEBGL --}}
    <section class="saga-hero">
        <img
            src="{{ $heroBackdropUrl }}"
            alt="{{ $preset['name'] }}"
            class="saga-hero-backdrop"
        >

        <canvas
            id="saga-hero-canvas"
            class="saga-hero-canvas"
            data-shader="{{ $preset['shader'] }}"
            data-primary-rgb="{{ $preset['theme_accent_rgb'] }}"
            data-secondary-rgb="{{ $preset['theme_secondary_rgb'] }}"
            aria-hidden="true"
        ></canvas>

        <div class="saga-hero-vignette" aria-hidden="true"></div>

        @if(!empty($ostPreview['preview_url']))
            <button
                type="button"
                id="btn-saga-ost"
                class="saga-ost-btn"
                aria-pressed="false"
                title="Tocar tema: {{ $preset['ost_label'] }}"
            >
                <span class="ost-eq" aria-hidden="true">
                    <i></i><i></i><i></i>
                </span>
                <span class="ost-copy">
                    <strong class="ost-status-text">Ouvir tema</strong>
                    <small>{{ $preset['ost_label'] }}</small>
                </span>
            </button>
            <audio id="saga-ost-audio" src="{{ $ostPreview['preview_url'] }}" preload="none"></audio>
        @endif

        <div class="saga-hero-content">
            <div class="saga-hero-eyebrow" data-hero-animate>
                <span class="saga-eyebrow-dot" aria-hidden="true"></span>
                <span>{{ $preset['unit_label'] }}</span>
                @if($totalCount > 0)
                    <span>· {{ $totalCount }} capítulos</span>
                @endif
            </div>

            @if(!empty($logoUrl))
                <div class="saga-hero-logo-wrap" data-hero-animate>
                    <img src="{{ $logoUrl }}" alt="{{ $preset['name'] }}" class="saga-hero-logo">
                </div>
                <h1 class="saga-sr-title">{{ $preset['name'] }}</h1>
            @else
                <h1 class="saga-hero-title" data-hero-animate>{{ $preset['name'] }}</h1>
            @endif

            <p class="saga-hero-epigraph" data-hero-animate>{{ $preset['epigraph'] }}</p>

            @if($totalCount > 0)
                <div class="saga-journey-hud" data-hero-animate>
                    <div class="saga-journey-top">
                        <div class="saga-rank-block">
                            <span class="saga-rank-label">Patente Atual</span>
                            <strong class="saga-rank-name">{{ $currentRank }}</strong>
                        </div>

                        <div class="saga-journey-metrics">
                            <div class="saga-metric">
                                <strong>{{ $watchedCount }}/{{ $totalCount }}</strong>
                                <span>assistidos</span>
                            </div>
                            @if($avgRating !== null)
                                <div class="saga-metric">
                                    <strong>{{ number_format($avgRating, 1, ',', '.') }}</strong>
                                    <span>sua média</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="saga-progress-track" role="progressbar" aria-valuenow="{{ $progressPercent }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="saga-progress-fill" style="width: {{ $progressPercent }}%;"></div>
                    </div>
                </div>
            @else
                <div class="saga-empty-alert">
                    Não foi possível carregar os dados desta coleção na TMDB agora. Verifique sua chave <code>TMDB_API_KEY</code> no <code>.env</code>.
                </div>
            @endif
        </div>
    </section>

    {{-- CONTEÚDO DA JORNADA --}}
    <main class="saga-body">
        {{-- Sua Próxima Parada --}}
        @if(!empty($nextChapter))
            <section class="saga-next-stop" aria-label="Próximo capítulo da maratona">
                <div class="saga-next-stop-poster">
                    <img src="{{ $nextChapter['poster_url'] }}" alt="{{ $nextChapter['title'] }}" loading="lazy">
                </div>
                <div class="saga-next-stop-info">
                    <span class="saga-next-badge">
                        <i class="fa-solid fa-compass" aria-hidden="true"></i>
                        Sua próxima parada · Capítulo {{ $nextChapter['roman'] }}
                    </span>
                    <h2>{{ $nextChapter['title'] }}</h2>
                    @if(!empty($nextChapter['year']))
                        <span class="saga-next-year">Lançamento: {{ $nextChapter['year'] }}</span>
                    @endif
                    @if(!empty($nextChapter['overview']))
                        <p>{{ \Illuminate\Support\Str::limit($nextChapter['overview'], 220) }}</p>
                    @endif
                    <div class="saga-next-actions">
                        <a href="{{ $nextChapter['url'] }}" class="saga-cta-btn">
                            <i class="fa-solid fa-film" aria-hidden="true"></i>
                            Explorar capítulo
                        </a>
                    </div>
                </div>
            </section>
        @endif

        {{-- Linha do Tempo Cinematográfica --}}
        @if(!empty($chapters))
            <section class="saga-timeline-section">
                <div class="saga-section-heading">
                    <h2>Capítulos da Jornada</h2>
                    <p>Os capítulos concluídos permanecem acesos com a sua memória; os próximos aguardam na névoa.</p>
                </div>

                <div class="saga-timeline">
                    <div class="saga-timeline-rail" aria-hidden="true">
                        <div class="saga-timeline-rail-fill"></div>
                    </div>

                    @foreach($chapters as $chapter)
                        <article class="saga-chapter-item saga-chapter-item--{{ $chapter['state'] }}">
                            <div class="saga-chapter-marker" aria-hidden="true">
                                <span>{{ $chapter['roman'] }}</span>
                            </div>

                            <a href="{{ $chapter['url'] }}" class="saga-chapter-card">
                                <div class="saga-chapter-poster">
                                    <img src="{{ $chapter['poster_url'] }}" alt="{{ $chapter['title'] }}" loading="lazy" decoding="async">
                                    @if($chapter['watched'])
                                        <span class="saga-chapter-chip saga-chapter-chip--watched">
                                            <i class="fa-solid fa-check" aria-hidden="true"></i> Visto
                                        </span>
                                    @elseif($chapter['is_next'])
                                        <span class="saga-chapter-chip saga-chapter-chip--next">
                                            Próximo
                                        </span>
                                    @else
                                        <span class="saga-chapter-chip saga-chapter-chip--locked">
                                            <i class="fa-solid fa-smog" aria-hidden="true"></i> Por vir
                                        </span>
                                    @endif
                                </div>

                                <div class="saga-chapter-meta">
                                    <div class="saga-chapter-top">
                                        <span class="saga-chapter-num">Capítulo {{ $chapter['roman'] }} @if($chapter['year'])· {{ $chapter['year'] }}@endif</span>
                                        @if($chapter['rating'] !== null)
                                            <span class="saga-chapter-rating">★ {{ number_format($chapter['rating'], 1, ',', '.') }}</span>
                                        @endif
                                    </div>

                                    <h3>{{ $chapter['title'] }}</h3>

                                    @if(!empty($chapter['comment']))
                                        <blockquote class="saga-chapter-quote">“{{ \Illuminate\Support\Str::limit($chapter['comment'], 120) }}”</blockquote>
                                    @elseif(!empty($chapter['overview']))
                                        <p class="saga-chapter-overview">{{ \Illuminate\Support\Str::limit($chapter['overview'], 145) }}</p>
                                    @endif

                                    @if(!empty($chapter['watched_date']))
                                        <span class="saga-chapter-date">Assistido em {{ $chapter['watched_date'] }}</span>
                                    @endif
                                </div>
                            </a>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Curva Emocional de Notas --}}
        @if(!empty($ratingCurve))
            <section class="saga-curve-section">
                <div class="saga-section-heading">
                    <h2>Curva das Suas Avaliações</h2>
                    @if(!empty($bestChapter))
                        <p>Seu ápice nesta saga foi <strong>{{ $bestChapter['title'] }}</strong> (nota {{ number_format($bestChapter['rating'], 1, ',', '.') }}).</p>
                    @endif
                </div>

                <div class="saga-curve-card">
                    <svg viewBox="0 0 {{ $ratingCurve['width'] }} {{ $ratingCurve['height'] }}" class="saga-curve-svg" role="img" aria-label="Gráfico de evolução das notas na saga">
                        <defs>
                            <linearGradient id="sagaCurveGrad" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="rgb({{ $preset['theme_accent_rgb'] }})" stop-opacity="0.38" />
                                <stop offset="100%" stop-color="rgb({{ $preset['theme_accent_rgb'] }})" stop-opacity="0.0" />
                            </linearGradient>
                        </defs>

                        <polygon points="{{ $ratingCurve['area'] }}" fill="url(#sagaCurveGrad)" />
                        <polyline
                            points="{{ $ratingCurve['polyline'] }}"
                            fill="none"
                            stroke="rgb({{ $preset['theme_accent_rgb'] }})"
                            stroke-width="3"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />

                        @foreach($ratingCurve['points'] as $pt)
                            <circle
                                cx="{{ $pt['x'] }}"
                                cy="{{ $pt['y'] }}"
                                r="5"
                                fill="#0c0d12"
                                stroke="rgb({{ $preset['theme_accent_rgb'] }})"
                                stroke-width="2.5"
                            />
                            <text
                                x="{{ $pt['x'] }}"
                                y="{{ max(14, $pt['y'] - 10) }}"
                                text-anchor="middle"
                                class="saga-curve-label"
                            >{{ $pt['rating'] }}</text>
                            <text
                                x="{{ $pt['x'] }}"
                                y="{{ $ratingCurve['height'] - 2 }}"
                                text-anchor="middle"
                                class="saga-curve-roman"
                            >{{ $pt['roman'] }}</text>
                        @endforeach
                    </svg>
                </div>
            </section>
        @endif
    </main>
</div>
@endsection
