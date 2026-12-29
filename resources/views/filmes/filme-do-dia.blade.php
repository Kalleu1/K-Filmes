@extends('layouts.base')

@section('header')
    @include('components.header')
@endsection

@section('content')
<div class="filme-dia-page"
     id="filme-dia-page"
     data-sortear-url="{{ route('filme-do-dia.sortear') }}"
     data-aleatorios-url="{{ route('filme-do-dia.aleatorios') }}">

    <header class="filme-dia-header">
        <h1 class="filme-dia-title">Filme do Dia</h1>
        <p class="filme-dia-subtitle">Deixe a roleta escolher o que assistir hoje</p>
    </header>

    {{-- Poster inicial (placeholder) --}}
    <div class="poster-container" id="posterContainer">
        <img id="filmePoster" src="{{ $placeholderPoster }}" 
             alt="Poster do Filme" class="poster-img">
        
        {{-- Container da roleta sobreposta --}}
        <div class="roulette-container" id="rouletteContainer">
            <div class="roulette-track" id="rouletteTrack"></div>
        </div>
    </div>

    <div id="filmeSorteadoResult" class="sorteado-result hidden" aria-live="polite">
        <h2 id="filmeSorteadoTitulo" class="sorteado-title"></h2>
        <a id="filmeSorteadoLink" href="#" class="sorteado-link">
            Ver detalhes <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
        </a>
    </div>

    {{-- Botão principal --}}
    <form id="filmeDoDiaForm" class="filme-dia-form">
        @csrf

        <button type="submit" class="btn-sortear" id="btnSortear">
            <i class="fa-solid fa-dice" aria-hidden="true"></i>
            <span>Sortear Filme</span>
        </button>

        <input type="hidden" name="genero" id="generoInput" value="">
        <input type="hidden" name="colecao_id" id="colecaoInput" value="{{ $userColecoes->first()->id ?? '' }}">

        <div class="fonte" role="radiogroup" aria-label="Fonte do sorteio">
            <label class="fonte-pill">
                <input type="radio" name="fonte" value="biblioteca" checked>
                <i class="fa-solid fa-clapperboard" aria-hidden="true"></i>
                <span>Minha Biblioteca</span>
            </label>

            @if($userColecoes->isNotEmpty())
                <label class="fonte-pill">
                    <input type="radio" name="fonte" value="colecao">
                    <i class="fa-solid fa-folder" aria-hidden="true"></i>
                    <span>Coleção</span>
                </label>
            @endif

            <label class="fonte-pill">
                <input type="radio" name="fonte" value="tmdb">
                <i class="fa-solid fa-compass" aria-hidden="true"></i>
                <span>TMDB</span>
            </label>
        </div>

        <div class="filters">
            {{-- Seletor de Coleção (exibido quando fonte = colecao) --}}
            @if($userColecoes->isNotEmpty())
                <div class="filter-dropdown" id="dropdownColecao" style="display: none;">
                    <button type="button" class="filter-btn" data-filter="colecao">
                        <i class="fa-solid fa-folder" aria-hidden="true"></i>
                        <span class="filter-label" data-default-label="Coleção">{{ $userColecoes->first()->nome }}</span>
                        <i class="fa-solid fa-chevron-down filter-arrow" aria-hidden="true"></i>
                    </button>
                    <div class="filter-menu" data-menu="colecao">
                        <div class="filter-options-list">
                            @foreach($userColecoes as $colecao)
                                <button type="button"
                                    class="filter-select-option {{ $loop->first ? 'active' : '' }}"
                                    data-target-input="colecaoInput"
                                    data-value="{{ $colecao->id }}"
                                    data-label="{{ $colecao->nome }}">
                                    {{ $colecao->nome }} ({{ $colecao->filmes_count }})
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            <input type="number" name="ano" placeholder="Ano" min="1900" max="{{ date('Y') }}">
            <input type="text" name="diretor" placeholder="Diretor">

            {{-- Gênero para Biblioteca / Coleção --}}
            <div class="filter-dropdown" id="dropdownBiblioteca">
                <button type="button" class="filter-btn" data-filter="genero_biblioteca">
                    <i class="fa-solid fa-masks-theater" aria-hidden="true"></i>
                    <span class="filter-label" data-default-label="Gênero">Gênero</span>
                    <i class="fa-solid fa-chevron-down filter-arrow" aria-hidden="true"></i>
                </button>
                <div class="filter-menu" data-menu="genero_biblioteca">
                    <div class="filter-options-list">
                        <button type="button" class="filter-select-option active" data-target-input="generoInput" data-value="" data-label="Gênero">Gênero: Todos</button>
                        @foreach($bibliotecaGeneros as $g)
                            <button type="button" class="filter-select-option" data-target-input="generoInput" data-value="{{ $g }}" data-label="{{ $g }}">{{ $g }}</button>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Gênero para TMDB --}}
            <div class="filter-dropdown" id="dropdownTmdb" style="display: none;">
                <button type="button" class="filter-btn" data-filter="genero_tmdb">
                    <i class="fa-solid fa-masks-theater" aria-hidden="true"></i>
                    <span class="filter-label" data-default-label="Gênero">Gênero</span>
                    <i class="fa-solid fa-chevron-down filter-arrow" aria-hidden="true"></i>
                </button>
                <div class="filter-menu" data-menu="genero_tmdb">
                    <div class="filter-options-list">
                        <button type="button" class="filter-select-option active" data-target-input="generoInput" data-value="" data-label="Gênero">Gênero: Todos</button>
                        @foreach($tmdbGeneros as $g)
                            <button type="button" class="filter-select-option" data-target-input="generoInput" data-value="{{ $g['id'] }}" data-label="{{ $g['name'] }}">{{ $g['name'] }}</button>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
