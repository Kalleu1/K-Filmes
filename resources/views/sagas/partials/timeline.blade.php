@if(!empty($journey['chapters']))
    <section class="saga-timeline-section" aria-labelledby="saga-timeline-heading">
        <div class="saga-section-heading">
            <h2 id="saga-timeline-heading">Capítulos</h2>
        </div>

        <div class="saga-timeline-wrap">
            <div class="saga-timeline-rail" aria-hidden="true">
                <div class="saga-timeline-rail-fill"></div>
            </div>

            <ol class="saga-timeline" aria-label="Ordem dos capítulos da saga">
                @foreach($journey['chapters'] as $chapter)
                    <li id="saga-capitulo-{{ $chapter['index'] }}" class="saga-chapter-item saga-chapter-item--{{ $chapter['state'] }}">
                        <div class="saga-chapter-marker" aria-hidden="true">
                            <span>{{ $chapter['roman'] }}</span>
                        </div>

                        <a href="{{ $chapter['url'] }}" class="saga-chapter-card">
                            <div class="saga-chapter-poster">
                                <img src="{{ $chapter['poster_url'] }}" alt="{{ $chapter['title'] }}" loading="lazy" decoding="async">
                            </div>

                            <div class="saga-chapter-meta">
                                <h3>{{ $chapter['title'] }}</h3>

                                <div class="saga-chapter-sub">
                                    @if(!empty($chapter['year']))
                                        <span>{{ $chapter['year'] }}</span>
                                    @endif

                                    @if($chapter['watched'])
                                        <span class="saga-chapter-status saga-chapter-status--watched">
                                            <i class="fa-solid fa-check" aria-hidden="true"></i>
                                            {{ !empty($chapter['watched_date']) ? $chapter['watched_date'] : 'Visto' }}
                                        </span>
                                    @elseif($chapter['is_next'])
                                        <span class="saga-chapter-status saga-chapter-status--next">Próximo</span>
                                    @endif
                                </div>

                                @if(!empty($chapter['comment']))
                                    <p class="saga-chapter-quote" title="{{ $chapter['comment'] }}">“{{ $chapter['comment'] }}”</p>
                                @endif
                            </div>

                            <div class="saga-chapter-end">
                                @if($chapter['rating'] !== null)
                                    <span class="saga-chapter-rating" aria-label="Sua nota: {{ number_format($chapter['rating'], 1, ',', '.') }}">
                                        <i class="fa-solid fa-star" aria-hidden="true"></i> {{ number_format($chapter['rating'], 1, ',', '.') }}
                                    </span>
                                @endif
                                <span class="saga-chapter-chevron" aria-hidden="true">
                                    <i class="fa-solid fa-chevron-right"></i>
                                </span>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>
@endif
