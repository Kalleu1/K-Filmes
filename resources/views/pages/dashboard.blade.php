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
        <div class="dashboard-backdrop-overlay" aria-hidden="true"></div>

        <div class="dashboard_main">
        
            {{-- Banner Hero Split Cinematográfico (16:9 nativo + Logo no desktop, poster no mobile) --}}
            @if($heroFilme)
                @php
                    $heroHref = isset($heroFilme->id)
                        ? route('filmes.show', $heroFilme->id)
                        : (isset($heroFilme->tmdb_id) ? route('filmes.showTmdb', $heroFilme->tmdb_id) : '#');
                    $heroMetaParts = array_values(array_filter([
                        $heroFilme->ano_lancamento ?? null,
                        $heroFilme->genero ?? null,
                        $heroFilme->diretor ?? null,
                    ]));
                @endphp
                <section class="dashboard-hero">
                    <div class="hero-slide active">
                        <a href="{{ $heroHref }}" class="hero-card-link" aria-label="Abrir {{ $heroFilme->nome }}">
                            <div class="hero-media">
                                @if($heroBackdrop)
                                    <picture class="hero-media-picture">
                                        {{-- Desktop: backdrop landscape (w1280) --}}
                                        <source
                                            media="(min-width: 768px)"
                                            srcset="{{ $heroBackdrop->desktop_url }}">

                                        {{-- Mobile: poster vertical (w500) --}}
                                        <img
                                            src="{{ $heroBackdrop->mobile_url }}"
                                            alt=""
                                            class="hero-poster"
                                            fetchpriority="high"
                                            decoding="async">
                                    </picture>
                                @else
                                    <img
                                        src="{{ $heroFilme->poster_banner_url ?? asset('imgs/poster-placeholder.svg') }}"
                                        alt=""
                                        class="hero-poster"
                                        fetchpriority="high"
                                        decoding="async">
                                @endif
                            </div>

                            <div class="hero-info">
                                <div class="hero-info-top">
                                    @if($heroBadgeLabel)
                                        <span class="hero-eyebrow">{{ $heroBadgeLabel }}</span>
                                    @endif
                                </div>

                                <div class="hero-info-center">
                                    @if(!empty($heroLogoUrl))
                                        <div class="hero-logo-wrap">
                                            <img
                                                src="{{ $heroLogoUrl }}"
                                                alt="{{ $heroFilme->nome }}"
                                                class="hero-logo"
                                                decoding="async">
                                        </div>
                                    @endif

                                    <h2 class="hero-title {{ !empty($heroLogoUrl) ? 'hero-title--has-logo' : '' }}">{{ $heroFilme->nome }}</h2>
                                </div>

                                @if($heroFilme->nota || !empty($heroMetaParts))
                                    <div class="hero-meta-row">
                                        @if($heroFilme->nota)
                                            <span class="hero-rating">
                                                <i class="fa-solid fa-star" aria-hidden="true"></i>
                                                {{ number_format($heroFilme->nota, 1) }}
                                            </span>
                                        @endif

                                        @foreach($heroMetaParts as $metaItem)
                                            <span class="hero-meta-item">{{ $metaItem }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </a>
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