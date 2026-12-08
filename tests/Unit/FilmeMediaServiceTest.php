<?php

namespace Tests\Unit;

use App\Models\Filme;
use App\Services\FilmeMediaService;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FilmeMediaServiceTest extends TestCase
{
    public function test_deletes_only_local_public_images_and_ignores_external_or_tmdb_paths(): void
    {
        Storage::fake('public');

        Storage::disk('public')->put('posters/local-poster.jpg', 'poster-bytes');
        Storage::disk('public')->put('posters_banners/local-banner.jpg', 'banner-bytes');
        Storage::disk('public')->put('unrelated/keep-me.jpg', 'keep-bytes');

        $service = new FilmeMediaService();

        $localFilme = (new Filme())->forceFill([
            'poster' => 'posters/local-poster.jpg',
            'poster_banner' => '/storage/posters_banners/local-banner.jpg',
        ]);

        $service->deleteMovieImages($localFilme);

        Storage::disk('public')->assertMissing('posters/local-poster.jpg');
        Storage::disk('public')->assertMissing('posters_banners/local-banner.jpg');
        Storage::disk('public')->assertExists('unrelated/keep-me.jpg');

        // External URLs and bare TMDB paths must be safely ignored
        $tmdbFilme = (new Filme())->forceFill([
            'poster' => 'https://image.tmdb.org/t/p/w500/abc123.jpg',
            'poster_banner' => '/xyz789.jpg',
        ]);

        $service->deleteMovieImages($tmdbFilme);

        Storage::disk('public')->assertExists('unrelated/keep-me.jpg');
    }
}
