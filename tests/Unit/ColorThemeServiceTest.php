<?php

namespace Tests\Unit;

use App\Services\ColorThemeService;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ColorThemeServiceTest extends TestCase
{
    private function makeSolidOrSplitPng(array $leftRgb, ?array $rightRgb = null): string
    {
        $img = imagecreatetruecolor(80, 80);
        $left = imagecolorallocate($img, $leftRgb[0], $leftRgb[1], $leftRgb[2]);
        imagefilledrectangle($img, 0, 0, 79, 79, $left);

        if ($rightRgb !== null) {
            $right = imagecolorallocate($img, $rightRgb[0], $rightRgb[1], $rightRgb[2]);
            imagefilledrectangle($img, 45, 0, 79, 79, $right);
        }

        ob_start();
        imagepng($img);
        $bytes = ob_get_clean();
        imagedestroy($img);

        return (string) $bytes;
    }

    public function test_extracts_semantic_palette_from_vibrant_two_tone_image(): void
    {
        $service = new ColorThemeService;
        // Laranja cinematográfico (esquerda) + azul petróleo (direita)
        $bytes = $this->makeSolidOrSplitPng([225, 110, 35], [28, 120, 175]);

        $theme = $service->extractFromBytes($bytes);

        $this->assertSame(ColorThemeService::CACHE_VERSION, $theme['version']);
        $this->assertFalse($theme['is_monochrome']);
        $this->assertMatchesRegularExpression('/^\d+,\d+,\d+$/', $theme['primary']);
        $this->assertMatchesRegularExpression('/^\d+,\d+,\d+$/', $theme['secondary']);
        $this->assertMatchesRegularExpression('/^\d+,\d+,\d+$/', $theme['dark']);
        $this->assertMatchesRegularExpression('/^\d+,\d+,\d+$/', $theme['muted']);
        $this->assertContains($theme['on_primary'], ['255,255,255', '15,15,15']);
        $this->assertGreaterThanOrEqual(4.5, $theme['contrast_ratio']);
        $this->assertNotSame($theme['primary'], $theme['secondary']);
        $this->assertNotEmpty($theme['swatches']);
    }

    public function test_detects_monochrome_noir_image(): void
    {
        $service = new ColorThemeService;
        $bytes = $this->makeSolidOrSplitPng([95, 95, 95], [150, 150, 150]);

        $theme = $service->extractFromBytes($bytes);

        $this->assertTrue($theme['is_monochrome']);
        $this->assertSame('186,192,202', $theme['primary']);
        $this->assertSame('20,22,26', $theme['dark']);
        $this->assertNotEmpty($theme['swatches']);
    }

    public function test_returns_safe_fallback_for_invalid_or_empty_bytes(): void
    {
        $service = new ColorThemeService;

        $emptyTheme = $service->extractFromBytes('');
        $corruptTheme = $service->extractFromBytes('not-an-image');

        $this->assertSame($service->fallback(), $emptyTheme);
        $this->assertSame($service->fallback(), $corruptTheme);
    }

    public function test_extract_cached_from_bytes_uses_cache_on_subsequent_calls(): void
    {
        Cache::flush();

        $service = new ColorThemeService;
        $bytes = $this->makeSolidOrSplitPng([180, 40, 120], [40, 160, 190]);
        $resolverCalls = 0;

        $resolver = function () use (&$resolverCalls, $bytes): string {
            $resolverCalls++;

            return $bytes;
        };

        $first = $service->extractCachedFromBytes('unit-test-movie:1', $resolver);
        $second = $service->extractCachedFromBytes('unit-test-movie:1', $resolver);

        $this->assertSame(1, $resolverCalls);
        $this->assertSame($first, $second);
    }

    public function test_converts_rgb_string_to_hex_with_safe_fallback(): void
    {
        $service = new ColorThemeService;

        $this->assertSame('#14161a', $service->rgbStringToHex('20,22,26'));
        $this->assertSame('#ff0080', $service->rgbStringToHex(' 255,0,128 '));
        $this->assertSame('#0c0c0e', $service->rgbStringToHex(null));
        $this->assertSame('#0c0c0e', $service->rgbStringToHex('999,0,0'));
        $this->assertSame('#111318', $service->rgbStringToHex('invalid', '#111318'));
    }
}
