<?php

namespace App\Services;

use App\Models\Filme;
use Illuminate\Support\Collection;

class EstatisticasService
{
    private const MONTH_LABELS = [
        1 => 'Jan',
        2 => 'Fev',
        3 => 'Mar',
        4 => 'Abr',
        5 => 'Mai',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Ago',
        9 => 'Set',
        10 => 'Out',
        11 => 'Nov',
        12 => 'Dez',
    ];

    public function getAvailableYears(int $userId): array
    {
        $dates = Filme::where('user_id', $userId)
            ->where('assistido', true)
            ->whereNotNull('data_assistida')
            ->pluck('data_assistida');

        $years = [];
        foreach ($dates as $dateValue) {
            $yearStr = substr((string) $dateValue, 0, 4);
            if (ctype_digit($yearStr)) {
                $years[(int) $yearStr] = true;
            }
        }

        $yearList = array_keys($years);
        rsort($yearList, SORT_NUMERIC);

        return $yearList;
    }

    public function getStats(int $userId, ?int $year = null): array
    {
        $librarySummary = Filme::where('user_id', $userId)
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN assistido = 0 THEN 1 ELSE 0 END) as unwatched')
            ->first();

        $watchedQuery = Filme::where('user_id', $userId)
            ->where('assistido', true);

        if ($year !== null) {
            $watchedQuery->whereYear('data_assistida', $year);
        }

        $watchedFilmes = $watchedQuery->get([
            'id',
            'tmdb_id',
            'nome',
            'poster',
            'genero',
            'diretor',
            'plataforma',
            'nota',
            'comentarios',
            'favorito',
            'data_assistida',
            'ano_lancamento',
            'color_palette',
            'custom_accent_rgb',
        ]);

