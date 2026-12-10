<?php

namespace Tests\Unit;

use App\Http\Controllers\DiscoverController;
use App\Services\TMDBService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DiscoverRotationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config()->set('services.tmdb.key', 'test-key');
        config()->set('services.tmdb.base_url', 'https://api.themoviedb.org/3/');
        config()->set('services.tmdb.image_url', 'https://image.tmdb.org/t/p/');
    }

    public function test_resolve_rotated_page_respects_bounds_and_varies_across_seeds(): void
    {
        $fixedConfig = ['type' => 'trending'];
        $this->assertSame(1, DiscoverController::resolveRotatedPage($fixedConfig, '1:2026-12-10:0:em-alta'));

        $rotatedConfig = ['type' => 'discover', 'rotate_pages' => [1, 8]];
        $pages = [];
        for ($seed = 0; $seed < 12; $seed++) {
            $page = DiscoverController::resolveRotatedPage($rotatedConfig, "1:2026-12-10:{$seed}:joias-escondidas");
            $this->assertGreaterThanOrEqual(1, $page);
            $this->assertLessThanOrEqual(8, $page);
            $pages[] = $page;
        }

        // Mesmo seed deve ser determinístico
        $this->assertSame(
            DiscoverController::resolveRotatedPage($rotatedConfig, '1:2026-12-10:3:joias-escondidas'),
            DiscoverController::resolveRotatedPage($rotatedConfig, '1:2026-12-10:3:joias-escondidas')
        );

        // Seeds diferentes devem produzir mais de uma página ao longo de 12 tentativas
        $this->assertGreaterThan(1, count(array_unique($pages)));
    }

    public function test_paginated_collections_batch_honors_per_collection_page_override(): void
    {
        Http::fake([
            'https://api.themoviedb.org/3/configuration*' => Http::response([
                'images' => [
                    'secure_base_url' => 'https://image.tmdb.org/t/p/',
                    'poster_sizes' => ['w500', 'original'],
                    'backdrop_sizes' => ['w1280', 'original'],
                    'logo_sizes' => ['w500', 'original'],
                ],
            ], 200),
            'https://api.themoviedb.org/3/trending/movie/week*' => Http::response([
                'page' => 1,
                'total_pages' => 5,
                'results' => [['id' => 10, 'title' => 'Trending 1']],
            ], 200),
            'https://api.themoviedb.org/3/discover/movie*' => Http::response([
                'page' => 4,
                'total_pages' => 20,
                'results' => [['id' => 40, 'title' => 'Discover Page 4']],
            ], 200),
        ]);

        $tmdb = new TMDBService;
        $batch = $tmdb->getPaginatedCollectionsBatch([
            'em-alta' => [
                'slug' => 'em-alta',
                'type' => 'trending',
                'page' => 1,
                'params' => ['time_window' => 'week'],
            ],
            'joias-escondidas' => [
                'slug' => 'joias-escondidas',
                'type' => 'discover',
                'page' => 4,
                'params' => ['vote_average.gte' => 7.5],
            ],
        ]);

        $this->assertSame(1, $batch['em-alta']['page']);
        $this->assertSame(10, $batch['em-alta']['results'][0]['id']);
        $this->assertSame(4, $batch['joias-escondidas']['page']);
        $this->assertSame(40, $batch['joias-escondidas']['results'][0]['id']);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'discover/movie')
                && (int) ($request['page'] ?? 0) === 4;
        });
    }

    public function test_discover_config_uses_or_genres_and_has_valid_streaming_providers(): void
    {
        $collections = config('discover_collections.collections', []);
        $providers = config('discover_collections.streaming_providers', []);

        $this->assertNotEmpty($providers);
        $this->assertArrayHasKey('netflix', $providers);
        $this->assertSame('streaming-netflix', $providers['netflix']['slug']);

        foreach (['adrenalina-maxima', 'prepare-os-lencos', 'para-assistir-a-noite', 'para-ver-em-familia'] as $slug) {
            $withGenres = $collections[$slug]['params']['with_genres'] ?? '';
            $this->assertStringContainsString('|', $withGenres, "{$slug} should use OR (|) genre syntax.");
            $this->assertStringNotContainsString(',', $withGenres, "{$slug} should not restrictively require AND (,) genres.");
        }
    }
}
