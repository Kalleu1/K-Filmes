<?php

namespace App\Http\Controllers;

use App\Services\FilmeBibliotecaService;
use App\Services\RecomendacaoPessoalService;
use App\Services\Sagas\SagaCatalogService;
use App\Services\TMDBService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DiscoverController extends Controller
{
    private const ALLOWED_SORTS = [
        'default',
        'popularity.desc',
        'vote_average.desc',
        'primary_release_date.desc',
    ];

    public static function resolveRotatedPage(array $config, string $seedKey): int
    {
        $range = $config['rotate_pages'] ?? null;
        if (! is_array($range) || count($range) < 2) {
            return 1;
        }

        $min = max(1, (int) $range[0]);
        $max = max($min, (int) $range[1]);

        if ($max <= $min) {
            return $min;
        }

        $hash = (int) sprintf('%u', crc32($seedKey));

        return $min + ($hash % ($max - $min + 1));
    }

    /**
     * Exibe a página principal de descoberta com base nas coleções configuradas.
     */
    public function index(
        Request $request,
        TMDBService $tmdb,
        FilmeBibliotecaService $bibliotecaService,
        RecomendacaoPessoalService $recomendacaoService,
        SagaCatalogService $sagaCatalog
    ) {
        $userId = Auth::id();
        $shuffleSeed = max(0, (int) $request->query('seed', 0));
        $nextSeed = $shuffleSeed + 1;
        $rotationBase = $userId . ':' . now()->toDateString() . ':' . $shuffleSeed;

        $personalCollection = null;
        try {
            $personalCollection = $recomendacaoService->getDailyRecommendations($userId);
        } catch (\Throwable $e) {
            report($e);
            $personalCollection = null;
        }

        $seenTmdbIds = [];
        if (! empty($personalCollection['movies'])) {
            foreach ($personalCollection['movies'] as $movie) {
                $tid = (int) ($movie->tmdb_id ?? 0);
                if ($tid > 0) {
                    $seenTmdbIds[$tid] = true;
                }
            }
        }

        $collectionsConfig = config('discover_collections.collections', []);
        $batchedConfigs = [];
        foreach ($collectionsConfig as $key => $config) {
            $config['page'] = self::resolveRotatedPage($config, "{$rotationBase}:{$key}");
            $batchedConfigs[$key] = $config;
        }

        $batched = $tmdb->getPaginatedCollectionsBatch($batchedConfigs, 1);

        $rawResultsByCollection = [];
        $allTmdbIds = [];

        foreach ($collectionsConfig as $key => $config) {
            $paginatedData = $batched[$key] ?? ['results' => []];
            $rawResults = $paginatedData['results'] ?? [];

            if ($rawResults === [] && ($batchedConfigs[$key]['page'] ?? 1) > 1) {
                $fallback = $tmdb->getPaginatedCollection($config, 1);
                $rawResults = $fallback['results'] ?? [];
            }

            $normalized = $tmdb->normalizeMovies($rawResults);
            foreach ($normalized as $movie) {
                $tid = (int) ($movie->tmdb_id ?? 0);
                if ($tid > 0) {
                    $allTmdbIds[] = $tid;
                }
            }

            $rawResultsByCollection[$key] = $normalized;
        }

        $libraryStatuses = $bibliotecaService->getUserLibraryStatusByTmdbIds($userId, $allTmdbIds);
        $collections = [];

        foreach ($collectionsConfig as $key => $config) {
            $candidates = $rawResultsByCollection[$key] ?? [];

            foreach ($candidates as $movie) {
                $tid = (int) ($movie->tmdb_id ?? 0);
                $movie->library_status = $libraryStatuses[$tid] ?? null;
            }

            $deduped = array_values(array_filter(
                $candidates,
                static fn ($movie): bool => ! isset($seenTmdbIds[(int) ($movie->tmdb_id ?? 0)])
            ));

            $pool = count($deduped) >= 6 ? $deduped : $candidates;

            if (! empty($config['rotate_pages'])) {
                usort($pool, static function ($a, $b) use ($rotationBase, $key): int {
                    $watchedA = ! empty($a->library_status['assistido']) ? 1 : 0;
                    $watchedB = ! empty($b->library_status['assistido']) ? 1 : 0;
                    if ($watchedA !== $watchedB) {
                        return $watchedA <=> $watchedB;
                    }

                    $idA = (int) ($a->tmdb_id ?? 0);
                    $idB = (int) ($b->tmdb_id ?? 0);
                    $hashA = sprintf('%u', crc32("{$rotationBase}:{$key}:{$idA}"));
                    $hashB = sprintf('%u', crc32("{$rotationBase}:{$key}:{$idB}"));

                    return $hashA <=> $hashB;
                });
            }

            $movies = array_slice($pool, 0, 12);
            foreach ($movies as $movie) {
                $tid = (int) ($movie->tmdb_id ?? 0);
                if ($tid > 0) {
                    $seenTmdbIds[$tid] = true;
                }
            }

            $collections[] = array_merge($config, [
                'movies' => $movies,
            ]);
        }

        $genres = $tmdb->getGenres();
        $streamingProviders = config('discover_collections.streaming_providers', []);
        $allFeaturedSagas = $sagaCatalog->featured();
        $totalFeaturedSagas = count($allFeaturedSagas);
        $featuredSlugs = array_keys($allFeaturedSagas);
        $rotationKey = date('Y-m-d') . ':' . $shuffleSeed;

        usort($featuredSlugs, static function (string $a, string $b) use ($rotationKey): int {
            $hashA = sprintf('%u', crc32("{$rotationKey}:{$a}"));
            $hashB = sprintf('%u', crc32("{$rotationKey}:{$b}"));

            return $hashA <=> $hashB;
        });

        $featuredSagas = [];
        foreach (array_slice($featuredSlugs, 0, 3) as $slug) {
            $featuredSagas[$slug] = $allFeaturedSagas[$slug];
        }

        return view('discover.index', compact(
            'collections',
            'genres',
            'personalCollection',
            'streamingProviders',
            'shuffleSeed',
            'nextSeed',
            'featuredSagas',
            'totalFeaturedSagas'
        ));
    }

    /**
     * Exibe a visualização de grid completo de uma coleção/gênero/streaming.
     */
    public function collection($id, Request $request, TMDBService $tmdb, FilmeBibliotecaService $bibliotecaService)
    {
        $page = max(1, (int) $request->input('page', 1));
        $isGenre = is_numeric($id);

        $config = config("discover_collections.collections.{$id}");

        if (! $config && str_starts_with((string) $id, 'streaming-')) {
            $providers = config('discover_collections.streaming_providers', []);
            $providerKey = substr((string) $id, strlen('streaming-'));
            $provider = $providers[$providerKey] ?? collect($providers)->firstWhere('slug', (string) $id);

            if (is_array($provider)) {
                $config = [
                    'slug' => $provider['slug'],
                    'title' => 'Disponível no ' . $provider['name'],
                    'subtitle' => "Filmes disponíveis no catálogo {$provider['name']} no Brasil",
                    'type' => 'discover',
                    'params' => [
                        'watch_region' => 'BR',
                        'with_watch_providers' => $provider['id'],
                        'with_watch_monetization_types' => 'flatrate',
                        'sort_by' => 'popularity.desc',
                        'vote_count.gte' => 50,
                    ],
                ];
            }
        }

        if (! $config && $isGenre) {
            $genres = collect($tmdb->getGenres());
            $genre = $genres->firstWhere('id', (int) $id);
            $title = $genre['name'] ?? 'Gênero';

            $config = [
                'slug' => $id,
                'title' => $title,
                'subtitle' => "Explore os destaques do gênero {$title}",
                'type' => 'genre',
                'params' => [
                    'genre_id' => (int) $id,
                ],
            ];
        }

        if (! $config) {
            abort(404, 'Coleção não encontrada.');
        }

        $title = $config['title'];
        $subtitle = $config['subtitle'] ?? 'Explore a seleção completa de filmes desta categoria';
        $canSort = in_array($config['type'] ?? '', ['discover', 'genre'], true);

        $requestedSort = (string) $request->input('sort', 'default');
        $currentSort = ($canSort && in_array($requestedSort, self::ALLOWED_SORTS, true))
            ? $requestedSort
            : 'default';

        if ($canSort && $currentSort !== 'default') {
            if (($config['type'] ?? '') === 'genre') {
                $genreId = $config['params']['genre_id'] ?? (int) $id;
                $config['type'] = 'discover';
                $config['params'] = [
                    'with_genres' => $genreId,
                    'sort_by' => $currentSort,
                ];
            } else {
                $config['params'] = $config['params'] ?? [];
                $config['params']['sort_by'] = $currentSort;
            }

            if ($currentSort === 'vote_average.desc') {
                $config['params']['vote_count.gte'] = max(200, (int) ($config['params']['vote_count.gte'] ?? 0));
            }

            $config['slug'] = ($config['slug'] ?? (string) $id) . ":sort={$currentSort}";
        }

        $hideWatched = $request->boolean('hide_watched');

        $paginatedData = $tmdb->getPaginatedCollection($config, $page);
        $movies = $tmdb->normalizeMovies($paginatedData['results']);
        $totalPages = (int) $paginatedData['total_pages'];

        $tmdbIds = array_map(static fn ($movie) => (int) ($movie->tmdb_id ?? 0), $movies);
        $libraryStatuses = $bibliotecaService->getUserLibraryStatusByTmdbIds(Auth::id(), $tmdbIds);
        foreach ($movies as $movie) {
            $movie->library_status = $libraryStatuses[(int) ($movie->tmdb_id ?? 0)] ?? null;
        }

        if ($hideWatched) {
            $movies = array_values(array_filter(
                $movies,
                static fn ($movie): bool => empty($movie->library_status['assistido'])
            ));
        }

        if ($request->ajax()) {
            $html = view('discover.partials.movie-grid-items', compact('movies'))->render();

            return response()->json([
                'html' => $html,
                'page' => $page,
                'total_pages' => $totalPages,
            ]);
        }

        return view('discover.collection', compact(
            'id',
            'title',
            'subtitle',
            'movies',
            'page',
            'totalPages',
            'canSort',
            'currentSort',
            'hideWatched'
        ));
    }
}
