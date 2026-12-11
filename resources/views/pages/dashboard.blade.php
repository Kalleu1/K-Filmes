@extends('layouts.base')

@if(!empty($dashboardTheme['dark']))
    @section('theme-color', app(\App\Services\ColorThemeService::class)->rgbStringToHex($dashboardTheme['dark']))
@endif

@section('header')
    @include('components.header')
@endsection

@section('content')
    <div
        class="dashboard {{ !empty($dashboardTheme) ? 'dashboard--tinted' : '' }}"
        @if(!empty($dashboardTheme))
            style="
                --dash-accent-rgb: {{ $dashboardTheme['primary'] ?? '186,192,202' }};
                --dash-secondary-rgb: {{ $dashboardTheme['secondary'] ?? '124,132,146' }};
                --dash-dark-rgb: {{ $dashboardTheme['dark'] ?? '20,22,26' }};
                --dash-on-primary-rgb: {{ $dashboardTheme['on_primary'] ?? '15,15,15' }};
            "
        @endif
    >

        {{-- Barra lateral (desktop >= 1024px) --}}
        <x-sidebar 
            :totalFilmes="$totalFilmes"
            :totalFavoritos="$totalFavoritos"
            :totalAssistidos="$totalAssistidos"
            :mediaNotas="$mediaNotas"
        />
             

        <div class ="dashboard_main">
        
            {{-- Banner Hero único com o último filme assistido --}}
            @if($heroFilme)
                <section class="dashboard-hero">
                    <div class="hero-slide active">
                        <a href="{{ 
                            isset($heroFilme->id) 
                                ? route('filmes.show', $heroFilme->id) 
                                : (isset($heroFilme->tmdb_id) ? route('filmes.showTmdb', $heroFilme->tmdb_id) : '#') 
                        }}">
                            {{-- Picture responsiva: poster mobile, backdrop desktop --}}
                            @if($heroBackdrop)
                                <picture>
                                    {{-- Desktop: backdrop landscape (w1280) --}}
                                    <source 
                                        media="(min-width: 768px)" 
                                        srcset="{{ $heroBackdrop->desktop_url }}"
                                        alt="Banner de {{ $heroFilme->nome }}">
                                    
                                    {{-- Mobile: poster vertical (w500) --}}
                                    <img 
                                        src="{{ $heroBackdrop->mobile_url }}"
                                        alt="Banner de {{ $heroFilme->nome }}"
                                        class="hero-poster">
                                </picture>
                            @else
                                {{-- Fallback para filmes sem imagem responsiva --}}
                                <img 
                                    src="{{ $heroFilme->poster_banner_url ?? asset('imgs/poster-placeholder.svg') }}"
                                    alt="Banner de {{ $heroFilme->nome }}" 
                                    class="hero-poster">
                            @endif
                        </a>

                        <div class="hero-info">
                            @if($heroBadgeLabel)
                                <span class="hero-eyebrow">
                                    <span class="hero-eyebrow-dot" aria-hidden="true"></span>
                                    {{ $heroBadgeLabel }}
                                </span>
                            @endif
                            <h2 class="hero-title">{{ $heroFilme->nome }}</h2>
                            @if($heroFilme->nota)
                                <p class="hero-rating">⭐ {{ number_format($heroFilme->nota, 1) }}/10</p>
                            @endif
                            @if($heroFilme->genero || $heroFilme->diretor)
                                <p class="hero-meta">{{ implode(' | ', array_filter([$heroFilme->genero, $heroFilme->diretor])) }}</p>
                            @endif
                        </div>
                    </div>
                </section>
            @endif

            {{-- Mundos & Sagas (acesso rápido mobile + desktop) --}}
            @if(!empty($featuredSagasHighlight))
                <section class="dashboard_section dashboard-sagas-section" aria-label="Mundos e Sagas">
                    <div class="dashboard-section-header">
                        <h3 class="dashboard_section_title">✨ Mundos &amp; Sagas</h3>
                        <a href="{{ route('sagas.index') }}" class="dashboard-section-link">
                            Ver todos ({{ $totalFeaturedSagas ?? 14 }}) &rarr;
                        </a>
                    </div>

                    <div class="dashboard-sagas-track">
                        @foreach($featuredSagasHighlight as $slug => $sagaItem)
                            <a
                                href="{{ route('sagas.show', ['slug' => $sagaItem['slug'] ?? $slug]) }}"
                                class="dashboard-saga-card"
                                style="--saga-card-accent: {{ $sagaItem['theme_accent_rgb'] ?? '250, 204, 21' }};"
                            >
                                <span class="dashboard-saga-eyebrow">Universo Autoral</span>
                                <strong class="dashboard-saga-title">{{ $sagaItem['label'] ?? ucfirst($slug) }}</strong>
                                @if(!empty($sagaItem['portal_tagline']))
                                    <span class="dashboard-saga-tagline">{{ $sagaItem['portal_tagline'] }}</span>
                                @endif
                            </a>
                        @endforeach

                        <a href="{{ route('sagas.index') }}" class="dashboard-saga-card dashboard-saga-card--all">
                            <span class="dashboard-saga-eyebrow">Galeria Completa</span>
                            <strong class="dashboard-saga-title">Explorar todos os mundos</strong>
                            <span class="dashboard-saga-tagline">{{ $totalFeaturedSagas ?? 14 }} universos autorais e coleções icônicas</span>
                        </a>
                    </div>
                </section>
            @endif

            {{-- Filmes Adicionado Recentemente --}}

            {{-- Filmes Recentes --}}
            <section class="dashboard_section">
                <h3 class="dashboard_section_title">👁️ Filmes Vistos Recentemente</h3>
                
                <div class="dashboard_grid">
                    @foreach ($assistidosRecentemente as $filme)
                        <x-filmecard :filme="$filme" :campos="['poster']" />
                    @endforeach
                </div>
            </section>

            {{-- Escolhidos do dia para você --}}
            @if(!empty($dailyPicks['movies']))
                <section class="dashboard_section dashboard_section--personalized">
                    <div class="dashboard-section-header dashboard-section-header--stacked">
                        <h3 class="dashboard_section_title">{{ $dailyPicks['title'] }}</h3>
                        @if(!empty($dailyPicks['subtitle']))
                            <p class="dashboard-section-subtitle">{{ $dailyPicks['subtitle'] }}</p>
                        @endif
                    </div>

                    <div class="dashboard_grid">
                        @foreach($dailyPicks['movies'] as $movie)
                            <x-filmecard :filme="$movie" :campos="['poster']" />
                        @endforeach
                    </div>
                </section>
            @endif


            {{-- Filmes Maiores Notas --}}
            <section class="dashboard_section">
                <h3 class="dashboard_section_title">🏆 Maiores Notas do Ano</h3>
                
                <div class="dashboard_grid">
                    @foreach ($melhoresAno as $filme)
                        <x-filmecard :filme="$filme" :campos="['poster']" />
                    @endforeach
                </div>
            </section>

    
            

            <section class="dashboard_section">
                <div class="dashboard-section-header">
                    <h3 class="dashboard_section_title">📊 Minhas Estatísticas</h3>
                    <a href="{{ route('estatisticas.index') }}" class="dashboard-section-link">Ver retrospectiva &rarr;</a>
                </div>
                
                <div class="dashboard_stats_grid">
                    <div class="stat-card stat-card--dashboard stat-primary">
                        <div class="stat-content">
                            <div class="stat-info">
                                <span class="stat-value">{{ $stats['watched'] }}</span>
                                <span class="stat-label">Filmes assistidos</span>
                            </div>
                            <div class="stat-icon">🎬</div>
                        </div>
                    </div>

                    <div class="stat-card stat-card--dashboard stat-warning">
                        <div class="stat-content">
                            <div class="stat-info">
                                <span class="stat-value">{{ number_format($stats['average_rating'], 1) }}</span>
                                <span class="stat-label">Média das suas avaliações</span>
                            </div>
                            <div class="stat-icon">⭐</div>
                        </div>
                    </div>

                    <div class="stat-card stat-card--dashboard stat-secondary">
                        <div class="stat-content">
                            <div class="stat-info">
                                <span class="stat-value">{{ $stats['favorite_genre'] }}</span>
                                <span class="stat-label">Gênero favorito</span>
                            </div>
                            <div class="stat-icon">❤️</div>
                        </div>
                    </div>

                    <div class="stat-card stat-card--dashboard stat-success">
                        <div class="stat-content">
                            <div class="stat-info">
                                <span class="stat-value" title="{{ $stats['last_movie']['title'] }}">{{ $stats['last_movie']['title'] }}</span>
                                <span class="stat-label">
                                    @if($stats['last_movie']['title'] !== 'Nenhum')
                                        Assistido em {{ $stats['last_movie']['date'] }}
                                    @else
                                        Nenhum filme assistido
                                    @endif
                                </span>
                            </div>
                            <div class="stat-icon">📅</div>
                        </div>
                    </div>
                </div>
            </section>
        </div>

    </div>

@endsection

{{-- Script JS do dashboard removido — agora está em resources/js/pages/dashboard.js --}}