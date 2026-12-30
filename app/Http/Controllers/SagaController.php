<?php

namespace App\Http\Controllers;

use App\Services\ColorThemeService;
use App\Services\Sagas\SagaAudioService;
use App\Services\Sagas\SagaCatalogService;
use App\Services\Sagas\SagaJourneyService;
use App\Services\TMDBService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SagaController extends Controller
{
    public function __construct(
        protected TMDBService $tmdb,
        protected ColorThemeService $colorTheme,
        protected SagaCatalogService $catalog,
        protected SagaJourneyService $journey,
        protected SagaAudioService $audio
    ) {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $categories = $this->catalog->categories();
        $categoryIcons = [
            'fantasia' => 'fa-wand-magic-sparkles',
            'sci-fi' => 'fa-rocket',
            'acao-noir' => 'fa-bolt',
            'classicos' => 'fa-award',
        ];

        $searchQuery = trim((string) $request->query('q', ''));
        $rawCategory = trim((string) $request->query('categoria', ''));
        $activeCategory = array_key_exists($rawCategory, $categories) ? $rawCategory : '';
        $rawScope = (string) $request->query('tipo', 'todos');
        $activeScope = in_array($rawScope, ['autorais', 'colecoes'], true) ? $rawScope : 'todos';
        $rawStatus = (string) $request->query('status', 'todos');
        $activeStatus = in_array($rawStatus, ['andamento', 'concluidas'], true) ? $rawStatus : 'todos';

        $pageSize = 40;
        $featuredLimit = max($pageSize, min(80, (int) $request->query('limite_autorais', $pageSize)));
        $curatedLimit = max($pageSize, min(80, (int) $request->query('limite_colecoes', $pageSize)));

        $allFeaturedCatalog = $this->catalog->featured();
        $allCuratedCatalog = $this->catalog->curated();
        $isHubComplete = count($allFeaturedCatalog) <= $featuredLimit && count($allCuratedCatalog) <= $curatedLimit;

        $featuredFiltered = $activeScope === 'colecoes'
            ? []
            : $this->catalog->filterItems($allFeaturedCatalog, $searchQuery, $activeCategory);

        $curatedFiltered = $activeScope === 'autorais'
            ? []
            : $this->catalog->filterItems($allCuratedCatalog, $searchQuery, $activeCategory);

        $featuredConfigs = $isHubComplete
            ? $allFeaturedCatalog
            : array_slice($featuredFiltered, 0, $featuredLimit, true);

        $curatedConfigs = $isHubComplete
            ? $allCuratedCatalog
            : array_slice($curatedFiltered, 0, $curatedLimit, true);

        $collectionIds = array_merge(
            array_map(static fn (array $item): int => (int) ($item['tmdb_collection_id'] ?? 0), $featuredConfigs),
            array_map(static fn (array $item): int => (int) ($item['tmdb_collection_id'] ?? 0), $curatedConfigs)
        );

        $collectionsById = $collectionIds !== [] ? $this->tmdb->getCollectionsBatch($collectionIds) : [];
        $validCollections = array_filter($collectionsById, static fn ($col): bool => is_array($col));

        foreach ($featuredConfigs as $item) {
            $cid = (int) ($item['tmdb_collection_id'] ?? 0);
            $customMovieIds = array_values(array_filter(array_map('intval', $item['tmdb_movie_ids'] ?? [])));
            if ($cid > 0 && $customMovieIds !== []) {
                $base = $validCollections[$cid] ?? ['id' => $cid];
                $base['parts'] = array_map(static fn (int $mid): array => ['id' => $mid], $customMovieIds);
                $validCollections[$cid] = $base;
            }
        }

        $summaries = $validCollections !== []
            ? $this->journey->summarizeProgressForUser((int) Auth::id(), $validCollections)
            : [];

        $resolveProgressMeta = static function (array $summary) use ($activeStatus): array {
            $totalCount = (int) ($summary['total_count'] ?? 0);
            $watchedCount = (int) ($summary['watched_count'] ?? 0);
            $progressPercent = (int) ($summary['progress_percent'] ?? 0);

            if ($totalCount > 0 && $progressPercent >= 100) {
                $state = 'completed';
                $ctaLabel = 'Rever saga';
            } elseif ($watchedCount > 0) {
                $state = 'in_progress';
                $ctaLabel = 'Continuar';
            } else {
                $state = 'not_started';
                $ctaLabel = 'Explorar';
            }

            $matchesStatus = $activeStatus === 'todos'
                || ($activeStatus === 'andamento' && $state === 'in_progress')
                || ($activeStatus === 'concluidas' && $state === 'completed');

            return [
                'state' => $state,
                'cta_label' => $ctaLabel,
                'matches_status' => $matchesStatus,
            ];
        };

        $hubStats = [
            'total_sagas' => count($allFeaturedCatalog) + count($allCuratedCatalog),
            'in_progress_count' => 0,
            'completed_count' => 0,
            'watched_chapters_total' => 0,
        ];

        $featuredPortals = [];
        $featuredVisibleCount = 0;
        foreach ($featuredConfigs as $slug => $item) {
            $collectionId = (int) ($item['tmdb_collection_id'] ?? 0);
            $collection = $collectionsById[$collectionId] ?? null;
            $customCount = count(array_filter(array_map('intval', $item['tmdb_movie_ids'] ?? [])));
            $summary = $summaries[$collectionId] ?? [
                'watched_count' => 0,
                'total_count' => $customCount > 0 ? $customCount : (is_array($collection) ? count($collection['parts'] ?? []) : 0),
                'progress_percent' => 0,
            ];

            $progressMeta = $resolveProgressMeta($summary);
            if ($progressMeta['state'] === 'in_progress') {
                $hubStats['in_progress_count']++;
            } elseif ($progressMeta['state'] === 'completed') {
                $hubStats['completed_count']++;
            }
            $hubStats['watched_chapters_total'] += (int) $summary['watched_count'];

            $matchesQueryAndScope = array_key_exists($slug, $featuredFiltered);
            $isVisible = $matchesQueryAndScope && $progressMeta['matches_status'];

            if (! $isHubComplete && ! $isVisible) {
                continue;
            }

            if ($isVisible) {
                $featuredVisibleCount++;
            }

            $backdropPath = $item['hero_backdrop_path']
                ?? (is_array($collection)
                    ? ($collection['backdrop_path'] ?? $collection['poster_path'] ?? null)
                    : ($item['hero_poster_path'] ?? null));

            $categoryKey = (string) ($item['category'] ?? '');

            $featuredPortals[] = [
                'slug' => (string) ($item['slug'] ?? $slug),
                'theme' => (string) ($item['theme'] ?? $slug),
                'category' => $categoryKey,
                'category_label' => (string) ($categories[$categoryKey] ?? 'Universo Autoral'),
                'category_icon' => (string) ($categoryIcons[$categoryKey] ?? 'fa-wand-magic-sparkles'),
                'title' => (string) ($item['label'] ?? ($collection['name'] ?? 'Saga')),
                'tagline' => (string) ($item['portal_tagline'] ?? ($collection['overview'] ?? '')),
                'unit_label' => (string) ($item['unit_label'] ?? 'Capítulos'),
                'backdrop_url' => $this->tmdb->getImageUrl($backdropPath, 'w780') ?? asset('imgs/poster-placeholder.svg'),
                'backdrop_url_hd' => $this->tmdb->getImageUrl($backdropPath, 'w1280'),
                'accent_rgb' => (string) ($item['theme_accent_rgb'] ?? '234, 184, 72'),
                'secondary_rgb' => (string) ($item['theme_secondary_rgb'] ?? '124, 168, 224'),
                'dark_rgb' => (string) ($item['theme_dark_rgb'] ?? '11, 14, 24'),
                'watched_count' => $summary['watched_count'],
                'total_count' => $summary['total_count'],
                'progress_percent' => $summary['progress_percent'],
                'progress_state' => $progressMeta['state'],
                'cta_label' => $progressMeta['cta_label'],
                'is_visible' => $isVisible,
                'rank' => $this->journey->resolveRank(
                    $item['ranks'] ?? $this->catalog->defaultRanks(),
                    $summary['progress_percent']
                ),
                'route' => route('sagas.show', ['slug' => (string) ($item['slug'] ?? $slug)]),
            ];
        }

        $curatedSagas = [];
        $curatedVisibleCount = 0;
        foreach ($curatedConfigs as $index => $item) {
            $collectionId = (int) ($item['tmdb_collection_id'] ?? 0);
            $collection = $collectionsById[$collectionId] ?? null;
            $summary = $summaries[$collectionId] ?? [
                'watched_count' => 0,
                'total_count' => is_array($collection) ? count($collection['parts'] ?? []) : 0,
                'progress_percent' => 0,
            ];

            $progressMeta = $resolveProgressMeta($summary);
            if ($progressMeta['state'] === 'in_progress') {
                $hubStats['in_progress_count']++;
            } elseif ($progressMeta['state'] === 'completed') {
                $hubStats['completed_count']++;
            }
            $hubStats['watched_chapters_total'] += (int) $summary['watched_count'];

            $matchesQueryAndScope = array_key_exists($index, $curatedFiltered);
            $isVisible = $matchesQueryAndScope && $progressMeta['matches_status'];

            if (! $isHubComplete && ! $isVisible) {
                continue;
            }

            if ($isVisible) {
                $curatedVisibleCount++;
            }

            $posterPath = is_array($collection)
                ? ($collection['poster_path'] ?? $collection['backdrop_path'] ?? null)
                : null;
            $backdropPath = is_array($collection)
                ? ($collection['backdrop_path'] ?? $collection['poster_path'] ?? null)
                : null;
            $target = $this->catalog->resolveRouteTargetForCollection($collectionId);
            $categoryKey = (string) ($item['category'] ?? '');

            $curatedSagas[] = [
                'collection_id' => $collectionId,
                'category' => $categoryKey,
                'category_label' => (string) ($categories[$categoryKey] ?? 'Coleção'),
                'title' => (string) ($item['title'] ?? ($collection['name'] ?? 'Saga')),
                'tagline' => (string) ($item['tagline'] ?? ''),
                'unit_label' => (string) ($item['unit_label'] ?? 'Capítulos'),
                'poster_url' => $this->tmdb->getImageUrl($posterPath, 'w342'),
                'backdrop_url' => $this->tmdb->getImageUrl($backdropPath, 'w780') ?? asset('imgs/poster-placeholder.svg'),
                'watched_count' => $summary['watched_count'],
                'total_count' => $summary['total_count'],
                'progress_percent' => $summary['progress_percent'],
                'progress_state' => $progressMeta['state'],
                'is_visible' => $isVisible,
                'route' => route($target['name'], $target['params']),
            ];
        }

        $featuredTotal = $isHubComplete ? $featuredVisibleCount : count($featuredFiltered);
        $curatedTotal = $isHubComplete ? $curatedVisibleCount : count($curatedFiltered);
        $hasMoreFeatured = ! $isHubComplete && $featuredTotal > count($featuredPortals);
        $hasMoreCurated = ! $isHubComplete && $curatedTotal > count($curatedSagas);

        return view('sagas.index', compact(
            'featuredPortals',
            'curatedSagas',
            'categories',
            'searchQuery',
            'activeCategory',
            'activeScope',
            'activeStatus',
            'hubStats',
            'isHubComplete',
            'featuredTotal',
            'curatedTotal',
            'hasMoreFeatured',
            'hasMoreCurated',
            'featuredLimit',
            'curatedLimit',
            'pageSize'
        ));
    }

    public function show(string $slug)
    {
        $featured = $this->catalog->findFeaturedBySlug($slug);
        abort_if($featured === null, 404);

        $baseCollection = $this->tmdb->getCollection((int) $featured['tmdb_collection_id']);
        $collection = ! empty($featured['tmdb_movie_ids'])
            ? $this->tmdb->hydrateCustomCollection($featured, $baseCollection)
            : $baseCollection;
        abort_if($collection === null, 404, 'Saga não encontrada na TMDB.');

        $heroPoster = $this->resolveHeroPosterUrls($collection, $featured['hero_poster_path'] ?? null);

        $saga = [
            'key' => $featured['slug'],
            'theme' => $featured['slug'],
            'shader' => $featured['shader'],
            'intro' => $featured['intro'] ?? null,
            'font_family' => $featured['font_family'] ?? 'Outfit',
            'name' => $featured['name'],
            'unit_label' => $featured['unit_label'],
            'epigraph' => $featured['epigraph'],
            'theme_accent_rgb' => $featured['theme_accent_rgb'],
            'theme_secondary_rgb' => $featured['theme_secondary_rgb'],
            'theme_dark_rgb' => $featured['theme_dark_rgb'],
            'ost_label' => $featured['ost_label'] ?? null,
            'hero_backdrop_url' => $this->resolveBackdropUrl($collection, $featured['hero_backdrop_path'] ?? null),
            'hero_poster_url' => $heroPoster['url'],
            'hero_poster_url_hd' => $heroPoster['hd_url'],
            'logo_url' => $this->resolveLogoUrl($collection, $featured['logo_movie_id'] ?? null),
            'is_featured' => true,
        ];

        $journey = $this->journey->buildJourneyForUser(Auth::id(), $collection, $featured['ranks']);
        $ostPreview = $this->audio->getPreviewForQuery($featured['ost_query'] ?? null);

        return view('sagas.show', compact('saga', 'journey', 'ostPreview'));
    }

    public function showTmdb(int $collection_id)
    {
        $featured = $this->catalog->findFeaturedByCollectionId($collection_id);
        if ($featured !== null) {
            return redirect()->route('sagas.show', $featured['slug']);
        }

        $collection = $this->tmdb->getCollection($collection_id);
        abort_if($collection === null, 404, 'Saga não encontrada na TMDB.');

        $parts = $collection['parts'] ?? [];
        $palettePath = $collection['backdrop_path']
            ?? ($parts[0]['backdrop_path'] ?? ($collection['poster_path'] ?? null));

        $palette = $palettePath
            ? $this->colorTheme->extractCachedFromBytes(
                "tmdb:collection:{$collection_id}:{$palettePath}",
                fn () => $this->tmdb->fetchImageBytes($palettePath, 'w300')
            )
            : $this->colorTheme->fallback();

        $curated = collect($this->catalog->curated())
            ->firstWhere('tmdb_collection_id', $collection_id);

        $heroPoster = $this->resolveHeroPosterUrls($collection, $curated['hero_poster_path'] ?? null);

        $saga = [
            'key' => 'tmdb-'.$collection_id,
            'theme' => 'default',
            'shader' => 'cinema-grain',
            'font_family' => 'Outfit',
            'name' => $curated['title'] ?? ($collection['name'] ?? 'Saga'),
            'unit_label' => $curated['unit_label'] ?? 'Capítulos da Saga',
            'epigraph' => $curated['tagline'] ?? ($collection['overview'] ?? ''),
            'theme_accent_rgb' => $palette['primary'] ?? '186, 192, 202',
            'theme_secondary_rgb' => $palette['secondary'] ?? '124, 132, 146',
            'theme_dark_rgb' => $palette['dark'] ?? '16, 18, 24',
            'ost_label' => null,
            'hero_backdrop_url' => $this->resolveBackdropUrl($collection),
            'hero_poster_url' => $heroPoster['url'],
            'hero_poster_url_hd' => $heroPoster['hd_url'],
            'logo_url' => $this->resolveLogoUrl($collection),
            'is_featured' => false,
        ];

        $journey = $this->journey->buildJourneyForUser(
            Auth::id(),
            $collection,
            $this->catalog->defaultRanks()
        );
        $ostPreview = null;

        return view('sagas.show', compact('saga', 'journey', 'ostPreview'));
    }

    private function resolveBackdropUrl(array $collection, ?string $preferredPath = null): string
    {
        $parts = $collection['parts'] ?? [];
        $path = ($preferredPath ?: null)
            ?? ($collection['backdrop_path']
                ?? ($parts[0]['backdrop_path'] ?? ($parts[0]['poster_path'] ?? null)));

        return $path
            ? $this->tmdb->getImageUrl($path, 'original')
            : asset('imgs/poster-placeholder.svg');
    }

    /**
     * Resolve o pôster vertical do Hero para mobile e tablet em pé:
     * prioriza key-art sem texto (iso_639_1 === null) da coleção, caindo para o pôster oficial da coleção / 1º filme.
     *
     * @return array{url: string, hd_url: ?string}
     */
    private function resolveHeroPosterUrls(array $collection, ?string $preferredPath = null): array
    {
        $parts = $collection['parts'] ?? [];
        $path = $preferredPath ?: null;

        if ($path === null) {
            $collectionId = (int) ($collection['id'] ?? 0);
            $collectionPosters = [];

            if ($collectionId > 0) {
                try {
                    $collectionPosters = $this->tmdb->getCollectionPosters($collectionId);
                } catch (\Throwable $e) {
                    $collectionPosters = [];
                }
            }

            $textless = collect($collectionPosters)->first(
                static fn (array $item): bool => ($item['language'] ?? null) === null && ! empty($item['poster_path'])
            );

            $path = $textless['poster_path']
                ?? ($collection['poster_path']
                    ?? ($collectionPosters[0]['poster_path']
                        ?? ($parts[0]['poster_path']
                            ?? ($collection['backdrop_path'] ?? ($parts[0]['backdrop_path'] ?? null)))));
        }

        if (! $path) {
            return [
                'url' => asset('imgs/poster-placeholder.svg'),
                'hd_url' => null,
            ];
        }

        $url = $this->tmdb->getImageUrl($path, 'w500') ?? asset('imgs/poster-placeholder.svg');
        $hdUrl = $this->tmdb->getImageUrl($path, 'w780');

        return [
            'url' => $url,
            'hd_url' => ($hdUrl && $hdUrl !== $url) ? $hdUrl : null,
        ];
    }

    private function resolveLogoUrl(array $collection, int|bool|null $preferredMovieId = null): ?string
    {
        if ($preferredMovieId === false || $preferredMovieId === 0) {
            return null;
        }

        $targetMovieId = (is_int($preferredMovieId) && $preferredMovieId > 0)
            ? $preferredMovieId
            : (int) ($collection['parts'][0]['id'] ?? 0);

        if ($targetMovieId <= 0) {
            return null;
        }

        try {
            $logos = $this->tmdb->getMovieLogos($targetMovieId);

            return $logos[0]['hd_url'] ?? $logos[0]['preview_url'] ?? null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
