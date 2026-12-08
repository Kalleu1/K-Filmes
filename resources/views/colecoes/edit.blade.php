@extends('layouts.base')

@section('header')
    @include('components.header')
@endsection

@section('content')
<main class="collections-page collections-form-page">
    <div class="collections-container">
        <div class="collections-topbar">
            <x-back-button context="icon" href="{{ route('colecoes.show', $colecao) }}" />
        </div>

        <section class="collection-form-card">
            <header class="collection-form-card__header">
                <p class="collections-eyebrow">Curadoria pessoal</p>
                <h1>Editar coleção</h1>
                <p>Atualize o nome ou a descrição de "{{ $colecao->nome }}".</p>
            </header>

            <form method="POST" action="{{ route('colecoes.update', $colecao) }}" class="collection-form">
                @csrf
                @method('PUT')

                <div class="collection-field">
                    <label for="nome">Nome da coleção</label>
                    <input
                        id="nome"
                        name="nome"
                        type="text"
                        value="{{ old('nome', $colecao->nome) }}"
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
                    >{{ old('descricao', $colecao->descricao) }}</textarea>
                    @error('descricao')
                        <p class="collection-field-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="collection-form-actions">
                    <a href="{{ route('colecoes.show', $colecao) }}" class="collections-action collections-action--secondary">Cancelar</a>
                    <button type="submit" class="collections-action">Salvar alterações</button>
                </div>
            </form>
        </section>
    </div>
</main>
@endsection
