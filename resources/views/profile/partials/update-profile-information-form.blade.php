<section class="profile-card" aria-labelledby="profile-info-heading">
    <header class="profile-card__header">
        <h2 id="profile-info-heading" class="profile-card__title">Informações do perfil</h2>
        <p class="profile-card__description">Atualize o nome de exibição e o endereço de e-mail da sua conta.</p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="profile-form">
        @csrf
        @method('patch')

        <div class="profile-field-grid">
            <div class="profile-field">
                <label for="name">Nome</label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name', $user->name) }}"
                    required
                    autocomplete="name"
                >
                @foreach ($errors->get('name') as $message)
                    <p class="profile-error" role="alert">{{ $message }}</p>
                @endforeach
            </div>

            <div class="profile-field">
                <label for="email">E-mail</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email', $user->email) }}"
                    required
                    autocomplete="username"
                >
                @foreach ($errors->get('email') as $message)
                    <p class="profile-error" role="alert">{{ $message }}</p>
                @endforeach
            </div>
        </div>

        @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
            <div class="profile-notice">
                <p>
                    Seu endereço de e-mail ainda não foi verificado.
                    <button type="submit" form="send-verification" class="profile-link-btn">
                        Reenviar e-mail de verificação
                    </button>
                </p>

                @if (session('status') === 'verification-link-sent')
                    <p class="profile-status" role="status">
                        <i class="fa-solid fa-check" aria-hidden="true"></i>
                        Um novo link de verificação foi enviado para o seu e-mail.
                    </p>
                @endif
            </div>
        @endif

        <div class="profile-card__actions">
            <button type="submit" class="profile-btn profile-btn--primary">Salvar alterações</button>

            @if (session('status') === 'profile-updated')
                <span class="profile-status" role="status">
                    <i class="fa-solid fa-check" aria-hidden="true"></i>
                    Alterações salvas
                </span>
            @endif
        </div>
    </form>
</section>
