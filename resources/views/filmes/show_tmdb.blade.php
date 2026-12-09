@extends('layouts.base')

@section('theme-color', app(\App\Services\ColorThemeService::class)->rgbStringToHex($colorThemeData['dark'] ?? null))

@section('content')

    <div
        class="tmdb-movie-details-page"
        id="movie-details-page"
        style="
            --accent-rgb: {{ $colorThemeData['primary'] ?? '186,192,202' }};
            --accent-secondary-rgb: {{ $colorThemeData['secondary'] ?? '124,132,146' }};
            --accent-dark-rgb: {{ $colorThemeData['dark'] ?? '20,22,26' }};
            --accent-muted-rgb: {{ $colorThemeData['muted'] ?? '98,104,116' }};
            --accent-on-primary-rgb: {{ $colorThemeData['on_primary'] ?? '15,15,15' }};
        "
    >
        {{-- Background com backdrop do filme --}}
        
        <div class="tmdb-movie-backdrop-overlay"></div>
        
        {{-- Conteúdo principal --}}
        <main class="tmdb-movie-main">
            

            <div class="movieTmdb-content">
                {{-- Poster e informações principais --}}
                <div class="tmdb-movie-hero">
                    <div class="tmdb-movie-poster-container" style="position: relative;">
                        <img src="{{ ($filme && $filme->poster) ? $filme->poster_url : ($posterUrl ?? asset('imgs/poster-placeholder.svg')) }}" 
                            alt="Poster de {{ $tmdbData['title'] ?? 'Sem título' }}" 
                            class="tmdb-movie-poster">

                        @if($filme && $filme->tmdb_id)
                            <button
                                class="edit-poster-btn"
                                data-action="open-poster-selector"
                                data-filme-id="{{ $filme->id }}"
                                data-tmdb-id="{{ $filme->tmdb_id }}"
                                data-current-poster="{{ $filme->poster ? '/' . basename($filme->poster) : '' }}"
                                aria-label="Alterar pôster"
                            >
                                <i class="fa-solid fa-camera"></i>
                            </button>
                        @endif
                    </div>


                    <div class="tmdb-movie-info">
                        @if($filme)
                            <p class="tmdb-status-eyebrow">
                                <span class="tmdb-status-dot" aria-hidden="true"></span>
                                Na sua biblioteca
                            </p>
                        @endif

                        <h1 class="tmdb-movie-title">{{ $tmdbData['title'] ?? 'Sem título' }}</h1>
                        
                        @if(!empty($tmdbData['tagline']))
                            <p class="tmdb-movie-tagline">"{{ $tmdbData['tagline'] }}"</p>
                        @endif

                        <div class="tmdb-movie-meta">
                            <div class="tmdb-meta-item">
                                <span class="tmdb-meta-icon">🎬</span>
                                <span>{{ $director ?? 'Diretor desconhecido' }}</span>
                            </div>
                            <div class="tmdb-meta-item">
                                <span class="tmdb-meta-icon">📅</span>
                                <span>{{ !empty($tmdbData['release_date']) ? date('Y', strtotime($tmdbData['release_date'])) : 'Ano desconhecido' }}</span>
                            </div>
                            <div class="tmdb-meta-item">
                                <span class="tmdb-meta-icon">⏱️</span>
                                <span>{{ !empty($tmdbData['runtime']) ? $tmdbData['runtime'] . ' min' : 'Duração desconhecida' }}</span>
                            </div>
                            @if(!empty($genres))
                                <div class="tmdb-meta-item">
                                    <span class="tmdb-meta-icon">🎭</span>
                                    <span>{{ $genres }}</span>
                                </div>
                            @endif

                            {{-- Exibição da nota da TMDB (estilo circular inline) --}}
                            @if(isset($tmdbRating))
                                @php
                                    $percent = round($tmdbRating * 10); // TMDB vem de 0–10 → 0–100%
                                    if ($percent >= 70) {
                                        $color = '#21d07a'; // verde
                                    } elseif ($percent >= 40) {
                                        $color = '#d2d531'; // amarelo
                                    } else {
                                        $color = '#db2360'; // vermelho
                                    }
                                @endphp

                                <div class="tmdb-meta-item tmdb-tmdb-meta">
                                    <div class="tmdb-score">
                                        <div class="tmdb-circle" style="--percent: {{ $percent }}; --color: {{ $color }}">
                                            <span>{{ $percent }}<small>%</small></span>
                                        </div>
                                    </div>
                                    <span class="tmdb-label">TMDB</span>
                                </div>
                            @endif
                        </div>


                        {{-- Botões de ação --}}
                        <div class="tmdb-movie-actions">
                            @if(!$filme)
                                {{-- Botão para adicionar sem assistir --}}
                                <form action="{{ route('filmes.saveTmdb', $tmdbData['id']) }}" method="POST" style="display:inline;">
                                    @csrf
                                    <input type="hidden" name="assistido" value="0">
                                    <button type="submit" class="btn-secondary btn-watchlist">
                                        Adicionar à Biblioteca
                                    </button>
                                </form>
                            @endif

                            {{-- Botão que abre o modal de assistido --}}
                            <button type="button" class="btn-primary btn-watched" data-action="open-watched-modal">
                                {{ $filme ? 'Marcar como Assistido' : 'Adicionar como Assistido' }}
                            </button>

                            @if(!empty($trailer))
                                <button type="button"
                                    class="btn-secondary btn-trailer"
                                    data-action="open-trailer-modal"
                                    data-trailer-url="{{ $trailer['embed_url'] }}"
                                    data-trailer-title="{{ $trailer['name'] }}">
                                    <i class="fa-solid fa-play" aria-hidden="true"></i>
                                    Assistir Trailer
                                </button>
                            @endif

                            @if($filme)
                                <button type="button"
                                    class="btn-icon {{ !empty($filmeColecaoIds) ? 'has-collections' : '' }}"
                                    data-action="open-collections-modal"
                                    aria-label="Gerenciar coleções"
                                    title="Adicionar a coleções">
                                    <i class="fa-solid fa-folder-plus" aria-hidden="true"></i>
                                </button>

                                <button type="button" class="btn-icon btn-icon--danger" data-action="open-delete-modal" aria-label="Remover da biblioteca" title="Remover da biblioteca">
                                    <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                </button>
                            @endif

                            <x-back-button context="icon" />
                            <x-back-to-dashboard context="icon" />
                        </div>
                        
                    </div>

                    
                </div>

                {{-- Sinopse --}}
                @if(!empty($tmdbData['overview']))
                    <div class="tmdb-movie-overview">
                        <h2 class="section-title">Sinopse</h2>
                        <p class="tmdb-overview-text">{{ $tmdbData['overview'] }}</p>
                    </div>
                @endif

                {{-- Onde assistir no Brasil --}}
                @php
                    $hasWatchProviders = !empty($watchProviders['flatrate'])
                        || !empty($watchProviders['free'])
                        || !empty($watchProviders['ads'])
                        || !empty($watchProviders['rent'])
                        || !empty($watchProviders['buy']);
                @endphp
                @if(!empty($tmdbData))
                    <section class="tmdb-providers-section">
                        <div class="tmdb-providers-header">
                            <h2 class="section-title">Onde assistir (Brasil)</h2>
                            <span class="tmdb-providers-note">Disponibilidade informada pela TMDB / JustWatch</span>
                        </div>

                        @if($hasWatchProviders)
                            <div class="tmdb-provider-groups">
                                @foreach(['flatrate' => 'Streaming', 'free' => 'Grátis', 'ads' => 'Grátis com anúncios', 'rent' => 'Alugar', 'buy' => 'Comprar'] as $groupKey => $groupLabel)
                                    @if(!empty($watchProviders[$groupKey]))
                                        <div class="tmdb-provider-group">
                                            <span class="tmdb-provider-group-label">{{ $groupLabel }}</span>
                                            <ul class="tmdb-provider-list">
                                                @foreach($watchProviders[$groupKey] as $provider)
                                                    <li class="tmdb-provider-item">
                                                        @if(!empty($provider['logo_url']))
                                                            <img src="{{ $provider['logo_url'] }}" alt="" loading="lazy" decoding="async">
                                                        @endif
                                                        <span>{{ $provider['name'] }}</span>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        @else
                            <p class="tmdb-providers-empty">Nenhuma opção de streaming ou aluguel disponível no Brasil no momento.</p>
                        @endif
                    </section>
                @endif

                {{-- Elenco principal --}}
                @if(!empty($cast))
                    <section class="tmdb-cast-section">
                        <h2 class="section-title">Elenco principal</h2>
                        <div class="tmdb-cast-list">
                            @foreach($cast as $member)
                                <article class="tmdb-cast-card">
                                    @if(!empty($member['profile_url']))
                                        <img src="{{ $member['profile_url'] }}" alt="{{ $member['name'] }}" class="tmdb-cast-avatar" loading="lazy" decoding="async">
                                    @else
                                        <div class="tmdb-cast-avatar tmdb-cast-avatar--fallback" aria-hidden="true">
                                            {{ mb_strtoupper(mb_substr($member['name'], 0, 1)) }}
                                        </div>
                                    @endif
                                    <strong class="tmdb-cast-name" title="{{ $member['name'] }}">{{ $member['name'] }}</strong>
                                    @if(!empty($member['character']))
                                        <span class="tmdb-cast-character" title="{{ $member['character'] }}">{{ $member['character'] }}</span>
                                    @endif
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- Informações adicionais --}}
                @php
                    $hasExtraDetails = !empty($tmdbData['production_companies'])
                        || !empty($tmdbData['production_countries'])
                        || !empty($tmdbData['spoken_languages'])
                        || (!empty($tmdbData['budget']) && $tmdbData['budget'] > 0);
                @endphp
                @if($hasExtraDetails)
                <div class="tmdb-movie-details-grid">
                    @if(!empty($tmdbData['production_companies']))
                        <div class="tmdb-detail-card">
                            <h3 class="tmdb-detail-title">Produção</h3>
                            <div class="tmdb-production-companies">
                                @foreach(array_slice($tmdbData['production_companies'], 0, 3) as $company)
                                    <span class="tmdb-company-name">{{ $company['name'] }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if(!empty($tmdbData['production_countries']))
                        <div class="tmdb-detail-card">
                            <h3 class="tmdb-detail-title">País</h3>
                            <p>{{ collect($tmdbData['production_countries'])->pluck('name')->join(', ') }}</p>
                        </div>
                    @endif

                    @if(!empty($tmdbData['spoken_languages']))
                        <div class="tmdb-detail-card">
                            <h3 class="tmdb-detail-title">Idiomas</h3>
                            <p>{{ collect($tmdbData['spoken_languages'])->pluck('name')->join(', ') }}</p>
                        </div>
                    @endif

                    @if(!empty($tmdbData['budget']) && $tmdbData['budget'] > 0)
                        <div class="tmdb-detail-card">
                            <h3 class="tmdb-detail-title">Orçamento</h3>
                            <p>${{ number_format($tmdbData['budget']) }}</p>
                        </div>
                    @endif
                </div>
                @endif

                {{-- Filmes Similares --}}
            @if(!empty($similarMovies))
            <div class="tmdb-similar-movies-section">
                <h2 class="section-title">Filmes Similares</h2>
                <div class="tmdb-similar-movies-list dashboard_grid">
                    @foreach($similarMovies as $similar)
                        <x-filmecard :filme="$similar" :campos="['poster']" />
                    @endforeach
                </div>
            </div>
            @endif

                {{-- Filmes do mesmo diretor --}}
            @if(!empty($directorMovies))
            <div class="tmdb-director-movies-section">
                <h2 class="section-title">Filmes do mesmo diretor</h2>
                <div class="tmdb-similar-movies-list dashboard_grid" >
                    @foreach($directorMovies as $movie)
                        <x-filmecard :filme="$movie" :campos="['poster']" />
                    @endforeach
                </div>
            </div>
            @endif
            </div>
        </main>
    </div>

    {{-- Modal para marcar como assistido --}}
    <div id="watchedModal" class="tmdb-modal-overlay">
        <div class="tmdb-modal-content">
            <div class="tmdb-modal-header">
                <h2 class="tmdb-modal-title">Marcar como Assistido</h2>
                <button type="button" class="tmdb-modal-close" data-action="close-modal" aria-label="Fechar modal">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>
            
            <div class="tmdb-modal-body">
                <form action="{{ route('filmes.saveTmdb', $tmdbData['id']) }}" method="POST" class="tmdb-watched-form">
                    @csrf
                    <input type="hidden" name="assistido" value="1">

                    <div class="tmdb-form-group">
                        <label for="nota" class="tmdb-form-label">
                            <span class="tmdb-label-icon">⭐</span>
                            Sua Nota (0-10)
                        </label>

                        
                        <div class="tmdb-rating-input">
                            <input type="range" name="nota" id="nota" min="0" max="10" step="0.1" value="5" class="tmdb-rating-slider">
                            <span class="tmdb-rating-display">5.0</span>
                        </div>
                    </div>

                    <div class="tmdb-form-group">
                        <label for="data_assistida" class="tmdb-form-label">
                            <span class="tmdb-label-icon">📅</span>
                            Data que Assistiu
                        </label>
                        <input type="date" name="data_assistida" id="data_assistida" class="tmdb-form-input" value="{{ date('Y-m-d') }}">
                    </div>

                    <div class="tmdb-form-group">
                        <label for="plataforma" class="tmdb-form-label">
                            <span class="tmdb-label-icon">📺</span>
                            Plataforma
                        </label>
                        <select name="plataforma" id="plataforma" class="tmdb-form-select">
                            <option value="">Selecione uma plataforma</option>
                            <option value="Netflix">Netflix</option>
                            <option value="Amazon Prime">Amazon Prime</option>
                            <option value="Disney+">Disney+</option>
                            <option value="HBO Max">HBO Max</option>
                            <option value="Paramount+">Paramount+</option>
                            <option value="Apple TV+">Apple TV+</option>
                            <option value="Cinema">Cinema</option>
                            <option value="Outro">Outro</option>
                        </select>
                    </div>

                    <div class="tmdb-form-group">
                        <label for="comentarios" class="tmdb-form-label">
                            <span class="tmdb-label-icon">💬</span>
                            Seus Comentários
                        </label>
                        <textarea name="comentarios" id="comentarios" class="tmdb-form-textarea" 
                                placeholder="O que você achou do filme? Compartilhe sua opinião..."></textarea>
                    </div>

                    <div class="tmdb-modal-actions">
                        <button type="button" class="tmdb-btn-cancel" data-action="close-modal">Cancelar</button>
                        <button type="submit" class="tmdb-btn-save">
                            Salvar como Assistido
                        </button>

                        @if(session('success'))
                            <div class="alert alert-success">{{ session('success') }}</div>
                        @endif

                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal de confirmação para deletar --}}
    <div id="deleteModal" class="tmdb-modal-overlay">
        <div class="tmdb-modal-content tmdb-delete-modal">
            <div class="tmdb-modal-header">
                <h2 class="tmdb-modal-title">Remover da Biblioteca</h2>
                <button type="button" class="tmdb-modal-close" data-action="close-modal" aria-label="Fechar modal">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>
            <div class="tmdb-modal-body">
                <div class="tmdb-delete-warning">
                    <h3>Tem certeza?</h3>
                    <p>Esta ação removerá "{{ $tmdbData['title'] ?? 'este filme' }}" da sua biblioteca permanentemente.</p>
                </div>
                <div class="tmdb-modal-actions">
                    <button type="button" class="tmdb-btn-cancel" data-action="close-modal">Cancelar</button>
                    @if($filme)
                        <form action="{{ route('filmes.destroy', $filme->id) }}" method="POST" style="display: inline;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="tmdb-btn-delete-confirm">
                                Sim, Remover
                            </button>
                        </form>
                    @else
                        <button type="button" class="tmdb-btn-delete-confirm" disabled>
                            Filme não está na biblioteca
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if($filme)
        <x-movie-collections-modal
            :filme="$filme"
            :colecoes="$userColecoes ?? collect()"
            :selectedIds="$filmeColecaoIds ?? []"
            variant="tmdb"
        />
    @endif

    @if(!empty($trailer))
        <div id="trailerModal" class="tmdb-modal-overlay tmdb-trailer-modal">
            <div class="tmdb-modal-content">
                <div class="tmdb-modal-header">
                    <h2 class="tmdb-modal-title">{{ $trailer['name'] }}</h2>
                    <button type="button" class="tmdb-modal-close" data-action="close-modal" aria-label="Fechar modal">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>
                <div class="tmdb-modal-body">
                    <div class="tmdb-trailer-frame">
                        <iframe
                            id="trailerIframe"
                            src=""
                            title="{{ $trailer['name'] }}"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                            allowfullscreen>
                        </iframe>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <x-poster-selector />

@endsection