<?php

namespace Tests\Unit;

use App\Models\Filme;
use App\Services\EstatisticasService;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

class EstatisticasServiceTest extends TestCase
{
    public function test_build_stats_from_collection_computes_all_sections_accurately(): void
    {
        $service = new EstatisticasService();

        $watched = new Collection([
            (new Filme())->forceFill([
                'id' => 1,
                'nome' => 'Filme A',
                'nota' => 9.5,
                'genero' => 'Drama, Suspense',
                'diretor' => 'Christopher Nolan',
                'plataforma' => 'Cinema',
                'favorito' => true,
                'comentarios' => 'Obra prima.',
                'data_assistida' => '2026-03-15',
            ]),
            (new Filme())->forceFill([
                'id' => 2,
                'nome' => 'Filme B',
                'nota' => 8.0,
                'genero' => 'Drama, Ficção Científica',
                'diretor' => 'Christopher Nolan',
                'plataforma' => 'Netflix',
                'favorito' => false,
                'comentarios' => '',
                'data_assistida' => '2026-03-22',
            ]),
            (new Filme())->forceFill([
                'id' => 3,
                'nome' => 'Filme C',
                'nota' => 6.0,
                'genero' => 'Comédia',
                'diretor' => 'Greta Gerwig',
                'plataforma' => 'Netflix',
                'favorito' => true,
                'comentarios' => 'Divertido.',
                'data_assistida' => '2026-07-04',
            ]),
            (new Filme())->forceFill([
                'id' => 4,
                'nome' => 'Filme D',
                'nota' => null,
                'genero' => 'Drama',
                'diretor' => null,
                'plataforma' => null,
                'favorito' => false,
                'comentarios' => null,
                'data_assistida' => '2026-11-10',
            ]),
        ]);

        $stats = $service->buildStatsFromCollection($watched, 10, 6);

        // Summary
        $this->assertSame(4, $stats['summary']['watched_count']);
        $this->assertSame(7.8, $stats['summary']['average_rating']);
        $this->assertSame(9.5, $stats['summary']['highest_rating']);
        $this->assertSame(2, $stats['summary']['favorites_count']);
        $this->assertSame(2, $stats['summary']['reviews_count']);
        $this->assertSame(10, $stats['summary']['library_total']);
        $this->assertSame(6, $stats['summary']['unwatched_count']);

        // Monthly activity (12 months, March=2, July=1, Nov=1)
        $this->assertCount(12, $stats['by_month']);
        $byMonthKeyed = collect($stats['by_month'])->keyBy('month');
        $this->assertSame(2, $byMonthKeyed[3]['count']);
        $this->assertSame(100, $byMonthKeyed[3]['percent']);
        $this->assertSame(1, $byMonthKeyed[7]['count']);
        $this->assertSame(50, $byMonthKeyed[7]['percent']);
        $this->assertSame(0, $byMonthKeyed[1]['count']);

        // Rating distribution buckets
        $buckets = collect($stats['rating_distribution'])->keyBy('label');
        $this->assertSame(1, $buckets['9-10']['count']);
        $this->assertSame(1, $buckets['7-8']['count']);
        $this->assertSame(1, $buckets['5-6']['count']);
        $this->assertSame(0, $buckets['0-2']['count']);

        // Top genres (Drama = 3)
        $this->assertSame('Drama', $stats['top_genres'][0]['name']);
        $this->assertSame(3, $stats['top_genres'][0]['count']);

        // Top directors (Nolan = 2, avg = 8.8)
        $this->assertSame('Christopher Nolan', $stats['top_directors'][0]['name']);
        $this->assertSame(2, $stats['top_directors'][0]['count']);
        $this->assertSame(8.8, $stats['top_directors'][0]['avg_rating']);

        // Top platforms (Netflix = 2, Cinema = 1)
        $this->assertSame('Netflix', $stats['top_platforms'][0]['name']);
        $this->assertSame(2, $stats['top_platforms'][0]['count']);

        // Highlights ordered by highest rating first
        $this->assertCount(3, $stats['highlights']);
        $this->assertSame('Filme A', $stats['highlights'][0]->nome);
        $this->assertSame('Filme B', $stats['highlights'][1]->nome);
        $this->assertSame('Filme C', $stats['highlights'][2]->nome);
    }

    public function test_build_stats_from_empty_collection_returns_safe_defaults(): void
    {
        $service = new EstatisticasService();
        $stats = $service->buildStatsFromCollection(new Collection(), 5, 5);

        $this->assertSame(0, $stats['summary']['watched_count']);
        $this->assertSame(0.0, $stats['summary']['average_rating']);
        $this->assertNull($stats['summary']['highest_rating']);
        $this->assertSame([], $stats['top_genres']);
        $this->assertSame([], $stats['top_directors']);
        $this->assertSame([], $stats['top_platforms']);
        $this->assertCount(0, $stats['highlights']);
        $this->assertCount(12, $stats['by_month']);
    }
}
