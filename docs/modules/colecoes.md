# Módulo: Coleções Pessoais

## Arquivos principais
- Model: `app/Models/Colecao.php` (relação em `User::colecoes()` e `Filme::colecoes()`)
- Controller: `app/Http/Controllers/ColecaoController.php`
- Migrations: `2026_10_21_000001_create_colecoes_table.php`, `2026_10_21_000002_create_colecao_filme_table.php`
- Views: `resources/views/colecoes/{index,create,edit,show}.blade.php`
- CSS: `resources/css/pages/colecoes.css` (importado em `resources/css/app.css`)

## Regras e contratos
- **Ownership**: não há `ColecaoPolicy`; toda ação passa por `ColecaoController::ownedCollection($id)` (`Colecao::where('user_id', Auth::id())->findOrFail($id)`). Ao adicionar/remover filmes, o `Filme` também é validado por `user_id = Auth::id()`.
- **Pivot `colecao_filme`**:
  - Possui `unique(['colecao_id', 'filme_id'])` e **`unique(['colecao_id', 'position'])`**.
  - `Colecao::filmes()` já aplica `->orderByPivot('position')`.
  - Ao inserir, calcula `($colecao->filmes()->max('position') ?? -1) + 1`. Atenção ao implementar reordenação futura: a constraint `unique(['colecao_id', 'position'])` exige cuidado para não colidir posições durante update em lote.
- **Feedback flash (inconsistência atual)**: `ColecaoController` usa `with('success', ...)` e `with('error', ...)`, diferente do `ToastMessages` usado em `FilmeController`. Atualmente apenas `colecoes/index.blade.php` exibe `session('success')`; `colecoes/show.blade.php` ainda não exibe `session('success')`/`session('error')`.
