@extends('layouts.base')

@section('header')
    @include('components.header')
@endsection

@push('styles')
    @vite('resources/css/pages/discover.css')
@endpush

@push('scripts')
    @vite('resources/js/discover.js')
@endpush

@section('content')
<div class="discover-page">
    <div class="discover-container">
        <div class="discover-header">
            <div class="discover-header-top">
                <div class="discover-header-copy">
                    <x-back-button context="icon" href="{{ route('dashboard') }}" />
                    <h1 class="discover-title">✨ Descobrir</h1>
                    <p class="discover-subtitle">Explore novas coleções, streamings e descobertas que mudam todos os dias</p>
                </div>

                <div class="discover-toolbar-actions">
                    <a href="{{ route('discover.index', ['seed' => $nextSeed ?? 1]) }}" class="discover-action-btn" title="Trazer novos filmes nas coleções">
                        <i class="fa-solid fa-shuffle" aria-hidden="true"></i>
                        <span>Renovar sugestões</span>
                    </a>
                    <button type="button" id="btn-discover-hide-watched" class="discover-action-btn" aria-pressed="false">
                        <i class="fa-regular fa-eye-slash" aria-hidden="true"></i>
                        <span>Ocultar assistidos</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Seção de Streamings (Brasil) --}}
        @if(!empty($streamingProviders))
            <section class="discover-providers" aria-label="Explorar por streaming no Brasil">
                <h2 class="genres-title">📺 Onde Assistir (BR)</h2>
                <div class="providers-list">
                    @foreach($streamingProviders as $provider)
                        <a href="{{ route('discover.collection', $provider['slug']) }}" class="provider-pill">
                            {{ $provider['name'] }}
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Seção de Gêneros --}}
        @if(!empty($genres))
            <section class="discover-genres">
                <h2 class="genres-title">📂 Navegar por Gênero</h2>
                <div class="genres-list">
                    @foreach($genres as $genre)
                        <a href="{{ route('discover.collection', $genre['id']) }}" class="genre-pill">
                            {{ $genre['name'] }}
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        @if(!empty($featuredSagas))
            <section class="discover-sagas-strip" aria-label="Mundos e Sagas">
                <div class="discover-sagas-header">
                    <h2 class="discover-sagas-title">
                        <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i>
                        Mundos &amp; Sagas
                    </h2>
                    <a href="{{ route('sagas.index') }}" class="discover-sagas-all">
                        Explorar portais <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </a>
                </div>

                <div class="discover-sagas-track">
                    @foreach($featuredSagas as $slug => $sagaItem)
                        <a
                            href="{{ route('sagas.show', ['slug' => $sagaItem['slug'] ?? $slug]) }}"
                            class="discover-saga-pill-card"
                            style="--saga-strip-accent: {{ $sagaItem['theme_accent_rgb'] ?? '250, 204, 21' }};"
                        >
                            <span class="discover-saga-tag">Universo Autoral</span>
                            <strong class="discover-saga-name">{{ $sagaItem['label'] ?? ucfirst($slug) }}</strong>
                            @if(!empty($sagaItem['portal_tagline']))
                                <span class="discover-saga-tagline">{{ $sagaItem['portal_tagline'] }}</span>
                            @endif
                        </a>
                    @endforeach

                    <a href="{{ route('sagas.index') }}" class="discover-saga-pill-card discover-saga-pill-card--hub">
                        <span class="discover-saga-tag">Galeria Completa</span>
                        <strong class="discover-saga-name">Ver todas as Sagas</strong>
                        <span class="discover-saga-tagline">{{ $totalFeaturedSagas ?? 6 }} universos autorais + coleções icônicas</span>
                    </a>
                </div>
            </section>
        @endif

        <div class="discover-content-wrapper">
            @if(!empty($personalCollection['movies']))
                <div class="discover-section discover-section--personal" data-section-key="daily_for_you">
                    <x-discover.collection-header
                        title="{{ $personalCollection['title'] }}"
                        subtitle="{{ $personalCollection['subtitle'] ?? '' }}"
                    />
                    <x-discover.collection-carousel :movies="$personalCollection['movies']" />
                </div>
            @endif

            @foreach($collections as $collection)
                <div class="discover-section" data-section-key="{{ $collection['slug'] }}">
                    <x-discover.collection-header 
                        title="{{ $collection['title'] }}" 
                        subtitle="{{ $collection['subtitle'] ?? '' }}"
                        viewAllUrl="{{ route('discover.collection', $collection['slug']) }}"
                        icon="{{ $collection['icon'] ?? '🎬' }}"
                    />
                    <x-discover.collection-carousel :movies="$collection['movies']" />
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
