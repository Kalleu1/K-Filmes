@extends('layouts.base')

@section('content')
<div class="palette-lab-page">
    <header class="palette-lab-header">
        <div>
            <span class="palette-lab-eyebrow">Ambiente Local · Diagnóstico</span>
            <h1 class="palette-lab-title">Palette Lab — Comparativo v2 vs v3</h1>
            <p class="palette-lab-subtitle">
                Compare visualmente o extrator antigo (RGB exato) com o novo motor v3 (quantização + HSL + contraste WCAG) nos filmes da sua biblioteca.
            </p>
        </div>

        <form method="GET" action="{{ route('dev.palette-lab') }}" class="palette-lab-controls">
            <label class="palette-lab-field">
                <span>Origem</span>
                <select name="source">
                    <option value="backdrop" @selected($source === 'backdrop')>Backdrop (w300)</option>
                    <option value="poster" @selected($source === 'poster')>Pôster (w154)</option>
                </select>
            </label>

            <label class="palette-lab-field">
                <span>Quantidade</span>
                <select name="limit">
                    @foreach([6, 12, 18, 24] as $opt)
                        <option value="{{ $opt }}" @selected($limit === $opt)>{{ $opt }} filmes</option>
                    @endforeach
                </select>
            </label>

            <button type="submit" class="palette-lab-btn">Atualizar</button>
        </form>
    </header>

    @if(empty($samples))
        <div class="palette-lab-empty">
            Nenhum filme com TMDB encontrado na sua biblioteca para testar.
        </div>
    @else
        <div class="palette-lab-grid">
            @foreach($samples as $sample)
                @php
                    $filme = $sample['filme'];
                    $v2 = $sample['v2'];
                    $v3 = $sample['v3'];
                @endphp

                <article
                    class="palette-lab-card"
                    style="
                        --lab-primary: {{ $v3['primary'] }};
                        --lab-secondary: {{ $v3['secondary'] }};
                        --lab-dark: {{ $v3['dark'] }};
                        --lab-muted: {{ $v3['muted'] }};
                        --lab-on-primary: {{ $v3['on_primary'] }};
                    "
                >
                    <div class="palette-lab-media">
                        @if($sample['preview_url'])
                            <img src="{{ $sample['preview_url'] }}" alt="{{ $filme->nome }}" loading="lazy">
                        @else
                            <div class="palette-lab-no-img">Sem imagem</div>
                        @endif

                        <div class="palette-lab-media-overlay">
                            <a href="{{ route('filmes.show', $filme->id) }}" class="palette-lab-movie-name">
                                {{ $filme->nome }}
                            </a>
                            <span class="palette-lab-badge">
                                {{ $v3['is_monochrome'] ? 'Noir / P&B' : 'Hue ' . $v3['hue'] . '°' }}
                                · WCAG {{ number_format($v3['contrast_ratio'], 1) }}:1
                            </span>
                        </div>
                    </div>

                    <div class="palette-lab-body">
                        <div class="palette-lab-row">
                            <div class="palette-lab-row-head">
                                <strong>v2 (Legado)</strong>
                                <span>{{ number_format($sample['v2_ms'], 2) }} ms</span>
                            </div>
                            <div class="palette-lab-chips">
                                <span class="palette-chip" style="background: rgb({{ $v2['primary'] }});">
                                    <span>Primary</span>
                                </span>
                                <span class="palette-chip" style="background: rgb({{ $v2['secondary'] }});">
                                    <span>Secondary</span>
                                </span>
                            </div>
                        </div>

                        <div class="palette-lab-row">
                            <div class="palette-lab-row-head">
                                <strong>v3 (Semântico)</strong>
                                <span>{{ number_format($sample['v3_ms'], 2) }} ms</span>
                            </div>
                            <div class="palette-lab-chips palette-lab-chips--v3">
                                <span class="palette-chip" style="background: rgb({{ $v3['primary'] }}); color: rgb({{ $v3['on_primary'] }});">
                                    <span>Primary</span>
                                </span>
                                <span class="palette-chip" style="background: rgb({{ $v3['secondary'] }});">
                                    <span>Secondary</span>
                                </span>
                                <span class="palette-chip" style="background: rgb({{ $v3['muted'] }});">
                                    <span>Muted</span>
                                </span>
                                <span class="palette-chip" style="background: rgb({{ $v3['dark'] }});">
                                    <span>Dark</span>
                                </span>
                            </div>
                        </div>

                        <div class="palette-lab-swatches">
                            <span class="palette-lab-swatches-label">Swatches</span>
                            <div class="palette-lab-dots">
                                @foreach($v3['swatches'] as $swatch)
                                    <span
                                        class="palette-dot"
                                        style="background: rgb({{ $swatch }});"
                                        title="rgb({{ $swatch }})"
                                    ></span>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
@endsection
