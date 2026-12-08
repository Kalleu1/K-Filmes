# K-Filmes — Regras Essenciais do Projeto

Monólito **Laravel 12** (PHP 8.2+) + **Blade** + **CSS custom** + **JS vanilla (Vite)** + **MySQL** + **TMDB API**.

## Invariantes (NUNCA quebrar)

1. **Isolamento multiusuário**: toda leitura/escrita em `filmes` e `colecoes` deve filtrar por `user_id = Auth::id()` (ex.: `Filme::doUsuario()`, `FilmePolicy`, `ownedCollection()`). Em migrations, unicidade por usuário (ex.: `unique(['user_id', 'tmdb_id'])`).
2. **Case-sensitivity PSR-4**: o serviço TMDB é `App\Services\TMDBService` (`app/Services/TMDBService.php`, `TMDB` maiúsculo). Produção roda em Linux.
3. **Sem Tailwind nas páginas do produto**: `tailwindcss` existe no `package.json` apenas por herança do Breeze (`layouts/app.blade.php`). Todas as telas do K-Filmes estendem `layouts/base.blade.php` e usam CSS customizado (`resources/css/app.css`, exceto `discover.css`).
4. **Escopo de CSS e preservação do desktop**: `.filme-card` é global — estilize por escopo de página (ex.: `.dashboard-page .filme-card`) ou modificador. Não altere o layout desktop (`>= 1024px`) sem pedido explícito; mobile deve ser mobile-first.
5. **JS global com guard**: `resources/js/app.js` executa `init*()` de todas as páginas no `DOMContentLoaded`. Todo módulo em `resources/js/pages/` deve fazer early-return se seu container raiz não existir no DOM.
6. **Dados locais vs TMDB**: persistir no banco apenas dados locais do usuário + metadados mínimos para busca/listagem local; detalhes completos/créditos/imagens vêm cacheados via `TMDBService`.
7. **Sem duplicar estrutura**: antes de criar CSS/JS novo, verifique `resources/css/pages/` e `resources/js/pages/`.

## Comandos reais e ambiente local

- **Assets (Vite)**: no PowerShell Windows use `npm.cmd run build` / `npm.cmd run dev` (`npm.ps1` é bloqueado por ExecutionPolicy).
- **Servidor**: `php artisan serve` (ou `composer dev` em ambiente sem bloqueio de `npm`).
- **Testes**: `php artisan test` / `composer test`.
  - ⚠️ `phpunit.xml` usa `sqlite :memory:`, mas o PHP CLI local pode não ter `pdo_sqlite` habilitado (apenas `pdo_mysql`). Não assuma que falha de driver SQLite é regressão do código.
- **Estilo PHP**: `./vendor/bin/pint`.

## Mapa de documentação (ler sob demanda)

- Frontend, layouts, CSS, JS, Toast e `<x-filmecard>`: `docs/frontend-and-ui.md`
- Filmes, biblioteca, políticas, mídia e tema de cor: `docs/modules/filmes-e-biblioteca.md`
- TMDB, cache, Discover e Filme do Dia: `docs/modules/tmdb-e-discover.md`
- Compartilhamento (Story + Browsershot + temas CSS): `docs/modules/share.md`
- Coleções pessoais: `docs/modules/colecoes.md`

## Entrega de alterações

Ao finalizar modificações, informe: arquivos alterados, resumo objetivo, como validar (incluindo mobile 360px/414px e desktop >= 1024px quando houver UI) e comando para reverter.
