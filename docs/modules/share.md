# Módulo: Compartilhamento de Imagem (Share)

## Arquivos principais
- Controller: `app/Http/Controllers/ShareController.php`
- Views: `resources/views/filmes/share.blade.php` (editor/preview), `resources/views/filmes/share-render.blade.php` (HTML renderizado para captura)
- JS: `resources/js/pages/share.js`
- CSS base/temas:
  - `resources/css/pages/share.css`
  - `resources/css/pages/shareThemes/share-{base,layout,variables,themes}.css`
  - `resources/css/pages/shareThemes/themes/*.css` (10 temas: `amber-gold`, `crimson-velvet`, `custom-canvas`, `deep-blue`, `emerald-night`, `full-poster`, `golden-hour`, `movie-backdrop`, `noir`, `quiet-light`)

## Como funciona a geração (diferente do resto do app)
1. O preview (`GET /filmes/{id}/share`) usa o mesmo markup interno do `#share-preview` e alterna classes `theme-{slug}` via `share.js`.
2. Ao gerar (`POST /filmes/{id}/share-image`), `ShareController::generate()`:
   - Renderiza `filmes.share-render` com todos os parâmetros do editor (`theme`, `custom_backdrop_url`, `custom_poster_url`, `custom_logo_url`, `title_style` (`logo`/`text`), `poster_x/y/scale`, `title_x/y/scale`, `rating_scale`, `bg_blur`, `bg_brightness`, `bg_type`, `show_title`, `show_rating`, `show_palette`, `rating_style`).
   - Busca logos oficiais via `TMDBService::getMovieLogos()` e endpoint autenticado `GET /tmdb/movie/{tmdb_id}/logos` (usado no seletor modal `ArtworkSelector` com `type: 'logo'`).
   - **Concatena os arquivos CSS brutos do disco** (`share.css`, `share-base.css`, `share-layout.css`, `share-variables.css`, `themes/{$theme}.css`) e injeta inline antes de `</head>` — **NÃO passa pelo Vite**.
   - Captura via `Spatie\Browsershot\Browsershot::html($htmlWithCss)` em `windowSize(540, 960)->deviceScaleFactor(2)` (= `1080x1920`) e salva em `storage/app/public/shares/share_{id}_{timestamp}.png`.
   - Retorna JSON `{ success, url, toast }` (`ToastMessages::shareImageGeneratedPayload()`).

## Armadilhas reais
- **Chrome hardcoded**: `ShareController::generate()` define `->setChromePath('/usr/bin/google-chrome')` (ambiente Linux/VPS). Em Windows local, o generate falhará a menos que o caminho seja configurável ou testado via rota de renderização `GET /filmes/{id}/share-render`.
- **Paridade preview vs render**: qualquer mudança estrutural ou de parâmetro em `share.blade.php` / `share.js` precisa ser espelhada em `share-render.blade.php` e em `ShareController::generate()` + `render()`.
- **Validação de `$theme`**: `$theme` é interpolado no caminho `themes/{$theme}.css`; ao aceitar novos temas, valide contra whitelist.
- **Rota morta**: `routes/web.php` possui `GET /filmes/{id}/share-image -> ShareController@gerarShareImage`, mas o método não existe em `ShareController`.
