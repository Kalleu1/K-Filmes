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
                    <h1 class="discover-title">Descobrir</h1>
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
                <h2 class="genres-title"><i class="fa-solid fa-tv" aria-hidden="true"></i> Onde Assistir (BR)</h2>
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
                <h2 class="genres-title"><i class="fa-solid fa-masks-theater" aria-hidden="true"></i> Navegar por Gênero</h2>
                <div class="genres-list">
                    @foreach($genres as $genre)
                        <a href="{{ route('discover.collection', $genre['id']) }}" class="genre-pill">
                            {{ $genre['name'] }}
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        <div class="discover-content-wrapper">
            @if(!empty($personalCollection['movies']))
                <div class="discover-section discover-section--personal" data-section-key="daily_for_you">
                    <x-discover.collection-header
                        title="{{ $personalCollection['title'] }}"
                        subtitle="{{ $personalCollection['subtitle'] ?? '' }}"
                        icon="{{ $personalCollection['icon'] ?? 'fa-solid fa-bullseye' }}"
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
                        icon="{{ $collection['icon'] ?? 'fa-solid fa-film' }}"
                    />
                    <x-discover.collection-carousel :movies="$collection['movies']" />
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
