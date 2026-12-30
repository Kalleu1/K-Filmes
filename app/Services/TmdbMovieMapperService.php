<?php

namespace App\Services;

class TmdbMovieMapperService
{
    public function __construct(protected TMDBService $tmdb)
    {
    }

    public function mapDetails(array $tmdbData): array
    {
        $director = $this->extractDirector($tmdbData);
        $genres = $this->extractGenres($tmdbData);

        return [
            'director' => $director,
            'genres' => $genres,
            'posterUrl' => $this->tmdb->getImageUrl($tmdbData['poster_path'] ?? null, 'w500'),
            'posterHdUrl' => $this->tmdb->getImageUrl($tmdbData['poster_path'] ?? null, 'w780'),
            'backdropUrl' => $this->tmdb->getImageUrl($tmdbData['backdrop_path'] ?? null, 'w1280'),
            'backdropOriginalUrl' => $this->tmdb->getImageUrl($tmdbData['backdrop_path'] ?? null, 'original'),
            'tmdbRating' => isset($tmdbData['vote_average']) ? round($tmdbData['vote_average'], 1) : null,
        ];
    }

    public function mapSearchResult(array $movie): array
    {
        return [
            'tmdb_id' => $movie['id'],
            'nome' => $movie['title'] ?? ($movie['name'] ?? 'Sem título'),
            'release_date' => $movie['release_date'] ?? null,
            'descricao' => $movie['overview'] ?? null,
            'poster_url' => $this->tmdb->getImageUrl($movie['poster_path'] ?? null, 'w500'),
        ];
    }

    public function mapLocalMovieAttributesFromTmdb(
        array $tmdbData,
        array $validated,
        int $assistido,
        ?string $descricaoFallback = null
    ): array {
        $details = $this->mapDetails($tmdbData);

        return [
            'nome' => $tmdbData['title'] ?? ($tmdbData['name'] ?? 'Sem título'),
            'descricao' => $tmdbData['overview'] ?? $descricaoFallback,
            'diretor' => $details['director'],
            'genero' => $details['genres'],
            'poster' => $details['posterUrl'],
            'poster_banner' => $details['backdropUrl'],
            'plataforma' => $validated['plataforma'] ?? null,
            'data_assistida' => $validated['data_assistida'] ?? null,
            'nota' => $validated['nota'] ?? null,
            'comentarios' => $validated['comentarios'] ?? null,
            'ano_lancamento' => !empty($tmdbData['release_date'])
                ? date('Y', strtotime($tmdbData['release_date']))
                : null,
            'assistido' => $assistido,
        ];
    }

    private function extractDirector(?array $tmdbData): ?string
    {
        if (empty($tmdbData['credits']['crew']) || !is_array($tmdbData['credits']['crew'])) {
            return null;
        }

        foreach ($tmdbData['credits']['crew'] as $crew) {
            if (($crew['job'] ?? null) && strtolower($crew['job']) === 'director') {
                return $crew['name'] ?? null;
            }
        }

        return null;
    }

    private function extractGenres(?array $tmdbData): ?string
    {
        if (empty($tmdbData['genres']) || !is_array($tmdbData['genres'])) {
            return null;
        }

        return implode(', ', array_column($tmdbData['genres'], 'name'));
    }

    public function extractWatchProviders(array $tmdbData, string $region = 'BR'): array
    {
        $regionData = $tmdbData['watch_providers'][$region] ?? [];

        if (!is_array($regionData) || $regionData === []) {
            return [
                'link' => null,
                'flatrate' => [],
                'free' => [],
                'ads' => [],
                'rent' => [],
                'buy' => [],
            ];
        }

        return [
            'link' => $regionData['link'] ?? null,
            'flatrate' => $this->mapProviderGroup($regionData['flatrate'] ?? []),
            'free' => $this->mapProviderGroup($regionData['free'] ?? []),
            'ads' => $this->mapProviderGroup($regionData['ads'] ?? []),
            'rent' => $this->mapProviderGroup($regionData['rent'] ?? []),
            'buy' => $this->mapProviderGroup($regionData['buy'] ?? []),
        ];
    }

    public function extractTrailer(array $tmdbData): ?array
    {
        $videos = $tmdbData['videos'] ?? [];
        if (!is_array($videos) || $videos === []) {
            return null;
        }

        $candidates = [];
        foreach ($videos as $video) {
            if (!is_array($video)) {
                continue;
            }

            $site = $video['site'] ?? '';
            $key = trim((string) ($video['key'] ?? ''));
            $type = $video['type'] ?? '';

            if ($site !== 'YouTube' || $key === '' || !in_array($type, ['Trailer', 'Teaser'], true)) {
                continue;
            }

            $score = 0;
            $score += ($type === 'Trailer') ? 100 : 50;
            $score += !empty($video['official']) ? 20 : 0;

            $lang = strtolower((string) ($video['iso_639_1'] ?? ''));
            if ($lang === 'pt') {
                $score += 10;
            } elseif ($lang === 'en') {
                $score += 5;
            }

            $candidates[] = [
                'score' => $score,
                'key' => $key,
                'name' => trim((string) ($video['name'] ?? '')) ?: 'Trailer',
            ];
        }

        if ($candidates === []) {
            return null;
        }

        usort($candidates, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);
        $best = $candidates[0];

        return [
            'key' => $best['key'],
            'name' => $best['name'],
            'embed_url' => "https://www.youtube-nocookie.com/embed/{$best['key']}?autoplay=1&rel=0",
        ];
    }

    public function extractCast(array $tmdbData, int $limit = 10): array
    {
        $cast = $tmdbData['credits']['cast'] ?? [];
        if (!is_array($cast) || $cast === []) {
            return [];
        }

        $result = [];
        foreach (array_slice($cast, 0, max(1, $limit)) as $member) {
            if (!is_array($member) || empty($member['name'])) {
                continue;
            }

            $result[] = [
                'name' => (string) $member['name'],
                'character' => (string) ($member['character'] ?? ''),
                'profile_url' => $this->tmdb->getImageUrl($member['profile_path'] ?? null, 'w185'),
            ];
        }

        return $result;
    }

    private function mapProviderGroup(array $providers): array
    {
        $seen = [];
        $mapped = [];

        foreach ($providers as $provider) {
            if (!is_array($provider) || empty($provider['provider_name'])) {
                continue;
            }

            $name = trim((string) $provider['provider_name']);
            $normalized = mb_strtolower($name);
            if (isset($seen[$normalized])) {
                continue;
            }

            $seen[$normalized] = true;
            $mapped[] = [
                'name' => $name,
                'logo_url' => $this->tmdb->getImageUrl($provider['logo_path'] ?? null, 'w92'),
            ];

            if (count($mapped) >= 8) {
                break;
            }
        }

        return $mapped;
    }
}
