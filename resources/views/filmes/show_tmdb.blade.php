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
                        @if($filme)
                            @if($filme->assistido)
                                <span class="library-status-badge library-status-badge--watched" title="Assistido">
                                    <i class="fa-solid fa-check" aria-hidden="true"></i>
                                    @if($filme->nota !== null)
                                        <span>{{ number_format($filme->nota, 1) }}</span>
                                    @endif
                                </span>
                            @else
                                <span class="library-status-badge library-status-badge--saved" title="Na sua biblioteca">
                                    <i class="fa-solid fa-bookmark" aria-hidden="true"></i>
                                </span>
                            @endif
                        @endif

                        <img src="{{ ($filme && $filme->poster) ? $filme->poster_hd_url : ($posterHdUrl ?? $posterUrl ?? asset('imgs/poster-placeholder.svg')) }}" 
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
                        <div class="tmdb-title-row">
                            <h1 class="tmdb-movie-title">{{ $tmdbData['title'] ?? 'Sem título' }}</h1>

                            @if(!empty($movieAffinity))
                                <div class="tmdb-affinity-badge-wrap">
                                    <button
                                        type="button"
                                        class="tmdb-affinity-badge {{ ($movieAffinity['level'] ?? '') === 'high' ? 'tmdb-affinity-badge--high' : '' }}"
                                        aria-label="Recomendado para você"
                                        aria-describedby="affinity-tooltip"
                                    >
                                        <i class="fa-solid fa-thumbs-up" aria-hidden="true"></i>
                                    </button>
                                    <div id="affinity-tooltip" role="tooltip" class="tmdb-affinity-tooltip">
                                        <strong class="tmdb-affinity-tooltip__title">{{ $movieAffinity['headline'] }}</strong>
                                        @if(!empty($movieAffinity['reasons']))
                                            <ul class="tmdb-affinity-reasons">
                                                @foreach($movieAffinity['reasons'] as $reason)
                                                    <li>{{ $reason }}</li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div class="tmdb-movie-meta">
                            <div class="tmdb-meta-items">
                                <div class="tmdb-meta-item">
                                    <span class="tmdb-meta-icon" aria-hidden="true"><i class="fa-solid fa-film"></i></span>
                                    <span>{{ $director ?? 'Diretor desconhecido' }}</span>
                                </div>
                                <div class="tmdb-meta-item">
                                    <span class="tmdb-meta-icon" aria-hidden="true"><i class="fa-solid fa-calendar"></i></span>
                                    <span>{{ !empty($tmdbData['release_date']) ? date('Y', strtotime($tmdbData['release_date'])) : 'Ano desconhecido' }}</span>
                                </div>
                                <div class="tmdb-meta-item">
                                    <span class="tmdb-meta-icon" aria-hidden="true"><i class="fa-solid fa-clock"></i></span>
                                    <span>{{ !empty($tmdbData['runtime']) ? $tmdbData['runtime'] . ' min' : 'Duração desconhecida' }}</span>
                                </div>
                                @if(!empty($genres))
                                    <div class="tmdb-meta-item tmdb-meta-item--genres">
                                        <span class="tmdb-meta-icon" aria-hidden="true"><i class="fa-solid fa-masks-theater"></i></span>
                                        <span>{{ $genres }}</span>
                                    </div>
                                @endif
                            </div>

                            {{-- Avaliações externas (IMDb e Rotten Tomatoes) --}}
                            @if(!empty($externalRatings['imdb']) || !empty($externalRatings['rotten_tomatoes']))
                                <div class="tmdb-external-ratings" aria-label="Avaliações externas">
                                    @if(!empty($externalRatings['imdb']))
                                        @php $imdb = $externalRatings['imdb']; @endphp
                                        @if(!empty($imdb['url']))
                                            <a href="{{ $imdb['url'] }}" target="_blank" rel="noopener noreferrer" class="external-rating-pill external-rating-pill--imdb" title="Ver no IMDb">
                                        @else
                                            <div class="external-rating-pill external-rating-pill--imdb" title="Nota no IMDb">
                                        @endif
                                                <span class="external-rating-icon external-rating-icon--imdb" aria-hidden="true">IMDb</span>
                                                <div class="external-rating-values">
                                                    <strong>{{ $imdb['score'] }}<small>/10</small></strong>
                                                    @if(!empty($imdb['votes']))
                                                        <span class="external-rating-sub">{{ $imdb['votes'] }} votos</span>
                                                    @endif
                                                </div>
                                        @if(!empty($imdb['url']))
                                            </a>
                                        @else
                                            </div>
                                        @endif
                                    @endif

                                    @if(!empty($externalRatings['rotten_tomatoes']))
                                        @php $rt = $externalRatings['rotten_tomatoes']; @endphp
                                        <div class="external-rating-pill external-rating-pill--rotten {{ $rt['fresh'] ? 'is-fresh' : 'is-rotten' }}" title="Rotten Tomatoes (Tomatometer)">
                                            <span class="external-rating-icon external-rating-icon--rotten" aria-hidden="true">
                                                @if($rt['fresh'])
                                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                        <circle cx="12" cy="13.5" r="8.2" fill="#FA320A"/>
                                                        <ellipse cx="9.2" cy="10.8" rx="2.4" ry="1.3" transform="rotate(-25 9.2 10.8)" fill="#FF795C" opacity="0.75"/>
                                                        <path d="M12 6.8C10.8 4.6 8.3 4.2 6.8 5.4C8.4 6.2 9.8 6.8 11.4 7.1C9.8 7.5 8.1 8.4 7.4 9.7C9.3 9.1 10.9 8.3 12 7.4C13.1 8.3 14.7 9.1 16.6 9.7C15.9 8.4 14.2 7.5 12.6 7.1C14.2 6.8 15.6 6.2 17.2 5.4C15.7 4.2 13.2 4.6 12 6.8Z" fill="#39B54A"/>
                                                        <path d="M12 3.2C12.3 4.5 12.3 5.8 12 7" stroke="#248F35" stroke-width="1.6" stroke-linecap="round"/>
                                                    </svg>
                                                @else
                                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                        <path d="M12 3.5L14.1 6.7L17.9 5.1L17.3 8.9L21 10.4L18.2 13.2L20.3 16.7L16.4 17.2L15.6 21L12.3 18.6L8.8 20.9L8.2 17.1L4.3 16.6L6.4 13.1L3.5 10.3L7.3 8.8L6.7 5L10.4 6.6L12 3.5Z" fill="#59B82A"/>
                                                        <circle cx="10" cy="12" r="1.4" fill="#3B8716"/>
                                                        <circle cx="14.5" cy="13.5" r="1.1" fill="#3B8716"/>
                                                    </svg>
                                                @endif
                                            </span>
                                            <div class="external-rating-values">
                                                <strong>{{ $rt['label'] }}</strong>
                                                <span class="external-rating-sub">Rotten Tomatoes</span>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>


                        {{-- Sinopse (no desktop preenche o hero; no mobile vai abaixo das ações via CSS order) --}}
                        @if(!empty($tmdbData['overview']))
                            <div class="tmdb-hero-overview">
                                <p class="tmdb-overview-text">{{ $tmdbData['overview'] }}</p>
                            </div>
                        @endif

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
                        </div>
                        
                    </div>

                    
                </div>

                {{-- Sinopse (mobile: fora do hero, como antes) --}}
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
                        <div class="tmdb-cast-carousel-wrapper">
                            <button type="button" class="tmdb-cast-nav prev is-hidden" aria-label="Elenco anterior">
                                <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                            </button>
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
                            <button type="button" class="tmdb-cast-nav next" aria-label="Próximo elenco">
                                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                            </button>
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

                @if(!empty($sagaBanner))
                    <x-saga-banner :banner="$sagaBanner" />
                @endif

                {{-- Recomendados a partir deste filme --}}
            @if(!empty($similarMovies))
            <div class="tmdb-similar-movies-section">
                <h2 class="section-title">Recomendados a partir deste filme</h2>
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
                            <span class="tmdb-label-icon" aria-hidden="true"><i class="fa-solid fa-star"></i></span>
                            Sua Nota (0-10)
                        </label>

                        
                        <div class="tmdb-rating-input">
                            <input type="range" name="nota" id="nota" min="0" max="10" step="0.1" value="5" class="tmdb-rating-slider">
                            <span class="tmdb-rating-display">5.0</span>
                        </div>
                    </div>

                    <div class="tmdb-form-group">
                        <label for="data_assistida" class="tmdb-form-label">
                            <span class="tmdb-label-icon" aria-hidden="true"><i class="fa-solid fa-calendar"></i></span>
                            Data que Assistiu
                        </label>
                        <input type="date" name="data_assistida" id="data_assistida" class="tmdb-form-input" value="{{ date('Y-m-d') }}">
                    </div>

                    <div class="tmdb-form-group">
                        <label for="plataforma" class="tmdb-form-label">
                            <span class="tmdb-label-icon" aria-hidden="true"><i class="fa-solid fa-tv"></i></span>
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
                            <span class="tmdb-label-icon" aria-hidden="true"><i class="fa-solid fa-comment"></i></span>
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