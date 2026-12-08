# Frontend, Layouts, Assets e UI

## Layouts
- `resources/views/layouts/base.blade.php`: layout oficial do K-Filmes. Carrega `@vite('resources/css/app.css')`, `@vite(['resources/js/app.js'])`, `@stack('styles')`, `@stack('scripts')`, Google Fonts (`Varela Round`, `Outfit`), Font Awesome `6.5.1`, `components.bottom-nav` (quando `@auth`) e `components.toast`. Aceita `$slot` ou `@section('content')`.
- `resources/views/layouts/auth.blade.php`: estende `layouts.base` para telas de login/registro.
- `resources/views/layouts/app.blade.php` / `guest.blade.php`: herança Breeze (usado em `profile/*`).

## CSS e Vite
- `vite.config.js` compila **4 entradas**:
  1. `resources/css/app.css` (importa `base.css`, `layout.css`, `components/*` e `pages/*`, **exceto** `discover.css` e `shareThemes/*`)
  2. `resources/js/app.js`
  3. `resources/css/pages/discover.css` (carregado via `@push('styles')` nas views de Discover)
  4. `resources/js/discover.js` (carregado via `@push('scripts')` nas views de Discover)
- Tokens globais em `resources/css/base.css` (`:root`), incluindo variáveis dinâmicas de cor predominante `--accent-rgb` e `--accent-secondary-rgb` (sobrescritas inline em `filmes/show.blade.php`).
- Novo CSS de página precisa ser importado em `resources/css/app.css` **ou** adicionado em `vite.config.js` + `@push('styles')`.

## JavaScript
- `resources/js/app.js` importa e chama todos os inicializadores no `DOMContentLoaded` (`initToast`, `initMobileNavigation`, `initShare`, `InitBiblioteca`, `initFilmeDoDia`, `initPersonalMovie`, `initMovieDetails`, `initDashboard`).
- Cada módulo em `resources/js/pages/` **deve** retornar imediatamente se o elemento raiz da sua página não existir.
- `window.ArtworkSelector` (alias legado `window.PosterSelector`) é o modal reutilizável de seleção de posters/backdrops TMDB (`resources/js/components/poster-selector.js`).

## Componentes-chave
- `<x-filmecard :filme="$filme" :campos="['poster', ...]" />`:
  - Se `$filme->id` existe → link para `route('filmes.show', $filme->id)`.
  - Senão, se `$filme->tmdb_id` existe → link para `route('filmes.showTmdb', $filme->tmdb_id)`.
  - Renderiza `data-movie-id` (usado pelo `discover.js` para restaurar scroll).
- **Toasts**:
  - Backend (redirect): `App\Support\Toast\ToastMessages::*()` grava em `session('toasts')`, injetado via `components/toast.blade.php` em `window.toasts` e exibido por `initToast()`.
  - Backend (JSON/AJAX): usar métodos `*Payload()` (ex.: `ToastMessages::customPayload(...)`) e consumir no JS via `Toast.show(payload)`.
  - Atenção: `ColecaoController` atualmente usa `with('success'|'error', ...)` em vez de `ToastMessages`.
