# Módulo: TMDB, Discover e Filme do Dia

## Arquivos principais
- Services: `app/Services/TMDBService.php` (atenção ao casing `TMDB`), `app/Services/TmdbMovieMapperService.php`
- Config: `config/services.php` (`TMDB_API_KEY`), `config/discover_collections.php`
- Controllers: `app/Http/Controllers/DiscoverController.php`, `app/Http/Controllers/FilmeDoDiaController.php`
- Views / Assets Discover: `resources/views/discover/*`, `resources/views/components/discover/*`, `resources/css/pages/discover.css`, `resources/js/discover.js`
- Views / Assets Filme do Dia: `resources/views/filmes/filme-do-dia.blade.php`, `resources/js/pages/filmedodia.js`

## `TMDBService` e cache
- Config de imagens carregada em `initConfig()` (cache `tmdb_configuration`, 24h) combinando `poster_sizes` + `backdrop_sizes`.
- Principais TTLs (`Cache::remember` em minutos):
  - `tmdb:search:{slug}:{page}`: 15 min
  - `tmdb:now_playing:{lang}`: 30 min
  - `tmdb:trending:*` e `tmdb:collection:{slug}:{page}:{lang}`: 60 min
  - `tmdb:top_rated:*`, `tmdb:popular:*`, `tmdb:similar:*`: 360 min
  - `tmdb:movie:full:{id}:{lang}`, `tmdb:upcoming:*`, `tmdb:director:*`, `tmdb:genre:movies:*`: 720 min
  - `tmdb:genres:{lang}`: 1440 min
  - `tmdb:v3:movie:{id}:posters` e `backdrops`: 10080 min (7 dias; prioriza imagens sem idioma `null`, depois `pt`/`br`, depois `en`, limite 45)
- `getMovie()` tenta `pt-BR` com fallback automático para `en-US`, trazendo `credits,images`.
- `getResponsiveBackdrop()` devolve `{ mobile_url (w500 poster), desktop_url (w1280 backdrop) }` usado no `<picture>` do hero do Dashboard.

## Discover (`/descobrir` e `/descobrir/colecao/{id}`)
- Para adicionar ou editar coleções editoriais, basta editar `config/discover_collections.php`.
- Tipos suportados por `TMDBService::getPaginatedCollection()`: `trending`, `popular`, `top_rated`, `now_playing`, `upcoming`, `genre`, `discover`.
- Se `{id}` for numérico e não estiver em `discover_collections.php`, `DiscoverController::collection()` trata como ID de gênero da TMDB.
- Paginação infinita: `discover.js` faz `fetch('/descobrir/colecao/{id}?page=N')` com header `X-Requested-With: XMLHttpRequest`; o controller retorna JSON `{ html, page, total_pages }` renderizando `discover.partials.movie-grid-items`.
- `discover.js` usa `sessionStorage` (`discover:selectedMovie`, `discover:collection`) + `[data-movie-id]` para restaurar páginas e rolar até o filme ao voltar.

## Filme do Dia (`/filme-do-dia`)
- Suporta `fonte=biblioteca` (filtra `Filme::doUsuario()->naoAssistidos()` com fallback para toda a biblioteca do usuário em `aleatorios()`) e `fonte=tmdb`.
- **Armadilha real**: `FilmeDoDiaController::aleatorios()` e `sortear()` chamam `$tmdbService->get('discover/movie', $params)`, mas `TMDBService::get()` está declarado como `protected`. Ao mexer nesse fluxo, exponha um método público dedicado em `TMDBService` em vez de chamar `get()` diretamente.
