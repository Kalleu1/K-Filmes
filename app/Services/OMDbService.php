<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OMDbService
{
    protected string $base;

    protected ?string $key;

    public function __construct()
    {
        $this->base = (string) config('services.omdb.base_url', 'https://www.omdbapi.com/');
        $key = config('services.omdb.key');
        $this->key = is_string($key) && trim($key) !== '' ? trim($key) : null;
    }

    public function emptyRatings(): array
    {
        return [
            'imdb' => null,
            'rotten_tomatoes' => null,
        ];
    }

    public function getRatingsByImdbId(?string $imdbId): array
    {
        if (! is_string($imdbId)) {
            return $this->emptyRatings();
        }

        $normalizedImdbId = trim($imdbId);
        if (! preg_match('/^tt\d+$/i', $normalizedImdbId) || $this->key === null) {
            return $this->emptyRatings();
        }

        $cacheKey = 'omdb:ratings:v1:' . strtolower($normalizedImdbId);
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        try {
            $response = Http::timeout(4)
                ->retry(1, 150)
                ->get($this->base, [
                    'i' => $normalizedImdbId,
                    'apikey' => $this->key,
                ]);

            if (! $response->successful()) {
                Log::warning('OMDb request returned non-success status', [
                    'imdb_id' => $normalizedImdbId,
                    'status' => $response->status(),
                ]);

                return $this->emptyRatings();
            }

            $payload = $response->json();
            if (! is_array($payload)) {
                return $this->emptyRatings();
            }

            $parsed = $this->parseRatings($payload, $normalizedImdbId);

            if (($payload['Response'] ?? 'False') === 'True') {
                Cache::put($cacheKey, $parsed, now()->addDays(14));
            } else {
                Cache::put($cacheKey, $parsed, now()->addHours(24));
            }

            return $parsed;
        } catch (\Throwable $e) {
            Log::warning('OMDb request failed', [
                'imdb_id' => $normalizedImdbId,
                'error' => $e->getMessage(),
            ]);

            return $this->emptyRatings();
        }
    }

    public function parseRatings(array $payload, ?string $imdbId = null): array
    {
        if (($payload['Response'] ?? 'False') !== 'True') {
            return $this->emptyRatings();
        }

        $resolvedImdbId = $imdbId ?? ($payload['imdbID'] ?? null);
        if (is_string($resolvedImdbId)) {
            $resolvedImdbId = trim($resolvedImdbId);
        } else {
            $resolvedImdbId = null;
        }

        $imdb = null;
        $rawImdbRating = isset($payload['imdbRating']) ? trim((string) $payload['imdbRating']) : '';
        if (
            $rawImdbRating !== ''
            && strtoupper($rawImdbRating) !== 'N/A'
            && is_numeric($rawImdbRating)
            && (float) $rawImdbRating > 0
        ) {
            $imdb = [
                'score' => number_format((float) $rawImdbRating, 1, '.', ''),
                'votes' => $this->formatVotes($payload['imdbVotes'] ?? null),
                'url' => ($resolvedImdbId && preg_match('/^tt\d+$/i', $resolvedImdbId))
                    ? "https://www.imdb.com/title/{$resolvedImdbId}/"
                    : null,
            ];
        }

        $rottenTomatoes = null;
        foreach ($payload['Ratings'] ?? [] as $entry) {
            if (! is_array($entry) || ($entry['Source'] ?? '') !== 'Rotten Tomatoes') {
                continue;
            }

            $value = trim((string) ($entry['Value'] ?? ''));
            if (preg_match('/^(\d{1,3})%$/', $value, $matches)) {
                $percent = max(0, min(100, (int) $matches[1]));
                $rottenTomatoes = [
                    'score' => $percent,
                    'label' => "{$percent}%",
                    'fresh' => $percent >= 60,
                ];
            }
            break;
        }

        return [
            'imdb' => $imdb,
            'rotten_tomatoes' => $rottenTomatoes,
        ];
    }

    private function formatVotes(mixed $rawVotes): ?string
    {
        if (! is_string($rawVotes) && ! is_int($rawVotes)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', (string) $rawVotes);
        if (! is_string($digits) || $digits === '') {
            return null;
        }

        $count = (int) $digits;
        if ($count <= 0) {
            return null;
        }

        if ($count >= 1_000_000) {
            return number_format($count / 1_000_000, 1, ',', '.') . 'M';
        }

        if ($count >= 1_000) {
            $decimals = $count >= 100_000 ? 0 : 1;

            return number_format($count / 1_000, $decimals, ',', '.') . 'K';
        }

        return (string) $count;
    }
}
