<?php

namespace Tests\Unit;

use App\Services\OMDbService;
use App\Services\TMDBService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OMDbServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config()->set('services.omdb.key', 'test-omdb-key');
        config()->set('services.omdb.base_url', 'https://www.omdbapi.com/');
        config()->set('services.tmdb.key', 'test-tmdb-key');
        config()->set('services.tmdb.base_url', 'https://api.themoviedb.org/3/');
        config()->set('services.tmdb.image_url', 'https://image.tmdb.org/t/p/');
    }

    public function test_parses_imdb_and_rotten_tomatoes_fresh_and_ignores_metacritic(): void
    {
        $service = new OMDbService;

        $ratings = $service->parseRatings([
            'Response' => 'True',
            'imdbID' => 'tt0816692',
            'imdbRating' => '8.7',
            'imdbVotes' => '2,145,678',
            'Metascore' => '74',
            'Ratings' => [
                ['Source' => 'Internet Movie Database', 'Value' => '8.7/10'],
                ['Source' => 'Rotten Tomatoes', 'Value' => '73%'],
                ['Source' => 'Metacritic', 'Value' => '74/100'],
            ],
        ]);

        $this->assertSame(['imdb', 'rotten_tomatoes'], array_keys($ratings));
        $this->assertSame([
            'score' => '8.7',
            'votes' => '2,1M',
            'url' => 'https://www.imdb.com/title/tt0816692/',
        ], $ratings['imdb']);
        $this->assertSame([
            'score' => 73,
            'label' => '73%',
            'fresh' => true,
        ], $ratings['rotten_tomatoes']);
    }

    public function test_parses_rotten_tomatoes_below_60_as_not_fresh(): void
    {
        $service = new OMDbService;

        $ratings = $service->parseRatings([
            'Response' => 'True',
            'imdbID' => 'tt1234567',
            'imdbRating' => 'N/A',
            'Ratings' => [
                ['Source' => 'Rotten Tomatoes', 'Value' => '42%'],
            ],
        ]);

        $this->assertNull($ratings['imdb']);
        $this->assertSame([
            'score' => 42,
            'label' => '42%',
            'fresh' => false,
        ], $ratings['rotten_tomatoes']);
    }

    public function test_caches_valid_omdb_response_and_handles_missing_key_or_errors(): void
    {
        Http::fake([
            'https://www.omdbapi.com/*' => Http::sequence()
                ->push([
                    'Response' => 'True',
                    'imdbID' => 'tt0133093',
                    'imdbRating' => '8.7',
                    'imdbVotes' => '980,000',
                    'Ratings' => [
                        ['Source' => 'Rotten Tomatoes', 'Value' => '83%'],
                    ],
                ], 200)
                ->push([], 500),
        ]);

        $service = new OMDbService;

        $first = $service->getRatingsByImdbId('tt0133093');
        $second = $service->getRatingsByImdbId('tt0133093');

        $this->assertSame($first, $second);
        $this->assertSame('8.7', $first['imdb']['score']);
        $this->assertSame('980K', $first['imdb']['votes']);
        $this->assertSame(83, $first['rotten_tomatoes']['score']);
        Http::assertSentCount(1);

        // Erro HTTP em outro ID não deve quebrar e retorna vazio
        $failed = $service->getRatingsByImdbId('tt0000001');
        $this->assertSame(['imdb' => null, 'rotten_tomatoes' => null], $failed);

        // ID inválido não dispara requisição
        $invalid = $service->getRatingsByImdbId('invalid');
        $this->assertSame(['imdb' => null, 'rotten_tomatoes' => null], $invalid);

        // Chave ausente não dispara requisição
        config()->set('services.omdb.key', '');
        $withoutKeyService = new OMDbService;
        $this->assertSame(['imdb' => null, 'rotten_tomatoes' => null], $withoutKeyService->getRatingsByImdbId('tt9999999'));
    }

    public function test_tmdb_get_movie_exposes_imdb_id(): void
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
            'https://api.themoviedb.org/3/movie/603*' => Http::response([
                'id' => 603,
                'imdb_id' => 'tt0133093',
                'title' => 'Matrix',
                'credits' => ['crew' => []],
                'images' => [],
                'videos' => ['results' => []],
                'watch/providers' => ['results' => []],
            ], 200),
        ]);

        $tmdb = new TMDBService;
        $movie = $tmdb->getMovie(603);

        $this->assertNotNull($movie);
        $this->assertSame('tt0133093', $movie['imdb_id']);
    }
}
