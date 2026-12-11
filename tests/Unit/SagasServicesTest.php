<?php

namespace Tests\Unit;

use App\Services\Sagas\SagaAudioService;
use App\Services\Sagas\SagaCatalogService;
use App\Services\Sagas\SagaJourneyService;
use App\Services\TMDBService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SagasServicesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config()->set('services.tmdb.key', 'test-tmdb-key');
        config()->set('services.tmdb.base_url', 'https://api.themoviedb.org/3/');
        config()->set('services.tmdb.image_url', 'https://image.tmdb.org/t/p/');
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

    public function test_saga_catalog_resolves_featured_and_automatic_route_targets(): void
    {
        $catalog = new SagaCatalogService;

        $featured = $catalog->featured();
        $curated = $catalog->curated();

        $this->assertArrayHasKey('harry-potter', $featured);
        $this->assertArrayHasKey('duna', $featured);
        $this->assertCount(2, $featured);
        $this->assertCount(6, $curated);

        $hpTarget = $catalog->resolveRouteTargetForCollection(1241);
        $this->assertSame('sagas.show', $hpTarget['name']);
        $this->assertSame(['slug' => 'harry-potter'], $hpTarget['params']);
        $this->assertTrue($hpTarget['featured']);

        $otherTarget = $catalog->resolveRouteTargetForCollection(119);
        $this->assertSame('sagas.showTmdb', $otherTarget['name']);
        $this->assertSame(['collection_id' => 119], $otherTarget['params']);
        $this->assertFalse($otherTarget['featured']);
    }

    public function test_saga_journey_computes_chapter_states_ranks_and_rating_curve(): void
    {
        $journeyService = new SagaJourneyService($this->makeTmdbMock());

        $collection = [
            'id' => 1241,
            'name' => 'Harry Potter',
            'parts' => [
                ['id' => 671, 'title' => 'Pedra Filosofal', 'release_date' => '2001-11-16', 'poster_path' => '/p1.jpg', 'overview' => 'Inicio'],
                ['id' => 672, 'title' => 'Câmara Secreta', 'release_date' => '2002-11-15', 'poster_path' => '/p2.jpg', 'overview' => 'Segundo'],
                ['id' => 673, 'title' => 'Prisioneiro de Azkaban', 'release_date' => '2004-06-04', 'poster_path' => '/p3.jpg', 'overview' => 'Terceiro'],
                ['id' => 674, 'title' => 'Cálice de Fogo', 'release_date' => '2005-11-18', 'poster_path' => '/p4.jpg', 'overview' => 'Quarto'],
            ],
        ];

        $userFilmes = [
            (object) ['id' => 11, 'tmdb_id' => 671, 'assistido' => true, 'nota' => 8.5, 'data_assistida' => '2026-10-01', 'comentarios' => 'Clássico'],
            (object) ['id' => 12, 'tmdb_id' => 672, 'assistido' => true, 'nota' => 9.0, 'data_assistida' => '2026-10-08', 'comentarios' => null],
            (object) ['id' => 13, 'tmdb_id' => 673, 'assistido' => false, 'nota' => null, 'data_assistida' => null, 'comentarios' => null],
        ];

        $ranks = ['Carta', 'Primeiranista', 'Armada', 'Horcruxes', 'Mestre'];
        $journey = $journeyService->buildJourneyFromData($collection, $userFilmes, $ranks);

        $this->assertSame(2, $journey['watched_count']);
        $this->assertSame(4, $journey['total_count']);
        $this->assertSame(50, $journey['progress_percent']);
        $this->assertSame('Armada', $journey['current_rank']);
        $this->assertSame(8.8, $journey['avg_rating']);
        $this->assertSame('Câmara Secreta', $journey['best_chapter']['title']);
        $this->assertSame(673, $journey['next_chapter']['tmdb_id']);

        $this->assertSame('watched', $journey['chapters'][0]['state']);
        $this->assertSame('I', $journey['chapters'][0]['roman']);
        $this->assertSame('watched', $journey['chapters'][1]['state']);
        $this->assertSame('next', $journey['chapters'][2]['state']);
        $this->assertSame('locked', $journey['chapters'][3]['state']);

        $this->assertNotNull($journey['rating_curve']);
        $this->assertCount(2, $journey['rating_curve']['points']);

        // Com menos de 2 filmes avaliados, curva deve ser null
        $singleRated = $journeyService->buildJourneyFromData($collection, [$userFilmes[0]], $ranks);
        $this->assertNull($singleRated['rating_curve']);
    }

    public function test_saga_audio_service_caches_valid_preview_and_handles_failures_silently(): void
    {
        Http::fake([
            'https://itunes.apple.com/search*' => Http::sequence()
                ->push([
                    'results' => [
                        ['previewUrl' => 'https://audio.example.test/hedwig.m4a', 'trackName' => "Hedwig's Theme", 'artistName' => 'John Williams'],
                    ],
                ], 200)
                ->push([], 500),
        ]);

        $audio = new SagaAudioService;

        $first = $audio->getPreviewForQuery("Hedwig's Theme John Williams");
        $second = $audio->getPreviewForQuery("Hedwig's Theme John Williams");

        $this->assertSame($first, $second);
        $this->assertSame('https://audio.example.test/hedwig.m4a', $first['preview_url']);
        Http::assertSentCount(1);

        $this->assertNull($audio->getPreviewForQuery('   '));
        $this->assertNull($audio->getPreviewForQuery('Another Track Failing'));
    }

    public function test_tmdb_movie_exposes_belongs_to_collection_and_collection_sorts_parts(): void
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
            'https://api.themoviedb.org/3/movie/671*' => Http::response([
                'id' => 671,
                'imdb_id' => 'tt0241527',
                'belongs_to_collection' => ['id' => 1241, 'name' => 'Harry Potter Collection'],
                'title' => 'Harry Potter e a Pedra Filosofal',
                'credits' => ['crew' => []],
                'images' => [],
                'videos' => ['results' => []],
                'watch/providers' => ['results' => []],
            ], 200),
            'https://api.themoviedb.org/3/collection/1241*' => Http::response([
                'id' => 1241,
                'name' => 'Harry Potter',
                'parts' => [
                    ['id' => 672, 'title' => 'Parte 2', 'release_date' => '2002-11-15'],
                    ['id' => 671, 'title' => 'Parte 1', 'release_date' => '2001-11-16'],
                ],
            ], 200),
        ]);

        $tmdb = new TMDBService;
        $movie = $tmdb->getMovie(671);
        $collection = $tmdb->getCollection(1241);

        $this->assertSame(1241, $movie['belongs_to_collection']['id']);
        $this->assertNotNull($collection);
        $this->assertSame(671, $collection['parts'][0]['id']);
        $this->assertSame(672, $collection['parts'][1]['id']);
    }
}
