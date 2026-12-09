<section class="profile-card profile-card--danger" aria-labelledby="profile-delete-heading">
    <header class="profile-card__header">
        <h2 id="profile-delete-heading" class="profile-card__title">Excluir conta</h2>
        <p class="profile-card__description">Ao excluir sua conta, todos os seus dados, filmes e coleções serão removidos permanentemente. Esta ação não pode ser desfeita.</p>
    </header>

    <div class="profile-card__actions">
        <button type="button" class="profile-btn profile-btn--danger" data-profile-modal-open="deleteAccountModal">
            Excluir conta
        </button>
    </div>

    <div
        id="deleteAccountModal"
        class="profile-modal {{ $errors->userDeletion->isNotEmpty() ? 'is-open' : '' }}"
        role="dialog"
        aria-modal="true"
        aria-labelledby="deleteAccountTitle"
        data-open-on-load="{{ $errors->userDeletion->isNotEmpty() ? 'true' : 'false' }}"
        @if($errors->userDeletion->isEmpty()) hidden @endif
    >
        <div class="profile-modal__dialog">
            <form method="post" action="{{ route('profile.destroy') }}" class="profile-form">
                @csrf
                @method('delete')

                <div class="profile-modal__header">
                    <h3 id="deleteAccountTitle" class="profile-modal__title">Confirmar exclusão da conta</h3>
                    <button type="button" class="profile-modal__close" data-profile-modal-close aria-label="Fechar">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>

                <p class="profile-card__description">
                    Digite sua senha atual para confirmar que deseja excluir permanentemente sua conta e todos os seus dados.
                </p>

                <div class="profile-field">
                    <label for="delete_account_password">Senha atual</label>
                    <input
                        id="delete_account_password"
                        name="password"
                        type="password"
                        placeholder="Digite sua senha"
                        autocomplete="current-password"
                        required
                    >
                    @foreach ($errors->userDeletion->get('password') as $message)
                        <p class="profile-error" role="alert">{{ $message }}</p>
                    @endforeach
                </div>

                <div class="profile-modal__actions">
                    <button type="button" class="profile-btn profile-btn--secondary" data-profile-modal-close>
                        Cancelar
                    </button>
                    <button type="submit" class="profile-btn profile-btn--danger">
                        Confirmar exclusão
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>
