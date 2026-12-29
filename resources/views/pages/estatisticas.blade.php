@extends('layouts.base')

@section('header')
    @include('components.header')
@endsection

@section('content')
<main class="stats-page">
    <div class="stats-container">
        <header class="stats-header">
            <div class="stats-header__top">
                <div>
                    <p class="stats-eyebrow">Diário pessoal</p>
                    <h1 class="stats-title">Estatísticas & Retrospectiva</h1>
                    <p class="stats-subtitle">Um retrato pessoal da sua jornada cinematográfica.</p>
                </div>
            </div>

            @if(!empty($availableYears))
                <nav class="stats-years" aria-label="Filtrar por ano">
                    <a href="{{ route('estatisticas.index') }}"
                       class="stats-year-pill {{ $selectedYear === null ? 'is-active' : '' }}">
                        Todos os anos
                    </a>
                    @foreach($availableYears as $year)
                        <a href="{{ route('estatisticas.index', ['ano' => $year]) }}"
                           class="stats-year-pill {{ $selectedYear === $year ? 'is-active' : '' }}">
                            {{ $year }}
                        </a>
                    @endforeach
                </nav>
            @endif
        </header>

        @php
            $summary = $stats['summary'];
        @endphp

        <section class="stats-kpi-grid" aria-label="Resumo">
            <article class="stats-kpi-card">
                <span class="stats-kpi-label">Assistidos {{ $selectedYear ? "em {$selectedYear}" : 'no total' }}</span>
                <strong class="stats-kpi-value">{{ $summary['watched_count'] }}</strong>
                <span class="stats-kpi-meta">{{ $summary['unwatched_count'] }} na fila para assistir</span>
            </article>

            <article class="stats-kpi-card">
                <span class="stats-kpi-label">Média das avaliações</span>
                <strong class="stats-kpi-value">{{ number_format($summary['average_rating'], 1) }}</strong>
                <span class="stats-kpi-meta">
                    @if($summary['highest_rating'] !== null)
                        Maior nota: {{ number_format($summary['highest_rating'], 1) }}/10
                    @else
                        Sem notas registradas
                    @endif
                </span>
            </article>

            <article class="stats-kpi-card">
                <span class="stats-kpi-label">Favoritos</span>
                <strong class="stats-kpi-value">{{ $summary['favorites_count'] }}</strong>
                <span class="stats-kpi-meta">De {{ $summary['library_total'] }} na biblioteca</span>
            </article>

            <article class="stats-kpi-card">
                <span class="stats-kpi-label">Impressões escritas</span>
                <strong class="stats-kpi-value">{{ $summary['reviews_count'] }}</strong>
                <span class="stats-kpi-meta">Filmes com comentários pessoais</span>
            </article>
        </section>

        @if($summary['watched_count'] === 0)
            <section class="stats-empty">
                <i class="fa-solid fa-film stats-empty__icon" aria-hidden="true"></i>
                <h2>Nenhum filme assistido {{ $selectedYear ? "em {$selectedYear}" : 'ainda' }}</h2>
                <p>Marque filmes como assistidos para construir sua retrospectiva pessoal.</p>
                <a href="{{ route('filmes.busca') }}" class="stats-empty__cta">Buscar filmes</a>
            </section>
        @else
            <section class="stats-panel stats-panel--months">
                <div class="stats-panel__header">
                    <h2>Atividade por mês</h2>
                    <span>{{ $selectedYear ?: 'Todos os anos' }}</span>
                </div>
                <div class="stats-months-chart" role="list" aria-label="Filmes assistidos por mês">
                    @foreach($stats['by_month'] as $item)
                        <div class="stats-month-col" role="listitem" title="{{ $item['label'] }}: {{ $item['count'] }} filme(s)">
                            <span class="stats-month-count">{{ $item['count'] }}</span>
                            <div class="stats-month-track">
                                <div class="stats-month-bar" style="height: {{ $item['percent'] }}%;"></div>
                            </div>
                            <span class="stats-month-label">{{ $item['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </section>

            @php
                $colorProfile = $stats['color_profile'] ?? ['has_colors' => false];
            @endphp
            @if(!empty($colorProfile['has_colors']))
                @php
                    $auraList = $colorProfile['aura_colors'] ?? [];
                    $auraCss = count($auraList) >= 2
                        ? 'linear-gradient(120deg, ' . implode(', ', array_map(fn ($rgb) => "rgb({$rgb})", $auraList)) . ')'
                        : 'linear-gradient(120deg, rgb(' . ($auraList[0] ?? '186,192,202') . '), rgba(20,22,28,0.9))';
                @endphp
                <section class="stats-panel stats-panel--colors" aria-label="Sua paleta de cinema">
                    <div class="stats-panel__header">
                        <h2>Sua Paleta de Cinema</h2>
                        <span>{{ count($colorProfile['barcode']) }} filme(s) em cores</span>
                    </div>

                    <div class="stats-color-aura" style="background: {{ $auraCss }};">
                        <div class="stats-color-aura__overlay">
                            <span class="stats-color-aura__eyebrow">Aura cinematográfica</span>
                            <p class="stats-color-aura__caption">
                                Cores predominantes dos seus filmes {{ $selectedYear ? "em {$selectedYear}" : 'mais marcantes' }}.
                            </p>
                        </div>
                    </div>

                    <div class="stats-barcode-block">
                        <div class="stats-barcode-head">
                            <span>Linha do tempo em cores (Movie Barcode)</span>
                            <span>Clique em uma faixa para abrir o filme</span>
                        </div>
                        <div class="stats-barcode-strip" role="list" aria-label="Código de cores dos filmes assistidos">
                            @foreach($colorProfile['barcode'] as $slice)
                                @php
                                    $sliceTitle = $slice['nome']
                                        . ($slice['nota'] ? " · Nota {$slice['nota']}" : '')
                                        . ($slice['date_label'] ? " ({$slice['date_label']})" : '');
                                @endphp
                                <a
                                    href="{{ route('filmes.show', $slice['id']) }}"
                                    class="stats-barcode-slice"
                                    role="listitem"
                                    style="background: linear-gradient(180deg, rgb({{ $slice['primary'] }}) 0%, rgb({{ $slice['secondary'] }}) 100%);"
                                    title="{{ $sliceTitle }}"
                                    aria-label="{{ $sliceTitle }}"
                                ></a>
                            @endforeach
                        </div>
                    </div>

                    @if(!empty($colorProfile['moods']))
                        <div class="stats-moods-list">
                            @foreach($colorProfile['moods'] as $mood)
                                <div class="stats-mood-pill">
                                    <span class="stats-mood-dot" style="background: rgb({{ $mood['swatch'] }});"></span>
                                    <span class="stats-mood-label">{{ $mood['label'] }}</span>
                                    <strong class="stats-mood-pct">{{ $mood['percent'] }}%</strong>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
            @endif

            <div class="stats-insights-grid">
                <section class="stats-panel">
                    <div class="stats-panel__header">
                        <h2>Distribuição de notas</h2>
                        <span>0 a 10</span>
                    </div>
                    <div class="stats-bars-list">
                        @foreach($stats['rating_distribution'] as $bucket)
                            <div class="stats-bar-row">
                                <span class="stats-bar-row__label">{{ $bucket['label'] }}</span>
                                <div class="stats-bar-row__track">
                                    <div class="stats-bar-row__fill" style="width: {{ $bucket['percent'] }}%;"></div>
                                </div>
                                <span class="stats-bar-row__count">{{ $bucket['count'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </section>

                <section class="stats-panel">
                    <div class="stats-panel__header">
                        <h2>Gêneros favoritos</h2>
                        <span>Top {{ count($stats['top_genres']) }}</span>
                    </div>
                    @if(empty($stats['top_genres']))
                        <p class="stats-panel__empty">Sem gêneros registrados.</p>
                    @else
                        <div class="stats-bars-list">
                            @foreach($stats['top_genres'] as $genre)
                                <div class="stats-bar-row">
                                    <span class="stats-bar-row__label" title="{{ $genre['name'] }}">{{ $genre['name'] }}</span>
                                    <div class="stats-bar-row__track">
                                        <div class="stats-bar-row__fill" style="width: {{ $genre['percent'] }}%;"></div>
                                    </div>
                                    <span class="stats-bar-row__count">{{ $genre['count'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>

                <section class="stats-panel">
                    <div class="stats-panel__header">
                        <h2>Diretores mais assistidos</h2>
                        <span>Top {{ count($stats['top_directors']) }}</span>
                    </div>
                    @if(empty($stats['top_directors']))
                        <p class="stats-panel__empty">Sem diretores registrados.</p>
                    @else
                        <ul class="stats-ranking-list">
                            @foreach($stats['top_directors'] as $director)
                                <li class="stats-ranking-item">
                                    <span class="stats-ranking-rank">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                    <span class="stats-ranking-name">{{ $director['name'] }}</span>
                                    <span class="stats-ranking-meta">
                                        {{ $director['count'] }} {{ $director['count'] === 1 ? 'filme' : 'filmes' }}
                                        @if($director['avg_rating'] !== null)
                                            • <i class="fa-solid fa-star" aria-hidden="true"></i> {{ number_format($director['avg_rating'], 1) }}
                                        @endif
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                <section class="stats-panel">
                    <div class="stats-panel__header">
                        <h2>Onde você mais assiste</h2>
                        <span>Plataformas</span>
                    </div>
                    @if(empty($stats['top_platforms']))
                        <p class="stats-panel__empty">Nenhuma plataforma informada ainda.</p>
                    @else
                        <div class="stats-bars-list">
                            @foreach($stats['top_platforms'] as $platform)
                                <div class="stats-bar-row">
                                    <span class="stats-bar-row__label" title="{{ $platform['name'] }}">{{ $platform['name'] }}</span>
                                    <div class="stats-bar-row__track">
                                        <div class="stats-bar-row__fill" style="width: {{ $platform['percent'] }}%;"></div>
                                    </div>
                                    <span class="stats-bar-row__count">{{ $platform['count'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
            </div>

            @if($stats['highlights']->isNotEmpty())
                <section class="stats-panel stats-panel--highlights">
                    <div class="stats-panel__header">
                        <h2>Destaques do período</h2>
                        <span>Maiores notas</span>
                    </div>
                    <div class="stats-highlights-grid">
                        @foreach($stats['highlights'] as $filme)
                            <div class="stats-highlight-item">
                                <div class="stats-highlight-poster">
                                    <span class="stats-highlight-rank" aria-label="Posição {{ $loop->iteration }}">#{{ $loop->iteration }}</span>
                                    <x-filmecard :filme="$filme" :campos="['poster']" />
                                </div>
                                <div class="stats-highlight-meta">
                                    <span class="stats-highlight-title" title="{{ $filme->nome }}">{{ $filme->nome }}</span>
                                    <span class="stats-highlight-score"><i class="fa-solid fa-star" aria-hidden="true"></i> {{ number_format($filme->nota, 1) }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        @endif
    </div>
</main>
@endsection
