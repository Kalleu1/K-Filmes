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

@push('scripts')
    @vite('resources/js/sagas.js')
@endpush

@section('content')
@php
    $isHubComplete = ! $hasMoreFeatured
        && ! $hasMoreCurated
        && $searchQuery === ''
        && $activeCategory === ''
        && $activeScope === 'todos';
@endphp
<div class="sagas-hub-page" data-hub-complete="{{ $isHubComplete ? '1' : '0' }}">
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
        @php
            $hasActiveFilter = $searchQuery !== '' || $activeCategory !== '' || $activeScope !== 'todos';
            $buildHubUrl = static function (array $overrides = []) {
                $base = array_merge(
                    request()->only(['q', 'categoria', 'tipo', 'limite_autorais', 'limite_colecoes']),
                    $overrides
                );
                $clean = array_filter($base, static fn ($val) => $val !== null && $val !== '' && $val !== 'todos');

                return route('sagas.index', $clean);
            };
        @endphp

        <section class="sagas-hub-toolbar" aria-label="Filtrar e buscar mundos e sagas">
            <form action="{{ route('sagas.index') }}" method="GET" class="sagas-hub-search">
                @if($activeCategory !== '')
                    <input type="hidden" name="categoria" value="{{ $activeCategory }}">
                @endif
                @if($activeScope !== 'todos')
                    <input type="hidden" name="tipo" value="{{ $activeScope }}">
                @endif

                <div class="sagas-hub-search-field">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <input
                        type="search"
                        name="q"
                        value="{{ $searchQuery }}"
                        placeholder="Buscar universo ou saga..."
                        aria-label="Buscar universo ou saga"
                    >
                </div>

                <div class="sagas-hub-search-actions">
                    <button type="submit" class="sagas-hub-search-btn">Buscar</button>
                    <a
                        href="{{ route('sagas.index') }}"
                        class="sagas-hub-clear-btn"
                        data-hub-reset
                        @if(!$hasActiveFilter) hidden @endif
                    >Limpar</a>
                </div>
            </form>

            <div class="sagas-hub-filters-row">
                <div class="sagas-hub-pills" role="group" aria-label="Filtrar por tipo">
                    @foreach(['todos' => 'Todos', 'autorais' => 'Autorais', 'colecoes' => 'Coleções'] as $scopeKey => $scopeLabel)
                        <a
                            href="{{ $buildHubUrl(['tipo' => $scopeKey === 'todos' ? null : $scopeKey]) }}"
                            class="sagas-hub-pill {{ $activeScope === $scopeKey ? 'sagas-hub-pill--active' : '' }}"
                            data-filter-scope="{{ $scopeKey }}"
                        >
                            {{ $scopeLabel }}
                        </a>
                    @endforeach
                </div>

                @if(!empty($categories))
                    <div class="sagas-hub-pills" role="group" aria-label="Filtrar por categoria">
                        <a
                            href="{{ $buildHubUrl(['categoria' => null]) }}"
                            class="sagas-hub-pill {{ $activeCategory === '' ? 'sagas-hub-pill--active' : '' }}"
                            data-filter-category=""
                        >
                            Todas categorias
                        </a>
                        @foreach($categories as $catSlug => $catLabel)
                            <a
                                href="{{ $buildHubUrl(['categoria' => $catSlug]) }}"
                                class="sagas-hub-pill {{ $activeCategory === $catSlug ? 'sagas-hub-pill--active' : '' }}"
                                data-filter-category="{{ $catSlug }}"
                            >
                                {{ $catLabel }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        @if(!empty($featuredPortals))
            <section class="sagas-hub-section" data-hub-section="autorais" aria-labelledby="sagas-featured-heading">
                <div class="sagas-hub-section-header">
                    <h2 id="sagas-featured-heading">Universos Autorais (<span data-hub-count="autorais">{{ $featuredTotal }}</span>)</h2>
                    <p>Experiências imersivas com atmosfera GLSL interativa e trilha sonora sob demanda.</p>
                </div>

                <div class="sagas-portals-grid">
                    @foreach($featuredPortals as $portal)
                        <a
                            href="{{ $portal['route'] }}"
                            class="saga-portal-card"
                            data-hub-card="autorais"
                            data-category="{{ $portal['category'] }}"
                            data-search="{{ mb_strtolower($portal['title'] . ' ' . $portal['tagline'] . ' ' . $portal['unit_label'], 'UTF-8') }}"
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
                                    @if(!empty($portal['backdrop_url_hd']))
                                        srcset="{{ $portal['backdrop_url'] }} 780w, {{ $portal['backdrop_url_hd'] }} 1280w"
                                        sizes="(max-width: 767px) 100vw, 50vw"
                                    @endif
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

                @if(!empty($hasMoreFeatured))
                    <div class="sagas-hub-more-wrap">
                        <a href="{{ $buildHubUrl(['limite_autorais' => $featuredLimit + $pageSize]) }}" class="sagas-hub-more-btn">
                            Carregar mais universos
                            <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                        </a>
                    </div>
                @endif
            </section>
        @endif

        @if(!empty($curatedSagas))
            <section class="sagas-hub-section" data-hub-section="colecoes" aria-labelledby="sagas-curated-heading">
                <div class="sagas-hub-section-header">
                    <h2 id="sagas-curated-heading">Coleções Icônicas (<span data-hub-count="colecoes">{{ $curatedTotal }}</span>)</h2>
                    <p>Trilogias e franquias clássicas prontas para maratonar com seu progresso real.</p>
                </div>

                <div class="sagas-curated-grid">
                    @foreach($curatedSagas as $saga)
                        <a
                            href="{{ $saga['route'] }}"
                            class="saga-curated-card"
                            data-hub-card="colecoes"
                            data-category="{{ $saga['category'] }}"
                            data-search="{{ mb_strtolower($saga['title'] . ' ' . $saga['tagline'] . ' ' . $saga['unit_label'], 'UTF-8') }}"
                        >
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

                @if(!empty($hasMoreCurated))
                    <div class="sagas-hub-more-wrap">
                        <a href="{{ $buildHubUrl(['limite_colecoes' => $curatedLimit + $pageSize]) }}" class="sagas-hub-more-btn">
                            Carregar mais coleções
                            <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                        </a>
                    </div>
                @endif
            </section>
        @endif

        <div
            class="sagas-hub-empty"
            data-hub-empty
            @if(!empty($featuredPortals) || !empty($curatedSagas)) hidden @endif
        >
            <i class="fa-solid fa-film" aria-hidden="true"></i>
            <h3>Nenhum universo ou coleção encontrado</h3>
            <p>Tente outro termo de busca ou remova os filtros ativos para explorar todo o catálogo.</p>
            <a href="{{ route('sagas.index') }}" class="sagas-hub-more-btn" data-hub-reset>Mostrar tudo</a>
        </div>

        <aside class="sagas-hub-hint">
            <i class="fa-solid fa-compass" aria-hidden="true"></i>
            <p>
                Dica: qualquer filme que faça parte de uma coleção também exibe automaticamente um portal de saga na página de detalhes.
            </p>
        </aside>
    </main>
</div>
@endsection
