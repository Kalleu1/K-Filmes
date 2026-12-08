@extends('layouts.base')

@section('header')
    @include('components.header')
@endsection

@section('content')
<main class="collections-page collections-form-page">
    <div class="collections-container">
        <div class="collections-topbar">
            <x-back-button context="icon" href="{{ route('colecoes.index') }}" />
        </div>

        <section class="collection-form-card">
            <header class="collection-form-card__header">
                <p class="collections-eyebrow">Nova curadoria</p>
                <h1>Criar coleção</h1>
                <p>Organize filmes da sua biblioteca por tema, humor ou ocasião.</p>
            </header>

            <form method="POST" action="{{ route('colecoes.store') }}" class="collection-form">
                @csrf

                <div class="collection-field">
                    <label for="nome">Nome da coleção</label>
                    <input
                        id="nome"
                        name="nome"
                        type="text"
                        value="{{ old('nome') }}"
                        placeholder="Ex.: Clássicos de ficção científica"
                        required
                        maxlength="255"
                        autofocus
                    >
                    @error('nome')
                        <p class="collection-field-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="collection-field">
                    <label for="descricao">Descrição (opcional)</label>
                    <textarea
                        id="descricao"
                        name="descricao"
                        rows="4"
                        maxlength="5000"
                        placeholder="O que une os filmes desta seleção?"
                    >{{ old('descricao') }}</textarea>
                    @error('descricao')
                        <p class="collection-field-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="collection-form-actions">
                    <a href="{{ route('colecoes.index') }}" class="collections-action collections-action--secondary">Cancelar</a>
                    <button type="submit" class="collections-action">Salvar coleção</button>
                </div>
            </form>
        </section>
    </div>
</main>
@endsection
