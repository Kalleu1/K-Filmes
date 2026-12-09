@extends('layouts.base')


@section('content')


    <div
        class="movie-page"
        data-filme-id="{{ $filme->id }}"
        style="
            --accent-rgb: {{ $colorThemeData['primary'] ?? '186,192,202' }};
            --accent-secondary-rgb: {{ $colorThemeData['secondary'] ?? '124,132,146' }};
            --accent-dark-rgb: {{ $colorThemeData['dark'] ?? '20,22,26' }};
            --accent-muted-rgb: {{ $colorThemeData['muted'] ?? '98,104,116' }};
            --accent-on-primary-rgb: {{ $colorThemeData['on_primary'] ?? '15,15,15' }};
        "
    >

        {{-- HERO — O FILME --}}
        <section class="movie-hero"
            style="background-image: url('{{ $filme->poster_banner ? $filme->poster_banner_url : ($backdropUrl ?? '') }}');">


        
            <div class="movie-hero-overlay"></div>

            <div class="movie-hero-content">

                <div class="hero-poster-wrapper">
                    <img
                        src="{{ $filme->poster ? $filme->poster_url : ($posterUrl ?? asset('imgs/poster-placeholder.svg')) }}"
                        alt="Poster de {{ $filme->nome }}"
                        class="hero-poster">

                    {{-- Badges sobre o poster --}}
                    @if($filme->nota)
                        <div class="badge badge-rating">
                            ⭐ {{ number_format($filme->nota, 1) }}
                        </div>
                    @endif

                    <button
                        type="button"
                        class="favorite-btn {{ $filme->favorito ? 'favorited' : '' }}"
                        data-filme-id="{{ $filme->id }}"
                        aria-label="{{ $filme->favorito ? 'Remover dos favoritos' : 'Favoritar filme' }}"
                        aria-pressed="{{ $filme->favorito ? 'true' : 'false' }}"
                    >
                        <i class="fa-solid fa-heart" aria-hidden="true"></i>
                    </button>

                    @if($filme->tmdb_id)
                        <button
                            type="button"
                            class="edit-poster-btn"
                            data-action="open-poster-selector"
                            data-filme-id="{{ $filme->id }}"
                            data-tmdb-id="{{ $filme->tmdb_id }}"
                            data-current-poster="{{ $filme->poster ? '/' . basename($filme->poster) : '' }}"
                            aria-label="Alterar pôster"
                            title="Alterar pôster"
                        >
                            <i class="fa-solid fa-camera" aria-hidden="true"></i>
                        </button>
                    @endif
                </div>

                <div class="hero-details">
                    <h1 class="movie-title">{{ $filme->nome }}</h1>

                    <div class="movie-subinfo">
                        @if($filme->ano_lancamento)
                            <span>{{ $filme->ano_lancamento }}</span>
                        @endif

                        @if($filme->diretor)
                            <span>• {{ $filme->diretor }}</span>
                        @endif
                    </div>

                    <div class="hero-actions">

                        <x-back-button context="icon" />
                        <x-back-to-dashboard context="icon"/>
                        
                        <button type="button" class="btn-icon" data-action="open-edit-modal" aria-label="Editar informações" title="Editar informações">
                            <i class="fa-solid fa-pen" aria-hidden="true"></i>
                        </button>

                        @if($filme->tmdb_id)
                            <button type="button" class="btn-icon" 
                                    data-action="open-backdrop-selector"
                                    data-filme-id="{{ $filme->id }}"
                                    data-tmdb-id="{{ $filme->tmdb_id }}"
                                    data-current-backdrop="{{ $filme->poster_banner ? '/' . basename($filme->poster_banner) : '' }}"
                                    aria-label="Alterar imagem de fundo"
                                    title="Alterar imagem de fundo">
                                <i class="fa-solid fa-image" aria-hidden="true"></i>
                            </button>
                        @endif

                        <button type="button" class="btn-icon" data-action="open-delete-modal" aria-label="Remover da biblioteca" title="Remover da biblioteca">
                            <i class="fa-solid fa-trash" aria-hidden="true"></i>
                        </button>

                        <button type="button"
                            class="btn-icon {{ !empty($filmeColecaoIds) ? 'has-collections' : '' }}"
                            data-action="open-collections-modal"
                            aria-label="Gerenciar coleções"
                            title="Adicionar a coleções">
                            <i class="fa-solid fa-folder-plus" aria-hidden="true"></i>
                        </button>

                        <button type="button" class="btn-icon"
                            data-action="share-movie"
                            data-share-url="{{ route('filme.share.preview', $filme->id) }}"
                            aria-label="Compartilhar filme"
                            title="Compartilhar filme">
                            <i class="fa-solid fa-share-nodes" aria-hidden="true"></i>
                        </button>

                    </div>

                    @if(!empty($colorThemeData['swatches']))
                        <div
                            class="movie-palette-bar"
                            data-palette-bar
                            data-filme-id="{{ $filme->id }}"
                            data-color-accent-url="{{ route('filmes.updateColorAccent', $filme->id) }}"
                            data-custom-accent="{{ $filme->custom_accent_rgb ?? '' }}"
                        >
                            <span class="movie-palette-label">Atmosfera</span>
                            <div class="movie-palette-swatches" data-palette-swatches role="group" aria-label="Escolher cor de destaque do filme">
                                @foreach($colorThemeData['swatches'] as $swatch)
                                    @php
                                        $isActiveSwatch = !empty($filme->custom_accent_rgb) && trim($filme->custom_accent_rgb) === trim($swatch);
                                    @endphp
                                    <button
                                        type="button"
                                        class="palette-swatch-btn {{ $isActiveSwatch ? 'is-active' : '' }}"
                                        data-swatch-rgb="{{ $swatch }}"
                                        style="--swatch-rgb: {{ $swatch }};"
                                        aria-label="Usar cor rgb({{ $swatch }}) como destaque"
                                        aria-pressed="{{ $isActiveSwatch ? 'true' : 'false' }}"
                                        title="Usar esta cor como destaque"
                                    ></button>
                                @endforeach
                            </div>
                            <button
                                type="button"
                                class="palette-reset-btn {{ !empty($filme->custom_accent_rgb) ? 'is-visible' : '' }}"
                                data-action="reset-color-accent"
                                aria-label="Restaurar cor automática do filme"
                                title="Restaurar cor automática"
                            >
                                Auto
                            </button>
                        </div>
                    @endif
                </div>

            </div>
        </section>

        {{-- ============================= --}}
        {{-- TRANSIÇÃO --}}
        {{-- ============================= --}}
        <div class="hero-transition"></div>

        <main class="movie-content">

            {{-- ============================= --}}
            {{-- DIÁRIO — MINHAS IMPRESSÕES --}}
            {{-- ============================= --}}
            @if($filme->comentarios)
                <section class="movie-diary">
                    <h2>Minhas Impressões</h2>

                    <blockquote>
                        “{{ $filme->comentarios }}”
                    </blockquote>

                    @if($filme->data_assistida)
                        <span class="diary-date">
                            Assistido em {{ \Carbon\Carbon::parse($filme->data_assistida)->format('d/m/Y') }}
                        </span>
                    @endif
                </section>
            @endif

            {{-- ============================= --}}
            {{-- AVALIAÇÃO --}}
            {{-- ============================= --}}
            <section class="movie-experience">
                <div class="experience-grid">

                    @if($filme->nota)
                        <div class="experience-item">
                            <span class="label">Minha Nota</span>
                            <strong>{{ number_format($filme->nota, 1) }}/10</strong>
                        </div>
                    @endif

                    @if($filme->plataforma)
                        <div class="experience-item">
                            <span class="label">Onde assisti</span>
                            <strong>{{ $filme->plataforma }}</strong>
                        </div>
                    @endif

                    @if($filme->data_assistida)
                        <div class="experience-item">
                            <span class="label">Quando</span>
                            <strong>{{ \Carbon\Carbon::parse($filme->data_assistida)->format('d/m/Y') }}</strong>
                        </div>
                    @endif

                </div>
            </section>

            {{-- ============================= --}}
            {{-- LINHA DO TEMPO --}}
            {{-- ============================= --}}
            <section class="movie-timeline">
                <h2>Sua jornada com este filme</h2>

                <ul>
                    <li>
                        <span class="dot"></span>
                        Adicionado à biblioteca em {{ $filme->created_at->format('d/m/Y') }}
                    </li>

                    @if($filme->data_assistida)
                        <li>
                            <span class="dot"></span>
                            Assistido em {{ \Carbon\Carbon::parse($filme->data_assistida)->format('d/m/Y') }}
                        </li>
                    @endif

                    @if($filme->nota)
                        <li>
                            <span class="dot"></span>
                            Avaliado
                        </li>
                    @endif
                </ul>
            </section>

            {{-- ============================= --}}
            {{-- CONTEXTO DO FILME --}}
            {{-- ============================= --}}
            @if($filme->descricao)
                <section class="movie-synopsis">
                    <h2>Sobre o filme</h2>
                    <p>{{ $filme->descricao }}</p>
                </section>
            @endif

            {{-- ============================= --}}
            {{-- FILMES RELACIONADOS --}}
            {{-- ============================= --}}
            @if(!empty($similarMovies))
                <section class="movie-related">
                    <h2>Filmes Similares</h2>

                    <div class="dashboard_grid">
                        @foreach($similarMovies as $similar)
                            <x-filmecard :filme="$similar" :campos="['poster']" />
                        @endforeach
                    </div>
                </section>
            @endif

            @if(!empty($directorMovies))
                <section class="movie-related">
                    <h2>Do mesmo diretor</h2>

                    <div class="dashboard_grid">
                        @foreach($directorMovies as $movie)
                            <x-filmecard :filme="$movie" :campos="['poster']" />
                        @endforeach
                    </div>
                </section>
            @endif

        </main>

    </div>




