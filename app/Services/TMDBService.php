<?php

namespace App\Services;

use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TMDBService
{
    protected $base;

    protected $key;

    protected $imageBase;

    protected $imageSizes = [
        'w92',
        'w154',
        'w185',
        'w342',
        'w500',
        'w1280',
        'original'];

    public function __construct()
    {
        $this->base = config('services.tmdb.base_url', 'https://api.themoviedb.org/3/');
        $this->key = config('services.tmdb.key');
        $this->initConfig();
    }

    protected function remember(string $key, int $minutes, \Closure $callback)
    {
        return Cache::remember($key, now()->addMinutes($minutes), $callback);
    }

    protected function initConfig()
    {
        $config = Cache::remember('tmdb_configuration', 60 * 24, function () {
            try {
                $resp = Http::timeout(6)->retry(2, 200)->get($this->base.'configuration', [
                    'api_key' => $this->key,
                ]);

                return $resp->successful() ? $resp->json() : null;
            } catch (\Throwable $e) {
                Log::warning('TMDB configuration request failed', ['error' => $e->getMessage()]);

                return null;
            }
        });

        if ($config && isset($config['images'])) {
            $this->imageBase = $config['images']['secure_base_url'] ?? $config['images']['base_url'];

            // CORREÇÃO:
            // Pegamos os tamanhos de poster E de backdrop e juntamos tudo num array só
            $posters = $config['images']['poster_sizes'] ?? [];
            $backdrops = $config['images']['backdrop_sizes'] ?? [];

            // array_merge junta as duas listas e array_unique remove duplicados (como w780 que tem nos dois)
            $logos = $config['images']['logo_sizes'] ?? [];
            $this->imageSizes = array_unique(array_merge($posters, $backdrops, $logos));
        } else {
            $this->imageBase = config('services.tmdb.image_url', 'https://image.tmdb.org/t/p/');
            $this->imageSizes = ['w1280'];
        }
    }

    protected function get($endpoint, $params = [])
    {
        $params['api_key'] = $this->key;
        $url = rtrim($this->base, '/').'/'.ltrim($endpoint, '/');

        try {
            $resp = Http::timeout(6)->retry(2, 200)->get($url, $params);

            return $resp->successful() ? $resp->json() : null;
        } catch (\Throwable $e) {
            Log::warning('TMDB request failed', [
                'endpoint' => $endpoint,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    public function discoverMovies(array $params = []): ?array
    {
        return $this->get('discover/movie', $params);
    }

    // PADRONIZAÇÃO

    public function normalizeMovie(array|object $movie): object
    {
        if (is_object($movie)) {
            $movie = (array) $movie;
        }

        return (object) [
            'tmdb_id' => $movie['id'] ?? null,
            'nome' => $movie['title'] ?? $movie['name'] ?? 'Sem título',
            'ano' => isset($movie['release_date']) ? substr($movie['release_date'], 0, 4) : null,
            'poster_url' => $this->getImageUrl($movie['poster_path'] ?? null, 'w500'),
            'nota' => $movie['vote_average'] ?? null,
            'diretor' => $movie['director'] ?? null,
            'genero' => isset($movie['genres'][0]['name']) ? $movie['genres'][0]['name'] : null,
        ];
    }

    public function normalizeMovies(array $movies): array
    {
        return collect($movies)->map(fn ($m) => $this->normalizeMovie($m))->toArray();
    }

    public function searchMovies(string $query, int $page = 1)
    {
        $key = 'tmdb:search:'.Str::slug($query).":{$page}";

        return $this->remember($key, 15, function () use ($query, $page) {
            return $this->get('search/movie', [
                'query' => $query,
                'page' => $page,
                'include_adult' => false,
                'language' => 'pt-BR',
            ]);
        });
    }

    public function getMovie(int $id, string $language = 'pt-BR')
    {
        $cacheKey = "tmdb:movie:v4:{$id}:{$language}";

        return $this->remember($cacheKey, 720, function () use ($id, $language) {

            $movie = $this->get("movie/{$id}", [
                'append_to_response' => 'credits,images,videos,watch/providers',
                'include_video_language' => 'pt,en,null',
                'language' => $language,
            ]);

            if (! $movie || empty($movie['id'])) {
                $movie = $this->get("movie/{$id}", [
                    'append_to_response' => 'credits,images,videos,watch/providers',
                    'include_video_language' => 'pt,en,null',
                    'language' => 'en-US',
                ]);
            }

            if (! $movie) {
                return null;
            }

            $director = null;
            if (! empty($movie['credits']['crew'])) {
                $dir = collect($movie['credits']['crew'])
                    ->firstWhere('job', 'Director');
                $director = $dir['name'] ?? null;
            }

            return [
                'id' => $movie['id'],
                'imdb_id' => $movie['imdb_id'] ?? null,
                'belongs_to_collection' => $movie['belongs_to_collection'] ?? null,
                'title' => $movie['title'] ?? null,
                'tagline' => $movie['tagline'] ?? null,
                'overview' => $movie['overview'] ?? null,
                'genres' => $movie['genres'] ?? [],
                'director' => $director,
                'vote_average' => $movie['vote_average'] ?? null,
                'poster_path' => $movie['poster_path'] ?? null,
                'backdrop_path' => $movie['backdrop_path'] ?? null,
                'credits' => $movie['credits'] ?? [],
                'videos' => $movie['videos']['results'] ?? [],
                'watch_providers' => $movie['watch/providers']['results'] ?? [],
                // Adicionado: duração e data de lançamento para uso nas views
                'runtime' => $movie['runtime'] ?? null,
                'release_date' => $movie['release_date'] ?? null,
            ];
        });
    }

    public function getMoviePosters(int $tmdbId)
    {
        $key = "tmdb:v4:movie:{$tmdbId}:posters";

        return $this->remember($key, 10080, function () use ($tmdbId) {
            $response = $this->get("movie/{$tmdbId}/images");
            if (! $response || empty($response['posters'])) {
                return [];
            }

            $posters = collect($response['posters'])->map(function ($item) {
                return [
                    'poster_path' => $item['file_path'],
                    'preview_url' => $this->getImageUrl($item['file_path'], 'w780'),
                    'language' => $item['iso_639_1'] ?? null,
                    'vote_average' => $item['vote_average'] ?? 0,
                    'vote_count' => $item['vote_count'] ?? 0,
                ];
            });

            return $posters->sort(function ($a, $b) {
                $langPriority = function ($lang) {
                    if ($lang === null) {
                        return 1;
                    } // Pôsteres sem título primeiro
                    if ($lang === 'pt' || $lang === 'br') {
                        return 2;
                    }
                    if ($lang === 'en') {
                        return 3;
                    }

                    return 4;
                };

                $pA = $langPriority($a['language']);
                $pB = $langPriority($b['language']);

                if ($pA !== $pB) {
                    return $pA <=> $pB;
                }

                if ($b['vote_average'] != $a['vote_average']) {
                    return $b['vote_average'] <=> $a['vote_average'];
                }

                return $b['vote_count'] <=> $a['vote_count'];
            })
                ->slice(0, 45)
                ->values()
                ->toArray();
        });
    }

    public function getMovieBackdrops(int $tmdbId)
    {
        $key = "tmdb:v4:movie:{$tmdbId}:backdrops";

        return $this->remember($key, 10080, function () use ($tmdbId) {
            $response = $this->get("movie/{$tmdbId}/images");
            if (! $response || empty($response['backdrops'])) {
                return [];
            }

            $backdrops = collect($response['backdrops'])->map(function ($item) {
                return [
                    'file_path' => $item['file_path'],
                    'preview_url' => $this->getImageUrl($item['file_path'], 'w1280'),
                    'language' => $item['iso_639_1'] ?? null,
                    'vote_average' => $item['vote_average'] ?? 0,
                    'vote_count' => $item['vote_count'] ?? 0,
                ];
            });

            return $backdrops->sort(function ($a, $b) {
                $langPriority = function ($lang) {
                    if ($lang === null) {
                        return 1;
                    } // Backdrops sem título primeiro
                    if ($lang === 'pt' || $lang === 'br') {
                        return 2;
                    }
                    if ($lang === 'en') {
                        return 3;
                    }

                    return 4;
                };

                $pA = $langPriority($a['language']);
                $pB = $langPriority($b['language']);

                if ($pA !== $pB) {
                    return $pA <=> $pB;
                }

                if ($b['vote_average'] != $a['vote_average']) {
                    return $b['vote_average'] <=> $a['vote_average'];
                }

                return $b['vote_count'] <=> $a['vote_count'];
            })
                ->slice(0, 45)
                ->values()
                ->toArray();
        });
    }

    public function getMovieLogos(int $tmdbId): array
    {
        $key = "tmdb:v1:movie:{$tmdbId}:logos";

        return $this->remember($key, 10080, function () use ($tmdbId) {
            $response = $this->get("movie/{$tmdbId}/images");
            if (! $response || empty($response['logos'])) {
                return [];
            }

            $logos = collect($response['logos'])
                ->filter(fn ($item) => ! empty($item['file_path']) && is_string($item['file_path']))
                ->map(function ($item) {
                    $filePath = $item['file_path'];
                    $size = str_ends_with(strtolower($filePath), '.svg') ? 'original' : 'w500';

                    return [
                        'file_path' => $filePath,
                        'preview_url' => $this->getImageUrl($filePath, $size),
                        'hd_url' => $this->getImageUrl($filePath, 'original'),
                        'language' => isset($item['iso_639_1']) ? strtolower((string) $item['iso_639_1']) : null,
                        'width' => $item['width'] ?? null,
                        'height' => $item['height'] ?? null,
                        'aspect_ratio' => $item['aspect_ratio'] ?? null,
                        'vote_average' => $item['vote_average'] ?? 0,
                        'vote_count' => $item['vote_count'] ?? 0,
                    ];
                });

            return $logos->sort(function ($a, $b) {
                $langPriority = function ($lang) {
                    if ($lang === 'pt' || $lang === 'br') {
                        return 1;
                    }
                    if ($lang === 'en') {
                        return 2;
                    }
                    if ($lang === null) {
                        return 3;
                    }

                    return 4;
                };

                $pA = $langPriority($a['language']);
                $pB = $langPriority($b['language']);

                if ($pA !== $pB) {
                    return $pA <=> $pB;
                }

                if ($b['vote_average'] != $a['vote_average']) {
                    return $b['vote_average'] <=> $a['vote_average'];
                }

                return $b['vote_count'] <=> $a['vote_count'];
            })
                ->slice(0, 30)
                ->values()
                ->toArray();
        });
    }

    public function getCollectionPosters(int $collectionId): array
    {
        if ($collectionId <= 0) {
            return [];
        }

        $key = "tmdb:v1:collection:{$collectionId}:posters";

        return $this->remember($key, 10080, function () use ($collectionId) {
            $response = $this->get("collection/{$collectionId}/images");
            if (! $response || empty($response['posters']) || ! is_array($response['posters'])) {
                return [];
            }

            $posters = collect($response['posters'])
                ->filter(fn ($item) => is_array($item) && ! empty($item['file_path']) && is_string($item['file_path']))
                ->map(function (array $item) {
                    $lang = isset($item['iso_639_1']) && $item['iso_639_1'] !== ''
                        ? strtolower((string) $item['iso_639_1'])
                        : null;

                    return [
                        'poster_path' => $item['file_path'],
                        'preview_url' => $this->getImageUrl($item['file_path'], 'w500'),
                        'hd_url' => $this->getImageUrl($item['file_path'], 'w780'),
                        'language' => $lang,
                        'vote_average' => (float) ($item['vote_average'] ?? 0),
                        'vote_count' => (int) ($item['vote_count'] ?? 0),
                    ];
                });

            return $posters->sort(function (array $a, array $b) {
                $langPriority = static function (?string $lang): int {
                    if ($lang === null) {
                        return 1; // Pôsteres sem texto (textless key-art) primeiro
                    }
                    if ($lang === 'pt' || $lang === 'br') {
                        return 2;
                    }
                    if ($lang === 'en') {
                        return 3;
                    }

                    return 4;
                };

                $pA = $langPriority($a['language']);
                $pB = $langPriority($b['language']);

                if ($pA !== $pB) {
                    return $pA <=> $pB;
                }

                if ($b['vote_average'] != $a['vote_average']) {
                    return $b['vote_average'] <=> $a['vote_average'];
                }

                return $b['vote_count'] <=> $a['vote_count'];
            })
                ->slice(0, 30)
                ->values()
                ->toArray();
        });
    }

    public function getImageUrl(?string $path, string $size = 'w500')
    {

        if (! $path) {
            return null;
        }
        $sizeToUse = in_array($size, $this->imageSizes) ? $size : $this->imageSizes[0];

        return rtrim($this->imageBase, '/').'/'.$sizeToUse.'/'.ltrim($path, '/');
    }

    public function fetchImageBytes(?string $path, string $size = 'w300'): ?string
    {
        if (! $path) {
            return null;
        }

        $imageUrl = $this->getImageUrl($path, $size);

        if (! $imageUrl) {
            return null;
        }

        try {
            $response = Http::timeout(8)->retry(2, 200)->get($imageUrl);

            if (! $response->successful() || $response->body() === '') {
                return null;
            }

            return $response->body();
        } catch (\Throwable $e) {
            Log::warning('TMDB image bytes download failed', [
                'url' => $imageUrl,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    public function ensureImageSaved(
        ?string $path,
        string $size,
        int $tmdbId,
        string $folder = 'posters_banners',
        ?string $variant = null
    ): ?string {
        if (! $path) {
            return null;
        }

        // Monta a URL oficial (reusa sua função existente)
        $imageUrl = $this->getImageUrl($path, $size);

        if (! $imageUrl) {
            return null;
        }

        $filename = $variant === null
            ? "{$tmdbId}.jpg"
            : "{$tmdbId}-".md5($variant).'.jpg';
        $storagePath = "{$folder}/{$filename}";

        // Se já existe, retorna o path local
        if (Storage::disk('public')->exists($storagePath)) {
            return Storage::disk('public')->path($storagePath);
        }

        try {
            $response = Http::timeout(8)->retry(2, 200)->get($imageUrl);

            if (! $response->successful() || $response->body() === '') {
                return null;
            }

            Storage::disk('public')->put($storagePath, $response->body());

            return Storage::disk('public')->path($storagePath);
        } catch (\Throwable $e) {
            Log::warning('TMDB image download failed', [
                'url' => $imageUrl,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    //

    // TRENDS

    public function getNowPlaying(string $language = 'pt-BR')
    {
        $key = "tmdb:now_playing:{$language}";

        return $this->remember($key, 30, function () use ($language) {
            return $this->get('movie/now_playing', [
                'language' => $language,
                'region' => 'BR',
            ])['results'] ?? [];
        });
    }

    public function getTrending(string $timeWindow = 'week', string $language = 'pt-BR')
    {
        $key = "tmdb:trending:{$timeWindow}:{$language}";

        return $this->remember($key, 60, function () use ($timeWindow, $language) {
            return $this->get("trending/movie/{$timeWindow}", [
                'language' => $language,
            ])['results'] ?? [];
        });
    }

    public function getTopRated(string $language = 'pt-BR')
    {
        $key = "tmdb:top_rated:{$language}";

        return $this->remember($key, 360, function () use ($language) {
            return $this->get('movie/top_rated', [
                'language' => $language,
            ])['results'] ?? [];
        });
    }

    public function getUpcoming(string $language = 'pt-BR')
    {
        $key = "tmdb:upcoming:{$language}";

        return $this->remember($key, 720, function () use ($language) {
            return $this->get('movie/upcoming', [
                'language' => $language,
                'region' => 'BR',
            ])['results'] ?? [];
        });
    }

    public function getSimilarMovies(int $tmdbId, string $language = 'pt-BR', int $limit = 7): array
    {
        $key = "tmdb:similar:{$tmdbId}:{$language}:{$limit}";

        return $this->remember($key, 360, function () use ($tmdbId, $language, $limit) {

            $response = $this->get("movie/{$tmdbId}/similar", [
                'language' => $language,
            ]);

            $results = $response['results'] ?? [];

            return $this->normalizeMovies(
                array_slice($results, 0, $limit)
            );
        });
    }

    public function getRecommendedMovies(
        int $tmdbId,
        string $language = 'pt-BR',
        int $limit = 10,
        bool $fallbackToSimilar = true
    ): array {
        $key = "tmdb:recommendations:v1:{$tmdbId}:{$language}";

        $results = $this->remember($key, 360, function () use ($tmdbId, $language) {
            $response = $this->get("movie/{$tmdbId}/recommendations", [
                'language' => $language,
            ]);

            return $response['results'] ?? [];
        });

        if (empty($results) && $fallbackToSimilar) {
            return $this->getSimilarMovies($tmdbId, $language, $limit);
        }

        return $this->normalizeMovies(
            array_slice($results, 0, $limit)
        );
    }

    public function getRecommendedMoviesBatch(array $tmdbIds, string $language = 'pt-BR'): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $tmdbIds),
            static fn (int $id): bool => $id > 0
        )));

        if ($ids === []) {
            return [];
        }

        $results = [];
        $misses = [];

        foreach ($ids as $id) {
            $cacheKey = "tmdb:recommendations:v1:{$id}:{$language}";
            $cached = Cache::get($cacheKey);

            if (is_array($cached)) {
                $results[$id] = $cached;

                continue;
            }

            $misses[$id] = [
                'cacheKey' => $cacheKey,
                'url' => rtrim($this->base, '/')."/movie/{$id}/recommendations",
                'query' => [
                    'api_key' => $this->key,
                    'language' => $language,
                ],
            ];
        }

        if ($misses !== []) {
            $responses = Http::pool(function (Pool $pool) use ($misses) {
                foreach ($misses as $id => $item) {
                    $pool->as((string) $id)->timeout(6)->get($item['url'], $item['query']);
                }
            });

            foreach ($misses as $id => $item) {
                $response = $responses[(string) $id] ?? null;

                if ($response instanceof Response && $response->successful()) {
                    $payload = $response->json()['results'] ?? [];
                    if (is_array($payload)) {
                        Cache::put($item['cacheKey'], $payload, now()->addMinutes(360));
                        $results[$id] = $payload;

                        continue;
                    }
                }

                $results[$id] = [];
            }
        }

        $ordered = [];
        foreach ($ids as $id) {
            $ordered[$id] = $results[$id] ?? [];
        }

        return $ordered;
    }

    public function getMoviesByDirector(string $directorName, int $limit = 7, string $language = 'pt-BR'): array
    {
        $key = 'tmdb:director:'.Str::slug($directorName).":{$language}:{$limit}";

        return $this->remember($key, 720, function () use ($directorName, $limit, $language) {

            $search = $this->get('search/person', [
                'query' => $directorName,
                'language' => $language,
            ]);

            if (empty($search['results'])) {
                return [];
            }

            $person = $search['results'][0] ?? null;
            if (! $person || empty($person['id'])) {
                return [];
            }

            $credits = $this->get("person/{$person['id']}/movie_credits", [
                'language' => $language,
            ]);

            if (empty($credits['crew'])) {
                return [];
            }

            $directed = array_filter($credits['crew'], fn ($c) => isset($c['job']) && strtolower($c['job']) === 'director'
            );

            usort($directed, fn ($a, $b) => ($b['popularity'] ?? 0) <=> ($a['popularity'] ?? 0)
            );

            return $this->normalizeMovies(
                array_slice($directed, 0, $limit)
            );
        });
    }

    /**
     * Retorna URLs responsivas de poster (mobile) e backdrop (desktop)
     *
     * Útil para <picture> tags que servem diferentes imagens por viewport
     *
     * Objeto com mobile_url, desktop_url, mobile_path, desktop_path
     *                     ou null se nenhuma imagem disponível
     *
     * Exemplo:
     * ```php
     * $responsive = $tmdb->getResponsiveBackdrop($movie);
     * // $responsive->mobile_url   // poster para mobile (w500)
     * // $responsive->desktop_url  // backdrop para desktop (w1280)
     * // $responsive->mobile_path  // path do poster
     * // $responsive->desktop_path // path do backdrop
     * ```
     */
    public function getResponsiveBackdrop($movie): ?object
    {
        if (is_object($movie)) {
            $movie = (array) $movie;
        }

        $poster_path = $movie['poster_path'] ?? null;
        $backdrop_path = $movie['backdrop_path'] ?? null;

        // Fallback: se não tem backdrop, usa poster em ambas as versões
        if (! $backdrop_path && ! $poster_path) {
            return null;
        }

        // Lógica: mobile sempre usa poster se disponível, desktop usa backdrop se disponível
        $mobile_path = $poster_path ?? $backdrop_path;
        $desktop_path = $backdrop_path ?? $poster_path;

        return (object) [
            'mobile_url' => $this->getImageUrl($mobile_path, 'w780'),
            'desktop_url' => $this->getImageUrl($desktop_path, 'original'),
            'mobile_path' => $mobile_path,
            'desktop_path' => $desktop_path,
        ];
    }

    public function getPopular(string $language = 'pt-BR')
    {
        $key = "tmdb:popular:{$language}";

        return $this->remember($key, 360, function () use ($language) {
            return $this->get('movie/popular', [
                'language' => $language,
            ])['results'] ?? [];
        });
    }

    public function getGenres(string $language = 'pt-BR')
    {
        $key = "tmdb:genres:{$language}";

        return $this->remember($key, 1440, function () use ($language) {
            return $this->get('genre/movie/list', [
                'language' => $language,
            ])['genres'] ?? [];
        });
    }

    public function getMoviesByGenre(int $genreId, string $language = 'pt-BR')
    {
        $key = "tmdb:genre:movies:{$genreId}:{$language}";

        return $this->remember($key, 720, function () use ($genreId, $language) {
            return $this->get('discover/movie', [
                'with_genres' => $genreId,
                'language' => $language,
                'sort_by' => 'popularity.desc',
            ])['results'] ?? [];
        });
    }

    private function resolveCollectionEndpointAndQuery(array $config, int $page, string $language): ?array
    {
        $type = $config['type'] ?? '';
        $params = $config['params'] ?? [];
        $endpoint = '';
        $query = [
            'language' => $language,
            'page' => $page,
        ];

        switch ($type) {
            case 'trending':
                $timeWindow = $params['time_window'] ?? 'week';
                $endpoint = "trending/movie/{$timeWindow}";
                break;
            case 'popular':
                $endpoint = 'movie/popular';
                break;
            case 'top_rated':
                $endpoint = 'movie/top_rated';
                break;
            case 'now_playing':
                $endpoint = 'movie/now_playing';
                $query['region'] = 'BR';
                break;
            case 'upcoming':
                $endpoint = 'movie/upcoming';
                $query['region'] = 'BR';
                break;
            case 'genre':
                $endpoint = 'discover/movie';
                $query['with_genres'] = $params['genre_id'] ?? null;
                $query['sort_by'] = 'popularity.desc';
                break;
            case 'discover':
                $endpoint = 'discover/movie';
                $query = array_merge($query, $params);
                break;
            default:
                return null;
        }

        return [
            'endpoint' => $endpoint,
            'query' => $query,
        ];
    }

    public function getPaginatedCollection(array $config, int $page = 1, string $language = 'pt-BR')
    {
        $slug = $config['slug'] ?? 'default';
        $key = "tmdb:collection:{$slug}:{$page}:{$language}";

        return $this->remember($key, 60, function () use ($config, $page, $language) {
            $resolved = $this->resolveCollectionEndpointAndQuery($config, $page, $language);

            if ($resolved === null) {
                return [
                    'results' => [],
                    'total_pages' => 1,
                    'page' => $page,
                ];
            }

            $response = $this->get($resolved['endpoint'], $resolved['query']);

            return [
                'results' => $response['results'] ?? [],
                'total_pages' => $response['total_pages'] ?? 1,
                'page' => $response['page'] ?? 1,
            ];
        });
    }

    public function getPaginatedCollectionsBatch(array $configs, int $page = 1, string $language = 'pt-BR'): array
    {
        $results = [];
        $misses = [];

        foreach ($configs as $configKey => $config) {
            $itemPage = max(1, (int) ($config['page'] ?? $page));
            $slug = $config['slug'] ?? (string) $configKey;
            $cacheKey = "tmdb:collection:{$slug}:{$itemPage}:{$language}";
            $cached = Cache::get($cacheKey);

            if (is_array($cached)) {
                $results[$configKey] = $cached;

                continue;
            }

            $resolved = $this->resolveCollectionEndpointAndQuery($config, $itemPage, $language);
            if ($resolved === null) {
                $results[$configKey] = [
                    'results' => [],
                    'total_pages' => 1,
                    'page' => $itemPage,
                ];

                continue;
            }

            $resolved['query']['api_key'] = $this->key;
            $misses[$configKey] = [
                'cacheKey' => $cacheKey,
                'page' => $itemPage,
                'url' => rtrim($this->base, '/').'/'.ltrim($resolved['endpoint'], '/'),
                'query' => $resolved['query'],
            ];
        }

        if ($misses !== []) {
            $responses = Http::pool(function (Pool $pool) use ($misses) {
                foreach ($misses as $configKey => $item) {
                    $pool->as((string) $configKey)->timeout(6)->get($item['url'], $item['query']);
                }
            });

            foreach ($misses as $configKey => $item) {
                $response = $responses[(string) $configKey] ?? null;

                if ($response instanceof Response && $response->successful()) {
                    $data = $response->json();
                    $payload = [
                        'results' => $data['results'] ?? [],
                        'total_pages' => $data['total_pages'] ?? 1,
                        'page' => $data['page'] ?? $item['page'],
                    ];
                    Cache::put($item['cacheKey'], $payload, now()->addMinutes(60));
                    $results[$configKey] = $payload;
                } else {
                    $results[$configKey] = [
                        'results' => [],
                        'total_pages' => 1,
                        'page' => $item['page'],
                    ];
                }
            }
        }

        $ordered = [];
        foreach ($configs as $configKey => $config) {
            $itemPage = max(1, (int) ($config['page'] ?? $page));
            $ordered[$configKey] = $results[$configKey] ?? [
                'results' => [],
                'total_pages' => 1,
                'page' => $itemPage,
            ];
        }

        return $ordered;
    }

    public function getCollection(int $collectionId, string $language = 'pt-BR'): ?array
    {
        $cacheKey = "tmdb:collection_details:v1:{$collectionId}:{$language}";

        return $this->remember($cacheKey, $this->collectionCacheTtlMinutes($collectionId), function () use ($collectionId, $language) {
            $collection = $this->get("collection/{$collectionId}", [
                'language' => $language,
            ]);

            if ((! $collection || empty($collection['id'])) && $language !== 'en-US') {
                $collection = $this->get("collection/{$collectionId}", [
                    'language' => 'en-US',
                ]);
            }

            return is_array($collection) ? $this->normalizeCollectionPayload($collection) : null;
        });
    }

    /**
     * Busca várias coleções TMDB em paralelo reaproveitando o cache individual de cada coleção.
     *
     * @param  array<int, int|string>  $collectionIds
     * @return array<int, array<string, mixed>|null>
     */
    public function getCollectionsBatch(array $collectionIds, string $language = 'pt-BR'): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $collectionIds),
            static fn (int $id): bool => $id > 0
        )));

        if ($ids === []) {
            return [];
        }

        $results = [];
        $misses = [];

        foreach ($ids as $id) {
            $cacheKey = "tmdb:collection_details:v1:{$id}:{$language}";
            $cached = Cache::get($cacheKey);

            if (is_array($cached) && ! empty($cached['id'])) {
                $results[$id] = $cached;

                continue;
            }

            $misses[$id] = [
                'cacheKey' => $cacheKey,
                'url' => rtrim($this->base, '/')."/collection/{$id}",
            ];
        }

        if ($misses !== []) {
            foreach (array_chunk($misses, 8, true) as $chunk) {
                $responses = Http::pool(function (Pool $pool) use ($chunk, $language) {
                    foreach ($chunk as $id => $item) {
                        $pool->as((string) $id)->timeout(8)->get($item['url'], [
                            'api_key' => $this->key,
                            'language' => $language,
                        ]);
                    }
                });

                foreach ($chunk as $id => $item) {
                    $response = $responses[(string) $id] ?? null;
                    $raw = ($response instanceof Response && $response->successful())
                        ? $response->json()
                        : null;

                    if ((! is_array($raw) || empty($raw['id'])) && $language !== 'en-US') {
                        $raw = $this->get("collection/{$id}", ['language' => 'en-US']);
                    }

                    $normalized = is_array($raw) ? $this->normalizeCollectionPayload($raw) : null;

                    if ($normalized !== null) {
                        Cache::put(
                            $item['cacheKey'],
                            $normalized,
                            now()->addMinutes($this->collectionCacheTtlMinutes((int) $id))
                        );
                    }

                    $results[$id] = $normalized;
                }
            }
        }

        $ordered = [];
        foreach ($ids as $id) {
            $ordered[$id] = $results[$id] ?? null;
        }

        return $ordered;
    }

    /**
     * Busca resumos leves de vários filmes TMDB em paralelo (ideal para universos com curadoria de filmes avulsos).
     *
     * @param  array<int, int|string>  $movieIds
     * @return array<int, array<string, mixed>|null>
     */
    public function getMoviesSummaryBatch(array $movieIds, string $language = 'pt-BR'): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $movieIds),
            static fn (int $id): bool => $id > 0
        )));

        if ($ids === []) {
            return [];
        }

        $results = [];
        $misses = [];

        foreach ($ids as $id) {
            $cacheKey = "tmdb:movie_part:v1:{$id}:{$language}";
            $cached = Cache::get($cacheKey);

            if (is_array($cached) && ! empty($cached['id'])) {
                $results[$id] = $cached;

                continue;
            }

            $misses[$id] = [
                'cacheKey' => $cacheKey,
                'url' => rtrim($this->base, '/')."/movie/{$id}",
            ];
        }

        if ($misses !== []) {
            foreach (array_chunk($misses, 8, true) as $chunk) {
                $responses = Http::pool(function (Pool $pool) use ($chunk, $language) {
                    foreach ($chunk as $id => $item) {
                        $pool->as((string) $id)->timeout(8)->get($item['url'], [
                            'api_key' => $this->key,
                            'language' => $language,
                        ]);
                    }
                });

                foreach ($chunk as $id => $item) {
                    $response = $responses[(string) $id] ?? null;
                    $raw = ($response instanceof Response && $response->successful())
                        ? $response->json()
                        : null;

                    if ((! is_array($raw) || empty($raw['id'])) && $language !== 'en-US') {
                        $raw = $this->get("movie/{$id}", ['language' => 'en-US']);
                    }

                    $normalized = (is_array($raw) && ! empty($raw['id']))
                        ? [
                            'id' => (int) $raw['id'],
                            'title' => $raw['title'] ?? $raw['name'] ?? 'Capítulo',
                            'overview' => $raw['overview'] ?? '',
                            'release_date' => $raw['release_date'] ?? '',
                            'poster_path' => $raw['poster_path'] ?? null,
                            'backdrop_path' => $raw['backdrop_path'] ?? null,
                        ]
                        : null;

                    if ($normalized !== null) {
                        Cache::put(
                            $item['cacheKey'],
                            $normalized,
                            now()->addMinutes($this->collectionCacheTtlMinutes((int) $id))
                        );
                    }

                    $results[$id] = $normalized;
                }
            }
        }

        $ordered = [];
        foreach ($ids as $id) {
            $ordered[$id] = $results[$id] ?? null;
        }

        return $ordered;
    }

    /**
     * Monta um payload de coleção normalizado a partir de uma lista curada de filmes TMDB (`tmdb_movie_ids`).
     *
     * @param  array<string, mixed>  $featured
     * @param  array<string, mixed>|null  $baseCollection
     * @return array<string, mixed>|null
     */
    public function hydrateCustomCollection(array $featured, ?array $baseCollection = null, string $language = 'pt-BR'): ?array
    {
        $movieIds = array_values(array_filter(array_map('intval', $featured['tmdb_movie_ids'] ?? [])));
        if ($movieIds === []) {
            return $baseCollection;
        }

        $moviesById = $this->getMoviesSummaryBatch($movieIds, $language);
        $parts = array_values(array_filter($moviesById, static fn ($part): bool => is_array($part) && ! empty($part['id'])));

        if ($parts === []) {
            return $baseCollection;
        }

        $collectionId = (int) ($featured['tmdb_collection_id'] ?? 0);

        return $this->normalizeCollectionPayload([
            'id' => $collectionId > 0 ? $collectionId : (int) $parts[0]['id'],
            'name' => $featured['label'] ?? ($baseCollection['name'] ?? 'Coleção'),
            'overview' => $featured['portal_tagline'] ?? ($baseCollection['overview'] ?? ''),
            'poster_path' => $featured['hero_poster_path']
                ?? ($baseCollection['poster_path'] ?? ($parts[0]['poster_path'] ?? null)),
            'backdrop_path' => $featured['hero_backdrop_path']
                ?? ($baseCollection['backdrop_path'] ?? ($parts[0]['backdrop_path'] ?? null)),
            'parts' => $parts,
        ]);
    }

    private function collectionCacheTtlMinutes(int $collectionId): int
    {
        return 1440 + (abs($collectionId) % 360);
    }

    private function normalizeCollectionPayload(array $collection): ?array
    {
        if (empty($collection['id'])) {
            return null;
        }

        $parts = collect($collection['parts'] ?? [])
            ->filter(fn ($part) => is_array($part) && ! empty($part['id']))
            ->sortBy(function (array $part): string {
                $date = trim((string) ($part['release_date'] ?? ''));

                return $date !== '' ? $date : '9999-99-99';
            })
            ->values()
            ->all();

        return [
            'id' => (int) $collection['id'],
            'name' => $collection['name'] ?? 'Coleção',
            'overview' => $collection['overview'] ?? '',
            'poster_path' => $collection['poster_path'] ?? null,
            'backdrop_path' => $collection['backdrop_path'] ?? null,
            'parts' => $parts,
        ];
    }
}
