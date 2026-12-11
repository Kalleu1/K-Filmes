<?php

namespace App\Http\Controllers\Dev;

use App\Http\Controllers\Controller;
use App\Models\Filme;
use App\Services\TMDBService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class SagaLabController extends Controller
{
    private const ROMAN_NUMERALS = [
        1 => 'I',
        2 => 'II',
        3 => 'III',
        4 => 'IV',
        5 => 'V',
        6 => 'VI',
        7 => 'VII',
        8 => 'VIII',
        9 => 'IX',
        10 => 'X',
        11 => 'XI',
        12 => 'XII',
    ];

    public function index(Request $request, TMDBService $tmdb)
    {
        abort_unless(app()->environment('local'), 404);

        $presets = $this->presets();
        $slug = (string) $request->query('saga', 'harry-potter');
        if (! isset($presets[$slug])) {
            $slug = 'harry-potter';
        }

        $sim = (string) $request->query('sim', 'real');
        if (! in_array($sim, ['real', 'half', 'full'], true)) {
            $sim = 'real';
        }

        $preset = $presets[$slug];
        $collection = $tmdb->getCollection((int) $preset['tmdb_collection_id']);
        $parts = $collection['parts'] ?? [];

        $partIds = array_values(array_filter(array_map(
            static fn (array $part): int => (int) ($part['id'] ?? 0),
            $parts
        )));

        $userFilmes = $partIds !== []
            ? Filme::where('user_id', Auth::id())
                ->whereIn('tmdb_id', $partIds)
                ->get(['id', 'tmdb_id', 'assistido', 'nota', 'data_assistida', 'comentarios', 'favorito'])
                ->keyBy('tmdb_id')
            : collect();

        $totalCount = count($parts);
        $simWatchedLimit = match ($sim) {
            'full' => $totalCount,
            'half' => (int) max(1, floor($totalCount / 2)),
            default => 0,
        };

        $chapters = [];
        $nextFound = false;
        $watchedCount = 0;
        $ratingSum = 0.0;
        $ratedCount = 0;
        $bestChapter = null;

        $simulatedRatings = [8.4, 8.7, 9.2, 8.9, 8.6, 9.0, 8.8, 9.5];

        foreach ($parts as $idx => $part) {
            $num = $idx + 1;
            $tmdbId = (int) $part['id'];
            $local = $userFilmes->get($tmdbId);

            $watched = $local ? (bool) $local->assistido : false;
            $rating = $local && $local->nota !== null ? (float) $local->nota : null;
            $watchedDate = $local && $local->data_assistida
                ? Carbon::parse($local->data_assistida)->format('d/m/Y')
                : null;
            $comment = $local ? $local->comentarios : null;

            if ($sim !== 'real') {
                if ($idx < $simWatchedLimit) {
                    $watched = true;
                    $rating = $rating ?? $simulatedRatings[$idx % count($simulatedRatings)];
                    $watchedDate = $watchedDate ?? Carbon::now()->subDays(($simWatchedLimit - $idx) * 9)->format('d/m/Y');
                    $comment = $comment ?: ($idx === 0 ? 'O início de tudo — atmosfera inesquecível.' : null);
                } else {
                    $watched = false;
                    $rating = null;
                    $watchedDate = null;
                    $comment = null;
                }
            }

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
                'local_id' => $local ? (int) $local->id : null,
                'url' => ($local && $local->assistido)
                    ? route('filmes.show', $local->id)
                    : route('filmes.showTmdb', $tmdbId),
                'title' => $part['title'] ?? 'Capítulo',
                'year' => $year,
                'overview' => $part['overview'] ?? '',
                'poster_url' => ! empty($part['poster_path'])
                    ? $tmdb->getImageUrl($part['poster_path'], 'w500')
                    : asset('imgs/poster-placeholder.svg'),
                'backdrop_url' => ! empty($part['backdrop_path'])
                    ? $tmdb->getImageUrl($part['backdrop_path'], 'w1280')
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

        $progressPercent = $totalCount > 0
            ? (int) round(($watchedCount / $totalCount) * 100)
            : 0;

        $currentRank = $this->resolveRank($preset['ranks'], $progressPercent);
        $nextChapter = collect($chapters)->firstWhere('is_next', true);
        $avgRating = $ratedCount > 0 ? round($ratingSum / $ratedCount, 1) : null;

        $heroBackdropPath = $collection['backdrop_path']
            ?? ($parts[0]['backdrop_path'] ?? ($parts[0]['poster_path'] ?? null));
        $heroBackdropUrl = $heroBackdropPath
            ? $tmdb->getImageUrl($heroBackdropPath, 'w1280')
            : asset('imgs/poster-placeholder.svg');

        $logoUrl = null;
        if (! empty($parts[0]['id'])) {
            try {
                $logos = $tmdb->getMovieLogos((int) $parts[0]['id']);
                $logoUrl = $logos[0]['preview_url'] ?? null;
            } catch (\Throwable $e) {
                $logoUrl = null;
            }
        }

        $ostPreview = $this->fetchItunesPreview($preset['ost_query']);
        $ratingCurve = $this->buildRatingCurve($chapters);

        return view('dev.saga-lab', [
            'presets' => $presets,
            'preset' => $preset,
            'activeSlug' => $slug,
            'sim' => $sim,
            'collection' => $collection,
            'heroBackdropUrl' => $heroBackdropUrl,
            'logoUrl' => $logoUrl,
            'chapters' => $chapters,
            'watchedCount' => $watchedCount,
            'totalCount' => $totalCount,
            'progressPercent' => $progressPercent,
            'currentRank' => $currentRank,
            'avgRating' => $avgRating,
            'bestChapter' => $bestChapter,
            'nextChapter' => $nextChapter,
            'ostPreview' => $ostPreview,
            'ratingCurve' => $ratingCurve,
        ]);
    }

    private function resolveRank(array $ranks, int $percent): string
    {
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

        return $ranks[0] ?? 'Início da jornada';
    }

    private function buildRatingCurve(array $chapters): ?array
    {
        $rated = array_values(array_filter(
            $chapters,
            static fn (array $ch): bool => $ch['rating'] !== null
        ));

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
        $polylineParts = [];

        foreach ($rated as $i => $ch) {
            $x = $count > 1 ? $padX + (($i / ($count - 1)) * $usableW) : ($width / 2);
            $normY = max(0.0, min(10.0, (float) $ch['rating'])) / 10.0;
            $y = $padY + ((1.0 - $normY) * $usableH);

            $xRounded = round($x, 1);
            $yRounded = round($y, 1);
            $polylineParts[] = "{$xRounded},{$yRounded}";

            $points[] = [
                'x' => $xRounded,
                'y' => $yRounded,
                'roman' => $ch['roman'],
                'title' => $ch['title'],
                'rating' => number_format((float) $ch['rating'], 1, ',', '.'),
            ];
        }

        $firstX = $points[0]['x'];
        $lastX = $points[$count - 1]['x'];
        $baseY = $height - $padY + 8;
        $areaPoints = "{$firstX},{$baseY} " . implode(' ', $polylineParts) . " {$lastX},{$baseY}";

        return [
            'width' => $width,
            'height' => $height,
            'polyline' => implode(' ', $polylineParts),
            'area' => $areaPoints,
            'points' => $points,
        ];
    }

    private function fetchItunesPreview(string $query): ?array
    {
        $cacheKey = 'itunes:ost:v1:' . md5($query);

        return Cache::remember($cacheKey, now()->addDays(7), function () use ($query) {
            try {
                $response = Http::timeout(3)->get('https://itunes.apple.com/search', [
                    'term' => $query,
                    'media' => 'music',
                    'entity' => 'song',
                    'limit' => 5,
                ]);

                if (! $response->successful()) {
                    return null;
                }

                foreach ($response->json('results', []) as $track) {
                    if (! empty($track['previewUrl'])) {
                        return [
                            'preview_url' => $track['previewUrl'],
                            'track_name' => $track['trackName'] ?? 'Tema Original',
                            'artist_name' => $track['artistName'] ?? '',
                        ];
                    }
                }

                return null;
            } catch (\Throwable $e) {
                return null;
            }
        });
    }

    private function presets(): array
    {
        return [
            'harry-potter' => [
                'slug' => 'harry-potter',
                'label' => 'Harry Potter',
                'tmdb_collection_id' => 1241,
                'shader' => 'lumos-mist',
                'name' => 'O Mundo Bruxo de Harry Potter',
                'epigraph' => '“A felicidade pode ser encontrada mesmo nas horas mais difíceis, se você lembrar de acender a luz.”',
                'theme_accent_rgb' => '234, 184, 72',
                'theme_secondary_rgb' => '124, 168, 224',
                'theme_dark_rgb' => '11, 14, 24',
                'ost_query' => "Hedwig's Theme John Williams",
                'ost_label' => "Hedwig's Theme",
                'unit_label' => 'Anos em Hogwarts',
                'ranks' => [
                    'Carta a caminho',
                    'Primeiranista',
                    'Armada de Dumbledore',
                    'Caça às Horcruxes',
                    'Mestre das Relíquias',
                ],
            ],
            'duna' => [
                'slug' => 'duna',
                'label' => 'Duna',
                'tmdb_collection_id' => 726871,
                'shader' => 'spice-wind',
                'name' => 'Crônicas de Arrakis — Duna',
                'epigraph' => '“O medo é o assassino da mente. Quem controla a especiaria, controla o universo.”',
                'theme_accent_rgb' => '230, 154, 74',
                'theme_secondary_rgb' => '64, 178, 255',
                'theme_dark_rgb' => '20, 14, 10',
                'ost_query' => "Paul's Dream Hans Zimmer",
                'ost_label' => "Paul's Dream",
                'unit_label' => 'Travessias no Deserto',
                'ranks' => [
                    'Rumo a Arrakis',
                    'Forasteiro',
                    'Entre os Fremen',
                    'Cavaleiro de Verme',
                    "Muad'Dib",
                ],
            ],
            'batman' => [
                'slug' => 'batman',
                'label' => 'Batman (Nolan)',
                'tmdb_collection_id' => 263,
                'shader' => 'noir-rain',
                'name' => 'A Trilogia do Cavaleiro das Trevas',
                'epigraph' => '“Ou você morre como herói, ou vive o bastante para se tornar o vilão.”',
                'theme_accent_rgb' => '142, 176, 214',
                'theme_secondary_rgb' => '212, 134, 58',
                'theme_dark_rgb' => '10, 12, 16',
                'ost_query' => 'A Dark Knight Hans Zimmer',
                'ost_label' => 'A Dark Knight',
                'unit_label' => 'Noites em Gotham',
                'ranks' => [
                    'Sombras de Gotham',
                    'Treinamento',
                    'Vigilante',
                    'O Símbolo',
                    'O Cavaleiro das Trevas',
                ],
            ],
            'senhor-dos-aneis' => [
                'slug' => 'senhor-dos-aneis',
                'label' => 'Senhor dos Anéis',
                'tmdb_collection_id' => 119,
                'shader' => 'embers-glow',
                'name' => 'A Jornada da Terra-Média',
                'epigraph' => '“Até a menor pessoa pode mudar o curso do futuro.”',
                'theme_accent_rgb' => '238, 166, 62',
                'theme_secondary_rgb' => '214, 88, 36',
                'theme_dark_rgb' => '18, 12, 9',
                'ost_query' => 'Concerning Hobbits Howard Shore',
                'ost_label' => 'Concerning Hobbits',
                'unit_label' => 'Capítulos da Demanda',
                'ranks' => [
                    'No Condado',
                    'A Sociedade do Anel',
                    'As Duas Torres',
                    'Rumo a Mordor',
                    'Guardião da Terra-Média',
                ],
            ],
        ];
    }
}