{{-- Modal para editar informações --}}
<div id="editModal" class="modal-overlay">
    <div class="modal-content">
        <div class="modal-header">
            <h2 class="modal-title">Editar Informações</h2>
            <button type="button" class="modal-close" data-action="close-modal" aria-label="Fechar modal">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>
        
        <div class="modal-body">
            <form action="{{ route('filmes.update', $filme->id) }}" method="POST" class="edit-form">
                @csrf
                @method('PUT')
                
                <div class="form-group">
                    <label for="nota" class="form-label">
                        <span class="label-icon">⭐</span>
                        Sua Nota (0-10)
                    </label>
                    <div class="rating-input">
                        <input type="range" name="nota" id="nota" min="0" max="10" step="0.1" value="{{ $filme->nota ?? 5 }}" class="rating-slider">
                        <span class="rating-display">{{ $filme->nota ?? 5 }}</span>
                    </div>
                </div>

                <div class="form-group">
                    <label for="data_assistida" class="form-label">
                        <span class="label-icon">📅</span>
                        Data que Assistiu
                    </label>
                    <input type="date" name="data_assistida" id="data_assistida" class="form-input" value="{{ $filme->data_assistida }}">
                </div>

                <div class="form-group">
                    <label for="plataforma" class="form-label">
                        <span class="label-icon">📺</span>
                        Plataforma
                    </label>
                    <select name="plataforma" id="plataforma" class="form-select">
                        <option value="">Selecione uma plataforma</option>
                        <option value="Netflix" {{ $filme->plataforma == 'Netflix' ? 'selected' : '' }}>Netflix</option>
                        <option value="Amazon Prime" {{ $filme->plataforma == 'Amazon Prime' ? 'selected' : '' }}>Amazon Prime</option>
                        <option value="Disney+" {{ $filme->plataforma == 'Disney+' ? 'selected' : '' }}>Disney+</option>
                        <option value="HBO Max" {{ $filme->plataforma == 'HBO Max' ? 'selected' : '' }}>HBO Max</option>
                        <option value="Paramount+" {{ $filme->plataforma == 'Paramount+' ? 'selected' : '' }}>Paramount+</option>
                        <option value="Apple TV+" {{ $filme->plataforma == 'Apple TV+' ? 'selected' : '' }}>Apple TV+</option>
                        <option value="Cinema" {{ $filme->plataforma == 'Cinema' ? 'selected' : '' }}>Cinema</option>
                        <option value="Outro" {{ $filme->plataforma == 'Outro' ? 'selected' : '' }}>Outro</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="comentarios" class="form-label">
                        <span class="label-icon">💬</span>
                        Suas Impressões
                    </label>
                    <textarea name="comentarios" id="comentarios" class="form-textarea" 
                              placeholder="O que você achou do filme? Compartilhe sua opinião...">{{ $filme->comentarios }}</textarea>
                </div>

                <div class="modal-actions">
                    <button type="button" class="btn-cancel" data-action="close-modal">Cancelar</button>
                    <button type="submit" class="btn-save">
                        Salvar Alterações
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal de confirmação para deletar --}}
<div id="deleteModal" class="modal-overlay">
    <div class="modal-content delete-modal">
        <div class="modal-header">
            <h2 class="modal-title">Remover da Biblioteca</h2>
            <button type="button" class="modal-close" data-action="close-modal" aria-label="Fechar modal">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>
        
        <div class="modal-body">
            <div class="delete-warning">
                <h3>Tem certeza?</h3>
                <p>Esta ação removerá "{{ $filme->nome }}" da sua biblioteca permanentemente, incluindo sua nota, comentários e histórico.</p>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn-cancel" data-action="close-modal">Cancelar</button>
                <form action="{{ route('filmes.destroy', $filme->id) }}" method="POST" style="display: inline;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-delete-confirm">
                        Sim, Remover
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<x-movie-collections-modal
    :filme="$filme"
    :colecoes="$userColecoes ?? collect()"
    :selectedIds="$filmeColecaoIds ?? []"
    variant="show"
/>

<x-poster-selector />

@endsection