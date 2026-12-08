---
name: kfilmes-backend-feature
description: >-
  Use this skill when implementing or modifying backend features in K-Filmes:
  Laravel controllers, services, models, migrations, policies, form requests,
  or routes. Ensures multi-user isolation, PSR-4 casing, Toast conventions,
  and accurate verification in this workspace.
---

# K-Filmes Backend Feature Workflow

## 1. Contexto antes de editar
1. Leia apenas o doc do módulo afetado em `docs/modules/` (`filmes-e-biblioteca.md`, `tmdb-e-discover.md`, `share.md` ou `colecoes.md`).
2. Verifique em `routes/web.php` se todas as novas rotas ficam dentro de `Route::middleware(['auth'])->group(...)`.

## 2. Regras de implementação
1. **Multiusuário obrigatório**:
   - Em `Filme`: use `Filme::doUsuario()`, `FilmePolicy` (`$this->authorize(...)`) ou `where('user_id', Auth::id())`.
   - Em `Colecao`: use `ownedCollection()` e valide também o `user_id` dos filmes associados.
   - Em migrations: crie FK para `users` (`cascadeOnDelete()`) e índices/uniques compostos com `user_id`.
2. **Separação de camadas**:
   - Validação de entrada em `app/Http/Requests/` quando houver múltiplos campos.
   - Regras de consulta/mapeamento/integração em `app/Services/` (use `App\Services\TMDBService` — `TMDB` maiúsculo).
3. **Feedback ao usuário**:
   - Para redirects: use `App\Support\Toast\ToastMessages` (ou `ToastManager::push`).
   - Para respostas JSON/AJAX: use `ToastMessages::*Payload()` ou `ToastManager::make()`.
4. **Cuidado com colunas reais de `filmes`**:
   - Use `genero` (não `generos`), `comentarios` (não `comentario`), `data_assistida` (não `data_visualizacao`).

## 3. Verificação
1. Valide sintaxe PHP dos arquivos alterados: `php -l <arquivo>`.
2. Se houver testes novos ou modificados: rode `php artisan test --filter=<NomeDoTeste>`.
   - ⚠️ Se falhar com `could not find driver (Connection: sqlite)`, registre a limitação do ambiente (`pdo_sqlite` ausente no PHP CLI local) e não trate como bug do código; prefira validar rotas/queries via `php artisan route:list` e checagens read-only.
3. Formatação opcional nos arquivos alterados: `./vendor/bin/pint --test <arquivos>`.
