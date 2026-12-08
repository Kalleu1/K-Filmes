<header class="header">
    <div class="header-left">
        <a href="{{ route('dashboard') }}" class="header-brand" aria-label="K-Filmes - Início">
            <img src="{{ asset('imgs/pwa-icon-192.png') }}" alt="K-Filmes" class="header-logo">
        </a>
    </div>

    <div class="header-center"></div>

    <div class="header-right">
        @auth
            <div class="header-mobile-actions">
                <a href="{{ route('colecoes.index') }}"
                   class="header-action-btn {{ request()->routeIs('colecoes.*') ? 'is-active' : '' }}"
                   aria-label="Minhas Coleções"
                   title="Minhas Coleções">
                    <i class="fa-solid fa-folder" aria-hidden="true"></i>
                </a>

                <a href="{{ route('estatisticas.index') }}"
                   class="header-action-btn {{ request()->routeIs('estatisticas.*') ? 'is-active' : '' }}"
                   aria-label="Estatísticas"
                   title="Estatísticas">
                    <i class="fa-solid fa-chart-simple" aria-hidden="true"></i>
                </a>

                <a href="{{ route('profile.edit') }}"
                   class="header-action-btn {{ request()->routeIs('profile.*') ? 'is-active' : '' }}"
                   aria-label="Meu Perfil"
                   title="Meu Perfil">
                    <i class="fa-solid fa-user" aria-hidden="true"></i>
                </a>

                <form method="POST" action="{{ route('logout') }}" class="header-logout-form">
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