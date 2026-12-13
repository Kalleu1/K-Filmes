@if(!empty($journey['next_chapter']))
    @php $next = $journey['next_chapter']; @endphp
    <section class="saga-next-stop" aria-label="Próximo capítulo da maratona">
        <div class="saga-next-stop-poster">
            <img src="{{ $next['poster_url'] }}" alt="{{ $next['title'] }}" loading="lazy" decoding="async">
        </div>
        <div class="saga-next-stop-info">
            <div class="saga-next-stop-copy">
                <span class="saga-next-badge">
                    <i class="fa-solid fa-compass" aria-hidden="true"></i>
                    Sua próxima parada · Capítulo {{ $next['roman'] }}
                </span>
                <h2>{{ $next['title'] }}</h2>
                @if(!empty($next['year']))
                    <span class="saga-next-year">Lançamento: {{ $next['year'] }}</span>
                @endif
                @if(!empty($next['overview']))
                    <p>{{ \Illuminate\Support\Str::limit($next['overview'], 220) }}</p>
                @endif
            </div>
            <div class="saga-next-actions">
                <a href="{{ $next['url'] }}" class="saga-cta-btn">
                    <i class="fa-solid fa-film" aria-hidden="true"></i>
                    Explorar capítulo
                </a>
            </div>
        </div>
    </section>
@endif
