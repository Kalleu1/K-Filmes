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
                                <p class="hero-rating"><i class="fa-solid fa-star" aria-hidden="true"></i> {{ number_format($heroFilme->nota, 1) }}/10</p>
                            @endif
                            @if($heroFilme->genero || $heroFilme->diretor)
                                <p class="hero-meta">{{ implode(' | ', array_filter([$heroFilme->genero, $heroFilme->diretor])) }}</p>
                            @endif
                        </div>
                    </div>
                </section>
            @endif

            {{-- Filmes Recentes --}}
            <section class="dashboard_section">
                <h3 class="dashboard_section_title">
                    <i class="fa-solid fa-eye dashboard-section-icon" aria-hidden="true"></i>
                    <span>Filmes Vistos Recentemente</span>
                </h3>
                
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
                        <h3 class="dashboard_section_title">
                            <i class="{{ $dailyPicks['icon'] ?? 'fa-solid fa-bullseye' }} dashboard-section-icon" aria-hidden="true"></i>
                            <span>{{ $dailyPicks['title'] }}</span>
                        </h3>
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
                <h3 class="dashboard_section_title">
                    <i class="fa-solid fa-trophy dashboard-section-icon" aria-hidden="true"></i>
                    <span>Maiores Notas do Ano</span>
                </h3>
                
                <div class="dashboard_grid">
                    @foreach ($melhoresAno as $filme)
                        <x-filmecard :filme="$filme" :campos="['poster']" />
                    @endforeach
                </div>
            </section>
        </div>

    </div>

@endsection

{{-- Script JS do dashboard removido — agora está em resources/js/pages/dashboard.js --}}