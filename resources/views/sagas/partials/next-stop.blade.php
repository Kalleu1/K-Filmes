@if(($journey['watched_count'] ?? 0) > 0 && empty($journey['is_completed']) && !empty($journey['next_chapter']))
    @php $next = $journey['next_chapter']; @endphp
    <section class="saga-continue-section" aria-label="Continuar maratona">
        <a href="{{ $next['url'] }}" class="saga-continue-bar">
            <img
                src="{{ $next['poster_url'] }}"
                alt="{{ $next['title'] }}"
                class="saga-continue-poster"
                loading="lazy"
                decoding="async"
            >
            <div class="saga-continue-copy">
                <span class="saga-continue-kicker">Continuar · Cap. {{ $next['roman'] }}</span>
                <strong class="saga-continue-title">{{ $next['title'] }}</strong>
            </div>
            <span class="saga-continue-action">
                <span>Abrir</span>
                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </span>
        </a>
    </section>
@endif
