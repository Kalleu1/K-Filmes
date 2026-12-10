<?php

namespace App\Http\Controllers;

use App\Services\FilmeBibliotecaService;
use App\Services\RecomendacaoPessoalService;
use App\Services\TMDBService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DiscoverController extends Controller
{
    /**
     * Exibe a página principal de descoberta com base nas coleções configuradas.
     */
    public function index(
        TMDBService $tmdb,
        FilmeBibliotecaService $bibliotecaService,
        RecomendacaoPessoalService $recomendacaoService
    ) {
        // Ler coleções do arquivo de configuração
        $collectionsConfig = config('discover_collections.collections', []);
        $batched = $tmdb->getPaginatedCollectionsBatch($collectionsConfig, 1);
        $collections = [];
        $allTmdbIds = [];

        foreach ($collectionsConfig as $key => $config) {
            $paginatedData = $batched[$key] ?? ['results' => []];
            $movies = array_slice($tmdb->normalizeMovies($paginatedData['results']), 0, 10);

            foreach ($movies as $movie) {
                if (!empty($movie->tmdb_id)) {
                    $allTmdbIds[] = (int) $movie->tmdb_id;
                }
            }

            $collections[] = array_merge($config, [
                'movies' => $movies,
            ]);
        }

        $libraryStatuses = $bibliotecaService->getUserLibraryStatusByTmdbIds(Auth::id(), $allTmdbIds);
        foreach ($collections as &$collection) {
            foreach ($collection['movies'] as $movie) {
                $movie->library_status = $libraryStatuses[(int) ($movie->tmdb_id ?? 0)] ?? null;
            }
        }
        unset($collection);

        // Obter os gêneros do TMDB para a barra de tags rápidas
        $genres = $tmdb->getGenres();

        $personalCollection = null;
        try {
            $personalCollection = $recomendacaoService->getDailyRecommendations(Auth::id());
        } catch (\Throwable $e) {
            report($e);
            $personalCollection = null;
        }

        return view('discover.index', compact('collections', 'genres', 'personalCollection'));
    }

    /**
     * Exibe a visualização de grid completo de uma coleção/gênero.
     */
    public function collection($id, Request $request, TMDBService $tmdb, FilmeBibliotecaService $bibliotecaService)
    {
        $page = (int) $request->input('page', 1);
        $isGenre = is_numeric($id);

        // Buscar coleção na configuração
        $config = config("discover_collections.collections.{$id}");

        // Compatibilidade retrógrada: Se não estiver cadastrado mas for ID numérico de gênero
        if (!$config && $isGenre) {
            $genres = collect($tmdb->getGenres());
            $genre = $genres->firstWhere('id', (int) $id);
            $title = $genre['name'] ?? 'Gênero';

            $config = [
                'slug' => $id,
                'title' => $title,
                'type' => 'genre',
                'params' => [
                    'genre_id' => (int) $id,
                ],
            ];
        }

        if (!$config) {
            abort(404, 'Coleção não encontrada.');
        }

        $title = $config['title'];

        // Buscar filmes paginados
        $paginatedData = $tmdb->getPaginatedCollection($config, $page);
        $movies = $tmdb->normalizeMovies($paginatedData['results']);
        $totalPages = (int) $paginatedData['total_pages'];

        $tmdbIds = array_map(static fn ($movie) => (int) ($movie->tmdb_id ?? 0), $movies);
        $libraryStatuses = $bibliotecaService->getUserLibraryStatusByTmdbIds(Auth::id(), $tmdbIds);
        foreach ($movies as $movie) {
            $movie->library_status = $libraryStatuses[(int) ($movie->tmdb_id ?? 0)] ?? null;
        }

        // Responder à paginação progressiva AJAX
        if ($request->ajax()) {
            $html = view('discover.partials.movie-grid-items', compact('movies'))->render();

            return response()->json([
                'html' => $html,
                'page' => $page,
                'total_pages' => $totalPages,
            ]);
        }

        return view('discover.collection', compact('id', 'title', 'movies', 'page', 'totalPages'));
    }
}
