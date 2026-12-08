---
name: kfilmes-share-theme
description: >-
  Use this skill when creating, editing, or debugging Share Story themes,
  preview controls, or Browsershot PNG rendering in K-Filmes. Covers the
  non-Vite raw CSS pipeline and parity between preview and render views.
---

# K-Filmes Share Theme & Render Workflow

## 1. Contexto antes de editar
Leia `docs/modules/share.md` antes de alterar qualquer arquivo do Share.

## 2. Checklist para novo tema ou ajuste visual
1. **CSS do tema**: crie/edite `resources/css/pages/shareThemes/themes/<slug>.css` usando seletor `.theme-<slug>` e variáveis de `share-variables.css`.
   - ⚠️ `ShareController::generate()` concatena os CSS brutos diretamente no HTML; **não** dependa de `@import` resolvido pelo Vite dentro do arquivo de tema.
   - Para o **preview** no navegador, garanta que o tema esteja importado em `resources/css/pages/shareThemes/share-themes.css` (e incluído via `share.css` / `app.css`).
2. **Botão seletor no editor**: adicione o botão `.theme-btn` com `data-theme="<slug>"` em `resources/views/filmes/share.blade.php`.
3. **Paridade Preview ↔ Render**:
   - Se adicionar novos parâmetros de customização (posição, escala, filtro, toggle), atualize **todos os 4 pontos**:
     1. Inputs/controles em `resources/views/filmes/share.blade.php`
     2. Envio no form/payload e atualização ao vivo em `resources/js/pages/share.js`
     3. Leitura de request em `ShareController::generate()` **e** `ShareController::render()`
     4. Markup e estilos inline em `resources/views/filmes/share-render.blade.php`
4. **Dimensões de captura**: mantenha compatibilidade com viewport `540x960` (`deviceScaleFactor(2)` = `1080x1920`).

## 3. Verificação
1. Rode `npm.cmd run build` (Windows PowerShell) ou `npm run build` para validar o bundle do preview.
2. Teste visualmente tanto `/filmes/{id}/share` quanto `/filmes/{id}/share-render?theme=<slug>` (este permite validar o HTML exato do Browsershot mesmo em Windows onde `/usr/bin/google-chrome` não existe).
