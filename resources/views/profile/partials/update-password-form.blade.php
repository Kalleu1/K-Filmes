<section class="profile-card" aria-labelledby="profile-password-heading">
    <header class="profile-card__header">
        <h2 id="profile-password-heading" class="profile-card__title">Atualizar senha</h2>
        <p class="profile-card__description">Use uma senha forte e exclusiva para manter sua conta segura.</p>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="profile-form">
        @csrf
        @method('put')

        <div class="profile-field">
            <label for="update_password_current_password">Senha atual</label>
            <input
                id="update_password_current_password"
                name="current_password"
                type="password"
                autocomplete="current-password"
            >
            @foreach ($errors->updatePassword->get('current_password') as $message)
                <p class="profile-error" role="alert">{{ $message }}</p>
            @endforeach
        </div>

        <div class="profile-field-grid">
            <div class="profile-field">
                <label for="update_password_password">Nova senha</label>
                <input
                    id="update_password_password"
                    name="password"
                    type="password"
                    autocomplete="new-password"
                >
                @foreach ($errors->updatePassword->get('password') as $message)
                    <p class="profile-error" role="alert">{{ $message }}</p>
                @endforeach
            </div>

            <div class="profile-field">
                <label for="update_password_password_confirmation">Confirmar nova senha</label>
                <input
                    id="update_password_password_confirmation"
                    name="password_confirmation"
                    type="password"
                    autocomplete="new-password"
                >
                @foreach ($errors->updatePassword->get('password_confirmation') as $message)
                    <p class="profile-error" role="alert">{{ $message }}</p>
                @endforeach
            </div>
        </div>

        <div class="profile-card__actions">
            <button type="submit" class="profile-btn profile-btn--primary">Atualizar senha</button>

            @if (session('status') === 'password-updated')
                <span class="profile-status" role="status">
                    <i class="fa-solid fa-check" aria-hidden="true"></i>
                    Senha atualizada
                </span>
            @endif
        </div>
    </form>
</section>
