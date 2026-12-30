<?php

namespace App\Services\Sagas;

use App\Models\Filme;
use App\Services\TMDBService;
use Carbon\Carbon;

class SagaJourneyService
{
    private const ROMAN_NUMERALS = [
        1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV',
        5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII',
        9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
        13 => 'XIII', 14 => 'XIV', 15 => 'XV', 16 => 'XVI',
        17 => 'XVII', 18 => 'XVIII', 19 => 'XIX', 20 => 'XX',
        21 => 'XXI', 22 => 'XXII', 23 => 'XXIII', 24 => 'XXIV',
        25 => 'XXV', 26 => 'XXVI', 27 => 'XXVII', 28 => 'XXVIII',
        29 => 'XXIX', 30 => 'XXX',
    ];

    public function __construct(protected TMDBService $tmdb) {}

    public function buildJourneyForUser(int $userId, array $collection, array $ranks): array
    {
        $partIds = array_values(array_filter(array_map(
            static fn (array $part): int => (int) ($part['id'] ?? 0),
            $collection['parts'] ?? []
        )));

        $userFilmes = $partIds !== []
            ? Filme::where('user_id', $userId)
                ->whereIn('tmdb_id', $partIds)
                ->get(['id', 'tmdb_id', 'assistido', 'nota', 'data_assistida', 'comentarios', 'favorito'])
            : [];

        return $this->buildJourneyFromData($collection, $userFilmes, $ranks);
    }

    public function buildJourneyFromData(array $collection, iterable $userFilmes, array $ranks): array
    {
        $byTmdbId = [];
        foreach ($userFilmes as $item) {
            $tid = (int) ($item->tmdb_id ?? 0);
            if ($tid > 0) {
                $byTmdbId[$tid] = $item;
            }
        }

        $parts = $collection['parts'] ?? [];
        $chapters = [];
        $nextFound = false;
        $watchedCount = 0;
        $ratingSum = 0.0;
        $ratedCount = 0;
        $bestChapter = null;

        foreach (array_values($parts) as $idx => $part) {
            $num = $idx + 1;
            $tmdbId = (int) ($part['id'] ?? 0);
            $local = $byTmdbId[$tmdbId] ?? null;

            $watched = $local ? (bool) $local->assistido : false;
            $rating = ($local && $local->nota !== null && $local->nota !== '') ? (float) $local->nota : null;
            $watchedDate = ($local && ! empty($local->data_assistida))
                ? Carbon::parse($local->data_assistida)->format('d/m/Y')
                : null;
            $comment = $local ? ($local->comentarios ?? null) : null;

            $isNext = false;
            $state = 'locked';
            if ($watched) {
                $state = 'watched';
                $watchedCount++;
                if ($rating !== null) {
                    $ratingSum += $rating;
                    $ratedCount++;
                }
            } elseif (! $nextFound) {
                $isNext = true;
                $nextFound = true;
                $state = 'next';
            }

            $releaseDate = (string) ($part['release_date'] ?? '');
            $year = strlen($releaseDate) >= 4 ? substr($releaseDate, 0, 4) : null;

            $chapter = [
                'index' => $num,
                'roman' => self::ROMAN_NUMERALS[$num] ?? (string) $num,
                'tmdb_id' => $tmdbId,
                'local_id' => ($local && ! empty($local->id)) ? (int) $local->id : null,
                'url' => ($local && ! empty($local->id) && $watched)
                    ? route('filmes.show', $local->id)
                    : route('filmes.showTmdb', $tmdbId),
                'title' => $part['title'] ?? 'Capítulo',
                'year' => $year,
                'overview' => $part['overview'] ?? '',
                'poster_url' => ! empty($part['poster_path'])
                    ? $this->tmdb->getImageUrl($part['poster_path'], 'w500')
                    : asset('imgs/poster-placeholder.svg'),
                'backdrop_url' => ! empty($part['backdrop_path'])
                    ? $this->tmdb->getImageUrl($part['backdrop_path'], 'w1280')
                    : null,
                'watched' => $watched,
                'rating' => $rating,
                'watched_date' => $watchedDate,
                'comment' => $comment,
                'is_next' => $isNext,
                'state' => $state,
            ];

            if ($rating !== null && ($bestChapter === null || $rating > $bestChapter['rating'])) {
                $bestChapter = $chapter;
            }

            $chapters[] = $chapter;
        }

        $totalCount = count($chapters);
        $progressPercent = $totalCount > 0 ? (int) round(($watchedCount / $totalCount) * 100) : 0;
        $nextChapter = null;
        foreach ($chapters as $ch) {
            if ($ch['is_next']) {
                $nextChapter = $ch;
                break;
            }
        }

        $currentRank = $this->resolveRank($ranks, $progressPercent);

        return [
            'chapters' => $chapters,
            'watched_count' => $watchedCount,
            'total_count' => $totalCount,
            'progress_percent' => $progressPercent,
            'is_completed' => $totalCount > 0 && $watchedCount >= $totalCount,
            'current_rank' => $currentRank,
            'next_rank' => $this->resolveNextRankInfo($ranks, $watchedCount, $totalCount),
            'avg_rating' => $ratedCount > 0 ? round($ratingSum / $ratedCount, 1) : null,
            'best_chapter' => $bestChapter,
            'next_chapter' => $nextChapter,
            'rating_curve' => $this->buildRatingCurve($chapters),
        ];
    }

