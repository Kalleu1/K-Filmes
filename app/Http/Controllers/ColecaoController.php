<?php

namespace App\Http\Controllers;

use App\Models\Colecao;
use App\Models\Filme;
use App\Support\Toast\ToastMessages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ColecaoController extends Controller
{
    public function index(): View
    {
        $colecoes = Colecao::where('user_id', Auth::id())
            ->with('filmes')
            ->withCount('filmes')
            ->latest()
            ->get();

        return view('colecoes.index', compact('colecoes'));
    }

    public function create(): View
    {
        return view('colecoes.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'descricao' => ['nullable', 'string', 'max:5000'],
        ]);

        $colecao = Colecao::create([
            ...$data,
            'user_id' => Auth::id(),
        ]);

        return redirect()->route('colecoes.show', $colecao)
            ->with(ToastMessages::custom('success', 'Coleção criada com sucesso.'));
    }

    public function show(int $id): View
    {
        $colecao = $this->ownedCollection($id);
        $colecao->load('filmes');
        $heroFilme = $colecao->filmes->first(function (Filme $filme) {
            return $filme->poster_banner || $filme->poster;
        });

        $filmesDisponiveis = Filme::where('user_id', Auth::id())
            ->whereNotIn('id', $colecao->filmes->modelKeys())
            ->orderBy('nome')
            ->get();

        return view('colecoes.show', compact('colecao', 'filmesDisponiveis', 'heroFilme'));
    }

    public function edit(int $id): View
    {
        $colecao = $this->ownedCollection($id);

        return view('colecoes.edit', compact('colecao'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $colecao = $this->ownedCollection($id);
        $colecao->update($request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'descricao' => ['nullable', 'string', 'max:5000'],
        ]));

        return redirect()->route('colecoes.show', $colecao)
            ->with(ToastMessages::custom('success', 'Coleção atualizada com sucesso.'));
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->ownedCollection($id)->delete();

        return redirect()->route('colecoes.index')
            ->with(ToastMessages::custom('success', 'Coleção excluída com sucesso.'));
    }

    public function addMovie(Request $request, int $id): RedirectResponse
    {
        $colecao = $this->ownedCollection($id);
        $filme = Filme::where('user_id', Auth::id())->findOrFail(
            $request->validate(['filme_id' => ['required', 'integer']])['filme_id']
        );

        if ($colecao->filmes()->whereKey($filme->id)->exists()) {
            return back()->with(ToastMessages::custom('warning', 'Este filme já está nesta coleção.'));
        }

        $nextPosition = (int) ($colecao->filmes()->max('position') ?? -1) + 1;
        $colecao->filmes()->attach($filme->id, ['position' => $nextPosition]);

        return back()->with(ToastMessages::custom('success', 'Filme adicionado à coleção.'));
    }

    public function removeMovie(int $id, int $filmeId): RedirectResponse
    {
        $colecao = $this->ownedCollection($id);
        $colecao->filmes()->detach(
            Filme::where('user_id', Auth::id())->findOrFail($filmeId)->id
        );

        return back()->with(ToastMessages::custom('success', 'Filme removido da coleção.'));
    }

    public function syncMovieCollections(Request $request, int $filmeId): RedirectResponse|JsonResponse
    {
        $filme = Filme::where('user_id', Auth::id())->findOrFail($filmeId);

        $validated = $request->validate([
            'colecoes' => ['nullable', 'array'],
            'colecoes.*' => ['integer'],
        ]);

        $selectedIds = Colecao::where('user_id', Auth::id())
            ->whereIn('id', $validated['colecoes'] ?? [])
            ->pluck('id')
            ->all();

        $currentIds = $filme->colecoes()
            ->where('colecoes.user_id', Auth::id())
            ->pluck('colecoes.id')
            ->all();

        $toDetach = array_values(array_diff($currentIds, $selectedIds));
        if ($toDetach !== []) {
            $filme->colecoes()->detach($toDetach);
        }

        $toAttach = array_values(array_diff($selectedIds, $currentIds));
        foreach ($toAttach as $colecaoId) {
            $nextPosition = (int) (DB::table('colecao_filme')
                ->where('colecao_id', $colecaoId)
                ->max('position') ?? -1) + 1;

            $filme->colecoes()->attach($colecaoId, ['position' => $nextPosition]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'collection_ids' => $selectedIds,
                'toast' => ToastMessages::customPayload('success', 'Coleções do filme atualizadas.'),
            ]);
        }

        return back()->with(ToastMessages::custom('success', 'Coleções do filme atualizadas.'));
    }

    private function ownedCollection(int $id): Colecao
    {
        return Colecao::where('user_id', Auth::id())->findOrFail($id);
    }
}
