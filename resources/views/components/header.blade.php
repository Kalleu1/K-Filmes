<header class="site-header">
    <div class="header-pill">
        <a href="{{ route('dashboard') }}" class="header-brand" aria-label="K-Filmes - Início">
            <img src="{{ asset('imgs/logo-k-filmes-horizontal.svg') }}" alt="K-Filmes" class="header-logo">
        </a>

        @auth
            <nav class="header-desktop-nav" aria-label="Navegação rápida">
                <a href="{{ route('dashboard') }}" class="header-nav-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}">Início</a>
                <a href="{{ route('filmes.biblioteca') }}" class="header-nav-link {{ request()->routeIs('filmes.biblioteca') || request()->routeIs('filmes.buscarBiblioteca') ? 'is-active' : '' }}">Biblioteca</a>
                <a href="{{ route('discover.index') }}" class="header-nav-link {{ request()->routeIs('discover.*') ? 'is-active' : '' }}">Descobrir</a>
                <a href="{{ route('sagas.index') }}" class="header-nav-link {{ request()->routeIs('sagas.*') ? 'is-active' : '' }}">Sagas</a>
                <a href="{{ route('colecoes.index') }}" class="header-nav-link {{ request()->routeIs('colecoes.*') ? 'is-active' : '' }}">Coleções</a>
                <a href="{{ route('estatisticas.index') }}" class="header-nav-link {{ request()->routeIs('estatisticas.*') ? 'is-active' : '' }}">Estatísticas</a>
            </nav>

            <div class="header-actions">
                <a href="{{ route('sagas.index') }}"
                   class="header-action-btn header-action-btn--mobile-only {{ request()->routeIs('sagas.*') ? 'is-active' : '' }}"
                   aria-label="Mundos e Sagas"
                   title="Mundos & Sagas">
                    <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i>
                </a>

                <a href="{{ route('colecoes.index') }}"
                   class="header-action-btn header-action-btn--mobile-only {{ request()->routeIs('colecoes.*') ? 'is-active' : '' }}"
                   aria-label="Minhas Coleções"
                   title="Minhas Coleções">
                    <i class="fa-solid fa-folder" aria-hidden="true"></i>
                </a>

                <a href="{{ route('estatisticas.index') }}"
                   class="header-action-btn header-action-btn--mobile-only {{ request()->routeIs('estatisticas.*') ? 'is-active' : '' }}"
                   aria-label="Estatísticas"
                   title="Estatísticas">
                    <i class="fa-solid fa-chart-simple" aria-hidden="true"></i>
                </a>

                <a href="{{ route('filmes.busca') }}"
                   class="header-action-btn header-action-btn--desktop-only {{ request()->routeIs('filmes.busca', 'filmes.buscarTmdb') ? 'is-active' : '' }}"
                   aria-label="Buscar Filmes"
                   title="Buscar Filmes">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                </a>

                <a href="{{ route('filmes.filme-do-dia') }}"
                   class="header-action-btn header-action-btn--desktop-only {{ request()->routeIs('filmes.filme-do-dia') ? 'is-active' : '' }}"
                   aria-label="Sortear Filme"
                   title="Sortear Filme">
                    <i class="fa-solid fa-dice" aria-hidden="true"></i>
                </a>

                <a href="{{ route('profile.edit') }}"
                   class="header-action-btn {{ request()->routeIs('profile.*') ? 'is-active' : '' }}"
                   aria-label="Meu Perfil"
                   title="Meu Perfil">
                    <i class="fa-solid fa-user" aria-hidden="true"></i>
                </a>

                <form method="POST" action="{{ route('logout') }}" class="header-logout-form header-logout-form--desktop-only">
                    @csrf
                    <button type="submit"
                            class="header-action-btn header-action-btn--danger"
                            aria-label="Sair"
                            title="Sair">
                        <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                    </button>
                </form>
            </div>
        @endauth
    </div>
</header>
