<?php

namespace App\Services;

use App\Models\Filme;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class RecomendacaoPessoalService
{
    public function __construct(protected TMDBService $tmdb)
    {
    }

    public function getUserTasteProfile(int $userId): array
    {
        $filmes = Filme::where('user_id', $userId)
            ->orderByDesc('updated_at')
            ->get([
                'id',
                'tmdb_id',
                'nome',
                'diretor',
                'genero',
                'nota',
                'assistido',
                'favorito',
                'data_assistida',
                'poster',
                'ano_lancamento',
                'updated_at',
            ]);

        return $this->buildProfileFromMovies($filmes);
    }

    public function buildProfileFromMovies(iterable $filmes): array
    {
        $libraryTmdbIds = [];
        $watchedTmdbIds = [];
        $seedCandidates = [];
        $directorStats = [];
        $genreStats = [];

        $recentCutoff = Carbon::now()->subDays(45);

        foreach ($filmes as $index => $filme) {
            $tmdbId = (int) ($filme->tmdb_id ?? 0);
            $assistido = (bool) ($filme->assistido ?? false);
            $favorito = (bool) ($filme->favorito ?? false);
            $nota = isset($filme->nota) && $filme->nota !== '' ? (float) $filme->nota : null;
            $nome = trim((string) ($filme->nome ?? ''));
            $diretor = trim((string) ($filme->diretor ?? ''));
            $generoRaw = trim((string) ($filme->genero ?? ''));
            $dataAssistida = $filme->data_assistida ?? null;
            $updatedAt = $filme->updated_at ?? null;

            if ($tmdbId > 0) {
                $libraryTmdbIds[$tmdbId] = true;
                if ($assistido) {
                    $watchedTmdbIds[$tmdbId] = true;
                }
            }

            if ($tmdbId > 0) {
                $isRecentWatch = false;
                $watchedTimestamp = 0;

                if (! empty($dataAssistida)) {
                    try {
                        $parsed = Carbon::parse($dataAssistida);
                        $watchedTimestamp = $parsed->timestamp;
                        $isRecentWatch = $assistido && $parsed->greaterThanOrEqualTo($recentCutoff);
                    } catch (\Throwable $e) {
                        $watchedTimestamp = 0;
                    }
                } elseif (! empty($updatedAt)) {
                    try {
                        $watchedTimestamp = Carbon::parse($updatedAt)->timestamp;
                    } catch (\Throwable $e) {
                        $watchedTimestamp = 0;
                    }
                }

                $tier = 3;
                if ($favorito || ($assistido && $nota !== null && $nota >= 7.5)) {
                    $tier = 1;
                } elseif ($assistido) {
                    $tier = 2;
                }

                $weight = ($nota ?? 7.0)
                    + ($favorito ? 2.5 : 0.0)
                    + ($isRecentWatch ? 0.8 : 0.0);

                $seedCandidates[] = [
                    'tmdb_id' => $tmdbId,
                    'nome' => $nome !== '' ? $nome : 'Filme',
                    'nota' => $nota,
                    'favorito' => $favorito,
                    'assistido' => $assistido,
                    'data_assistida' => $dataAssistida ? (string) $dataAssistida : null,
                    'weight' => round($weight, 3),
                    'tier' => $tier,
                    '_watched_ts' => $watchedTimestamp,
                    '_order' => $index,
                ];
            }

            if ($assistido && $diretor !== '') {
                $dirKey = mb_strtolower($diretor);
                if (! isset($directorStats[$dirKey])) {
                    $directorStats[$dirKey] = [
                        'name' => $diretor,
                        'count' => 0,
                        'rated_count' => 0,
                        'rating_sum' => 0.0,
                        'best_movie' => $nome,
                        'best_rating' => null,
                        'favorites_count' => 0,
                        'tmdb_ids' => [],
                    ];
                }

                $directorStats[$dirKey]['count']++;
                if ($tmdbId > 0) {
                    $directorStats[$dirKey]['tmdb_ids'][$tmdbId] = true;
                }
                if ($favorito) {
                    $directorStats[$dirKey]['favorites_count']++;
                }
                if ($nota !== null) {
                    $directorStats[$dirKey]['rated_count']++;
                    $directorStats[$dirKey]['rating_sum'] += $nota;

                    if (
                        $directorStats[$dirKey]['best_rating'] === null
                        || $nota > $directorStats[$dirKey]['best_rating']
                    ) {
                        $directorStats[$dirKey]['best_rating'] = $nota;
                        $directorStats[$dirKey]['best_movie'] = $nome;
                    }
                } elseif ($favorito && $directorStats[$dirKey]['best_movie'] === '') {
                    $directorStats[$dirKey]['best_movie'] = $nome;
                }
            }

            if ($generoRaw !== '') {
                $parts = array_unique(array_filter(array_map('trim', explode(',', $generoRaw))));
                foreach ($parts as $genreName) {
                    $gKey = mb_strtolower($genreName);
                    if (! isset($genreStats[$gKey])) {
                        $genreStats[$gKey] = [
                            'name' => $genreName,
                            'count' => 0,
                            'watched_count' => 0,
                            'rated_count' => 0,
                            'rating_sum' => 0.0,
                            'favorites_count' => 0,
                        ];
                    }

                    $genreStats[$gKey]['count']++;
                    if ($assistido) {
                        $genreStats[$gKey]['watched_count']++;
                        if ($favorito) {
                            $genreStats[$gKey]['favorites_count']++;
                        }
                        if ($nota !== null) {
                            $genreStats[$gKey]['rated_count']++;
                            $genreStats[$gKey]['rating_sum'] += $nota;
                        }
                    }
                }
            }
        }

        usort($seedCandidates, function (array $a, array $b): int {
            if ($a['tier'] !== $b['tier']) {
                return $a['tier'] <=> $b['tier'];
            }
            if ($b['weight'] !== $a['weight']) {
                return $b['weight'] <=> $a['weight'];
            }
            if ($b['_watched_ts'] !== $a['_watched_ts']) {
                return $b['_watched_ts'] <=> $a['_watched_ts'];
            }

            return $a['_order'] <=> $b['_order'];
        });

        $seedPool = [];
        $seenSeedIds = [];
        foreach ($seedCandidates as $candidate) {
            if (isset($seenSeedIds[$candidate['tmdb_id']])) {
                continue;
            }
            $seenSeedIds[$candidate['tmdb_id']] = true;
            unset($candidate['_watched_ts'], $candidate['_order']);
            $seedPool[] = $candidate;
            if (count($seedPool) >= 25) {
                break;
            }
        }

        $seeds = array_slice($seedPool, 0, 5);

        $favoriteDirectors = [];
        foreach ($directorStats as $key => $stat) {
            $avgRating = $stat['rated_count'] > 0
                ? round($stat['rating_sum'] / $stat['rated_count'], 2)
                : null;
            $baseRating = $avgRating ?? 7.0;
            $score = ($baseRating * 1.5)
                + (min($stat['count'], 5) * 0.9)
                + ($stat['favorites_count'] * 1.5);

            $favoriteDirectors[$key] = [
                'name' => $stat['name'],
                'count' => $stat['count'],
                'rated_count' => $stat['rated_count'],
                'avg_rating' => $avgRating,
                'best_movie' => $stat['best_movie'],
                'best_rating' => $stat['best_rating'],
                'favorites_count' => $stat['favorites_count'],
                'tmdb_ids' => $stat['tmdb_ids'],
                'score' => round($score, 3),
            ];
        }

        uasort($favoriteDirectors, fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        $genreAffinities = [];
        foreach ($genreStats as $key => $stat) {
            $avgRating = $stat['rated_count'] > 0
                ? round($stat['rating_sum'] / $stat['rated_count'], 2)
                : null;
            $baseRating = $avgRating ?? 6.8;
            $score = ($baseRating * 1.3)
                + (min($stat['watched_count'], 8) * 0.6)
                + ($stat['favorites_count'] * 1.2);

            $genreAffinities[$key] = [
                'name' => $stat['name'],
                'count' => $stat['count'],
                'watched_count' => $stat['watched_count'],
                'rated_count' => $stat['rated_count'],
                'avg_rating' => $avgRating,
                'favorites_count' => $stat['favorites_count'],
                'score' => round($score, 3),
            ];
        }

        uasort($genreAffinities, fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        return [
            'library_tmdb_ids' => $libraryTmdbIds,
            'watched_tmdb_ids' => $watchedTmdbIds,
            'seeds' => $seeds,
            'seed_pool' => $seedPool,
            'favorite_directors' => $favoriteDirectors,
            'genre_affinities' => $genreAffinities,
        ];
    }

    public function pickDailySeeds(array $profile, string $salt, int $count = 4): array
    {
        $pool = $profile['seed_pool'] ?? $profile['seeds'] ?? [];
        if ($pool === [] || $count <= 0) {
            return [];
        }

        $tiers = [1 => [], 2 => [], 3 => []];
        foreach ($pool as $seed) {
            $tier = (int) ($seed['tier'] ?? 1);
            if (! isset($tiers[$tier])) {
                $tiers[$tier] = [];
            }
            $tiers[$tier][] = $seed;
        }

        ksort($tiers);

        $picked = [];
        foreach ($tiers as $tierSeeds) {
            if ($tierSeeds === []) {
                continue;
            }

            usort($tierSeeds, function (array $a, array $b) use ($salt): int {
                $hashA = sprintf('%u', crc32($salt . ':seed:' . $a['tmdb_id']));
                $hashB = sprintf('%u', crc32($salt . ':seed:' . $b['tmdb_id']));

                return $hashA <=> $hashB;
            });

            foreach ($tierSeeds as $seed) {
                $picked[] = $seed;
                if (count($picked) >= $count) {
                    return $picked;
                }
            }
        }

        return $picked;
    }

    public function buildDailyRecommendations(
        array $profile,
        array $dailySeeds,
        array $recommendationsBySeed,
        string $salt,
        int $limit = 10
    ): array {
        $libraryIds = $profile['library_tmdb_ids'] ?? [];
        $seedsById = [];
        foreach ($dailySeeds as $seed) {
            $seedsById[(int) $seed['tmdb_id']] = $seed;
        }

        $candidates = [];

        foreach ($recommendationsBySeed as $seedId => $items) {
            $seedId = (int) $seedId;
            if (! isset($seedsById[$seedId]) || ! is_array($items)) {
                continue;
            }

            $seed = $seedsById[$seedId];

            foreach ($items as $raw) {
                if (! is_array($raw)) {
                    continue;
                }

                $candidateId = (int) ($raw['id'] ?? 0);
                if ($candidateId <= 0 || empty($raw['poster_path']) || isset($libraryIds[$candidateId])) {
                    continue;
                }

                if (! isset($candidates[$candidateId])) {
                    $candidates[$candidateId] = [
                        'raw' => $raw,
                        'matched_seeds' => [],
                        'seed_weight_sum' => 0.0,
                    ];
                }

                if (! isset($candidates[$candidateId]['matched_seeds'][$seedId])) {
                    $candidates[$candidateId]['matched_seeds'][$seedId] = $seed;
                    $candidates[$candidateId]['seed_weight_sum'] += (float) ($seed['weight'] ?? 7.0);
                }
            }
        }

        if ($candidates === []) {
            return [];
        }

        $scored = [];
        foreach ($candidates as $candidateId => $candidate) {
            $raw = $candidate['raw'];
            $matchCount = count($candidate['matched_seeds']);
            $voteCount = (int) ($raw['vote_count'] ?? 0);
            $voteAvg = (float) ($raw['vote_average'] ?? 0.0);

            $qualityAdj = 0.0;
            if ($voteCount >= 50 && $voteAvg > 0) {
                if ($voteAvg >= 7.0) {
                    $qualityAdj = min(4.0, ($voteAvg - 6.5) * 1.5);
                } elseif ($voteAvg < 6.0) {
                    $qualityAdj = -min(2.0, (6.0 - $voteAvg));
                }
            }

            $dailyJitter = ((crc32("{$salt}:cand:{$candidateId}") & 0xFFFF) / 65535.0) * 2.5;

            $totalScore = $candidate['seed_weight_sum']
                + (($matchCount - 1) * 6.0)
                + $qualityAdj
                + $dailyJitter;

            $scored[] = [
                'raw' => $raw,
                'score' => $totalScore,
                'vote_average' => $voteAvg,
                'popularity' => (float) ($raw['popularity'] ?? 0.0),
            ];
        }

        usort($scored, function (array $a, array $b): int {
            if ($b['score'] !== $a['score']) {
                return $b['score'] <=> $a['score'];
            }
            if ($b['vote_average'] !== $a['vote_average']) {
                return $b['vote_average'] <=> $a['vote_average'];
            }

            return $b['popularity'] <=> $a['popularity'];
        });

        $results = [];
        foreach (array_slice($scored, 0, $limit) as $entry) {
            $results[] = $this->tmdb->normalizeMovie($entry['raw']);
        }

        return $results;
    }

    public function getDailyRecommendations(int $userId, ?string $dateKey = null): ?array
    {
        $dateKey = $dateKey ?: Carbon::now()->toDateString();
        $signature = $this->getUserLibrarySignature($userId);
        $cacheKey = "personal_daily_picks:v2:user:{$userId}:{$dateKey}:{$signature}";

        return Cache::remember($cacheKey, now()->addMinutes(360), function () use ($userId, $dateKey) {
            $profile = $this->getUserTasteProfile($userId);
            if (empty($profile['seed_pool'])) {
                return null;
            }

            $salt = "{$userId}:{$dateKey}";
            $dailySeeds = $this->pickDailySeeds($profile, $salt, 4);
            if ($dailySeeds === []) {
                return null;
            }

            $seedIds = array_map(static fn (array $s): int => (int) $s['tmdb_id'], $dailySeeds);
            $recommendationsBySeed = $this->tmdb->getRecommendedMoviesBatch($seedIds, 'pt-BR');

            $movies = $this->buildDailyRecommendations($profile, $dailySeeds, $recommendationsBySeed, $salt, 10);
            if ($movies === []) {
                return null;
            }

            $seedNames = array_map(
                static fn (array $s): string => Str::limit($s['nome'], 28),
                array_slice($dailySeeds, 0, 2)
            );
            $subtitle = count($seedNames) >= 2
                ? "Inspirado em {$seedNames[0]} e {$seedNames[1]} — muda todo dia com filmes que você ainda não viu"
                : "Inspirado em {$seedNames[0]} — muda todo dia com filmes que você ainda não viu";

            return [
                'key' => 'daily_for_you',
                'icon' => 'fa-solid fa-bullseye',
                'title' => 'Escolhidos do dia para você',
                'subtitle' => $subtitle,
                'movies' => $movies,
            ];
        });
    }

    public function computeAffinityFromProfile(array $profile, array $movieContext, array $cachedRecommendationsBySeed = []): ?array
    {
        $tmdbId = (int) ($movieContext['tmdb_id'] ?? 0);
        $director = trim((string) ($movieContext['director'] ?? ''));
        $genres = array_values(array_filter(array_map(
            static fn ($g): string => trim((string) $g),
            $movieContext['genres'] ?? []
        )));

        $reasons = [];
        $isHigh = false;

        // 1. Seed match (já aparece nas recomendações cacheadas dos favoritos do usuário)
        if ($tmdbId > 0 && $cachedRecommendationsBySeed !== []) {
            $seedsById = [];
            foreach (($profile['seed_pool'] ?? $profile['seeds'] ?? []) as $seed) {
                $seedsById[(int) $seed['tmdb_id']] = $seed;
            }

            $matchedSeeds = [];
            foreach ($cachedRecommendationsBySeed as $seedId => $items) {
                if (! isset($seedsById[(int) $seedId]) || ! is_array($items)) {
                    continue;
                }
                foreach ($items as $raw) {
                    if ((int) ($raw['id'] ?? 0) === $tmdbId) {
                        $matchedSeeds[] = $seedsById[(int) $seedId];
                        break;
                    }
                }
            }

            if ($matchedSeeds !== []) {
                usort($matchedSeeds, fn (array $a, array $b): int => ($b['weight'] ?? 0) <=> ($a['weight'] ?? 0));
                $names = array_map(static fn (array $s): string => $s['nome'], $matchedSeeds);

                if (count($names) >= 2) {
                    $isHigh = true;
                    $reasons[] = "Recomendado porque você curtiu {$names[0]} e {$names[1]}";
                } else {
                    $seed = $matchedSeeds[0];
                    if (($seed['nota'] ?? 0) >= 8.5 || ! empty($seed['favorito'])) {
                        $isHigh = true;
                    }
                    $reasons[] = "Recomendado porque você curtiu {$names[0]}";
                }
            }
        }

        // 2. Director match
        if ($director !== '') {
            $dirKey = mb_strtolower($director);
            $dirInfo = $profile['favorite_directors'][$dirKey] ?? null;

            if ($dirInfo !== null) {
                $isSameOnlyWatchedMovie = $dirInfo['count'] === 1
                    && $tmdbId > 0
                    && isset($dirInfo['tmdb_ids'][$tmdbId]);

                if (! $isSameOnlyWatchedMovie) {
                    if ($dirInfo['count'] >= 2 && ($dirInfo['avg_rating'] === null || $dirInfo['avg_rating'] >= 7.5 || $dirInfo['favorites_count'] >= 1)) {
                        $isHigh = $isHigh || ($dirInfo['avg_rating'] !== null && $dirInfo['avg_rating'] >= 8.0);
                        $avgText = $dirInfo['avg_rating'] !== null
                            ? ' (média ' . number_format($dirInfo['avg_rating'], 1, ',', '.') . ')'
                            : '';
                        $reasons[] = "Você já viu {$dirInfo['count']} filmes de {$dirInfo['name']}{$avgText}";
                    } elseif (($dirInfo['best_rating'] !== null && $dirInfo['best_rating'] >= 8.5) || $dirInfo['favorites_count'] >= 1) {
                        $suffix = $dirInfo['best_rating'] !== null
                            ? ' (sua nota ' . number_format($dirInfo['best_rating'], 1, ',', '.') . ')'
                            : ' (favorito)';
                        $reasons[] = "Mesmo diretor de {$dirInfo['best_movie']}{$suffix}";
                    }
                }
            }
        }

        // 3. Genre match (restrito: só entra como reforço ou quando >= 2 gêneros fortes combinam)
        if ($genres !== []) {
            $strongMatchedGenres = [];
            foreach ($genres as $gName) {
                $gKey = mb_strtolower($gName);
                $gInfo = $profile['genre_affinities'][$gKey] ?? null;
                if ($gInfo === null || $gInfo['watched_count'] < 4) {
                    continue;
                }
                if (($gInfo['avg_rating'] === null || $gInfo['avg_rating'] < 8.0) && $gInfo['favorites_count'] < 2) {
                    continue;
                }
                $strongMatchedGenres[] = $gInfo;
            }

            if ($strongMatchedGenres !== [] && ($reasons !== [] || count($strongMatchedGenres) >= 2)) {
                usort($strongMatchedGenres, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);
                $bestMatchedGenre = $strongMatchedGenres[0];

                if ($bestMatchedGenre['avg_rating'] !== null) {
                    if ($bestMatchedGenre['avg_rating'] >= 8.5 && $reasons !== []) {
                        $isHigh = true;
                    }
                    $reasons[] = 'Você costuma dar média ' . number_format($bestMatchedGenre['avg_rating'], 1, ',', '.') . " em {$bestMatchedGenre['name']}";
                } else {
                    $reasons[] = "Um dos seus gêneros favoritos ({$bestMatchedGenre['name']})";
                }
            }
        }

        if ($reasons === []) {
            return null;
        }

        return [
            'level' => $isHigh ? 'high' : 'medium',
            'headline' => $isHigh ? 'Alta afinidade com seu perfil' : 'Combina com o seu gosto',
            'reasons' => array_slice($reasons, 0, 2),
        ];
    }

    public function getMovieAffinity(int $userId, array $movieContext): ?array
    {
        $profile = $this->getUserTasteProfile($userId);
        $dateKey = Carbon::now()->toDateString();
        $dailySeeds = $this->pickDailySeeds($profile, "{$userId}:{$dateKey}", 4);

        $seedIdsToCheck = [];
        foreach (array_merge($profile['seeds'] ?? [], $dailySeeds) as $seed) {
            $seedId = (int) ($seed['tmdb_id'] ?? 0);
            if ($seedId > 0) {
                $seedIdsToCheck[$seedId] = true;
            }
        }

        $cachedBySeed = [];
        foreach (array_keys($seedIdsToCheck) as $seedId) {
            $cached = Cache::get("tmdb:recommendations:v1:{$seedId}:pt-BR");
            if (is_array($cached)) {
                $cachedBySeed[$seedId] = $cached;
            }
        }

        return $this->computeAffinityFromProfile($profile, $movieContext, $cachedBySeed);
    }

    private function getUserLibrarySignature(int $userId): string
    {
        $summary = Filme::where('user_id', $userId)
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('MAX(updated_at) as latest_updated')
            ->selectRaw('SUM(CASE WHEN assistido = 1 THEN 1 ELSE 0 END) as watched')
            ->selectRaw('SUM(CASE WHEN favorito = 1 THEN 1 ELSE 0 END) as favorites')
            ->first();

        return md5(implode('|', [
            (int) ($summary->total ?? 0),
            (string) ($summary->latest_updated ?? ''),
            (int) ($summary->watched ?? 0),
            (int) ($summary->favorites ?? 0),
        ]));
    }
}
