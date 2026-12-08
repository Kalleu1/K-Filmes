<?php

namespace Tests\Unit;

use App\Services\TMDBService;
use App\Services\TmdbMovieMapperService;
use PHPUnit\Framework\TestCase;

class TmdbMovieMapperServiceTest extends TestCase
{
    private function makeMapper(): TmdbMovieMapperService
    {
        $tmdb = $this->createMock(TMDBService::class);
        $tmdb->method('getImageUrl')->willReturnCallback(
            static function (?string $path, string $size = 'w500'): ?string {
                if (!$path) {
                    return null;
                }

                return "https://image.tmdb.org/t/p/{$size}/" . ltrim($path, '/');
            }
        );

        return new TmdbMovieMapperService($tmdb);
    }

    public function test_extract_watch_providers_maps_br_groups_and_deduplicates(): void
    {
        $mapper = $this->makeMapper();

        $providers = $mapper->extractWatchProviders([
            'watch_providers' => [
                'BR' => [
                    'link' => 'https://www.themoviedb.org/movie/1/watch?locale=BR',
                    'flatrate' => [
                        ['provider_name' => 'Netflix', 'logo_path' => '/netflix.jpg'],
                        ['provider_name' => 'netflix', 'logo_path' => '/netflix2.jpg'],
                    ],
                    'free' => [
                        ['provider_name' => 'Pluto TV', 'logo_path' => '/pluto.jpg'],
                    ],
                    'ads' => [
                        ['provider_name' => 'Mercado Play', 'logo_path' => '/mercado.jpg'],
                        ['provider_name' => 'mercado play', 'logo_path' => '/mercado2.jpg'],
                    ],
                    'rent' => [
                        ['provider_name' => 'Apple TV', 'logo_path' => '/apple.jpg'],
                    ],
                    'buy' => [],
                ],
            ],
        ]);

        $this->assertSame('https://www.themoviedb.org/movie/1/watch?locale=BR', $providers['link']);
        $this->assertCount(1, $providers['flatrate']);
        $this->assertSame('Netflix', $providers['flatrate'][0]['name']);
        $this->assertSame('https://image.tmdb.org/t/p/w92/netflix.jpg', $providers['flatrate'][0]['logo_url']);
        $this->assertCount(1, $providers['free']);
        $this->assertSame('Pluto TV', $providers['free'][0]['name']);
        $this->assertCount(1, $providers['ads']);
        $this->assertSame('Mercado Play', $providers['ads'][0]['name']);
        $this->assertCount(1, $providers['rent']);
        $this->assertSame([], $providers['buy']);

        $missing = $mapper->extractWatchProviders([]);
        $this->assertNull($missing['link']);
        $this->assertSame([], $missing['flatrate']);
        $this->assertSame([], $missing['free']);
        $this->assertSame([], $missing['ads']);
    }

    public function test_extract_trailer_prioritizes_official_portuguese_youtube_trailer(): void
    {
        $mapper = $this->makeMapper();

        $trailer = $mapper->extractTrailer([
            'videos' => [
                ['site' => 'Vimeo', 'key' => 'vim1', 'type' => 'Trailer', 'official' => true, 'iso_639_1' => 'pt', 'name' => 'Vimeo'],
                ['site' => 'YouTube', 'key' => 'teaser1', 'type' => 'Teaser', 'official' => true, 'iso_639_1' => 'pt', 'name' => 'Teaser PT'],
                ['site' => 'YouTube', 'key' => 'en1', 'type' => 'Trailer', 'official' => true, 'iso_639_1' => 'en', 'name' => 'Official Trailer'],
                ['site' => 'YouTube', 'key' => 'pt1', 'type' => 'Trailer', 'official' => true, 'iso_639_1' => 'pt', 'name' => 'Trailer Oficial Dublado'],
            ],
        ]);

        $this->assertNotNull($trailer);
        $this->assertSame('pt1', $trailer['key']);
        $this->assertSame('Trailer Oficial Dublado', $trailer['name']);
        $this->assertSame('https://www.youtube-nocookie.com/embed/pt1?autoplay=1&rel=0', $trailer['embed_url']);

        $this->assertNull($mapper->extractTrailer(['videos' => [['site' => 'Vimeo', 'key' => 'x', 'type' => 'Trailer']]]));
    }

    public function test_extract_cast_respects_limit_and_handles_missing_profile(): void
    {
        $mapper = $this->makeMapper();

        $cast = $mapper->extractCast([
            'credits' => [
                'cast' => [
                    ['name' => 'Actor One', 'character' => 'Hero', 'profile_path' => '/actor1.jpg'],
                    ['name' => 'Actor Two', 'character' => 'Villain', 'profile_path' => null],
                    ['name' => 'Actor Three', 'character' => 'Sidekick', 'profile_path' => '/actor3.jpg'],
                ],
            ],
        ], 2);

        $this->assertCount(2, $cast);
        $this->assertSame('Actor One', $cast[0]['name']);
        $this->assertSame('https://image.tmdb.org/t/p/w185/actor1.jpg', $cast[0]['profile_url']);
        $this->assertSame('Actor Two', $cast[1]['name']);
        $this->assertNull($cast[1]['profile_url']);
    }
}
