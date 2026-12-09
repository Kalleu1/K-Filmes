<?php

namespace Tests\Unit;

use App\Models\Filme;
use App\Services\ColorThemeService;
use Tests\TestCase;

class FilmeColorPaletteTest extends TestCase
{
    public function test_validates_rgb_strings_correctly(): void
    {
        $service = new ColorThemeService;

        $this->assertTrue($service->isValidRgbString('255,120,0'));
        $this->assertTrue($service->isValidRgbString(' 0,0,0 '));
        $this->assertFalse($service->isValidRgbString('256,0,0'));
        $this->assertFalse($service->isValidRgbString('12,34'));
        $this->assertFalse($service->isValidRgbString('#ff0000'));
        $this->assertFalse($service->isValidRgbString(null));
    }

    public function test_filme_has_current_color_palette_checks_version_and_keys(): void
    {
        $filme = new Filme;
        $this->assertFalse($filme->hasCurrentColorPalette());

        $filme->color_palette = [
            'primary' => '200,100,50',
            'secondary' => '40,120,180',
            'dark' => '25,15,10',
            'version' => 'v2',
        ];
        $this->assertFalse($filme->hasCurrentColorPalette());

        $filme->color_palette = [
            'primary' => '200,100,50',
            'secondary' => '40,120,180',
            'dark' => '25,15,10',
            'version' => ColorThemeService::CACHE_VERSION,
        ];
        $this->assertTrue($filme->hasCurrentColorPalette());
    }

    public function test_resolved_color_theme_applies_custom_accent_override(): void
    {
        $filme = new Filme([
            'color_palette' => [
                'primary' => '210,110,45',
                'secondary' => '45,130,190',
                'dark' => '30,18,12',
                'muted' => '110,75,55',
                'on_primary' => '15,15,15',
                'contrast_ratio' => 7.2,
                'swatches' => ['210,110,45', '45,130,190', '90,40,160'],
                'hue' => 24,
                'is_monochrome' => false,
                'version' => ColorThemeService::CACHE_VERSION,
            ],
            'custom_accent_rgb' => '90,40,160',
        ]);

        $resolved = $filme->resolved_color_theme;

        $this->assertTrue($resolved['is_custom']);
        $this->assertSame('90,40,160', $resolved['custom_source_rgb']);
        $this->assertNotSame('210,110,45', $resolved['primary']);
        $this->assertSame('45,130,190', $resolved['secondary']);
        $this->assertContains($resolved['on_primary'], ['255,255,255', '15,15,15']);
        $this->assertGreaterThanOrEqual(4.5, $resolved['contrast_ratio']);
        $this->assertCount(3, $resolved['swatches']);
    }
}
