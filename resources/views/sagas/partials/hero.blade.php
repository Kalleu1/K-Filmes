<section class="saga-hero" data-saga-hero>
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

        <button
            type="button"
            class="saga-intro-skip-btn"
            data-saga-intro-skip
            aria-label="Pular animação de abertura"
        >
            <span>Pular intro</span>
            <kbd aria-hidden="true">Esc</kbd>
        </button>

        <script>
            (function () {
                try {
                    var sagaKey = @json($saga['key'] ?? $saga['theme']);
                    var glslOff = localStorage.getItem('sagas:glslDisabled') === '1';
                    var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                    var seen = sessionStorage.getItem('sagas:introSeen:' + sagaKey) === '1';
                    var hero = document.currentScript && document.currentScript.closest('.saga-hero');
                    if (hero && !glslOff && !reduced && !seen) {
                        hero.classList.add('is-intro-active');
                        setTimeout(function () {
                            hero.classList.remove('is-intro-active');
                        }, 4500);
                    }
                } catch (e) {}
            })();
        </script>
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
                    data-default-label="{{ $saga['ost_label'] }}"
                    title="Tocar tema: {{ $saga['ost_label'] }}"
                    aria-label="Ouvir tema musical: {{ $saga['ost_label'] }}"
                >
                    <span class="ost-eq" aria-hidden="true">
                        <i></i><i></i><i></i>
                    </span>
                    <span class="ost-status-text">{{ $saga['ost_label'] }}</span>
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
        </div>

        @if(!empty($saga['logo_url']))
            <div class="saga-hero-logo-wrap" data-hero-animate>
                <img src="{{ $saga['logo_url'] }}" alt="{{ $saga['name'] }}" class="saga-hero-logo">
            </div>
            <h1 class="saga-sr-title">{{ $saga['name'] }}</h1>
        @else
            <h1 class="saga-hero-title" data-hero-animate>{{ $saga['name'] }}</h1>
        @endif

        @if(($journey['total_count'] ?? 0) > 0)
            <div class="saga-journey-hud" data-hero-animate>
                <div class="saga-journey-top">
                    <strong class="saga-rank-name">
                        @if(!empty($journey['is_completed']))
                            <i class="fa-solid fa-crown" aria-hidden="true"></i>
                        @endif
                        {{ $journey['current_rank'] }}
                    </strong>

                    <div class="saga-journey-metrics">
                        <span class="saga-metric-pill">
                            {{ $journey['watched_count'] }}/{{ $journey['total_count'] }}
                        </span>
                        @if($journey['avg_rating'] !== null)
                            <span class="saga-metric-pill saga-metric-pill--rating" aria-label="Sua média: {{ number_format($journey['avg_rating'], 1, ',', '.') }}">
                                <i class="fa-solid fa-star" aria-hidden="true"></i> {{ number_format($journey['avg_rating'], 1, ',', '.') }}
                            </span>
                        @endif
                    </div>
                </div>

                <div
                    class="saga-progress-track"
                    role="progressbar"
                    aria-valuenow="{{ $journey['progress_percent'] }}"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    aria-label="Progresso na jornada de {{ $saga['name'] }}"
                >
                    <div class="saga-progress-fill" style="width: {{ $journey['progress_percent'] }}%;"></div>
                </div>
            </div>
        @endif
    </div>
</section>
