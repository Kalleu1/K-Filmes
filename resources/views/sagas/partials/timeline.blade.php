@if(!empty($journey['chapters']))
    <section class="saga-timeline-section">
        <div class="saga-section-heading">
            <h2>Capítulos da Jornada</h2>
            <p>Os capítulos concluídos permanecem acesos com a sua memória; os próximos aguardam na névoa.</p>
        </div>

        <div class="saga-timeline">
            <div class="saga-timeline-rail" aria-hidden="true">
                <div class="saga-timeline-rail-fill"></div>
            </div>

            @foreach($journey['chapters'] as $chapter)
                <article class="saga-chapter-item saga-chapter-item--{{ $chapter['state'] }}">
                    <div class="saga-chapter-marker" aria-hidden="true">
                        <span>{{ $chapter['roman'] }}</span>
                    </div>

                    <a href="{{ $chapter['url'] }}" class="saga-chapter-card">
                        <div class="saga-chapter-poster">
                            <img src="{{ $chapter['poster_url'] }}" alt="{{ $chapter['title'] }}" loading="lazy" decoding="async">
                            @if($chapter['watched'])
                                <span class="saga-chapter-chip saga-chapter-chip--watched">
                                    <i class="fa-solid fa-check" aria-hidden="true"></i> Visto
                                </span>
                            @elseif($chapter['is_next'])
                                <span class="saga-chapter-chip saga-chapter-chip--next">
                                    Próximo
                                </span>
                            @else
                                <span class="saga-chapter-chip saga-chapter-chip--locked">
                                    <i class="fa-solid fa-smog" aria-hidden="true"></i> Por vir
                                </span>
                            @endif
                        </div>

                        <div class="saga-chapter-meta">
                            <div class="saga-chapter-top">
                                <span class="saga-chapter-num">Capítulo {{ $chapter['roman'] }} @if($chapter['year'])· {{ $chapter['year'] }}@endif</span>
                                @if($chapter['rating'] !== null)
                                    <span class="saga-chapter-rating">★ {{ number_format($chapter['rating'], 1, ',', '.') }}</span>
                                @endif
                            </div>

                            <h3>{{ $chapter['title'] }}</h3>

                            @if(!empty($chapter['comment']))
                                <blockquote class="saga-chapter-quote">“{{ \Illuminate\Support\Str::limit($chapter['comment'], 120) }}”</blockquote>
                            @elseif(!empty($chapter['overview']))
                                <p class="saga-chapter-overview">{{ \Illuminate\Support\Str::limit($chapter['overview'], 145) }}</p>
                            @endif

                            @if(!empty($chapter['watched_date']))
                                <span class="saga-chapter-date">
                                    <i class="fa-regular fa-calendar-check" aria-hidden="true"></i>
                                    Assistido em {{ $chapter['watched_date'] }}
                                </span>
                            @endif
                        </div>

                        <span class="saga-chapter-chevron" aria-hidden="true">
                            <i class="fa-solid fa-chevron-right"></i>
                        </span>
                    </a>
                </article>
            @endforeach
        </div>
    </section>
@endif
