@php
    $movieId = '';
    $libraryStatus = null;
    if (isset($filme)) {
        if (is_object($filme)) {
            $movieId = $filme->tmdb_id ?? $filme->id ?? '';
            $libraryStatus = $filme->library_status ?? null;
        } elseif (is_array($filme)) {
            $movieId = $filme['tmdb_id'] ?? $filme['id'] ?? '';
            $libraryStatus = $filme['library_status'] ?? null;
        }
    }

    $cardHref = '#';
    if (isset($filme->id)) {
        $cardHref = route('filmes.show', $filme->id);
    } elseif (is_array($libraryStatus) && !empty($libraryStatus['assistido']) && !empty($libraryStatus['id'])) {
        $cardHref = route('filmes.show', $libraryStatus['id']);
    } elseif (isset($filme->tmdb_id)) {
        $cardHref = route('filmes.showTmdb', $filme->tmdb_id);
    }

    $cardAccentRgb = null;
    if ($filme instanceof \App\Models\Filme && is_array($filme->color_palette) && isset($filme->color_palette['primary'])) {
        $cardAccentRgb = $filme->resolved_color_theme['primary'] ?? null;
    }
@endphp
<div
    class="filme-card {{ $cardAccentRgb ? 'filme-card--has-accent' : '' }}"
    data-movie-id="{{ $movieId }}"
    data-watched="{{ (!empty($libraryStatus['assistido'])) ? '1' : '0' }}"
    @if($cardAccentRgb) style="--card-accent-rgb: {{ $cardAccentRgb }};" @endif
> {{-- Poster --}}

    @if(in_array('poster', $campos))
        @if(is_array($libraryStatus))
            @if(!empty($libraryStatus['assistido']))
                <span class="library-status-badge library-status-badge--watched" title="Assistido">
                    <i class="fa-solid fa-check" aria-hidden="true"></i>
                    @if($libraryStatus['nota'] !== null)
                        <span>{{ number_format($libraryStatus['nota'], 1) }}</span>
                    @endif
                </span>
            @else
                <span class="library-status-badge library-status-badge--saved" title="Na sua biblioteca">
                    <i class="fa-solid fa-bookmark" aria-hidden="true"></i>
                </span>
            @endif
        @endif

        <a href="{{ $cardHref }}">
            <img 
                src="{{ $filme->poster_url ?? asset('imgs/poster-placeholder.svg') }}" 
                alt="{{ $filme->nome ?? 'Sem título' }}" 
                class="filme-poster"
                loading="lazy"
                decoding="async"
            >
        </a>

    @endif


    {{-- Nome --}}
    @if(in_array('nome', $campos))
        <h3 class="filme-titulo">{{ $filme->nome ?? 'Sem título' }}</h3>
    @endif

    {{-- Ano --}}
    @if(in_array('ano', $campos))
        <p class="filme-ano">{{ $filme->ano ?? '-' }}</p>
    @endif

    {{-- Nota --}}
    @if(in_array('nota', $campos) && isset($filme->nota))
        <p><i class="fa-solid fa-star" aria-hidden="true"></i> Nota: {{ $filme->nota }}/10</p>
    @endif

    {{-- Diretor --}}
    @if(in_array('diretor', $campos) && isset($filme->diretor))
        <p><i class="fa-solid fa-film" aria-hidden="true"></i> Diretor: {{ $filme->diretor }}</p>
    @endif

    {{-- Gênero --}}
    @if(in_array('genero', $campos) && isset($filme->genero))
        <p><i class="fa-solid fa-masks-theater" aria-hidden="true"></i> Gênero: {{ $filme->genero }}</p>
    @endif

    {{-- Plataforma --}}
    @if(in_array('plataforma', $campos) && isset($filme->plataforma))
        <p><i class="fa-solid fa-tv" aria-hidden="true"></i> Assistido em: {{ $filme->plataforma }}</p>
    @endif

    {{-- Comentários --}}
    @if(in_array('comentarios', $campos) && isset($filme->comentarios))
        <p class="comentarios"><i class="fa-solid fa-comment" aria-hidden="true"></i> "{{ $filme->comentarios }}"</p>
    @endif

    {{-- Data assistida --}}
    @if(in_array('data_assistida', $campos) && isset($filme->data_assistida))
        <small><i class="fa-solid fa-calendar" aria-hidden="true"></i> Assistido em {{ \Carbon\Carbon::parse($filme->data_assistida)->format('d/m/Y') }}</small>
    @endif
</div>