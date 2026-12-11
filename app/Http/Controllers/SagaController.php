<?php

namespace App\Http\Controllers;

use App\Services\ColorThemeService;
use App\Services\Sagas\SagaAudioService;
use App\Services\Sagas\SagaCatalogService;
use App\Services\Sagas\SagaJourneyService;
use App\Services\TMDBService;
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

    public function show(string $slug)
    {
        $featured = $this->catalog->findFeaturedBySlug($slug);
        abort_if($featured === null, 404);

        $collection = $this->tmdb->getCollection((int) $featured['tmdb_collection_id']);
        abort_if($collection === null, 404, 'Saga não encontrada na TMDB.');

        $saga = [
            'theme' => $featured['slug'],
            'shader' => $featured['shader'],
            'font_family' => $featured['font_family'] ?? 'Outfit',
            'name' => $featured['name'],
            'unit_label' => $featured['unit_label'],
            'epigraph' => $featured['epigraph'],
            'theme_accent_rgb' => $featured['theme_accent_rgb'],
            'theme_secondary_rgb' => $featured['theme_secondary_rgb'],
            'theme_dark_rgb' => $featured['theme_dark_rgb'],
            'ost_label' => $featured['ost_label'] ?? null,
            'hero_backdrop_url' => $this->resolveBackdropUrl($collection),
            'logo_url' => $this->resolveLogoUrl($collection),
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

        $saga = [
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

    private function resolveBackdropUrl(array $collection): string
    {
        $parts = $collection['parts'] ?? [];
        $path = $collection['backdrop_path']
            ?? ($parts[0]['backdrop_path'] ?? ($parts[0]['poster_path'] ?? null));

        return $path
            ? $this->tmdb->getImageUrl($path, 'w1280')
            : asset('imgs/poster-placeholder.svg');
    }

    private function resolveLogoUrl(array $collection): ?string
    {
        $firstPartId = (int) ($collection['parts'][0]['id'] ?? 0);
        if ($firstPartId <= 0) {
            return null;
        }

        try {
            $logos = $this->tmdb->getMovieLogos($firstPartId);

            return $logos[0]['preview_url'] ?? null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
