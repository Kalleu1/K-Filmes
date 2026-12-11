@extends('layouts.base')

@section('title', 'Mundos & Sagas — K-Filmes')

@section('header')
    @include('components.header')
@endsection

@push('styles')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&family=JetBrains+Mono:wght@600;700&family=Orbitron:wght@600;700;800&display=swap" rel="stylesheet">
    @vite('resources/css/pages/sagas.css')
@endpush

@section('content')
<div class="sagas-hub-page">
    <header class="sagas-hub-hero">
        <div class="sagas-hub-hero-inner">
            <span class="sagas-hub-eyebrow">
                <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i>
                Portais Cinematográficos
            </span>
            <h1 class="sagas-hub-title">Mundos &amp; Sagas</h1>
            <p class="sagas-hub-subtitle">
                Cada franquia é uma travessia interativa com atmosfera própria, trilha opcional e linha do tempo sincronizada com os filmes que você já assistiu.
            </p>
        </div>
    </header>

    <main class="sagas-hub-body">
        @if(!empty($featuredPortals))
            <section class="sagas-hub-section" aria-labelledby="sagas-featured-heading">
                <div class="sagas-hub-section-header">
                    <h2 id="sagas-featured-heading">Universos Autorais</h2>
                    <p>Experiências imersivas com atmosfera GLSL interativa e trilha sonora sob demanda.</p>
                </div>

                <div class="sagas-portals-grid">
                    @foreach($featuredPortals as $portal)
                        <a
                            href="{{ $portal['route'] }}"
                            class="saga-portal-card"
                            data-saga-theme="{{ $portal['theme'] }}"
                            style="
                                --portal-accent: {{ $portal['accent_rgb'] }};
                                --portal-secondary: {{ $portal['secondary_rgb'] }};
                                --portal-dark: {{ $portal['dark_rgb'] }};
                            "
                        >
                            @if(!empty($portal['backdrop_url']))
                                <img
                                    src="{{ $portal['backdrop_url'] }}"
                                    alt="{{ $portal['title'] }}"
                                    class="saga-portal-backdrop"
                                    loading="lazy"
                                >
                            @endif
                            <div class="saga-portal-scrim" aria-hidden="true"></div>

                            <div class="saga-portal-content">
                                <div class="saga-portal-badges">
                                    <span class="saga-portal-badge saga-portal-badge--autoral">
                                        <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i>
                                        Universo Autoral
                                    </span>
                                    <span class="saga-portal-badge saga-portal-badge--rank">
                                        {{ $portal['rank'] }}
                                    </span>
                                </div>

                                <div class="saga-portal-copy">
                                    <h3 class="saga-portal-title">{{ $portal['title'] }}</h3>
                                    @if(!empty($portal['tagline']))
                                        <p class="saga-portal-tagline">{{ $portal['tagline'] }}</p>
                                    @endif
                                </div>

                                <div class="saga-portal-footer">
                                    <div class="saga-portal-progress">
                                        <div class="saga-portal-progress-meta">
                                            <span>{{ $portal['watched_count'] }} / {{ $portal['total_count'] }} {{ mb_strtolower($portal['unit_label']) }}</span>
                                            <span>{{ $portal['progress_percent'] }}%</span>
                                        </div>
                                        <div class="saga-portal-progress-track">
                                            <div
                                                class="saga-portal-progress-fill"
                                                style="width: {{ $portal['progress_percent'] }}%"
                                            ></div>
                                        </div>
                                    </div>

                                    <span class="saga-portal-cta">
                                        Entrar no Universo
                                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                    </span>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        @if(!empty($curatedSagas))
            <section class="sagas-hub-section" aria-labelledby="sagas-curated-heading">
                <div class="sagas-hub-section-header">
                    <h2 id="sagas-curated-heading">Coleções Icônicas</h2>
                    <p>Trilogias e franquias clássicas prontas para maratonar com seu progresso real.</p>
                </div>

                <div class="sagas-curated-grid">
                    @foreach($curatedSagas as $saga)
                        <a href="{{ $saga['route'] }}" class="saga-curated-card">
                            <div class="saga-curated-media">
                                @if(!empty($saga['backdrop_url']))
                                    <img
                                        src="{{ $saga['backdrop_url'] }}"
                                        alt="{{ $saga['title'] }}"
                                        class="saga-curated-img"
                                        loading="lazy"
                                    >
                                @elseif(!empty($saga['poster_url']))
                                    <img
                                        src="{{ $saga['poster_url'] }}"
                                        alt="{{ $saga['title'] }}"
                                        class="saga-curated-img"
                                        loading="lazy"
                                    >
                                @endif
                                <div class="saga-curated-scrim" aria-hidden="true"></div>
                                <span class="saga-curated-percent">{{ $saga['progress_percent'] }}%</span>
                            </div>

                            <div class="saga-curated-body">
                                <h3 class="saga-curated-title">{{ $saga['title'] }}</h3>
                                @if(!empty($saga['tagline']))
                                    <p class="saga-curated-tagline">{{ $saga['tagline'] }}</p>
                                @endif

                                <div class="saga-curated-progress">
                                    <div class="saga-curated-progress-track">
                                        <div
                                            class="saga-curated-progress-fill"
                                            style="width: {{ $saga['progress_percent'] }}%"
                                        ></div>
                                    </div>
                                    <span class="saga-curated-count">
                                        {{ $saga['watched_count'] }}/{{ $saga['total_count'] }} filmes
                                    </span>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        <aside class="sagas-hub-hint">
            <i class="fa-solid fa-compass" aria-hidden="true"></i>
            <p>
                Dica: qualquer filme que faça parte de uma coleção também exibe automaticamente um portal de saga na página de detalhes.
            </p>
        </aside>
    </main>
</div>
@endsection