    public function summarizeProgressForUser(int $userId, array $collectionsById): array
    {
        $allPartIds = [];
        foreach ($collectionsById as $collection) {
            foreach ($collection['parts'] ?? [] as $part) {
                $tid = (int) ($part['id'] ?? 0);
                if ($tid > 0) {
                    $allPartIds[$tid] = true;
                }
            }
        }

        $watchedIds = $allPartIds !== []
            ? Filme::where('user_id', $userId)
                ->whereIn('tmdb_id', array_keys($allPartIds))
                ->where('assistido', true)
                ->pluck('tmdb_id')
                ->map(static fn ($id): int => (int) $id)
                ->flip()
                ->all()
            : [];

        $summaries = [];
        foreach ($collectionsById as $collectionId => $collection) {
            $parts = $collection['parts'] ?? [];
            $total = count($parts);
            $watched = 0;

            foreach ($parts as $part) {
                if (isset($watchedIds[(int) ($part['id'] ?? 0)])) {
                    $watched++;
                }
            }

            $summaries[$collectionId] = [
                'watched_count' => $watched,
                'total_count' => $total,
                'progress_percent' => $total > 0 ? (int) round(($watched / $total) * 100) : 0,
            ];
        }

        return $summaries;
    }

    public function buildBannerData(array $collection, array $progress, SagaCatalogService $catalog): ?array
    {
        if (empty($collection['id'])) {
            return null;
        }

        $parts = $collection['parts'] ?? [];
        $totalCount = (int) ($progress['total_count'] ?? count($parts));
        if ($totalCount < 2) {
            return null;
        }

        $watchedCount = max(0, (int) ($progress['watched_count'] ?? 0));
        $percent = max(0, min(100, (int) ($progress['progress_percent'] ?? ($totalCount > 0 ? round(($watchedCount / $totalCount) * 100) : 0))));
        $collectionId = (int) $collection['id'];
        $target = $catalog->resolveRouteTargetForCollection($collectionId);
        $featured = ! empty($target['featured']) ? $catalog->findFeaturedByCollectionId($collectionId) : null;
        $backdropUrl = $this->tmdb->getImageUrl($collection['backdrop_path'] ?? null, 'w1280')
            ?? $this->tmdb->getImageUrl($collection['poster_path'] ?? null, 'w780');

        $ctaLabel = $watchedCount === 0
            ? 'Iniciar Jornada'
            : ($watchedCount >= $totalCount ? 'Rever Jornada' : 'Continuar Jornada');

        return [
            'collection_id' => $collectionId,
            'title' => (string) ($featured['label'] ?? ($featured['title'] ?? ($collection['name'] ?? 'Saga'))),
            'tagline' => $featured['portal_tagline'] ?? ($featured['tagline'] ?? null),
            'backdrop_url' => $backdropUrl,
            'watched_count' => $watchedCount,
            'total_count' => $totalCount,
            'progress_percent' => $percent,
            'is_featured' => (bool) ($target['featured'] ?? false),
            'slug' => $featured['slug'] ?? null,
            'route_name' => $target['name'],
            'route_params' => $target['params'],
            'cta_label' => $ctaLabel,
        ];
    }

