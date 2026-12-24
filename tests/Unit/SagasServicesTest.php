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
                ? "https://image.tmdb.org/t/p/{$size}/".ltrim($path, '/')
                : null
        );

        return $tmdb;
    }

    public function test_saga_catalog_resolves_featured_and_automatic_route_targets(): void
    {
        $catalog = new SagaCatalogService;

        $featured = $catalog->featured();
        $curated = $catalog->curated();

        $expectedSlugs = [
            'harry-potter',
            'duna',
            'senhor-dos-aneis',
            'cavaleiro-das-trevas',
            'matrix',
            'star-wars',
            'jogos-vorazes',
            'piratas-do-caribe',
            'jurassic-park',
            'john-wick',
            'como-treinar-seu-dragao',
            'divergente',
            'missao-impossivel',
            'james-bond-007',
            'barbie',
            'kung-fu-panda',
            'velozes-e-furiosos',
            'alien',
            'mad-max',
            'scooby-doo',
        ];
        foreach ($expectedSlugs as $slug) {
            $this->assertArrayHasKey($slug, $featured);
        }

        $this->assertCount(20, $featured);
        $this->assertCount(6, $curated);

        $featuredIds = array_map(
            static fn (array $item): int => (int) $item['tmdb_collection_id'],
            $featured
        );
        $curatedIds = array_map(
            static fn (array $item): int => (int) $item['tmdb_collection_id'],
            $curated
        );
        $this->assertEmpty(array_intersect($featuredIds, $curatedIds));

        $hpTarget = $catalog->resolveRouteTargetForCollection(1241);
        $this->assertSame('sagas.show', $hpTarget['name']);
        $this->assertSame(['slug' => 'harry-potter'], $hpTarget['params']);
        $this->assertTrue($hpTarget['featured']);

        $lotrTarget = $catalog->resolveRouteTargetForCollection(119);
        $this->assertSame('sagas.show', $lotrTarget['name']);
        $this->assertSame(['slug' => 'senhor-dos-aneis'], $lotrTarget['params']);
        $this->assertTrue($lotrTarget['featured']);

        $bondTarget = $catalog->resolveRouteTargetForCollection(645);
        $this->assertSame('sagas.show', $bondTarget['name']);
        $this->assertSame(['slug' => 'james-bond-007'], $bondTarget['params']);
        $this->assertTrue($bondTarget['featured']);

        $dragonTarget = $catalog->resolveRouteTargetForCollection(89137);
        $this->assertSame('sagas.show', $dragonTarget['name']);
        $this->assertSame(['slug' => 'como-treinar-seu-dragao'], $dragonTarget['params']);
        $this->assertTrue($dragonTarget['featured']);

        $madMaxTarget = $catalog->resolveRouteTargetForCollection(8945);
        $this->assertSame('sagas.show', $madMaxTarget['name']);
        $this->assertSame(['slug' => 'mad-max'], $madMaxTarget['params']);
        $this->assertTrue($madMaxTarget['featured']);

        // Extra collection IDs e filmes avulsos curados resolvem para o Universo Autoral correspondente
        $prometheusTarget = $catalog->resolveRouteTargetForCollection(135416);
        $this->assertSame('sagas.show', $prometheusTarget['name']);
        $this->assertSame(['slug' => 'alien'], $prometheusTarget['params']);
        $this->assertTrue($prometheusTarget['featured']);

        $this->assertSame('barbie', $catalog->findFeaturedByMovieId(15165)['slug'] ?? null);
        $this->assertSame('scooby-doo', $catalog->findFeaturedByMovieId(17681)['slug'] ?? null);
        $this->assertSame('alien', $catalog->findFeaturedByMovieId(945961)['slug'] ?? null);
        $this->assertNull($catalog->findFeaturedByMovieId(0));

        $otherTarget = $catalog->resolveRouteTargetForCollection(121938);
        $this->assertSame('sagas.showTmdb', $otherTarget['name']);
        $this->assertSame(['collection_id' => 121938], $otherTarget['params']);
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
        $this->assertFalse($journey['is_completed']);
        $this->assertSame('Armada', $journey['current_rank']);
        $this->assertSame('Horcruxes', $journey['next_rank']['name']);
        $this->assertSame(1, $journey['next_rank']['remaining_chapters']);
        $this->assertFalse($journey['next_rank']['is_max']);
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
        $this->assertSame('Pedra Filosofal', $journey['rating_curve']['points'][0]['title']);
        $this->assertSame('2001', $journey['rating_curve']['points'][0]['year']);

        // Com 100% concluído, patente máxima deve marcar is_max = true e is_completed = true
        $allWatchedFilmes = [
            (object) ['id' => 11, 'tmdb_id' => 671, 'assistido' => true, 'nota' => 8.5, 'data_assistida' => '2026-10-01', 'comentarios' => null],
            (object) ['id' => 12, 'tmdb_id' => 672, 'assistido' => true, 'nota' => 9.0, 'data_assistida' => '2026-10-08', 'comentarios' => null],
            (object) ['id' => 13, 'tmdb_id' => 673, 'assistido' => true, 'nota' => 9.5, 'data_assistida' => '2026-10-12', 'comentarios' => null],
            (object) ['id' => 14, 'tmdb_id' => 674, 'assistido' => true, 'nota' => 8.0, 'data_assistida' => '2026-10-15', 'comentarios' => null],
        ];
        $completedJourney = $journeyService->buildJourneyFromData($collection, $allWatchedFilmes, $ranks);
        $this->assertTrue($completedJourney['is_completed']);
        $this->assertSame('Mestre', $completedJourney['current_rank']);
        $this->assertTrue($completedJourney['next_rank']['is_max']);
        $this->assertNull($completedJourney['next_rank']['name']);

        // Em trilogia (3 filmes) com 2 assistidos (67%), próxima patente deve pular direto para a final (1 capítulo restante)
        $trilogyRankInfo = $journeyService->resolveNextRankInfo($ranks, 2, 3);
        $this->assertSame('Mestre', $trilogyRankInfo['name']);
        $this->assertSame(1, $trilogyRankInfo['remaining_chapters']);
        $this->assertFalse($trilogyRankInfo['is_max']);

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

    public function test_tmdb_get_collections_batch_pools_requests_and_reuses_cache(): void
    {
        Http::fake([
            'https://api.themoviedb.org/3/configuration*' => Http::response([
                'images' => [
                    'secure_base_url' => 'https://image.tmdb.org/t/p/',
                ],
            ], 200),
            'https://api.themoviedb.org/3/collection/1241*' => Http::response([
                'id' => 1241,
                'name' => 'Harry Potter',
                'parts' => [
                    ['id' => 672, 'title' => 'Câmara Secreta', 'release_date' => '2002-11-15'],
                    ['id' => 671, 'title' => 'Pedra Filosofal', 'release_date' => '2001-11-16'],
                ],
            ], 200),
            'https://api.themoviedb.org/3/collection/119*' => Http::response([
                'id' => 119,
                'name' => 'O Senhor dos Anéis',
                'parts' => [
                    ['id' => 122, 'title' => 'Retorno do Rei', 'release_date' => '2003-12-17'],
                    ['id' => 120, 'title' => 'Sociedade do Anel', 'release_date' => '2001-12-19'],
                ],
            ], 200),
            'https://api.themoviedb.org/3/collection/999999*' => Http::response([], 404),
        ]);

        $tmdb = new TMDBService;
        $batch = $tmdb->getCollectionsBatch([1241, 119, 999999]);

        $this->assertCount(3, $batch);
        $this->assertSame(671, $batch[1241]['parts'][0]['id']);
        $this->assertSame(120, $batch[119]['parts'][0]['id']);
        $this->assertNull($batch[999999]);

        // Segunda chamada dos dois IDs válidos deve vir totalmente do cache individual
        $cachedBatch = $tmdb->getCollectionsBatch([1241, 119]);
        $this->assertSame($batch[1241]['id'], $cachedBatch[1241]['id']);
        $this->assertSame($batch[119]['id'], $cachedBatch[119]['id']);
    }

    public function test_saga_journey_build_banner_data_resolves_routes_cta_and_single_part_guard(): void
    {
        $catalog = new SagaCatalogService;
        $journeyService = new SagaJourneyService($this->makeTmdbMock());

        // Menos de 2 filmes na coleção não deve gerar banner
        $singlePart = $journeyService->buildBannerData([
            'id' => 500,
            'name' => 'Filme Único',
            'parts' => [['id' => 1]],
        ], ['watched_count' => 1, 'total_count' => 1, 'progress_percent' => 100], $catalog);
        $this->assertNull($singlePart);

        // Saga autoral com progresso parcial
        $featuredBanner = $journeyService->buildBannerData([
            'id' => 1241,
            'name' => 'Harry Potter Collection',
            'backdrop_path' => '/hp-bg.jpg',
            'parts' => [['id' => 671], ['id' => 672], ['id' => 673]],
        ], ['watched_count' => 1, 'total_count' => 3, 'progress_percent' => 33], $catalog);

        $this->assertNotNull($featuredBanner);
        $this->assertTrue($featuredBanner['is_featured']);
        $this->assertSame('sagas.show', $featuredBanner['route_name']);
        $this->assertSame(['slug' => 'harry-potter'], $featuredBanner['route_params']);
        $this->assertSame('Harry Potter', $featuredBanner['title']);
        $this->assertSame('Continuar Jornada', $featuredBanner['cta_label']);

        // Coleção TMDB genérica sem filmes assistidos
        $genericBanner = $journeyService->buildBannerData([
            'id' => 230,
            'name' => 'O Poderoso Chefão',
            'poster_path' => '/godfather.jpg',
            'parts' => [['id' => 238], ['id' => 240], ['id' => 242]],
        ], ['watched_count' => 0, 'total_count' => 3, 'progress_percent' => 0], $catalog);

        $this->assertNotNull($genericBanner);
        $this->assertFalse($genericBanner['is_featured']);
        $this->assertSame('sagas.showTmdb', $genericBanner['route_name']);
        $this->assertSame(['collection_id' => 230], $genericBanner['route_params']);
        $this->assertSame('Iniciar Jornada', $genericBanner['cta_label']);
    }

    public function test_saga_catalog_filters_items_by_query_category_and_kind(): void
    {
        $catalog = new SagaCatalogService;
        $featured = $catalog->featured();

        $sciFi = $catalog->filterItems($featured, null, 'sci-fi', 'saga');
        $this->assertArrayHasKey('duna', $sciFi);
        $this->assertArrayHasKey('matrix', $sciFi);
        $this->assertArrayHasKey('star-wars', $sciFi);
        $this->assertArrayNotHasKey('harry-potter', $sciFi);

        $byQuery = $catalog->filterItems($featured, 'Gotham');
        $this->assertArrayHasKey('cavaleiro-das-trevas', $byQuery);
        $this->assertCount(1, $byQuery);

        $byTagline = $catalog->filterItems($featured, 'montanha da perdição', 'fantasia');
        $this->assertArrayHasKey('senhor-dos-aneis', $byTagline);

        $byFoldedAccent = $catalog->filterItems($featured, 'montanha da perdicao', 'fantasia');
        $this->assertArrayHasKey('senhor-dos-aneis', $byFoldedAccent);

        $wrongKind = $catalog->filterItems($featured, null, null, 'diretor');
        $this->assertSame([], $wrongKind);
    }

    public function test_tmdb_get_collections_batch_chunks_large_lists_and_preserves_order(): void
    {
        Http::fake(function ($request) {
            $url = $request->url();

            if (str_contains($url, '/configuration')) {
                return Http::response([
                    'images' => ['secure_base_url' => 'https://image.tmdb.org/t/p/'],
                ], 200);
            }

            if (preg_match('#/collection/(\d+)#', $url, $matches)) {
                $cid = (int) $matches[1];

                return Http::response([
                    'id' => $cid,
                    'name' => "Coleção {$cid}",
                    'parts' => [
                        ['id' => $cid * 10 + 2, 'title' => 'Parte 2', 'release_date' => '2022-01-01'],
                        ['id' => $cid * 10 + 1, 'title' => 'Parte 1', 'release_date' => '2020-01-01'],
                    ],
                ], 200);
            }

            return Http::response([], 404);
        });

        $ids = [1010, 1002, 1009, 1001, 1005, 1003, 1008, 1004, 1007, 1006];
        $tmdb = new TMDBService;
        $batch = $tmdb->getCollectionsBatch($ids);

        $this->assertSame($ids, array_keys($batch));
        foreach ($ids as $cid) {
            $this->assertSame($cid, $batch[$cid]['id']);
            $this->assertSame($cid * 10 + 1, $batch[$cid]['parts'][0]['id']);
            $this->assertTrue(Cache::has("tmdb:collection_details:v1:{$cid}:pt-BR"));
        }

        // Segunda chamada deve vir integralmente do cache sem disparar novas requisições HTTP
        $sentBefore = count(Http::recorded());
        $cached = $tmdb->getCollectionsBatch($ids);
        $this->assertSame($ids, array_keys($cached));
        $this->assertCount($sentBefore, Http::recorded());
    }

    public function test_tmdb_get_collection_posters_prioritizes_textless_key_art_and_caches(): void
    {
        Http::fake([
            'https://api.themoviedb.org/3/configuration*' => Http::response([
                'images' => [
                    'secure_base_url' => 'https://image.tmdb.org/t/p/',
                    'poster_sizes' => ['w500', 'w780', 'original'],
                    'backdrop_sizes' => ['w780', 'w1280', 'original'],
                    'logo_sizes' => ['w500', 'original'],
                ],
            ], 200),
            'https://api.themoviedb.org/3/collection/1241/images*' => Http::response([
                'posters' => [
                    [
                        'file_path' => '/hp-en.jpg',
                        'iso_639_1' => 'en',
                        'vote_average' => 9.2,
                        'vote_count' => 40,
                    ],
                    [
                        'file_path' => '/hp-pt.jpg',
                        'iso_639_1' => 'pt',
                        'vote_average' => 8.5,
                        'vote_count' => 18,
                    ],
                    [
                        'file_path' => '/hp-textless-low.jpg',
                        'iso_639_1' => null,
                        'vote_average' => 6.0,
                        'vote_count' => 5,
                    ],
                    [
                        'file_path' => '/hp-textless-best.jpg',
                        'iso_639_1' => null,
                        'vote_average' => 8.9,
                        'vote_count' => 22,
                    ],
                ],
            ], 200),
        ]);

        $tmdb = new TMDBService;
        $posters = $tmdb->getCollectionPosters(1241);

        $this->assertCount(4, $posters);
        $this->assertSame('/hp-textless-best.jpg', $posters[0]['poster_path']);
        $this->assertNull($posters[0]['language']);
        $this->assertSame('https://image.tmdb.org/t/p/w500/hp-textless-best.jpg', $posters[0]['preview_url']);
        $this->assertSame('https://image.tmdb.org/t/p/w780/hp-textless-best.jpg', $posters[0]['hd_url']);

        $this->assertSame('/hp-textless-low.jpg', $posters[1]['poster_path']);
        $this->assertSame('/hp-pt.jpg', $posters[2]['poster_path']);
        $this->assertSame('/hp-en.jpg', $posters[3]['poster_path']);

        $sentBefore = count(Http::recorded());
        $cached = $tmdb->getCollectionPosters(1241);
        $this->assertSame($posters, $cached);
        $this->assertCount($sentBefore, Http::recorded());
        $this->assertSame([], $tmdb->getCollectionPosters(0));
    }

    public function test_tmdb_hydrates_custom_movie_list_collection_sorted_by_release_date(): void
    {
        Http::fake([
            'https://api.themoviedb.org/3/configuration*' => Http::response([
                'images' => ['secure_base_url' => 'https://image.tmdb.org/t/p/'],
            ], 200),
            'https://api.themoviedb.org/3/movie/15165*' => Http::response([
                'id' => 15165,
                'title' => 'Barbie em A Princesa e a Plebéia',
                'release_date' => '2004-09-28',
                'poster_path' => '/pauper.jpg',
                'backdrop_path' => '/pauper-bg.jpg',
            ], 200),
            'https://api.themoviedb.org/3/movie/15167*' => Http::response([
                'id' => 15167,
                'title' => 'Barbie em O Quebra-Nozes',
                'release_date' => '2001-10-02',
                'poster_path' => '/nutcracker.jpg',
                'backdrop_path' => '/nutcracker-bg.jpg',
            ], 200),
        ]);

        $tmdb = new TMDBService;
        $hydrated = $tmdb->hydrateCustomCollection([
            'tmdb_collection_id' => 411859,
            'label' => 'Barbie — Clássicos Animados',
            'portal_tagline' => 'Era de ouro',
            'hero_backdrop_path' => '/barbie-hero-bg.jpg',
            'tmdb_movie_ids' => [15165, 15167],
        ]);

        $this->assertNotNull($hydrated);
        $this->assertSame(411859, $hydrated['id']);
        $this->assertSame('/barbie-hero-bg.jpg', $hydrated['backdrop_path']);
        $this->assertCount(2, $hydrated['parts']);
        $this->assertSame(15167, $hydrated['parts'][0]['id']);
        $this->assertSame(15165, $hydrated['parts'][1]['id']);

        $sentBefore = count(Http::recorded());
        $cached = $tmdb->getMoviesSummaryBatch([15165, 15167]);
        $this->assertSame(15165, $cached[15165]['id']);
        $this->assertCount($sentBefore, Http::recorded());
    }
}
