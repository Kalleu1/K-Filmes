@extends('layouts.base')

@section('header')
    @include('components.header')
@endsection

@section('content')
<div class="library-page" style="background: transparent;">
    <div class="library-container">
        {{-- Header da biblioteca --}}
        <div class="library-header">
            <h1 class="library-title">Minha Biblioteca</h1>
            <p class="library-subtitle">Sua coleção pessoal</p>
        </div>

        @php
            $sortLabels = [
                'recentes' => 'Mais recentes',
                'antigos' => 'Mais antigos',
                'nota_max' => 'Maior nota',
                'nota_min' => 'Menor nota',
                'nome_az' => 'Nome (A-Z)',
                'nome_za' => 'Nome (Z-A)',
                'ano' => 'Ano',
                'data_assistido' => 'Data assistido',
            ];
            $currentSort = request('ordenacao', 'recentes');
            $statusLabel = match (request('assistido')) {
                '1' => 'Status: Assistidos',
                '0' => 'Status: Não assistidos',
                default => 'Status',
            };
            $notaLabel = match (request('nota')) {
                '8' => 'Nota: 8+',
                '7' => 'Nota: 7+',
                '6' => 'Nota: 6+',
                'none' => 'Nota: Sem nota',
                default => 'Nota',
            };
            $hasActiveFilters = (bool) (
                request('q')
                || request('genero')
                || (request('assistido') !== null && request('assistido') !== '')
                || request('favorito') === '1'
                || request('nota')
                || request('plataforma')
                || request('ano_lancamento')
                || $currentSort !== 'recentes'
            );
            $activeChips = array_filter([
                request('q') ? ['name' => 'q', 'label' => 'Busca: "' . request('q') . '"'] : null,
                request('favorito') === '1' ? ['name' => 'favorito', 'label' => 'Favoritos'] : null,
                request('genero') ? ['name' => 'genero', 'label' => 'Gênero: ' . request('genero')] : null,
                request('assistido') === '1' ? ['name' => 'assistido', 'label' => 'Status: Assistidos'] : (request('assistido') === '0' ? ['name' => 'assistido', 'label' => 'Status: Não assistidos'] : null),
                request('nota') ? ['name' => 'nota', 'label' => $notaLabel] : null,
                request('plataforma') ? ['name' => 'plataforma', 'label' => 'Plataforma: ' . request('plataforma')] : null,
                request('ano_lancamento') ? ['name' => 'ano_lancamento', 'label' => 'Ano: ' . request('ano_lancamento')] : null,
            ]);
        @endphp

        {{-- Barra de busca e filtros minimalistas --}}
        <form action="{{ route('filmes.biblioteca') }}" method="GET" class="library-search-bar">
            {{-- Inputs Ocultos para Filtros --}}
            <input type="hidden" name="genero" value="{{ request('genero') }}">
            <input type="hidden" name="assistido" value="{{ request('assistido') }}">
            <input type="hidden" name="favorito" value="{{ request('favorito') }}">
            <input type="hidden" name="nota" value="{{ request('nota') }}">
            <input type="hidden" name="plataforma" value="{{ request('plataforma') }}">
            <input type="hidden" name="ano_lancamento" value="{{ request('ano_lancamento') }}">
            <input type="hidden" name="ordenacao" value="{{ $currentSort }}">

            {{-- Busca principal --}}
            <div class="main-search">
                <div class="search-container">
                    <input 
                        type="text" 
                        name="q" 
                        class="search-input" 
                        placeholder="Buscar na biblioteca..."
                        value="{{ request('q') }}" 
                        autocomplete="off"
                    >
                    <button type="submit" class="search-btn" title="Pesquisar" aria-label="Pesquisar na biblioteca">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            {{-- Filtros minimalistas --}}
            <div class="filters-minimal">
                {{-- Toggle rápido de Favoritos --}}
                <button
                    type="button"
                    class="filter-btn filter-toggle-btn {{ request('favorito') === '1' ? 'active has-value' : '' }}"
                    data-filter-toggle="favorito"
                    aria-pressed="{{ request('favorito') === '1' ? 'true' : 'false' }}"
                >
                    <i class="{{ request('favorito') === '1' ? 'fa-solid' : 'fa-regular' }} fa-heart" aria-hidden="true"></i>
                    <span class="filter-label">Favoritos</span>
                </button>

                {{-- Filtro por Gênero --}}
                <div class="filter-dropdown">
                    <button type="button" class="filter-btn {{ request('genero') ? 'has-value' : '' }}" data-filter="genero" aria-expanded="false" aria-haspopup="listbox">
                        <i class="fa-solid fa-masks-theater" aria-hidden="true"></i>
                        <span class="filter-label">{{ request('genero') ? 'Gênero: ' . request('genero') : 'Gênero' }}</span>
                        <i class="fa-solid fa-chevron-down filter-arrow" aria-hidden="true"></i>
                    </button>
                    <div class="filter-menu" data-menu="genero">
                        <div class="filter-options-list">
                            <button type="button" class="filter-select-option {{ request('genero') == '' ? 'active' : '' }}" data-filter-name="genero" data-value="">Todos os gêneros</button>
                            @foreach(['Ação', 'Animação', 'Aventura', 'Comédia', 'Crime', 'Documentário', 'Drama', 'Fantasia', 'Ficção Científica', 'Mistério', 'Romance', 'Suspense', 'Terror'] as $g)
                                <button type="button" class="filter-select-option {{ request('genero') === $g ? 'active' : '' }}" data-filter-name="genero" data-value="{{ $g }}">{{ $g }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Filtro por Status --}}
                <div class="filter-dropdown">
                    <button type="button" class="filter-btn {{ request('assistido') !== null && request('assistido') !== '' ? 'has-value' : '' }}" data-filter="status" aria-expanded="false" aria-haspopup="listbox">
                        <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                        <span class="filter-label">{{ $statusLabel }}</span>
                        <i class="fa-solid fa-chevron-down filter-arrow" aria-hidden="true"></i>
                    </button>
                    <div class="filter-menu" data-menu="status">
                        <div class="filter-options-list">
                            <button type="button" class="filter-select-option {{ request('assistido') === null || request('assistido') === '' ? 'active' : '' }}" data-filter-name="assistido" data-value="">Status: Todos</button>
                            <button type="button" class="filter-select-option {{ request('assistido') === '1' ? 'active' : '' }}" data-filter-name="assistido" data-value="1">Assistidos</button>
                            <button type="button" class="filter-select-option {{ request('assistido') === '0' ? 'active' : '' }}" data-filter-name="assistido" data-value="0">Não assistidos</button>
                        </div>
                    </div>
                </div>

                {{-- Filtro por Nota --}}
                <div class="filter-dropdown">
                    <button type="button" class="filter-btn {{ request('nota') ? 'has-value' : '' }}" data-filter="nota" aria-expanded="false" aria-haspopup="listbox">
                        <i class="fa-solid fa-star" aria-hidden="true"></i>
                        <span class="filter-label">{{ $notaLabel }}</span>
                        <i class="fa-solid fa-chevron-down filter-arrow" aria-hidden="true"></i>
                    </button>
                    <div class="filter-menu" data-menu="nota">
                        <div class="filter-options-list">
                            <button type="button" class="filter-select-option {{ request('nota') === null || request('nota') === '' ? 'active' : '' }}" data-filter-name="nota" data-value="">Nota: Todas</button>
                            <button type="button" class="filter-select-option {{ request('nota') === '8' ? 'active' : '' }}" data-filter-name="nota" data-value="8">8+</button>
                            <button type="button" class="filter-select-option {{ request('nota') === '7' ? 'active' : '' }}" data-filter-name="nota" data-value="7">7+</button>
                            <button type="button" class="filter-select-option {{ request('nota') === '6' ? 'active' : '' }}" data-filter-name="nota" data-value="6">6+</button>
                            <button type="button" class="filter-select-option {{ request('nota') === 'none' ? 'active' : '' }}" data-filter-name="nota" data-value="none">Sem nota</button>
                        </div>
                    </div>
                </div>

                {{-- Filtro por Plataforma (se houver) --}}
                @if(!empty($plataformas))
                <div class="filter-dropdown">
                    <button type="button" class="filter-btn {{ request('plataforma') ? 'has-value' : '' }}" data-filter="plataforma" aria-expanded="false" aria-haspopup="listbox">
                        <i class="fa-solid fa-tv" aria-hidden="true"></i>
                        <span class="filter-label">{{ request('plataforma') ? 'Plataforma: ' . request('plataforma') : 'Plataforma' }}</span>
                        <i class="fa-solid fa-chevron-down filter-arrow" aria-hidden="true"></i>
                    </button>
                    <div class="filter-menu" data-menu="plataforma">
                        <div class="filter-options-list">
                            <button type="button" class="filter-select-option {{ request('plataforma') == '' ? 'active' : '' }}" data-filter-name="plataforma" data-value="">Todas as plataformas</button>
                            @foreach($plataformas as $p)
                                <button type="button" class="filter-select-option {{ request('plataforma') === $p ? 'active' : '' }}" data-filter-name="plataforma" data-value="{{ $p }}">{{ $p }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>
                @endif

                {{-- Filtro por Ano (se houver) --}}
                @if(!empty($anos))
                <div class="filter-dropdown">
                    <button type="button" class="filter-btn {{ request('ano_lancamento') ? 'has-value' : '' }}" data-filter="ano_lancamento" aria-expanded="false" aria-haspopup="listbox">
                        <i class="fa-solid fa-calendar" aria-hidden="true"></i>
                        <span class="filter-label">{{ request('ano_lancamento') ? 'Ano: ' . request('ano_lancamento') : 'Ano' }}</span>
                        <i class="fa-solid fa-chevron-down filter-arrow" aria-hidden="true"></i>
                    </button>
                    <div class="filter-menu" data-menu="ano_lancamento">
                        <div class="filter-options-list">
                            <button type="button" class="filter-select-option {{ request('ano_lancamento') == '' ? 'active' : '' }}" data-filter-name="ano_lancamento" data-value="">Ano: Todos</button>
                            @foreach($anos as $a)
                                <button type="button" class="filter-select-option {{ request('ano_lancamento') == $a ? 'active' : '' }}" data-filter-name="ano_lancamento" data-value="{{ $a }}">{{ $a }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>
                @endif

                {{-- Filtro por Ordenação --}}
                <div class="filter-dropdown">
                    <button type="button" class="filter-btn {{ $currentSort !== 'recentes' ? 'has-value' : '' }}" data-filter="ordenacao" aria-expanded="false" aria-haspopup="listbox">
                        <i class="fa-solid fa-arrow-up-wide-short" aria-hidden="true"></i>
                        <span class="filter-label">{{ $currentSort !== 'recentes' ? 'Ordenar: ' . ($sortLabels[$currentSort] ?? $currentSort) : 'Ordenar' }}</span>
                        <i class="fa-solid fa-chevron-down filter-arrow" aria-hidden="true"></i>
                    </button>
                    <div class="filter-menu" data-menu="ordenacao">
                        <div class="filter-options-list">
                            @foreach($sortLabels as $sortValue => $sortText)
                                <button type="button" class="filter-select-option {{ $currentSort === $sortValue ? 'active' : '' }}" data-filter-name="ordenacao" data-value="{{ $sortValue }}">{{ $sortText }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Botão limpar filtros --}}
                @if($hasActiveFilters)
                    <a href="{{ route('filmes.biblioteca') }}" class="clear-filters">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        Limpar
                    </a>
                @endif
            </div>

            @if(!empty($activeChips))
                <div class="active-filters-bar" aria-label="Filtros ativos">
                    @foreach($activeChips as $chip)
                        <button type="button" class="filter-chip" data-clear-filter="{{ $chip['name'] }}" aria-label="Remover filtro {{ $chip['label'] }}">
                            <span>{{ $chip['label'] }}</span>
                            <span class="filter-chip__remove" aria-hidden="true"><i class="fa-solid fa-xmark"></i></span>
                        </button>
                    @endforeach
                </div>
            @endif
        </form>

        {{-- Resultados --}}
        <div class="library-results">
            @if($filmes->total() > 0)
                <div class="results-count">
                   Filmes Encontrados: {{ $filmes->total() }} filme{{ $filmes->total() !== 1 ? 's' : '' }}
                </div>
            @endif

            

            {{-- Grid de filmes --}}
            <div class="library-grid">
                @forelse($filmes as $filme)
                    <div class="library-movie-item">
                        <div class="movie-poster-wrapper">
                            <x-filmecard :filme="$filme" :campos="['poster']" />
                            
                            {{-- Badge discreto apenas em filmes assistidos --}}
                            @if($filme->assistido)
                                <div class="movie-indicators">
                                    <span class="library-status-badge library-status-badge--watched" title="Assistido">
                                        <i class="fa-solid fa-check" aria-hidden="true"></i>
                                        @if($filme->nota !== null)
                                            <span>{{ number_format($filme->nota, 1) }}</span>
                                        @endif
                                    </span>
                                </div>
                            @endif

                            {{-- Botão de favorito --}}
                            <button type="button"
                                class="favorite-btn {{ $filme->favorito ? 'favorited' : '' }}"
                                data-filme-id="{{ $filme->id }}"
                                aria-label="{{ $filme->favorito ? 'Remover dos favoritos' : 'Adicionar aos favoritos' }}"
                                aria-pressed="{{ $filme->favorito ? 'true' : 'false' }}"
                            >
                                <i class="{{ $filme->favorito ? 'fa-solid' : 'fa-regular' }} fa-heart" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="library-empty">
                        <div class="empty-icon" aria-hidden="true"><i class="fa-solid fa-clapperboard"></i></div>
                        <h3>Nenhum filme encontrado</h3>
                        <p>
                            @if($hasActiveFilters)
                                <a href="{{ route('filmes.biblioteca') }}" class="empty-link">Limpar filtros</a>
                            @else
                                <a href="{{ route('filmes.busca') }}" class="empty-link">Busque filmes para adicionar</a>
                            @endif
                        </p>
                    </div>
                @endforelse
            </div>

                        @if ($filmes->hasPages())
                            <div class="library-pagination">
                                <x-pagination :paginator="$filmes" />
                            </div>
                        @endif
        </div>
    </div>
</div>


@endsection