@props([
    'filme',
    'colecoes' => collect(),
    'selectedIds' => [],
    'variant' => 'show',
])

@php
    $isTmdb = $variant === 'tmdb';
    $overlayClass = $isTmdb ? 'tmdb-modal-overlay' : 'modal-overlay';
    $contentClass = $isTmdb ? 'tmdb-modal-content' : 'modal-content';
    $headerClass = $isTmdb ? 'tmdb-modal-header' : 'modal-header';
    $titleClass = $isTmdb ? 'tmdb-modal-title' : 'modal-title';
    $closeClass = $isTmdb ? 'tmdb-modal-close' : 'modal-close';
    $bodyClass = $isTmdb ? 'tmdb-modal-body' : 'modal-body';
    $actionsClass = $isTmdb ? 'tmdb-modal-actions' : 'modal-actions';
    $cancelClass = $isTmdb ? 'tmdb-btn-cancel' : 'btn-cancel';
    $saveClass = $isTmdb ? 'tmdb-btn-save' : 'btn-save';
@endphp

<div id="collectionsModal" class="{{ $overlayClass }}">
    <div class="{{ $contentClass }}">
        <div class="{{ $headerClass }}">
            <h2 class="{{ $titleClass }}">Minhas Coleções</h2>
            <button type="button" class="{{ $closeClass }}" data-action="close-modal" aria-label="Fechar modal">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>

        <div class="{{ $bodyClass }}">
            @if($colecoes->isEmpty())
                <div class="collections-modal-empty">
                    <p>Você ainda não criou nenhuma coleção pessoal.</p>
                    <a href="{{ route('colecoes.create') }}" class="collections-modal-new-link">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                        Criar minha primeira coleção
                    </a>
                </div>
            @else
                <form action="{{ route('filmes.colecoes.sync', $filme->id) }}" method="POST" class="collections-checklist-form">
                    @csrf

                    <div class="collections-checklist">
                        @foreach($colecoes as $colecao)
                            <label class="collection-check-item">
                                <input
                                    type="checkbox"
                                    name="colecoes[]"
                                    value="{{ $colecao->id }}"
                                    @checked(in_array($colecao->id, $selectedIds, true))
                                >
                                <span>{{ $colecao->nome }}</span>
                            </label>
                        @endforeach
                    </div>

                    <a href="{{ route('colecoes.create') }}" class="collections-modal-new-link">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                        Nova coleção
                    </a>

                    <div class="{{ $actionsClass }}">
                        <button type="button" class="{{ $cancelClass }}" data-action="close-modal">Cancelar</button>
                        <button type="submit" class="{{ $saveClass }}">Salvar Coleções</button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</div>
