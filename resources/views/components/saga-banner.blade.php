@props(['banner'])

@if(!empty($banner) && !empty($banner['route_name']))
    <section class="saga-banner-section" aria-label="Portal da Saga">
        <a
            href="{{ route($banner['route_name'], $banner['route_params'] ?? []) }}"
            class="saga-banner-card {{ !empty($banner['is_featured']) ? 'saga-banner-card--featured' : '' }}"
        >
            @if(!empty($banner['backdrop_url']))
                <img
                    src="{{ $banner['backdrop_url'] }}"
                    alt="{{ $banner['title'] }}"
                    class="saga-banner-bg"
                    loading="lazy"
                >
            @endif
            <div class="saga-banner-scrim" aria-hidden="true"></div>

            <div class="saga-banner-inner">
                <div class="saga-banner-info">
                    <span class="saga-banner-eyebrow">
                        <i class="fa-solid {{ !empty($banner['is_featured']) ? 'fa-wand-magic-sparkles' : 'fa-film' }}" aria-hidden="true"></i>
                        {{ !empty($banner['is_featured']) ? 'Universo Autoral · Mundos & Sagas' : 'Parte da Saga' }}
                    </span>

                    <h2 class="saga-banner-title">{{ $banner['title'] }}</h2>

                    @if(!empty($banner['tagline']))
                        <p class="saga-banner-tagline">{{ $banner['tagline'] }}</p>
                    @endif

                    <div class="saga-banner-progress">
                        <div class="saga-banner-progress-track">
                            <div
                                class="saga-banner-progress-fill"
                                style="width: {{ (int) ($banner['progress_percent'] ?? 0) }}%"
                            ></div>
                        </div>
                        <span class="saga-banner-progress-text">
                            {{ (int) ($banner['watched_count'] ?? 0) }} de {{ (int) ($banner['total_count'] ?? 0) }} assistidos ({{ (int) ($banner['progress_percent'] ?? 0) }}%)
                        </span>
                    </div>
                </div>

                <span class="saga-banner-cta">
                    {{ $banner['cta_label'] ?? 'Explorar Saga' }}
                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </span>
            </div>
        </a>
    </section>
@endif
