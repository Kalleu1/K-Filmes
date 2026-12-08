# Módulo: Filmes, Biblioteca, Mídia e Tema de Cor

## Arquivos principais
- Model / Policy: `app/Models/Filme.php`, `app/Policies/FilmePolicy.php`
- Controller / Requests: `app/Http/Controllers/FilmeController.php`, `app/Http/Requests/SaveTmdbFilmeRequest.php`, `app/Http/Requests/UpdateFilmeRequest.php`
- Services: `app/Services/FilmeBibliotecaService.php`, `app/Services/FilmeMediaService.php`, `app/Services/ColorThemeService.php`
- Views: `resources/views/filmes/{biblioteca,busca,show,show_tmdb,edit}.blade.php`
- JS: `resources/js/pages/{biblioteca,show,showTmdb}.js`, `resources/js/components/poster-selector.js`

## Schema e convenções da tabela `filmes`
- Unicidade composta: `unique(['user_id', 'tmdb_id'])`; FK `user_id -> users.id` (`onDelete('cascade')`).
- Coluna de gênero usada em todo o app: **`genero`** (string separada por vírgula, ex.: `"Ação, Drama"`). A coluna `generos` existe na tabela, mas não é usada.
- `assistido` (`boolean`), `favorito` (`boolean`), `nota` (`decimal(3,1)`), `data_assistida` (`date`), `comentarios` (`text`), `ano_lancamento` (`integer`), `plataforma` (`string`).

## Fluxos importantes
- **Salvar da TMDB (`POST /filmes/tmdb/{tmdb_id}/save`)**: usa `Filme::updateOrCreate(['tmdb_id' => $tmdb_id, 'user_id' => Auth::id()], ...)` mapeado por `TmdbMovieMapperService::mapLocalMovieAttributesFromTmdb()`.
- **Visualização dual (`GET /filmes/{id}`)**:
  - Se `$filme->assistido` for `true` → extrai paleta do backdrop via `ColorThemeService` e renderiza `filmes.show`.
  - Se `false` → renderiza `filmes.show_tmdb`.
- **Autorização**: `FilmePolicy` é descoberta automaticamente pelo Laravel 12 (`AuthServiceProvider` não está em `bootstrap/providers.php`). `view`, `update` e `delete` verificam `$user->id === $filme->user_id`; `viewAny` e `create` retornam `false`.
- **Biblioteca (`GET /biblioteca`)**: filtragem (`assistido`, `favorito`, `genero`, `diretor`, `ano_lancamento`, `nota` com `'none'` para `NULL`, `plataforma`, `q`) e ordenação (`recentes`, `antigos`, `nota_max`, `nota_min`, `nome_az`, `nome_za`, `ano`, `data_assistido`) ficam em `FilmeBibliotecaService::paginateBiblioteca()` (20 por página). `getDashboardStats()` também vive nesse service.

## Mídia e Tema de Cor (armadilhas reais)
- `updatePoster()` salva **URL completa** em `filmes.poster`; `updateBackdrop()` salva o **path relativo TMDB** (`/xxx.jpg`) em `filmes.poster_banner`. Os accessors `Filme::getPosterUrlAttribute()` e `getPosterBannerUrlAttribute()` normalizam ambos os formatos (e paths locais em `storage/`).
- `FilmeMediaService::deleteMovieImages()` chama `Storage::disk('public')->delete(...)` nos campos `poster` e `poster_banner` ao excluir.
- **Armadilha de cache no `ColorThemeService`**: `FilmeController::show()` e `updateBackdrop()` baixam o backdrop temporariamente via `TMDBService::ensureImageSaved()` para `posters_banners/{tmdbId}.jpg`, extraem as cores com GD (`ColorThemeService::extract()`) e removem o arquivo com `@unlink()`. Como a chave de cache é `'color_theme_' . md5($imagePath)` (30 dias) e o nome do arquivo depende só do `tmdbId`, **trocar o backdrop pode retornar a paleta antiga em cache**.
- `FilmeController` passa 5 argumentos para `TMDBService::ensureImageSaved()`, que aceita apenas 4.

## Código legado / incompleto conhecido (não copiar)
- `FilmeController::index()` e `naoAssistidos()` referenciam views inexistentes (`filmes.index`, `filmes.naoAssistidos`).
- `FilmeController::assistidos(Filme $filme)` usa route-model binding em rota sem parâmetro (`/filmes/assistidos`).
- `FilmeController::marcarAssistido()` grava em `$filme->comentario` e `$filme->data_visualizacao` (colunas reais são `comentarios` e `data_assistida`).
- Existem rotas de teste `/test-backdrop-selector` e `/test-poster-selector` em `routes/web.php`.
