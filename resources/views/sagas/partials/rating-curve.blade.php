@if(!empty($journey['rating_curve']))
    @php
        $curve = $journey['rating_curve'];
        $points = $curve['points'] ?? [];
        $bestRoman = $journey['best_chapter']['roman'] ?? null;
        $initialPoint = collect($points)->firstWhere('roman', $bestRoman) ?? ($points[count($points) - 1] ?? null);
        $isWideCurve = count($points) >= 5;
    @endphp
    <section class="saga-curve-section" aria-labelledby="saga-curve-heading" data-saga-curve>
        <div class="saga-section-heading">
            <h2 id="saga-curve-heading">Curva das Suas Avaliações</h2>
            @if(!empty($journey['best_chapter']))
                <p>Seu ápice nesta saga foi <strong>{{ $journey['best_chapter']['title'] }}</strong> (nota {{ number_format($journey['best_chapter']['rating'], 1, ',', '.') }}). Toque ou navegue pelos pontos para inspecionar cada capítulo.</p>
            @endif
        </div>

        <div class="saga-curve-card">
            @if($initialPoint)
                <div class="saga-curve-inspector" data-curve-inspector aria-live="polite" aria-atomic="true">
                    <span class="saga-curve-inspector-chapter" data-curve-inspector-roman>
                        Capítulo {{ $initialPoint['roman'] }}
                    </span>
                    <strong class="saga-curve-inspector-title" data-curve-inspector-title>
                        {{ $initialPoint['title'] }}@if(!empty($initialPoint['year'])) ({{ $initialPoint['year'] }})@endif
                    </strong>
                    <span class="saga-curve-inspector-rating" data-curve-inspector-rating>
                        <i class="fa-solid fa-star" aria-hidden="true"></i>
                        <span data-curve-inspector-rating-value>{{ $initialPoint['rating'] }}</span>
                    </span>
                </div>
            @endif

            <div class="saga-curve-scroll-wrap{{ $isWideCurve ? ' is-wide' : '' }}" data-curve-scroll-wrap>
                <div class="saga-curve-scroll{{ $isWideCurve ? ' saga-curve-scroll--wide' : '' }}" data-curve-scroll>
                    <svg viewBox="0 0 {{ $curve['width'] }} {{ $curve['height'] }}" class="saga-curve-svg" role="group" aria-label="Gráfico interativo de evolução das notas na saga">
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

                        @foreach($points as $pt)
                            @php
                                $isSelected = $initialPoint && $pt['roman'] === $initialPoint['roman'];
                                $titleWithYear = $pt['title'] . (!empty($pt['year']) ? " ({$pt['year']})" : '');
                            @endphp
                            <g
                                class="saga-curve-point{{ $isSelected ? ' is-selected' : '' }}"
                                tabindex="0"
                                role="button"
                                aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                                aria-label="Capítulo {{ $pt['roman'] }}: {{ $titleWithYear }}, nota {{ $pt['rating'] }}"
                                data-curve-point
                                data-roman="Capítulo {{ $pt['roman'] }}"
                                data-title="{{ $titleWithYear }}"
                                data-rating="{{ $pt['rating'] }}"
                            >
                                <title>Capítulo {{ $pt['roman'] }} — {{ $titleWithYear }}: ★ {{ $pt['rating'] }}</title>
                                <circle
                                    cx="{{ $pt['x'] }}"
                                    cy="{{ $pt['y'] }}"
                                    r="16"
                                    fill="transparent"
                                />
                                <circle
                                    class="saga-curve-point-halo"
                                    cx="{{ $pt['x'] }}"
                                    cy="{{ $pt['y'] }}"
                                    r="9"
                                />
                                <circle
                                    class="saga-curve-point-dot"
                                    cx="{{ $pt['x'] }}"
                                    cy="{{ $pt['y'] }}"
                                    r="5"
                                    fill="#0c0d12"
                                    stroke="rgb({{ $saga['theme_accent_rgb'] }})"
                                    stroke-width="2.5"
                                />
                                <text
                                    x="{{ $pt['x'] }}"
                                    y="{{ max(14, $pt['y'] - 11) }}"
                                    text-anchor="middle"
                                    class="saga-curve-label"
                                >{{ $pt['rating'] }}</text>
                                <text
                                    x="{{ $pt['x'] }}"
                                    y="{{ $curve['height'] - 2 }}"
                                    text-anchor="middle"
                                    class="saga-curve-roman"
                                >{{ $pt['roman'] }}</text>
                            </g>
                        @endforeach
                    </svg>
                </div>
            </div>

            <ul class="saga-sr-title" aria-label="Resumo textual das notas por capítulo">
                @foreach($points as $pt)
                    <li>Capítulo {{ $pt['roman'] }} — {{ $pt['title'] }}: nota {{ $pt['rating'] }}</li>
                @endforeach
            </ul>
        </div>
    </section>
@endif
