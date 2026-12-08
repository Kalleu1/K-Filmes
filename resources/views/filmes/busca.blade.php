@extends('layouts.base')

@section('header')
    @include('components.header')
@endsection

@section('content')
<div class="search-page">
    

    <div class="searchContainer">

        <div class="search-topbar">
    <x-back-button context="icon" />
</div>
        {{-- Header da busca --}}
        <div class="search-header">
            
            <h1 class="search-title">🔍 Buscar Filmes</h1>
            <p class="search-subtitle">Descubra novos filmes para sua coleção</p>
        </div>

        {{-- Formulário de busca --}}
        <form action="{{ route('filmes.buscarTmdb') }}" method="GET" class="search-form" data-loading>
            <div class="searchInput-group">
                <input 
                    type="text" 
                    name="q" 
                    class="searchInput" 
                    placeholder="Digite o nome do filme..." 
                    value="{{ $query ?? '' }}"
                    autocomplete="off"
                >
                <button type="submit" class="search-button">
                    <span class="search-button-text">Buscar</span>
                    <span class="search-button-icon">🔍</span>
                </button>
            </div>
        </form>

        {{-- Resultados --}}
        @isset($results)
            <div class="search-results">
                <div class="results-header">
                    <h2 class="results-title">Resultados para "<span class="query-highlight">{{ $query }}</span>"</h2>
                    <span class="results-count">{{ $results->total() }} filme(s) encontrado(s)</span>
                </div>

                <div class="search-grid">
                    @forelse($results as $result)
                        @php
                            $filme = (object) [
                                'tmdb_id' => $result->tmdb_id ?? null,
                                'nome' => $result->nome ?? 'Sem título',
                                'poster_url' => !empty($result->poster_url)
                                    ? $result->poster_url
                                    : asset('imgs/poster-placeholder.svg'),
                                'ano' => !empty($result->release_date)
                                    ? substr($result->release_date, 0, 4)
                                    : 'Desconhecido',
                                'library_status' => $result->library_status ?? null,
                            ];
                            $cardUrl = (!empty($filme->library_status['assistido']) && !empty($filme->library_status['id']))
                                ? route('filmes.show', $filme->library_status['id'])
                                : route('filmes.showTmdb', $filme->tmdb_id);
                        @endphp

                        {{-- Card de filme customizado para busca --}}
                        <div class="search-movie-card">
                            <a href="{{ $cardUrl }}"
                                class="movie-link"
                                data-loading>
                            
                            <div class="movie-poster-container">
                                @if(is_array($filme->library_status))
                                    @if(!empty($filme->library_status['assistido']))
                                        <span class="library-status-badge library-status-badge--watched" title="Assistido">
                                            <i class="fa-solid fa-check" aria-hidden="true"></i>
                                            @if($filme->library_status['nota'] !== null)
                                                <span>{{ number_format($filme->library_status['nota'], 1) }}</span>
                                            @endif
                                        </span>
                                    @else
                                        <span class="library-status-badge library-status-badge--saved" title="Na sua biblioteca">
                                            <i class="fa-solid fa-bookmark" aria-hidden="true"></i>
                                        </span>
                                    @endif
                                @endif
                                <img src="{{ $filme->poster_url }}" alt="{{ $filme->nome }}" class="movie-poster" loading="lazy" decoding="async">
                                <div class="movie-overlay">
                                    <span class="view-details">Ver Detalhes</span>
                                </div>
                            </div>

                            <div class="movie-info">
                                <h3 class="movie-title" title="{{ $filme->nome }}">{{ $filme->nome }}</h3>
                                <p class="movie-year">{{ $filme->ano }}</p>
                            </div>

                            </a>
                        </div>


                    @empty
                        <div class="no-results">
                            <div class="no-results-icon">🎬</div>
                            <h3>Nenhum filme encontrado</h3>
                            <p>Tente buscar com palavras-chave diferentes</p>
                        </div>
                    @endforelse
                </div>

                <x-pagination :paginator="$results" />

            </div>
        @else
            {{-- Estado inicial --}}
            <div class="search-empty-state">
                <div class="empty-state-icon">🎭</div>
                <h3>Pronto para descobrir novos filmes?</h3>
                <p>Digite o nome de um filme na barra de busca acima</p>
            </div>
        @endisset
    </div>
</div>


<x-loading-overlay id="page-loading" text="Carregando..." />

@endsection