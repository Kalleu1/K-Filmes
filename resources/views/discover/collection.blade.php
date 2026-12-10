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
<div
    class="discover-page discover-collection-page"
    data-collection-id="{{ $id }}"
    data-current-page="{{ $page }}"
    data-total-pages="{{ $totalPages }}"
    data-sort="{{ $currentSort ?? 'default' }}"
    data-hide-watched="{{ !empty($hideWatched) ? '1' : '0' }}"
>
    <div class="discover-container">
        <div class="collection-page-header">
            <div class="collection-page-header-main">
                <x-back-button context="icon" href="{{ route('discover.index') }}" />
                <div class="collection-page-details">
                    <h1 class="collection-page-title">{{ $title }}</h1>
                    <p class="collection-page-subtitle">{{ $subtitle ?? 'Explore a seleção completa de filmes desta categoria' }}</p>
                </div>
            </div>

            <div class="collection-controls">
                @if(!empty($canSort))
                    <label for="discover-collection-sort" class="sr-only">Ordenar coleção</label>
                    <select id="discover-collection-sort" class="discover-sort-select" aria-label="Ordenar coleção">
                        <option value="default" {{ ($currentSort ?? 'default') === 'default' ? 'selected' : '' }}>Ordenação padrão</option>
                        <option value="vote_average.desc" {{ ($currentSort ?? '') === 'vote_average.desc' ? 'selected' : '' }}>Melhor avaliados</option>
                        <option value="popularity.desc" {{ ($currentSort ?? '') === 'popularity.desc' ? 'selected' : '' }}>Mais populares</option>
                        <option value="primary_release_date.desc" {{ ($currentSort ?? '') === 'primary_release_date.desc' ? 'selected' : '' }}>Mais recentes</option>
                    </select>
                @endif

                <a
                    href="{{ route('discover.collection', array_filter([
                        'id' => $id,
                        'sort' => (($currentSort ?? 'default') !== 'default') ? $currentSort : null,
                        'hide_watched' => empty($hideWatched) ? 1 : null,
                    ])) }}"
                    class="discover-action-btn {{ !empty($hideWatched) ? 'active' : '' }}"
                >
                    <i class="fa-regular fa-eye-slash" aria-hidden="true"></i>
                    <span>{{ !empty($hideWatched) ? 'Mostrando só inéditos' : 'Ocultar assistidos' }}</span>
                </a>
            </div>
        </div>

        <div class="discover-grid-wrapper">
            <div class="discover-movies-grid">
                @forelse($movies as $movie)
                    <div class="discover-movie-item">
                        <x-filmecard :filme="$movie" :campos="['poster']" />
                    </div>
                @empty
                    <div class="discover-empty">
                        <p>Nenhum filme disponível nesta coleção com estes filtros.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
