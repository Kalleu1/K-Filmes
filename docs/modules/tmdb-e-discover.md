# Módulo: TMDB, Discover e Filme do Dia

## Arquivos principais
- Services: `app/Services/TMDBService.php` (atenção ao casing `TMDB`), `app/Services/TmdbMovieMapperService.php`, `app/Services/RecomendacaoPessoalService.php`, `app/Services/OMDbService.php`
- Config: `config/services.php` (`TMDB_API_KEY`, `OMDB_API_KEY`), `config/discover_collections.php`
- Controllers: `app/Http/Controllers/DiscoverController.php`, `app/Http/Controllers/FilmeDoDiaController.php`, `app/Http/Controllers/DashboardController.php`
- Views / Assets Discover: `resources/views/discover/*`, `resources/views/components/discover/*`, `resources/css/pages/discover.css`, `resources/js/discover.js`
- Views / Assets Filme do Dia: `resources/views/filmes/filme-do-dia.blade.php`, `resources/js/pages/filmedodia.js`

## `TMDBService` e cache
- Config de imagens carregada em `initConfig()` (cache `tmdb_configuration`, 24h) combinando `poster_sizes` + `backdrop_sizes`.
- Principais TTLs (`Cache::remember` em minutos):
  - `tmdb:search:{slug}:{page}`: 15 min
  - `tmdb:now_playing:{lang}`: 30 min
  - `tmdb:trending:*` e `tmdb:collection:{slug}:{page}:{lang}`: 60 min
  - `tmdb:top_rated:*`, `tmdb:popular:*`, `tmdb:similar:*`: 360 min
  - `tmdb:movie:v3:{id}:{lang}`, `tmdb:upcoming:*`, `tmdb:director:*`, `tmdb:genre:movies:*`: 720 min (inclui `imdb_id`)
  - `omdb:ratings:v1:{imdb_id}`: 14 dias para respostas válidas (`imdb` e `rotten_tomatoes`, sem Metacritic) e 24h quando não encontrado, usado em `filmes/show_tmdb` no lugar da nota circular da TMDB.
  - `tmdb:genres:{lang}`: 1440 min
  - `tmdb:recommendations:v1:{id}:{lang}`: 360 min (6h; compartilhado entre `getRecommendedMovies()` com fallback opcional para `/similar` e `getRecommendedMoviesBatch()` via `Http::pool`)
  - `tmdb:v3:movie:{id}:posters` e `backdrops`: 10080 min (7 dias; prioriza imagens sem idioma `null`, depois `pt`/`br`, depois `en`, limite 45)
- `RecomendacaoPessoalService::getDailyRecommendations()` cruza a biblioteca isolada por usuário com `getRecommendedMoviesBatch()`, rotacionando sementes bem avaliadas/favoritas por dia (`personal_daily_picks:v1:user:{id}:{date}:{signature}`, 6h) para exibir a faixa **Escolhidos do dia para você** no Dashboard e no Discover, além de calcular afinidade em `show_tmdb` sem requisições extras não cacheadas.
- `getMovie()` tenta `pt-BR` com fallback automático para `en-US`, trazendo `credits,images`.
- `getResponsiveBackdrop()` devolve `{ mobile_url (w500 poster), desktop_url (w1280 backdrop) }` usado no `<picture>` do hero do Dashboard.

## Discover (`/descobrir` e `/descobrir/colecao/{id}`)
- Para adicionar ou editar coleções editoriais e provedores de streaming BR, edite `config/discover_collections.php`.
- Coleções com `'rotate_pages' => [min, max]` rotacionam automaticamente a página base e embaralham de forma determinística por usuário/dia/seed (`?seed=N` via botão *Renovar sugestões*), priorizando filmes não assistidos e deduplicando títulos já exibidos nas faixas anteriores.
- Tipos suportados por `TMDBService::getPaginatedCollection()`: `trending`, `popular`, `top_rated`, `now_playing`, `upcoming`, `genre`, `discover` (além de slugs `streaming-{key}` resolvidos para `watch_region=BR` e IDs numéricos de gênero).
- `collection()` aceita `sort` (`default`, `popularity.desc`, `vote_average.desc`, `primary_release_date.desc`) e `hide_watched=1`; `discover.js` também persiste `Ocultar assistidos` em `localStorage` na index e limita `restorePages()` a no máximo 5 páginas.
- Paginação infinita: `discover.js` faz `fetch('/descobrir/colecao/{id}?page=N...')` com header `X-Requested-With: XMLHttpRequest`; o controller retorna JSON `{ html, page, total_pages }` renderizando `discover.partials.movie-grid-items`.
- `discover.js` usa `sessionStorage` (`discover:selectedMovie`, `discover:collection`, `discover:sectionKey`) + `[data-movie-id]` para restaurar páginas e rolar até a seção/filme exatos ao voltar.

## Filme do Dia (`/filme-do-dia`)
- Suporta `fonte=biblioteca` (filtra `Filme::doUsuario()->naoAssistidos()` com fallback para toda a biblioteca do usuário em `aleatorios()`) e `fonte=tmdb`.
- **Armadilha real**: `FilmeDoDiaController::aleatorios()` e `sortear()` chamam `$tmdbService->get('discover/movie', $params)`, mas `TMDBService::get()` está declarado como `protected`. Ao mexer nesse fluxo, exponha um método público dedicado em `TMDBService` em vez de chamar `get()` diretamente.
