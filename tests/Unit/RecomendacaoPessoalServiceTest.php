<?php

namespace Tests\Unit;

use App\Services\RecomendacaoPessoalService;
use App\Services\TMDBService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RecomendacaoPessoalServiceTest extends TestCase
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
                'logo_sizes' => ['w500', 'original'],
            ],
        ];
    }

    private function makeTmdbMock(): TMDBService
    {
        $tmdb = $this->getMockBuilder(TMDBService::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getImageUrl'])
            ->getMock();

        $tmdb->method('getImageUrl')->willReturnCallback(
            static fn (?string $path, string $size = 'w500'): ?string => $path
                ? "https://image.tmdb.org/t/p/{$size}/" . ltrim($path, '/')
                : null
        );

        return $tmdb;
    }

    private function makeLocalMovie(array $overrides): object
    {
        return (object) array_merge([
            'id' => null,
            'tmdb_id' => null,
            'nome' => 'Filme Teste',
            'diretor' => null,
            'genero' => null,
            'nota' => null,
            'assistido' => false,
            'favorito' => false,
            'data_assistida' => null,
            'poster' => '/local.jpg',
            'poster_url' => 'https://image.tmdb.org/t/p/w500/local.jpg',
            'ano_lancamento' => 2020,
            'updated_at' => '2026-12-01 12:00:00',
        ], $overrides);
    }

    public function test_pick_daily_seeds_rotates_deterministically_across_dates_preferring_well_rated(): void
    {
        $service = new RecomendacaoPessoalService($this->makeTmdbMock());

        $movies = [];
        for ($i = 1; $i <= 8; $i++) {
            $movies[] = $this->makeLocalMovie([
                'id' => $i,
                'tmdb_id' => 100 + $i,
                'nome' => "Favorito {$i}",
                'nota' => 8.5,
                'assistido' => true,
                'favorito' => true,
            ]);
        }
        $movies[] = $this->makeLocalMovie([
            'id' => 99,
            'tmdb_id' => 999,
            'nome' => 'Nota Baixa',
            'nota' => 4.0,
            'assistido' => true,
            'favorito' => false,
        ]);

        $profile = $service->buildProfileFromMovies($movies);

        $day1Run1 = $service->pickDailySeeds($profile, '1:2026-12-10', 4);
        $day1Run2 = $service->pickDailySeeds($profile, '1:2026-12-10', 4);
        $day2 = $service->pickDailySeeds($profile, '1:2026-12-11', 4);
        $day3 = $service->pickDailySeeds($profile, '1:2026-12-12', 4);

        $idsDay1 = array_column($day1Run1, 'tmdb_id');
        $idsDay1Repeat = array_column($day1Run2, 'tmdb_id');
        $idsDay2 = array_column($day2, 'tmdb_id');
        $idsDay3 = array_column($day3, 'tmdb_id');

        $this->assertCount(4, $idsDay1);
        $this->assertSame($idsDay1, $idsDay1Repeat);
        $this->assertNotContains(999, $idsDay1);
        $this->assertNotContains(999, $idsDay2);
        $this->assertTrue(
            $idsDay1 !== $idsDay2 || $idsDay2 !== $idsDay3,
            'Daily seed selection should rotate across days when multiple well-rated seeds exist.'
        );
    }

    public function test_build_daily_recommendations_excludes_library_and_prioritizes_intersections_and_ratings(): void
    {
        $service = new RecomendacaoPessoalService($this->makeTmdbMock());

        $profile = $service->buildProfileFromMovies([
            $this->makeLocalMovie([
                'id' => 1,
                'tmdb_id' => 10,
                'nome' => 'Interstellar',
                'diretor' => 'Christopher Nolan',
                'genero' => 'Ficção Científica, Drama',
                'nota' => 9.5,
                'assistido' => true,
                'favorito' => true,
            ]),
            $this->makeLocalMovie([
                'id' => 2,
                'tmdb_id' => 20,
                'nome' => 'A Chegada',
                'diretor' => 'Denis Villeneuve',
                'genero' => 'Ficção Científica, Drama',
                'nota' => 9.0,
                'assistido' => true,
            ]),
            $this->makeLocalMovie([
                'id' => 3,
                'tmdb_id' => 300,
                'nome' => 'Já Na Lista',
                'assistido' => false,
            ]),
        ]);

        $dailySeeds = $service->pickDailySeeds($profile, '1:2026-12-10', 4);

        $recommendationsBySeed = [
            10 => [
                ['id' => 300, 'title' => 'Já Na Lista', 'poster_path' => '/skip.jpg', 'vote_average' => 8.5, 'vote_count' => 1000, 'release_date' => '2018-01-01'],
                ['id' => 101, 'title' => 'Nota Baixa Solo', 'poster_path' => '/low.jpg', 'vote_average' => 5.1, 'vote_count' => 500, 'release_date' => '2019-01-01'],
                ['id' => 202, 'title' => 'Interseção Bem Avaliada', 'poster_path' => '/both.jpg', 'vote_average' => 8.3, 'vote_count' => 1500, 'release_date' => '2021-01-01'],
            ],
            20 => [
                ['id' => 202, 'title' => 'Interseção Bem Avaliada', 'poster_path' => '/both.jpg', 'vote_average' => 8.3, 'vote_count' => 1500, 'release_date' => '2021-01-01'],
                ['id' => 303, 'title' => 'Sem Poster', 'poster_path' => null, 'vote_average' => 9.0, 'vote_count' => 1000],
            ],
        ];

        $results = $service->buildDailyRecommendations($profile, $dailySeeds, $recommendationsBySeed, '1:2026-12-10', 10);

        $this->assertCount(2, $results);
        $this->assertSame(202, $results[0]->tmdb_id);
        $this->assertSame('Interseção Bem Avaliada', $results[0]->nome);
        $this->assertSame(101, $results[1]->tmdb_id);
        $this->assertObjectNotHasProperty('recommendation_reason', $results[0]);
    }

    public function test_compute_affinity_detects_seed_director_and_genre_signals_and_returns_null_without_history(): void
    {
        $service = new RecomendacaoPessoalService($this->makeTmdbMock());

        $emptyProfile = $service->buildProfileFromMovies([]);
        $this->assertNull($service->computeAffinityFromProfile($emptyProfile, [
            'tmdb_id' => 999,
            'director' => 'Christopher Nolan',
            'genres' => ['Drama'],
        ]));

        $profile = $service->buildProfileFromMovies([
            $this->makeLocalMovie([
                'id' => 1,
                'tmdb_id' => 10,
                'nome' => 'Memento',
                'diretor' => 'Christopher Nolan',
                'genero' => 'Suspense, Mistério',
                'nota' => 9.0,
                'assistido' => true,
                'favorito' => true,
            ]),
            $this->makeLocalMovie([
                'id' => 2,
                'tmdb_id' => 11,
                'nome' => 'Insomnia',
                'diretor' => 'Christopher Nolan',
                'genero' => 'Suspense',
                'nota' => 8.0,
                'assistido' => true,
            ]),
        ]);

        $cachedBySeed = [
            10 => [
                ['id' => 999, 'title' => 'Shutter Island'],
            ],
        ];

        $affinity = $service->computeAffinityFromProfile($profile, [
            'tmdb_id' => 999,
            'director' => 'Christopher Nolan',
            'genres' => ['Suspense'],
        ], $cachedBySeed);

        $this->assertNotNull($affinity);
        $this->assertSame('high', $affinity['level']);
        $this->assertSame('Alta afinidade com seu perfil', $affinity['headline']);
        $this->assertCount(2, $affinity['reasons']);
        $this->assertSame('Recomendado porque você curtiu Memento', $affinity['reasons'][0]);
        $this->assertSame('Você já viu 2 filmes de Christopher Nolan (média 8,5)', $affinity['reasons'][1]);
    }

    public function test_tmdb_recommended_movies_falls_back_to_similar_and_batch_caches_results(): void
    {
        Http::fake([
            'https://api.themoviedb.org/3/configuration*' => Http::response($this->fakeConfigurationResponse(), 200),
            'https://api.themoviedb.org/3/movie/10/recommendations*' => Http::response([
                'results' => [
                    ['id' => 1001, 'title' => 'Rec 1', 'poster_path' => '/r1.jpg', 'release_date' => '2022-01-01', 'vote_average' => 8.1],
                ],
            ], 200),
            'https://api.themoviedb.org/3/movie/20/recommendations*' => Http::response([
                'results' => [],
            ], 200),
            'https://api.themoviedb.org/3/movie/20/similar*' => Http::response([
                'results' => [
                    ['id' => 2001, 'title' => 'Sim Fallback', 'poster_path' => '/s1.jpg', 'release_date' => '2021-01-01', 'vote_average' => 7.4],
                ],
            ], 200),
        ]);

        $tmdb = new TMDBService;

        $batch = $tmdb->getRecommendedMoviesBatch([10, 20]);
        $this->assertCount(1, $batch[10]);
        $this->assertSame(1001, $batch[10][0]['id']);
        $this->assertSame([], $batch[20]);

        $fallbackMovies = $tmdb->getRecommendedMovies(20, 'pt-BR', 10, true);
        $this->assertCount(1, $fallbackMovies);
        $this->assertSame(2001, $fallbackMovies[0]->tmdb_id);
        $this->assertSame('Sim Fallback', $fallbackMovies[0]->nome);
    }
}