        return $this->buildStatsFromCollection(
            $watchedFilmes,
            (int) ($librarySummary->total ?? 0),
            (int) ($librarySummary->unwatched ?? 0)
        );
    }

    public function buildStatsFromCollection(
        Collection $watchedFilmes,
        int $libraryTotal = 0,
        int $unwatchedCount = 0
    ): array {
        $watchedCount = $watchedFilmes->count();
        $rated = $watchedFilmes->filter(static fn (Filme $f): bool => $f->nota !== null);

        $averageRating = $rated->isNotEmpty()
            ? round((float) $rated->avg(static fn (Filme $f): float => (float) $f->nota), 1)
            : 0.0;

        $highestRating = $rated->isNotEmpty()
            ? round((float) $rated->max(static fn (Filme $f): float => (float) $f->nota), 1)
            : null;

        $favoritesCount = $watchedFilmes->where('favorito', true)->count();
        $reviewsCount = $watchedFilmes->filter(
            static fn (Filme $f): bool => trim((string) $f->comentarios) !== ''
        )->count();

        // Atividade mensal
        $monthCounts = array_fill(1, 12, 0);
        foreach ($watchedFilmes as $filme) {
            if (empty($filme->data_assistida)) {
                continue;
            }
            $timestamp = strtotime((string) $filme->data_assistida);
            if ($timestamp !== false) {
                $month = (int) date('n', $timestamp);
                if (isset($monthCounts[$month])) {
                    $monthCounts[$month]++;
                }
            }
        }
        $maxMonth = max(1, max($monthCounts));
        $byMonth = [];
        foreach (self::MONTH_LABELS as $monthNum => $label) {
            $count = $monthCounts[$monthNum];
            $byMonth[] = [
                'month' => $monthNum,
                'label' => $label,
                'count' => $count,
                'percent' => $count > 0 ? (int) round(($count / $maxMonth) * 100) : 0,
            ];
        }

        // Distribuição de notas
        $buckets = [
            '0-2' => 0,
            '3-4' => 0,
            '5-6' => 0,
            '7-8' => 0,
            '9-10' => 0,
        ];
        foreach ($rated as $filme) {
            $score = (float) $filme->nota;
            if ($score <= 2.4) {
                $buckets['0-2']++;
            } elseif ($score <= 4.4) {
                $buckets['3-4']++;
            } elseif ($score <= 6.4) {
                $buckets['5-6']++;
            } elseif ($score <= 8.4) {
                $buckets['7-8']++;
            } else {
                $buckets['9-10']++;
            }
        }
        $maxBucket = max(1, max($buckets));
        $ratingDistribution = [];
        foreach ($buckets as $label => $count) {
            $ratingDistribution[] = [
                'label' => $label,
                'count' => $count,
                'percent' => $count > 0 ? (int) round(($count / $maxBucket) * 100) : 0,
            ];
        }

        // Gêneros favoritos
        $genreCounts = [];
        foreach ($watchedFilmes as $filme) {
            if (empty($filme->genero)) {
                continue;
            }
            foreach (explode(',', (string) $filme->genero) as $part) {
                $genre = trim($part);
                if ($genre !== '') {
                    $genreCounts[$genre] = ($genreCounts[$genre] ?? 0) + 1;
                }
            }
        }
        arsort($genreCounts);
        $topGenresSlice = array_slice($genreCounts, 0, 6, true);
        $maxGenre = max(1, empty($topGenresSlice) ? 1 : max($topGenresSlice));
        $topGenres = [];
        foreach ($topGenresSlice as $name => $count) {
            $topGenres[] = [
                'name' => (string) $name,
                'count' => $count,
                'percent' => (int) round(($count / $maxGenre) * 100),
            ];
        }

        // Diretores mais assistidos
        $directorMap = [];
        foreach ($watchedFilmes as $filme) {
            $director = trim((string) $filme->diretor);
            if ($director === '') {
                continue;
            }
            if (!isset($directorMap[$director])) {
                $directorMap[$director] = ['count' => 0, 'ratings' => []];
            }
            $directorMap[$director]['count']++;
            if ($filme->nota !== null) {
                $directorMap[$director]['ratings'][] = (float) $filme->nota;
            }
        }
        uasort($directorMap, static function (array $a, array $b): int {
            if ($b['count'] !== $a['count']) {
                return $b['count'] <=> $a['count'];
            }
            $avgA = empty($a['ratings']) ? 0.0 : array_sum($a['ratings']) / count($a['ratings']);
            $avgB = empty($b['ratings']) ? 0.0 : array_sum($b['ratings']) / count($b['ratings']);

            return $avgB <=> $avgA;
        });
        $topDirectors = [];
        foreach (array_slice($directorMap, 0, 6, true) as $name => $data) {
            $avg = !empty($data['ratings'])
                ? round(array_sum($data['ratings']) / count($data['ratings']), 1)
                : null;
            $topDirectors[] = [
                'name' => (string) $name,
                'count' => $data['count'],
                'avg_rating' => $avg,
            ];
        }

        // Plataformas mais usadas
        $platformCounts = [];
        foreach ($watchedFilmes as $filme) {
            $platform = trim((string) $filme->plataforma);
            if ($platform !== '') {
                $platformCounts[$platform] = ($platformCounts[$platform] ?? 0) + 1;
            }
        }
        arsort($platformCounts);
        $topPlatformsSlice = array_slice($platformCounts, 0, 6, true);
        $maxPlatform = max(1, empty($topPlatformsSlice) ? 1 : max($topPlatformsSlice));
        $topPlatforms = [];
        foreach ($topPlatformsSlice as $name => $count) {
            $topPlatforms[] = [
                'name' => (string) $name,
                'count' => $count,
                'percent' => (int) round(($count / $maxPlatform) * 100),
            ];
        }

        // Destaques do período
        $highlights = $rated
            ->sort(static function (Filme $a, Filme $b): int {
                $ratingCmp = (float) $b->nota <=> (float) $a->nota;
                if ($ratingCmp !== 0) {
                    return $ratingCmp;
                }

                $favCmp = (int) $b->favorito <=> (int) $a->favorito;
                if ($favCmp !== 0) {
                    return $favCmp;
                }

                $dateCmp = strcmp((string) $b->data_assistida, (string) $a->data_assistida);
                if ($dateCmp !== 0) {
                    return $dateCmp;
                }

                return strcasecmp((string) $a->nome, (string) $b->nome);
            })
            ->take(5)
            ->values();

        return [
            'summary' => [
                'watched_count' => $watchedCount,
                'average_rating' => $averageRating,
                'favorites_count' => $favoritesCount,
                'reviews_count' => $reviewsCount,
                'library_total' => $libraryTotal,
                'unwatched_count' => $unwatchedCount,
                'highest_rating' => $highestRating,
            ],
            'by_month' => $byMonth,
            'rating_distribution' => $ratingDistribution,
            'top_genres' => $topGenres,
            'top_directors' => $topDirectors,
            'top_platforms' => $topPlatforms,
            'highlights' => $highlights,
            'color_profile' => $this->buildColorProfile($watchedFilmes),
        ];
    }

    private function buildColorProfile(Collection $watchedFilmes): array
    {
        $withColor = $watchedFilmes
            ->filter(static fn (Filme $f): bool => is_array($f->color_palette) && isset($f->color_palette['primary']))
            ->values();

        if ($withColor->isEmpty()) {
            return [
                'has_colors' => false,
                'barcode' => [],
                'aura_colors' => [],
                'moods' => [],
            ];
        }

        // Movie Barcode cronológico (até 40 filmes mais recentes do período)
        $ordered = $withColor
            ->sortBy(static fn (Filme $f): string => sprintf('%s-%010d', $f->data_assistida ?: '0000-00-00', $f->id))
            ->values();

        if ($ordered->count() > 40) {
            $ordered = $ordered->slice($ordered->count() - 40)->values();
        }

        $barcode = $ordered->map(static function (Filme $filme): array {
            $theme = $filme->resolved_color_theme;

            return [
                'id' => $filme->id,
                'nome' => $filme->nome,
                'primary' => $theme['primary'],
                'secondary' => $theme['secondary'],
                'date_label' => $filme->data_assistida
                    ? date('d/m/Y', strtotime((string) $filme->data_assistida))
                    : null,
                'nota' => $filme->nota !== null ? number_format((float) $filme->nota, 1) : null,
            ];
        })->all();

        // Aura dos favoritos (fallback para maiores notas)
        $auraSource = $withColor->where('favorito', true)->values();
        if ($auraSource->count() < 3) {
            $auraSource = $withColor
                ->sortByDesc(static fn (Filme $f): float => (float) ($f->nota ?? 0))
                ->values();
        }

        $auraColors = $auraSource
            ->map(static fn (Filme $f): string => $f->resolved_color_theme['primary'])
            ->unique()
            ->take(5)
            ->values()
            ->all();

        // Distribuição por clima cromático
        $moodBuckets = [
            'quentes' => ['label' => 'Quentes & Dourados', 'swatch' => '230,135,62', 'count' => 0],
            'naturais' => ['label' => 'Verdes & Naturais', 'swatch' => '74,178,128', 'count' => 0],
            'frios' => ['label' => 'Frios & Noturnos', 'swatch' => '72,148,214', 'count' => 0],
            'neon' => ['label' => 'Neon & Violeta', 'swatch' => '176,92,224', 'count' => 0],
            'noir' => ['label' => 'Noir & P&B', 'swatch' => '172,178,190', 'count' => 0],
        ];

        foreach ($withColor as $filme) {
            $theme = $filme->resolved_color_theme;
            if (! empty($theme['is_monochrome'])) {
                $moodBuckets['noir']['count']++;
                continue;
            }

            $hue = (int) ($theme['hue'] ?? 0);
            if ($hue < 65 || $hue >= 330) {
                $moodBuckets['quentes']['count']++;
            } elseif ($hue < 165) {
                $moodBuckets['naturais']['count']++;
            } elseif ($hue < 260) {
                $moodBuckets['frios']['count']++;
            } else {
                $moodBuckets['neon']['count']++;
            }
        }

        $totalColored = $withColor->count();
        $moods = collect($moodBuckets)
            ->filter(static fn (array $bucket): bool => $bucket['count'] > 0)
            ->sortByDesc('count')
            ->map(static fn (array $bucket): array => [
                'label' => $bucket['label'],
                'swatch' => $bucket['swatch'],
                'count' => $bucket['count'],
                'percent' => (int) round(($bucket['count'] / max(1, $totalColored)) * 100),
            ])
            ->values()
            ->all();

        return [
            'has_colors' => true,
            'barcode' => $barcode,
            'aura_colors' => $auraColors,
            'moods' => $moods,
        ];
    }
}
