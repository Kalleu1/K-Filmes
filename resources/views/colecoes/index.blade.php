@extends('layouts.base')

@section('header')
    @include('components.header')
@endsection

@section('content')
<main class="collections-page collections-index-page">
    <div class="collections-container">
        <div class="collections-topbar">
            <x-back-button context="icon" href="{{ route('dashboard') }}" />
        </div>

        <header class="collections-list-header">
            <div>
                <p class="collections-eyebrow">Sua curadoria</p>
                <h1>Minhas coleções</h1>
                <p>Reúna filmes para cada momento, tema ou história.</p>
            </div>
            <a href="{{ route('colecoes.create') }}" class="collections-action">Criar coleção</a>
        </header>

        @if(session('success'))
            <div class="collections-feedback">{{ session('success') }}</div>
        @endif

        @if($colecoes->isEmpty())
            <div class="collections-empty">
                <span class="collections-empty__icon">✦</span>
                <h2>Você ainda não tem coleções</h2>
                <p>Crie uma coleção para organizar os filmes da sua biblioteca.</p>
                <a href="{{ route('colecoes.create') }}" class="collections-action">Criar minha primeira coleção</a>
            </div>
        @else
            <div class="collections-gallery">
                @foreach($colecoes as $colecao)
                    @php
                        $capa = $colecao->filmes->first(function ($filme) {
                            return $filme->poster_banner || $filme->poster;
                        });
                        $colecaoColors = $colecao->filmes
                            ->filter(fn ($f) => is_array($f->color_palette) && isset($f->color_palette['primary']))
                            ->map(fn ($f) => $f->resolved_color_theme['primary'])
                            ->unique()
                            ->take(4)
                            ->values()
                            ->all();
                        $c1 = $colecaoColors[0] ?? '186,192,202';
                        $c2 = $colecaoColors[1] ?? $c1;
                    @endphp
                    <a
                        href="{{ route('colecoes.show', $colecao) }}"
                        class="collection-tile {{ !empty($colecaoColors) ? 'collection-tile--tinted' : '' }}"
                        style="--collection-accent-1: {{ $c1 }}; --collection-accent-2: {{ $c2 }};"
                    >
                        <div class="collection-tile__cover">
                            @if($capa)
                                <img src="{{ $capa->poster_banner_url ?: $capa->poster_url }}" alt="">
                            @else
                                <span class="collection-tile__placeholder">✦</span>
                            @endif
                            <span class="collection-tile__count">{{ $colecao->filmes_count }} {{ $colecao->filmes_count === 1 ? 'filme' : 'filmes' }}</span>
                        </div>
                        <div class="collection-tile__details">
                            <h2>{{ $colecao->nome }}</h2>
                            <p>{{ $colecao->descricao ?: 'Coleção pessoal' }}</p>
                            @if(!empty($colecaoColors))
                                <div class="collection-palette-dots" aria-hidden="true">
                                    @foreach($colecaoColors as $dotRgb)
                                        <span class="collection-palette-dot" style="background: rgb({{ $dotRgb }});"></span>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</main>
@endsection
