@extends('layouts.base')

@section('header')
    @include('components.header')
@endsection

@section('content')
    <div class="dashboard">

        <div class="sidebar-overlay" data-sidebar-overlay></div>
            {{-- Barra lateral --}}
            <x-sidebar 
                :totalFilmes="$totalFilmes"
                :totalFavoritos="$totalFavoritos"
                :totalAssistidos="$totalAssistidos"
                :mediaNotas="$mediaNotas"
            />
             

        <div class ="dashboard_main">
        
            {{-- Banner Hero com Imagens Responsivas --}}       
            <section class="dashboard-hero">
                @foreach($destaques as $index => $filme)
                    <div class="hero-slide {{ $index === 0 ? 'active' : '' }}">
                        <a href="{{ 
            isset($filme->id) 
                ? route('filmes.show', $filme->id) 
                : (isset($filme->tmdb_id) ? route('filmes.showTmdb', $filme->tmdb_id) : '#') 
        }}">
                            {{-- Picture responsiva: poster mobile, backdrop desktop --}}
                            @if(isset($filme->responsiveBackdrop))
                                <picture>
                                    {{-- Desktop: backdrop landscape (w1280) --}}
                                    <source 
                                        media="(min-width: 768px)" 
                                        srcset="{{ $filme->responsiveBackdrop->desktop_url }}"
                                        alt="Banner de {{ $filme->nome }}">
                                    
                                    {{-- Mobile: poster vertical (w500) --}}
                                    <img 
                                        src="{{ $filme->responsiveBackdrop->mobile_url }}"
                                        alt="Banner de {{ $filme->nome }}"
                                        class="hero-poster">
                                </picture>
                            @else
                                {{-- Fallback para filmes sem imagem responsiva --}}
                                <img 
                                    src="{{ $filme->poster_banner_url ?? asset('imgs/poster-placeholder.svg') }}"
                                    alt="Banner de {{ $filme->nome }}" 
                                    class="hero-poster">
                            @endif
                        </a>

                        <div class="hero-info">
                            <h2 class="hero-title">{{ $filme->nome }}</h2>
                            @if($filme->nota)
                                <p class="hero-rating">⭐ {{ number_format($filme->nota, 1) }}/10</p>
                            @endif
                            <p class="hero-meta">{{ $filme->genero }} | {{ $filme->diretor }}</p>
                        </div>
                    </div>
                @endforeach

                @if($destaques->count() > 1)
                    <button type="button" class="hero-nav-btn hero-nav-btn--prev" data-hero-prev aria-label="Slide anterior">
                        <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="hero-nav-btn hero-nav-btn--next" data-hero-next aria-label="Próximo slide">
                        <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                    </button>

                    <div class="hero-dots" role="tablist" aria-label="Destaques">
                        @foreach($destaques as $index => $filme)
                            <button
                                type="button"
                                class="hero-dot {{ $index === 0 ? 'active' : '' }}"
                                data-hero-dot="{{ $index }}"
                                aria-label="Ir para destaque {{ $index + 1 }}"
                                aria-pressed="{{ $index === 0 ? 'true' : 'false' }}"
                            ></button>
                        @endforeach
                    </div>
                @endif
            </section>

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