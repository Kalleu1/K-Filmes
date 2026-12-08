<?php

namespace Tests\Unit;

use App\Services\ColorThemeService;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ColorThemeServiceTest extends TestCase
{
    private function createTempColoredPng(int $red, int $green, int $blue): string
    {
        $path = tempnam(sys_get_temp_dir(), 'kfilmes_theme_') . '.png';
        $img = imagecreatetruecolor(16, 16);
        $color = imagecolorallocate($img, $red, $green, $blue);
        imagefilledrectangle($img, 0, 0, 15, 15, $color);
        imagepng($img, $path);
        imagedestroy($img);

        return $path;
    }

    public function test_extract_cached_caches_by_identifier_and_cleans_up_temp_file(): void
    {
        if (!function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped('GD extension is required.');
        }

        Cache::flush();
        $service = new ColorThemeService();
        $calls = 0;

        $first = $service->extractCached('tmdb:999:/backdrop_a.jpg', function () use (&$calls) {
            $calls++;

            return $this->createTempColoredPng(180, 90, 40);
        });

        $this->assertSame(1, $calls);
        $this->assertArrayHasKey('primary', $first);
        $this->assertArrayHasKey('secondary', $first);
        $this->assertMatchesRegularExpression('/^\d+,\d+,\d+$/', $first['primary']);
        $this->assertMatchesRegularExpression('/^\d+,\d+,\d+$/', $first['secondary']);

        // Second call with the same identifier must hit cache without calling resolver
        $second = $service->extractCached('tmdb:999:/backdrop_a.jpg', function () use (&$calls) {
            $calls++;

            return $this->createTempColoredPng(20, 40, 200);
        });

        $this->assertSame(1, $calls);
        $this->assertSame($first, $second);

        // Changing backdrop identifier must re-extract instead of returning stale palette
        $third = $service->extractCached('tmdb:999:/backdrop_b.jpg', function () use (&$calls) {
            $calls++;

            return $this->createTempColoredPng(30, 160, 210);
        });

        $this->assertSame(2, $calls);
        $this->assertNotSame($first['primary'], $third['primary']);
    }

    public function test_extract_cached_unlinks_resolved_file_and_does_not_cache_missing_file(): void
    {
        if (!function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped('GD extension is required.');
        }

        Cache::flush();
        $service = new ColorThemeService();
        $createdPath = null;

        $theme = $service->extractCached('tmdb:1001:/backdrop_cleanup.jpg', function () use (&$createdPath) {
            $createdPath = $this->createTempColoredPng(120, 140, 160);

            return $createdPath;
        });

        $this->assertNotNull($createdPath);
        $this->assertFileDoesNotExist($createdPath);
        $this->assertArrayHasKey('primary', $theme);

        // Missing file must return fallback and NOT cache the fallback
        $calls = 0;
        $fallback = $service->extractCached('tmdb:1002:/missing.jpg', function () use (&$calls) {
            $calls++;

            return null;
        });

        $this->assertSame(['primary' => '34,34,34', 'secondary' => '18,18,18'], $fallback);

        $service->extractCached('tmdb:1002:/missing.jpg', function () use (&$calls) {
            $calls++;

            return null;
        });

        $this->assertSame(2, $calls);
    }
}