    public function buildBannerForMovie(
        int $userId,
        ?array $belongsToCollection,
        SagaCatalogService $catalog,
        int $movieId = 0
    ): ?array {
        $featured = $movieId > 0 ? $catalog->findFeaturedByMovieId($movieId) : null;
        if ($featured === null && is_array($belongsToCollection) && ! empty($belongsToCollection['id'])) {
            $featured = $catalog->findFeaturedByCollectionId((int) $belongsToCollection['id']);
        }

        if ($featured !== null && ! empty($featured['tmdb_movie_ids'])) {
            $primaryId = (int) ($featured['tmdb_collection_id'] ?? 0);
            $baseCollection = $primaryId > 0 ? $this->tmdb->getCollection($primaryId) : null;
            $customParts = array_map(
                static fn ($id): array => ['id' => (int) $id],
                array_values(array_filter(array_map('intval', $featured['tmdb_movie_ids'])))
            );

            if (count($customParts) < 2) {
                return null;
            }

            $virtualCollection = [
                'id' => $primaryId,
                'name' => $featured['label'] ?? ($baseCollection['name'] ?? 'Saga'),
                'backdrop_path' => $featured['hero_backdrop_path']
                    ?? ($baseCollection['backdrop_path'] ?? ($belongsToCollection['backdrop_path'] ?? null)),
                'poster_path' => $featured['hero_poster_path']
                    ?? ($baseCollection['poster_path'] ?? ($belongsToCollection['poster_path'] ?? null)),
                'parts' => $customParts,
            ];

            $summaries = $this->summarizeProgressForUser($userId, [$primaryId => $virtualCollection]);

            return $this->buildBannerData($virtualCollection, $summaries[$primaryId] ?? [], $catalog);
        }

        if (! is_array($belongsToCollection) || empty($belongsToCollection['id'])) {
            return null;
        }

        $collectionId = (int) $belongsToCollection['id'];
        $collection = $this->tmdb->getCollection($collectionId);

        if (! is_array($collection) || count($collection['parts'] ?? []) < 2) {
            return null;
        }

        $summaries = $this->summarizeProgressForUser($userId, [$collectionId => $collection]);

        return $this->buildBannerData($collection, $summaries[$collectionId] ?? [], $catalog);
    }

    public function resolveRank(array $ranks, int $percent): string
    {
        if ($ranks === []) {
            return 'Jornada';
        }
        if ($percent >= 100) {
            return $ranks[4] ?? end($ranks);
        }
        if ($percent >= 75) {
            return $ranks[3] ?? $ranks[0];
        }
        if ($percent >= 45) {
            return $ranks[2] ?? $ranks[0];
        }
        if ($percent > 0) {
            return $ranks[1] ?? $ranks[0];
        }

        return $ranks[0];
    }

    /**
     * Calcula a próxima patente alcançável e quantos capítulos faltam para atingi-la.
     *
     * @return array{name: ?string, remaining_chapters: int, is_max: bool}
     */
    public function resolveNextRankInfo(array $ranks, int $watchedCount, int $totalCount): array
    {
        if ($totalCount <= 0 || $ranks === []) {
            return [
                'name' => null,
                'remaining_chapters' => 0,
                'is_max' => false,
            ];
        }

        if ($watchedCount >= $totalCount) {
            return [
                'name' => null,
                'remaining_chapters' => 0,
                'is_max' => true,
            ];
        }

        $currentPercent = (int) round(($watchedCount / $totalCount) * 100);
        $currentRank = $this->resolveRank($ranks, $currentPercent);

        for ($candidateWatched = $watchedCount + 1; $candidateWatched <= $totalCount; $candidateWatched++) {
            $candidatePercent = (int) round(($candidateWatched / $totalCount) * 100);
            $candidateRank = $this->resolveRank($ranks, $candidatePercent);

            if ($candidateRank !== $currentRank) {
                return [
                    'name' => $candidateRank,
                    'remaining_chapters' => $candidateWatched - $watchedCount,
                    'is_max' => false,
                ];
            }
        }

        return [
            'name' => null,
            'remaining_chapters' => 0,
            'is_max' => true,
        ];
    }

    public function buildRatingCurve(array $chapters): ?array
    {
        $rated = array_values(array_filter($chapters, static fn (array $ch): bool => $ch['rating'] !== null));
        if (count($rated) < 2) {
            return null;
        }

        $width = 520;
        $height = 130;
        $padX = 28;
        $padY = 20;
        $usableW = $width - ($padX * 2);
        $usableH = $height - ($padY * 2);
        $count = count($rated);

        $points = [];
        $polyline = [];

        foreach ($rated as $i => $ch) {
            $x = round($padX + (($i / ($count - 1)) * $usableW), 1);
            $y = round($padY + ((1.0 - max(0.0, min(10.0, (float) $ch['rating'])) / 10.0) * $usableH), 1);
            $polyline[] = "{$x},{$y}";
            $points[] = [
                'x' => $x,
                'y' => $y,
                'index' => $ch['index'],
                'roman' => $ch['roman'],
                'title' => $ch['title'],
                'year' => $ch['year'] ?? null,
                'rating' => number_format((float) $ch['rating'], 1, ',', '.'),
            ];
        }

        $baseY = $height - $padY + 8;

        return [
            'width' => $width,
            'height' => $height,
            'polyline' => implode(' ', $polyline),
            'area' => "{$points[0]['x']},{$baseY} ".implode(' ', $polyline)." {$points[$count - 1]['x']},{$baseY}",
            'points' => $points,
        ];
    }
}
