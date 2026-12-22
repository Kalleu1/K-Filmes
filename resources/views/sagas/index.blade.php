@extends('layouts.base')

@section('title', 'Mundos & Sagas — K-Filmes')

@section('header')
    @include('components.header')
@endsection

@push('styles')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@800&family=JetBrains+Mono:wght@700&family=Orbitron:wght@800&display=swap" rel="stylesheet">
    @vite('resources/css/pages/sagas.css')
@endpush

@push('scripts')
    @vite('resources/js/sagas.js')
@endpush

@section('content')
<div
    class="sagas-hub-page"
    data-hub-complete="{{ $isHubComplete ? '1' : '0' }}"
    data-initial-scope="{{ $activeScope }}"
    data-initial-category="{{ $activeCategory }}"
    data-initial-status="{{ $activeStatus }}"
    data-initial-query="{{ $searchQuery }}"
>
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

            @if(($hubStats['watched_chapters_total'] ?? 0) > 0)
                <div class="sagas-hub-personal-stats" aria-label="Resumo da sua jornada nas sagas">
                    @if(($hubStats['in_progress_count'] ?? 0) > 0)
                        <span class="sagas-hub-stat">
                            <i class="fa-solid fa-compass" aria-hidden="true"></i>
                            <strong>{{ $hubStats['in_progress_count'] }}</strong>
                            {{ $hubStats['in_progress_count'] === 1 ? 'saga em andamento' : 'sagas em andamento' }}
                        </span>
                    @endif
                    @if(($hubStats['completed_count'] ?? 0) > 0)
                        <span class="sagas-hub-stat sagas-hub-stat--done">
                            <i class="fa-solid fa-trophy" aria-hidden="true"></i>
                            <strong>{{ $hubStats['completed_count'] }}</strong>
                            {{ $hubStats['completed_count'] === 1 ? 'concluída' : 'concluídas' }}
                        </span>
                    @endif
                    <span class="sagas-hub-stat">
                        <i class="fa-solid fa-film" aria-hidden="true"></i>
                        <strong>{{ $hubStats['watched_chapters_total'] }}</strong>
                        {{ $hubStats['watched_chapters_total'] === 1 ? 'capítulo assistido' : 'capítulos assistidos' }}
                    </span>
                </div>
            @endif
        </div>
    </header>

    <main class="sagas-hub-body">
        @php
            $hasActiveFilter = $searchQuery !== ''
                || $activeCategory !== ''
                || $activeScope !== 'todos'
                || $activeStatus !== 'todos';

            $buildHubUrl = static function (array $overrides = []) {
                $base = array_merge(
                    request()->only(['q', 'categoria', 'tipo', 'status', 'limite_autorais', 'limite_colecoes']),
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
                @if($activeStatus !== 'todos')
                    <input type="hidden" name="status" value="{{ $activeStatus }}">
                @endif

                <div class="sagas-hub-search-field">
                    <i class="fa-solid fa-magnifying-glass sagas-hub-search-icon" aria-hidden="true"></i>
                    <input
                        type="search"
                        name="q"
                        value="{{ $searchQuery }}"
                        placeholder="Buscar universo, coleção ou tema..."
                        aria-label="Buscar universo ou saga"
                        autocomplete="off"
                    >
                    <button
                        type="button"
                        class="sagas-hub-search-clear"
                        data-hub-search-clear
                        aria-label="Limpar texto da busca"
                        @if($searchQuery === '') hidden @endif
                    >
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="sagas-hub-search-actions">
                    <button type="submit" class="sagas-hub-search-btn" data-hub-submit-btn>Buscar</button>
                    <a
                        href="{{ route('sagas.index') }}"
                        class="sagas-hub-clear-btn"
                        data-hub-reset
                        @if(!$hasActiveFilter) hidden @endif
                    >
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                        <span>Limpar</span>
                    </a>
                </div>
            </form>

            <div class="sagas-hub-filters-row">
                <div class="sagas-hub-pills-wrap">
                    <div class="sagas-hub-pills" role="group" aria-label="Filtrar por tipo e progresso" data-pills-scroll>
                        @foreach(['todos' => 'Todos', 'autorais' => 'Autorais', 'colecoes' => 'Coleções'] as $scopeKey => $scopeLabel)
                            @php $isScopeActive = $activeScope === $scopeKey; @endphp
                            <a
                                href="{{ $buildHubUrl(['tipo' => $scopeKey === 'todos' ? null : $scopeKey]) }}"
                                class="sagas-hub-pill {{ $isScopeActive ? 'sagas-hub-pill--active' : '' }}"
                                data-filter-scope="{{ $scopeKey }}"
                                @if($isScopeActive) aria-current="true" @endif
                            >
                                {{ $scopeLabel }}
                            </a>
                        @endforeach

                        @if(($hubStats['in_progress_count'] ?? 0) > 0 || $activeStatus === 'andamento')
                            @php $isInProgressActive = $activeStatus === 'andamento'; @endphp
                            <a
                                href="{{ $buildHubUrl(['status' => $isInProgressActive ? null : 'andamento']) }}"
                                class="sagas-hub-pill sagas-hub-pill--status {{ $isInProgressActive ? 'sagas-hub-pill--active' : '' }}"
                                data-filter-status="andamento"
                                @if($isInProgressActive) aria-current="true" @endif
                            >
                                <i class="fa-solid fa-compass" aria-hidden="true"></i>
                                Em andamento ({{ $hubStats['in_progress_count'] ?? 0 }})
                            </a>
                        @endif

                        @if(($hubStats['completed_count'] ?? 0) > 0 || $activeStatus === 'concluidas')
                            @php $isCompletedActive = $activeStatus === 'concluidas'; @endphp
                            <a
                                href="{{ $buildHubUrl(['status' => $isCompletedActive ? null : 'concluidas']) }}"
                                class="sagas-hub-pill sagas-hub-pill--status {{ $isCompletedActive ? 'sagas-hub-pill--active' : '' }}"
                                data-filter-status="concluidas"
                                @if($isCompletedActive) aria-current="true" @endif
                            >
                                <i class="fa-solid fa-check" aria-hidden="true"></i>
                                Concluídas ({{ $hubStats['completed_count'] ?? 0 }})
                            </a>
                        @endif
                    </div>
                </div>

                @if(!empty($categories))
                    <div class="sagas-hub-pills-wrap">
                        <div class="sagas-hub-pills" role="group" aria-label="Filtrar por categoria" data-pills-scroll>
                            @php $isAllCatActive = $activeCategory === ''; @endphp
                            <a
                                href="{{ $buildHubUrl(['categoria' => null]) }}"
                                class="sagas-hub-pill {{ $isAllCatActive ? 'sagas-hub-pill--active' : '' }}"
                                data-filter-category=""
                                @if($isAllCatActive) aria-current="true" @endif
                            >
                                Todas categorias
                            </a>
                            @foreach($categories as $catSlug => $catLabel)
                                @php $isCatActive = $activeCategory === $catSlug; @endphp
                                <a
                                    href="{{ $buildHubUrl(['categoria' => $catSlug]) }}"
                                    class="sagas-hub-pill {{ $isCatActive ? 'sagas-hub-pill--active' : '' }}"
                                    data-filter-category="{{ $catSlug }}"
                                    @if($isCatActive) aria-current="true" @endif
                                >
                                    {{ $catLabel }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <p class="sagas-hub-sr-only" role="status" aria-live="polite" aria-atomic="true" data-hub-live-status></p>
        </section>

        @if(!empty($featuredPortals))
            <section
                class="sagas-hub-section"
                data-hub-section="autorais"
                aria-labelledby="sagas-featured-heading"
                @if($featuredTotal === 0) hidden @endif
            >
                <div class="sagas-hub-section-header">
                    <h2 id="sagas-featured-heading">Universos Autorais (<span data-hub-count="autorais">{{ $featuredTotal }}</span>)</h2>
                    <p>Experiências imersivas com atmosfera GLSL interativa e trilha sonora sob demanda.</p>
                </div>

                @php $eagerFeaturedRendered = 0; @endphp
                <div class="sagas-portals-grid">
                    @foreach($featuredPortals as $portal)
                        @php
                            $isEagerCard = $portal['is_visible'] && $eagerFeaturedRendered < 2;
                            if ($isEagerCard) {
                                $eagerFeaturedRendered++;
                            }
                        @endphp
                        <a
                            href="{{ $portal['route'] }}"
                            class="saga-portal-card saga-portal-card--{{ $portal['progress_state'] }}{{ !$portal['is_visible'] ? ' is-filtered-out' : '' }}"
                            data-hub-card="autorais"
                            data-category="{{ $portal['category'] }}"
                            data-progress-state="{{ $portal['progress_state'] }}"
                            data-search="{{ mb_strtolower($portal['title'] . ' ' . $portal['tagline'] . ' ' . $portal['unit_label'] . ' ' . $portal['category_label'], 'UTF-8') }}"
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
                                    @if($isEagerCard)
                                        fetchpriority="high"
                                    @else
                                        loading="lazy"
                                    @endif
                                    decoding="async"
                                >
                            @endif
                            <div class="saga-portal-scrim" aria-hidden="true"></div>

                            <div class="saga-portal-content">
                                <div class="saga-portal-badges">
                                    <span class="saga-portal-badge saga-portal-badge--category">
                                        <i class="fa-solid {{ $portal['category_icon'] }}" aria-hidden="true"></i>
                                        {{ $portal['category_label'] }}
                                    </span>

                                    @if($portal['progress_state'] === 'completed')
                                        <span class="saga-portal-badge saga-portal-badge--completed">
                                            <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                                            {{ $portal['rank'] }}
                                        </span>
                                    @else
                                        <span class="saga-portal-badge saga-portal-badge--rank{{ $portal['progress_state'] === 'in_progress' ? ' is-active-rank' : '' }}">
                                            {{ $portal['rank'] }}
                                        </span>
                                    @endif
                                </div>

                                <div class="saga-portal-bottom">
                                    <div class="saga-portal-copy">
                                        <h3 class="saga-portal-title">{{ $portal['title'] }}</h3>
                                        @if(!empty($portal['tagline']))
                                            <p class="saga-portal-tagline">{{ $portal['tagline'] }}</p>
                                        @endif
                                    </div>

                                    <div class="saga-portal-footer">
                                        <div class="saga-portal-progress">
                                            <div class="saga-portal-progress-meta">
                                                @if($portal['progress_state'] === 'not_started')
                                                    <span>{{ $portal['total_count'] }} {{ mb_strtolower($portal['unit_label']) }}</span>
                                                    <span class="saga-portal-progress-status">Não iniciada</span>
                                                @elseif($portal['progress_state'] === 'completed')
                                                    <span>{{ $portal['watched_count'] }} / {{ $portal['total_count'] }} {{ mb_strtolower($portal['unit_label']) }}</span>
                                                    <span class="saga-portal-progress-status is-done">Concluída</span>
                                                @else
                                                    <span>{{ $portal['watched_count'] }} / {{ $portal['total_count'] }} {{ mb_strtolower($portal['unit_label']) }}</span>
                                                    <span class="saga-portal-progress-status is-active">{{ $portal['progress_percent'] }}%</span>
                                                @endif
                                            </div>
                                            <div
                                                class="saga-portal-progress-track"
                                                role="progressbar"
                                                aria-valuenow="{{ $portal['progress_percent'] }}"
                                                aria-valuemin="0"
                                                aria-valuemax="100"
                                                aria-label="Progresso em {{ $portal['title'] }}"
                                            >
                                                <div
                                                    class="saga-portal-progress-fill"
                                                    style="width: {{ $portal['progress_percent'] }}%"
                                                ></div>
                                            </div>
                                        </div>

                                        <span class="saga-portal-cta">
                                            {{ $portal['cta_label'] }}
                                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                        </span>
                                    </div>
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
            <section
                class="sagas-hub-section"
                data-hub-section="colecoes"
                aria-labelledby="sagas-curated-heading"
                @if($curatedTotal === 0) hidden @endif
            >
                <div class="sagas-hub-section-header">
                    <h2 id="sagas-curated-heading">Coleções Icônicas (<span data-hub-count="colecoes">{{ $curatedTotal }}</span>)</h2>
                    <p>Trilogias e franquias clássicas prontas para maratonar com seu progresso real.</p>
                </div>

                <div class="sagas-curated-grid">
                    @foreach($curatedSagas as $saga)
                        <a
                            href="{{ $saga['route'] }}"
                            class="saga-curated-card saga-curated-card--{{ $saga['progress_state'] }}{{ !$saga['is_visible'] ? ' is-filtered-out' : '' }}"
                            data-hub-card="colecoes"
                            data-category="{{ $saga['category'] }}"
                            data-progress-state="{{ $saga['progress_state'] }}"
                            data-search="{{ mb_strtolower($saga['title'] . ' ' . $saga['tagline'] . ' ' . $saga['unit_label'] . ' ' . $saga['category_label'], 'UTF-8') }}"
                        >
                            <div class="saga-curated-media">
                                <picture class="saga-curated-picture">
                                    @if(!empty($saga['poster_url']))
                                        <source media="(max-width: 639px)" srcset="{{ $saga['poster_url'] }}">
                                    @endif
                                    <img
                                        src="{{ $saga['backdrop_url'] }}"
                                        alt="{{ $saga['title'] }}"
                                        class="saga-curated-img"
                                        loading="lazy"
                                        decoding="async"
                                    >
                                </picture>
                                <div class="saga-curated-scrim" aria-hidden="true"></div>

                                @if($saga['progress_state'] === 'completed')
                                    <span class="saga-curated-badge saga-curated-badge--completed">
                                        <i class="fa-solid fa-check" aria-hidden="true"></i>
                                        Concluída
                                    </span>
                                @elseif($saga['progress_state'] === 'in_progress')
                                    <span class="saga-curated-badge saga-curated-badge--active">
                                        {{ $saga['progress_percent'] }}%
                                    </span>
                                @else
                                    <span class="saga-curated-badge saga-curated-badge--idle">
                                        {{ $saga['total_count'] }} {{ mb_strtolower($saga['unit_label']) }}
                                    </span>
                                @endif
                            </div>

                            <div class="saga-curated-body">
                                <h3 class="saga-curated-title">{{ $saga['title'] }}</h3>
                                @if(!empty($saga['tagline']))
                                    <p class="saga-curated-tagline">{{ $saga['tagline'] }}</p>
                                @endif

                                <div class="saga-curated-progress">
                                    <div
                                        class="saga-curated-progress-track"
                                        role="progressbar"
                                        aria-valuenow="{{ $saga['progress_percent'] }}"
                                        aria-valuemin="0"
                                        aria-valuemax="100"
                                        aria-label="Progresso em {{ $saga['title'] }}"
                                    >
                                        <div
                                            class="saga-curated-progress-fill"
                                            style="width: {{ $saga['progress_percent'] }}%"
                                        ></div>
                                    </div>
                                    <span class="saga-curated-count">
                                        {{ $saga['watched_count'] }}/{{ $saga['total_count'] }} {{ mb_strtolower($saga['unit_label']) }}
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
            @if($featuredTotal > 0 || $curatedTotal > 0) hidden @endif
        >
            <i class="fa-solid fa-film" aria-hidden="true"></i>
            <h3>Nenhum universo ou coleção encontrado aqui</h3>
            <p>
                Remova os filtros ativos ou pesquise qualquer franquia na TMDB — ao abrir um filme que pertence a uma saga, o portal da coleção aparece automaticamente.
            </p>
            <div class="sagas-hub-empty-actions">
                <a href="{{ route('sagas.index') }}" class="sagas-hub-more-btn" data-hub-reset>
                    Mostrar catálogo completo
                </a>
                <a
                    href="{{ $searchQuery !== '' ? route('filmes.buscarTmdb', ['q' => $searchQuery]) : route('filmes.busca') }}"
                    class="sagas-hub-tmdb-btn"
                    data-hub-tmdb-link
                    data-search-url="{{ route('filmes.buscarTmdb') }}"
                    data-fallback-url="{{ route('filmes.busca') }}"
                >
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <span data-hub-tmdb-label>
                        {{ $searchQuery !== '' ? "Buscar “{$searchQuery}” na TMDB" : 'Buscar franquia na TMDB' }}
                    </span>
                </a>
            </div>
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
