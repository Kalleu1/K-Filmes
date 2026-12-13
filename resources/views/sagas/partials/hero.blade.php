<section class="saga-hero{{ !empty($saga['intro']) ? ' is-intro-active' : '' }}">
    <picture class="saga-hero-picture">
        <source
            media="(min-width: 1024px), (min-width: 768px) and (orientation: landscape)"
            srcset="{{ $saga['hero_backdrop_url'] }}"
        >
        <img
            src="{{ $saga['hero_poster_url'] ?? $saga['hero_backdrop_url'] }}"
            @if(!empty($saga['hero_poster_url_hd']))
                srcset="{{ $saga['hero_poster_url'] }} 500w, {{ $saga['hero_poster_url_hd'] }} 780w"
                sizes="100vw"
            @endif
            alt="{{ $saga['name'] }}"
            class="saga-hero-backdrop"
            fetchpriority="high"
            decoding="async"
        >
    </picture>

    <canvas
        id="saga-hero-canvas"
        class="saga-hero-canvas"
        data-shader="{{ $saga['shader'] }}"
        data-primary-rgb="{{ $saga['theme_accent_rgb'] }}"
        data-secondary-rgb="{{ $saga['theme_secondary_rgb'] }}"
        aria-hidden="true"
    ></canvas>

    <div class="saga-hero-vignette" aria-hidden="true"></div>

    @if(!empty($saga['intro']))
        @includeIf('sagas.partials.intros.' . $saga['intro'])
    @endif

    <div class="saga-hero-top-bar">
        <x-back-button context="icon" href="{{ route('sagas.index') }}" />

        <div class="saga-hero-controls">
            @if(!empty($ostPreview['preview_url']) && !empty($saga['ost_label']))
                <button
                    type="button"
                    id="btn-saga-ost"
                    class="saga-ost-btn"
                    aria-pressed="false"
                    title="Tocar tema: {{ $saga['ost_label'] }}"
                >
                    <span class="ost-eq" aria-hidden="true">
                        <i></i><i></i><i></i>
                    </span>
                    <span class="ost-copy">
                        <strong class="ost-status-text">Ouvir tema</strong>
                        <small>{{ $saga['ost_label'] }}</small>
                    </span>
                </button>
                <audio id="saga-ost-audio" src="{{ $ostPreview['preview_url'] }}" preload="none"></audio>
            @endif

            <button
                type="button"
                id="btn-toggle-saga-glsl"
                class="saga-glsl-btn is-active"
                aria-pressed="true"
                title="Pausar atmosfera visual"
                aria-label="Alternar atmosfera visual"
            >
                <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i>
            </button>
        </div>
    </div>

    <div class="saga-hero-content">
        <div class="saga-hero-eyebrow" data-hero-animate>
            <span class="saga-eyebrow-dot" aria-hidden="true"></span>
            <span>{{ $saga['unit_label'] }}</span>
            @if(($journey['total_count'] ?? 0) > 0)
                <span>· {{ $journey['total_count'] }} capítulos</span>
            @endif
        </div>

        @if(!empty($saga['logo_url']))
            <div class="saga-hero-logo-wrap" data-hero-animate>
                <img src="{{ $saga['logo_url'] }}" alt="{{ $saga['name'] }}" class="saga-hero-logo">
            </div>
            <h1 class="saga-sr-title">{{ $saga['name'] }}</h1>
        @else
            <h1 class="saga-hero-title" data-hero-animate>{{ $saga['name'] }}</h1>
        @endif

        @if(!empty($saga['epigraph']))
            <p class="saga-hero-epigraph" data-hero-animate>{{ \Illuminate\Support\Str::limit($saga['epigraph'], 210) }}</p>
        @endif

        @if(($journey['total_count'] ?? 0) > 0)
            <div class="saga-journey-hud" data-hero-animate>
                <div class="saga-journey-top">
                    <div class="saga-rank-block">
                        <span class="saga-rank-label">Patente Atual</span>
                        <strong class="saga-rank-name">{{ $journey['current_rank'] }}</strong>
                    </div>

                    <div class="saga-journey-metrics">
                        <div class="saga-metric">
                            <strong>{{ $journey['watched_count'] }}/{{ $journey['total_count'] }}</strong>
                            <span>assistidos</span>
                        </div>
                        <div class="saga-metric">
                            <strong>{{ $journey['progress_percent'] }}%</strong>
                            <span>concluído</span>
                        </div>
                        @if($journey['avg_rating'] !== null)
                            <div class="saga-metric">
                                <strong>★ {{ number_format($journey['avg_rating'], 1, ',', '.') }}</strong>
                                <span>sua média</span>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="saga-progress-track" role="progressbar" aria-valuenow="{{ $journey['progress_percent'] }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="saga-progress-fill" style="width: {{ $journey['progress_percent'] }}%;"></div>
                </div>
            </div>
        @endif
    </div>
</section>
