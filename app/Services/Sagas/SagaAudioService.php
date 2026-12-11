<?php

namespace App\Services\Sagas;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class SagaAudioService
{
    public function getPreviewForQuery(?string $query): ?array
    {
        if (! is_string($query) || trim($query) === '') {
            return null;
        }

        $trimmed = trim($query);
        $cacheKey = 'itunes:ost:v1:' . md5($trimmed);
        $cached = Cache::get($cacheKey);

        if (is_array($cached) && array_key_exists('found', $cached)) {
            return $cached['data'] ?? null;
        }

        try {
            $response = Http::timeout(3)->get('https://itunes.apple.com/search', [
                'term' => $trimmed,
                'media' => 'music',
                'entity' => 'song',
                'limit' => 5,
            ]);

            if (! $response->successful()) {
                return null;
            }

            foreach ($response->json('results', []) as $track) {
                if (! empty($track['previewUrl'])) {
                    $preview = [
                        'preview_url' => $track['previewUrl'],
                        'track_name' => $track['trackName'] ?? 'Tema Original',
                        'artist_name' => $track['artistName'] ?? '',
                    ];

                    Cache::put($cacheKey, ['found' => true, 'data' => $preview], now()->addDays(7));

                    return $preview;
                }
            }

            Cache::put($cacheKey, ['found' => false, 'data' => null], now()->addHours(24));

            return null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
