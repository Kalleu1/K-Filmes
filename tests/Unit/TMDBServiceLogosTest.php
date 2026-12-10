<?php

namespace Tests\Unit;

use App\Services\TMDBService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TMDBServiceLogosTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config()->set('services.tmdb.key', 'test-key');
        config()->set('services.tmdb.base_url', 'https://api.themoviedb.org/3/');
        config()->set('services.tmdb.image_url', 'https://image.tmdb.org/t/p/');
    }

    private function fakeConfigurationResponse(): array
    {
        return [
            'images' => [
                'secure_base_url' => 'https://image.tmdb.org/t/p/',
                'poster_sizes' => ['w500', 'original'],
                'backdrop_sizes' => ['w780', 'w1280', 'original'],
                'logo_sizes' => ['w185', 'w300', 'w500', 'original'],
            ],
        ];
    }

    public function test_get_movie_logos_prioritizes_languages_votes_and_formats_svg_urls(): void
    {
        Http::fake([
            'https://api.themoviedb.org/3/configuration*' => Http::response($this->fakeConfigurationResponse(), 200),
            'https://api.themoviedb.org/3/movie/603/images*' => Http::response([
                'logos' => [
                    [
                        'file_path' => '/logo-fr.png',
                        'iso_639_1' => 'fr',
                        'width' => 400,
                        'height' => 120,
                        'aspect_ratio' => 3.33,
                        'vote_average' => 9.0,
                        'vote_count' => 20,
                    ],
                    [
                        'file_path' => '/logo-null.png',
                        'iso_639_1' => null,
                        'width' => 500,
                        'height' => 150,
                        'aspect_ratio' => 3.33,
                        'vote_average' => 8.5,
                        'vote_count' => 15,
                    ],
                    [
                        'file_path' => '/logo-en-low.png',
                        'iso_639_1' => 'en',
                        'width' => 500,
                        'height' => 150,
                        'aspect_ratio' => 3.33,
                        'vote_average' => 5.0,
                        'vote_count' => 10,
                    ],
                    [
                        'file_path' => '/logo-en-high.svg',
                        'iso_639_1' => 'en',
                        'width' => 800,
                        'height' => 240,
                        'aspect_ratio' => 3.33,
                        'vote_average' => 8.0,
                        'vote_count' => 30,
                    ],
                    [
                        'file_path' => '/logo-pt.png',
                        'iso_639_1' => 'pt',
                        'width' => 500,
                        'height' => 150,
                        'aspect_ratio' => 3.33,
                        'vote_average' => 7.0,
                        'vote_count' => 5,
                    ],
                    [
                        'file_path' => '',
                        'iso_639_1' => 'pt',
                    ],
                ],
            ], 200),
        ]);

        $service = new TMDBService;
        $logos = $service->getMovieLogos(603);

        $this->assertCount(5, $logos);
        $this->assertSame('/logo-pt.png', $logos[0]['file_path']);
        $this->assertSame('https://image.tmdb.org/t/p/w500/logo-pt.png', $logos[0]['preview_url']);

        $this->assertSame('/logo-en-high.svg', $logos[1]['file_path']);
        $this->assertSame('https://image.tmdb.org/t/p/original/logo-en-high.svg', $logos[1]['preview_url']);

        $this->assertSame('/logo-en-low.png', $logos[2]['file_path']);
        $this->assertSame('/logo-null.png', $logos[3]['file_path']);
        $this->assertSame('/logo-fr.png', $logos[4]['file_path']);
    }

    public function test_get_movie_logos_returns_empty_array_when_missing_or_failed(): void
    {
        Http::fake([
            'https://api.themoviedb.org/3/configuration*' => Http::response($this->fakeConfigurationResponse(), 200),
            'https://api.themoviedb.org/3/movie/101/images*' => Http::response(['logos' => []], 200),
            'https://api.themoviedb.org/3/movie/102/images*' => Http::response([], 500),
        ]);

        $service = new TMDBService;

        $this->assertSame([], $service->getMovieLogos(101));
        $this->assertSame([], $service->getMovieLogos(102));
    }
}
