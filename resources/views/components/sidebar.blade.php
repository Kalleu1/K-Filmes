@props([
    'totalFilmes' => 0,
    'totalFavoritos' => 0,
    'totalAssistidos' => 0,
    'mediaNotas' => 0
])

<aside id="dashboard-sidebar" class="dashboard_sidebar" aria-label="Menu lateral de navegação">

            {{-- Header do Sidebar --}}
            <div class="sidebar-header">
                <header class="sidebar-logo">
                    <div class="logo-icon" aria-hidden="true">
                        <img src="{{ asset('imgs/logo-k-filmes-symbol.svg') }}" alt="" class="logo-icon-img">
                    </div>
                    <div class="logo-text">
                        <h1>K-Filmes</h1>
                        <p>Sua biblioteca de filmes</p>
                    </div>
                </header>
            </div>

                
            {{-- Estatísticas rápidas --}}
            <div class="sidebar-stats" aria-label="Estatísticas rápidas do usuário">
                <div class="stat-card stat-primary" role="region" aria-label="Total de filmes">
                    <div class="stat-content">
                        <div class="stat-info">
                            <span class="stat-label">Total Filmes</span>
                            <span class="stat-value">{{ $totalFilmes}}</span>
                        </div>
                        <div class="stat-icon" aria-hidden="true"><i class="fa-solid fa-clapperboard"></i></div>
                    </div>
                </div>
                
                <div class="stat-card stat-secondary" role="region" aria-label="Total de favoritos">
                    <div class="stat-content">
                        <div class="stat-info">
                            <span class="stat-label">Favoritos</span>
                            <span class="stat-value">{{ $totalFavoritos}}</span>
                        </div>
                        <div class="stat-icon" aria-hidden="true"><i class="fa-solid fa-heart"></i></div>
                    </div>
                </div>
                
                <div class="stat-card stat-success" role="region" aria-label="Total de filmes assistidos">
                    <div class="stat-content">
                        <div class="stat-info">
                            <span class="stat-label">Assistidos</span>
                            <span class="stat-value">{{ $totalAssistidos }}</span>
                        </div>
                        <div class="stat-icon" aria-hidden="true"><i class="fa-solid fa-circle-check"></i></div>
                    </div>
                </div>

                <div class="stat-card stat-warning">
                    <div class="stat-content">
                        <div class="stat-info">
                            <span class="stat-label">Média</span>
                            <span class="stat-value">{{ $mediaNotas }}</span>
                        </div>
                        <div class="stat-icon" aria-hidden="true"><i class="fa-solid fa-star"></i></div>
                    </div>
                </div>
                
            </div>    

                
                

            {{-- Menu de Navegação --}}
            <nav class="sidebar-nav">
                <div class="nav-section">
                    <h3 class="nav-section-title">Ações Principais</h3>
                    <ul class="nav-list">

                        <li class="nav-item">
                            <a href="{{ route('filmes.busca') }}"
                               class="nav-link nav-link-search {{ request()->routeIs('filmes.busca', 'filmes.buscarTmdb') ? 'nav-link--active' : '' }}"
                               @if(request()->routeIs('filmes.busca', 'filmes.buscarTmdb')) aria-current="page" @endif>
                                <div class="nav-icon"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></div>
                                <span class="nav-text">Buscar Filmes</span>
                                <div class="nav-glow"></div>
                            </a>
                        </li>
                        
                        <li class="nav-item">
                            <a href="{{ route('filmes.biblioteca') }}"
                               class="nav-link nav-link-tertiary {{ request()->routeIs('filmes.biblioteca', 'filmes.buscarBiblioteca') ? 'nav-link--active' : '' }}"
                               @if(request()->routeIs('filmes.biblioteca', 'filmes.buscarBiblioteca')) aria-current="page" @endif>
                                <div class="nav-icon"><i class="fa-solid fa-clapperboard" aria-hidden="true"></i></div>
                                <span class="nav-text">Biblioteca</span>
                                <div class="nav-glow"></div>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a href="{{ route('colecoes.index') }}"
                               class="nav-link nav-link-tertiary {{ request()->routeIs('colecoes.*') ? 'nav-link--active' : '' }}"
                               @if(request()->routeIs('colecoes.*')) aria-current="page" @endif>
                                <div class="nav-icon"><i class="fa-solid fa-folder" aria-hidden="true"></i></div>
                                <span class="nav-text">Minhas Coleções</span>
                                <div class="nav-glow"></div>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a href="{{ route('filmes.filme-do-dia') }}"
                               class="nav-link nav-link-tertiary {{ request()->routeIs('filmes.filme-do-dia') ? 'nav-link--active' : '' }}"
                               @if(request()->routeIs('filmes.filme-do-dia')) aria-current="page" @endif>
                                <div class="nav-icon"><i class="fa-solid fa-dice" aria-hidden="true"></i></div>
                                <span class="nav-text">Sortear Filme</span>
                                <div class="nav-glow"></div>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a href="{{ route('discover.index') }}"
                               class="nav-link {{ request()->routeIs('discover.*') ? 'nav-link--active' : '' }}"
                               @if(request()->routeIs('discover.*')) aria-current="page" @endif>
                                <div class="nav-icon"><i class="fa-solid fa-compass" aria-hidden="true"></i></div>
                                <span class="nav-text">Descobrir</span>
                                <div class="nav-glow"></div>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a href="{{ route('sagas.index') }}"
                               class="nav-link {{ request()->routeIs('sagas.*') ? 'nav-link--active' : '' }}"
                               @if(request()->routeIs('sagas.*')) aria-current="page" @endif>
                                <div class="nav-icon"><i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i></div>
                                <span class="nav-text">Mundos &amp; Sagas</span>
                                <div class="nav-glow"></div>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a href="{{ route('estatisticas.index') }}"
                               class="nav-link {{ request()->routeIs('estatisticas.*') ? 'nav-link--active' : '' }}"
                               @if(request()->routeIs('estatisticas.*')) aria-current="page" @endif>
                                <div class="nav-icon"><i class="fa-solid fa-chart-simple" aria-hidden="true"></i></div>
                                <span class="nav-text">Estatísticas</span>
                                <div class="nav-glow"></div>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a href="{{ route('profile.edit') }}"
                               class="nav-link {{ request()->routeIs('profile.*') ? 'nav-link--active' : '' }}"
                               @if(request()->routeIs('profile.*')) aria-current="page" @endif>
                                <div class="nav-icon"><i class="fa-solid fa-user" aria-hidden="true"></i></div>
                                <span class="nav-text">Meu Perfil</span>
                                <div class="nav-glow"></div>
                            </a>
                        </li>

                        <li class="nav-item">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf

                                <button type="submit" class="nav-link nav-link-danger">
                                    <div class="nav-icon"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i></div>
                                    <span class="nav-text">Sair</span>
                                    <div class="nav-glow"></div>
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>

            </nav>
        </aside>