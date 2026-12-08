---
name: kfilmes-ui-page
description: >-
  Use this skill when creating or modifying Blade views, CSS stylesheets, or
  frontend JavaScript in K-Filmes. Enforces layouts/base.blade.php usage,
  scoped CSS without Tailwind, DOM-guarded JS initialization, Vite bundling,
  and mobile/desktop layout preservation.
---

# K-Filmes UI & Page Workflow

## 1. Contexto antes de editar
1. Leia `docs/frontend-and-ui.md` e o doc do módulo correspondente em `docs/modules/`.
2. Verifique se já existe CSS em `resources/css/pages/` e JS em `resources/js/pages/` antes de criar arquivos novos.

## 2. Regras de implementação
1. **Layout**: estenda `layouts/base.blade.php` (não `layouts/app.blade.php`). Não use classes utilitárias Tailwind.
2. **CSS escopado**:
   - Envolva a página em uma classe raiz única (ex.: `.colecoes-page`, `.biblioteca-page`).
   - **Nunca** altere `.filme-card` globalmente; use escopo da página (ex.: `.minha-pagina .filme-card`) ou modificador.
   - Se criar CSS novo: importe em `resources/css/app.css` (ou adicione entrada em `vite.config.js` + `@push('styles')` se for bundle isolado como `discover.css`).
3. **Responsividade**:
   - Preserve o layout desktop em `>= 1024px`, salvo se o usuário pedir alteração no desktop.
   - Mobile (360px / 414px) deve ser mobile-first, considerando a barra inferior fixa (`body.has-mobile-bottom-nav` / `bottom-nav`).
4. **JavaScript**:
   - Se registrar em `resources/js/app.js`, o módulo **deve** ter early-return verificando o elemento raiz da página no DOM.
   - Para requests AJAX com mutação, envie header `X-CSRF-TOKEN` lido de `meta[name="csrf-token"]` e `Accept: application/json`.

## 3. Verificação
1. Execute o build Vite:
   - PowerShell Windows: `npm.cmd run build`
   - Linux/Bash: `npm run build`
2. Confirme que não há erros de compilação/importação e informe ao usuário o checklist manual (mobile `360px`/`414px` + desktop `>= 1024px`).
