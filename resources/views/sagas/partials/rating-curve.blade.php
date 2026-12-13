@if(!empty($journey['rating_curve']))
    @php $curve = $journey['rating_curve']; @endphp
    <section class="saga-curve-section">
        <div class="saga-section-heading">
            <h2>Curva das Suas Avaliações</h2>
            @if(!empty($journey['best_chapter']))
                <p>Seu ápice nesta saga foi <strong>{{ $journey['best_chapter']['title'] }}</strong> (nota {{ number_format($journey['best_chapter']['rating'], 1, ',', '.') }}).</p>
            @endif
        </div>

        <div class="saga-curve-card">
            <div class="saga-curve-scroll{{ count($curve['points'] ?? []) >= 5 ? ' saga-curve-scroll--wide' : '' }}">
                <svg viewBox="0 0 {{ $curve['width'] }} {{ $curve['height'] }}" class="saga-curve-svg" role="img" aria-label="Gráfico de evolução das notas na saga">
                <defs>
                    <linearGradient id="sagaCurveGrad" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="rgb({{ $saga['theme_accent_rgb'] }})" stop-opacity="0.38" />
                        <stop offset="100%" stop-color="rgb({{ $saga['theme_accent_rgb'] }})" stop-opacity="0.0" />
                    </linearGradient>
                </defs>

                <polygon points="{{ $curve['area'] }}" fill="url(#sagaCurveGrad)" />
                <polyline
                    points="{{ $curve['polyline'] }}"
                    fill="none"
                    stroke="rgb({{ $saga['theme_accent_rgb'] }})"
                    stroke-width="3"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                />

                @foreach($curve['points'] as $pt)
                    <circle
                        cx="{{ $pt['x'] }}"
                        cy="{{ $pt['y'] }}"
                        r="5"
                        fill="#0c0d12"
                        stroke="rgb({{ $saga['theme_accent_rgb'] }})"
                        stroke-width="2.5"
                    />
                    <text
                        x="{{ $pt['x'] }}"
                        y="{{ max(14, $pt['y'] - 10) }}"
                        text-anchor="middle"
                        class="saga-curve-label"
                    >{{ $pt['rating'] }}</text>
                    <text
                        x="{{ $pt['x'] }}"
                        y="{{ $curve['height'] - 2 }}"
                        text-anchor="middle"
                        class="saga-curve-roman"
                    >{{ $pt['roman'] }}</text>
                @endforeach
                </svg>
            </div>
        </div>
    </section>
@endif
