<?php

namespace App\Services;

use GdImage;
use Illuminate\Support\Facades\Cache;

class ColorThemeService
{
    public const CACHE_VERSION = 'v3';

    private const SAMPLE_SIZE = 48;

    private const BUCKET_STEP = 24;

    private const MERGE_DISTANCE = 42.0;

    public function extract(string $imagePath): array
    {
        if (! is_file($imagePath) || ! is_readable($imagePath)) {
            return $this->fallback();
        }

        return Cache::remember(
            sprintf('color_theme:%s:path:%s', self::CACHE_VERSION, md5($imagePath)),
            now()->addDays(30),
            fn () => $this->processImagePath($imagePath)
        );
    }

    public function extractCached(string $identifier, callable $pathResolver): array
    {
        $cacheKey = $this->cacheKey($identifier);

        $cached = Cache::get($cacheKey);
        if (is_array($cached) && isset($cached['primary'], $cached['secondary'], $cached['dark'])) {
            return $cached;
        }

        $imagePath = $pathResolver();

        if (! is_string($imagePath) || ! is_file($imagePath) || ! is_readable($imagePath)) {
            return $this->fallback();
        }

        try {
            $theme = $this->processImagePath($imagePath);
            Cache::put($cacheKey, $theme, now()->addDays(30));

            return $theme;
        } finally {
            if (is_file($imagePath)) {
                @unlink($imagePath);
            }
        }
    }

    public function extractCachedFromBytes(string $identifier, callable $bytesResolver): array
    {
        $cacheKey = $this->cacheKey($identifier);

        $cached = Cache::get($cacheKey);
        if (is_array($cached) && isset($cached['primary'], $cached['secondary'], $cached['dark'])) {
            return $cached;
        }

        $bytes = $bytesResolver();

        if (! is_string($bytes) || $bytes === '') {
            return $this->fallback();
        }

        $theme = $this->extractFromBytes($bytes);
        Cache::put($cacheKey, $theme, now()->addDays(30));

        return $theme;
    }

    public function extractFromBytes(string $imageBytes): array
    {
        if ($imageBytes === '') {
            return $this->fallback();
        }

        $img = @imagecreatefromstring($imageBytes);
        if (! $img instanceof GdImage) {
            return $this->fallback();
        }

        try {
            return $this->processGdImage($img);
        } finally {
            imagedestroy($img);
        }
    }

    /**
     * Mantido apenas para comparação visual no Palette Lab local (v2 vs v3).
     */
    public function extractLegacyFromBytes(string $imageBytes): array
    {
        if ($imageBytes === '') {
            return [
                'primary' => '34,34,34',
                'secondary' => '18,18,18',
            ];
        }

        $img = @imagecreatefromstring($imageBytes);
        if (! $img instanceof GdImage) {
            return [
                'primary' => '34,34,34',
                'secondary' => '18,18,18',
            ];
        }

        $size = 40;
        $small = imagecreatetruecolor($size, $size);

        try {
            imagecopyresampled(
                $small,
                $img,
                0,
                0,
                0,
                0,
                $size,
                $size,
                imagesx($img),
                imagesy($img)
            );

            $colors = [];

            for ($x = 0; $x < $size; $x++) {
                for ($y = 0; $y < $size; $y++) {
                    $rgb = imagecolorat($small, $x, $y);
                    $r = ($rgb >> 16) & 0xFF;
                    $g = ($rgb >> 8) & 0xFF;
                    $b = $rgb & 0xFF;

                    if ($r + $g + $b < 60 || $r + $g + $b > 720) {
                        continue;
                    }

                    $key = "$r,$g,$b";
                    $colors[$key] = ($colors[$key] ?? 0) + 1;
                }
            }

            arsort($colors);
            $palette = array_keys($colors);
            $primary = $palette[0] ?? '34,34,34';
            $secondary = $primary;

            foreach ($palette as $color) {
                if ($this->colorDistanceString($primary, $color) > 70) {
                    $secondary = $color;
                    break;
                }
            }

            return compact('primary', 'secondary');
        } finally {
            imagedestroy($small);
            imagedestroy($img);
        }
    }

    public function fallback(): array
    {
        return [
            'primary' => '186,192,202',
            'secondary' => '124,132,146',
            'dark' => '20,22,26',
            'muted' => '98,104,116',
            'on_primary' => '15,15,15',
            'contrast_ratio' => 10.6,
            'swatches' => ['186,192,202', '124,132,146', '98,104,116', '54,58,66'],
            'hue' => 218,
            'is_monochrome' => true,
            'version' => self::CACHE_VERSION,
        ];
    }

    public function isValidRgbString(?string $rgb): bool
    {
        if (! is_string($rgb)) {
            return false;
        }

        if (! preg_match('/^(\d{1,3}),(\d{1,3}),(\d{1,3})$/', trim($rgb), $matches)) {
            return false;
        }

        return (int) $matches[1] <= 255
            && (int) $matches[2] <= 255
            && (int) $matches[3] <= 255;
    }

    public function rgbStringToHex(?string $rgb, string $fallback = '#0c0c0e'): string
    {
        if (! $this->isValidRgbString($rgb)) {
            return $fallback;
        }

        [$r, $g, $b] = array_map('intval', explode(',', trim((string) $rgb)));

        return sprintf('#%02x%02x%02x', $r, $g, $b);
    }

    /**
     * Recalcula os tokens semânticos quando o usuário escolhe manualmente um swatch/cor.
     */
    public function buildThemeFromCustomAccent(string $rgb, array $basePalette = []): array
    {
        $base = ! empty($basePalette) && isset($basePalette['primary'])
            ? array_merge($this->fallback(), $basePalette)
            : $this->fallback();

        if (! $this->isValidRgbString($rgb)) {
            return $base;
        }

        [$r, $g, $b] = array_map('intval', explode(',', trim($rgb)));
        [$h, $s, $l] = $this->rgbToHsl($r, $g, $b);

        $tunedPrimary = $s < 0.12
            ? [$r, $g, $b]
            : $this->tuneForDarkAccent($h, $s, $l, 0.32, 0.88, 0.42, 0.68);

        [$ph, $ps] = $this->rgbToHsl($tunedPrimary[0], $tunedPrimary[1], $tunedPrimary[2]);
        $darkRgb = $this->hslToRgb($ph, min($ps * 0.65, 0.45), 0.11);
        $mutedRgb = $this->hslToRgb($ph, min($ps * 0.55, 0.38), 0.34);
        [$onPrimary, $contrastRatio] = $this->resolveOnPrimaryContrast($tunedPrimary);

        return array_merge($base, [
            'primary' => $this->rgbToString($tunedPrimary),
            'dark' => $this->rgbToString($darkRgb),
            'muted' => $this->rgbToString($mutedRgb),
            'on_primary' => $onPrimary,
            'contrast_ratio' => round($contrastRatio, 2),
            'hue' => (int) round($ph) % 360,
            'is_custom' => true,
            'custom_source_rgb' => trim($rgb),
        ]);
    }

    private function cacheKey(string $identifier): string
    {
        return sprintf(
            'color_theme:%s:id:%s',
            self::CACHE_VERSION,
            md5($identifier)
        );
    }

    private function processImagePath(string $path): array
    {
        $bytes = @file_get_contents($path);
        if ($bytes === false || $bytes === '') {
            return $this->fallback();
        }

        return $this->extractFromBytes($bytes);
    }

    private function processGdImage(GdImage $img): array
    {
        $size = self::SAMPLE_SIZE;
        $small = imagecreatetruecolor($size, $size);

        try {
            imagecopyresampled(
                $small,
                $img,
                0,
                0,
                0,
                0,
                $size,
                $size,
                imagesx($img),
                imagesy($img)
            );

            $buckets = [];
            $totalWeight = 0.0;
            $weightedSatSum = 0.0;

            $center = ($size - 1) / 2.0;
            $maxDist = sqrt(2.0) * $center;

            for ($x = 0; $x < $size; $x++) {
                for ($y = 0; $y < $size; $y++) {
                    $rgb = imagecolorat($small, $x, $y);
                    $r = ($rgb >> 16) & 0xFF;
                    $g = ($rgb >> 8) & 0xFF;
                    $b = $rgb & 0xFF;

                    [$h, $s, $l] = $this->rgbToHsl($r, $g, $b);

                    // Ignora preto quase puro e branco estourado
                    if ($l < 0.06 || $l > 0.94) {
                        continue;
                    }

                    // Pixels mais centrais têm peso maior que bordas/vinhetas
                    $dist = sqrt(($x - $center) ** 2 + ($y - $center) ** 2);
                    $normDist = $maxDist > 0 ? ($dist / $maxDist) : 0.0;
                    $weight = 1.35 - ($normDist * 0.70);

                    $totalWeight += $weight;
                    $weightedSatSum += ($s * $weight);

                    $br = intdiv($r, self::BUCKET_STEP);
                    $bg = intdiv($g, self::BUCKET_STEP);
                    $bb = intdiv($b, self::BUCKET_STEP);
                    $key = "{$br}:{$bg}:{$bb}";

                    if (! isset($buckets[$key])) {
                        $buckets[$key] = [
                            'weight' => 0.0,
                            'r' => 0.0,
                            'g' => 0.0,
                            'b' => 0.0,
                        ];
                    }

                    $buckets[$key]['weight'] += $weight;
                    $buckets[$key]['r'] += $r * $weight;
                    $buckets[$key]['g'] += $g * $weight;
                    $buckets[$key]['b'] += $b * $weight;
                }
            }

            if (empty($buckets) || $totalWeight <= 0.0) {
                return $this->fallback();
            }

            usort($buckets, static fn (array $a, array $b): int => $b['weight'] <=> $a['weight']);

            $clusters = $this->mergeCloseBuckets(array_slice($buckets, 0, 32));

            if (empty($clusters)) {
                return $this->fallback();
            }

            $avgSat = $weightedSatSum / $totalWeight;
            $maxClusterSat = max(array_column($clusters, 's'));

            $swatches = $this->buildSwatches($clusters);

            // Detecção de filme preto-e-branco / quase monocromático (Noir)
            if ($avgSat < 0.10 && $maxClusterSat < 0.16) {
                $noir = $this->fallback();
                $noir['swatches'] = $swatches;

                return $noir;
            }

            $primaryCluster = $this->selectPrimaryCluster($clusters);
            $primaryRgb = $this->tuneForDarkAccent($primaryCluster['h'], $primaryCluster['s'], $primaryCluster['l']);

            $secondaryCluster = $this->selectSecondaryCluster($clusters, $primaryCluster);
            if ($secondaryCluster !== null) {
                $secondaryRgb = $this->tuneForDarkAccent(
                    $secondaryCluster['h'],
                    $secondaryCluster['s'],
                    $secondaryCluster['l'],
                    0.34,
                    0.80,
                    0.42,
                    0.62
                );
            } else {
                // Fallback análogo harmônico para cenas de uma única cor dominante
                $analogHue = fmod($primaryCluster['h'] + 32.0, 360.0);
                $secondaryRgb = $this->tuneForDarkAccent(
                    $analogHue,
                    max($primaryCluster['s'] * 0.85, 0.35),
                    min(max($primaryCluster['l'] - 0.06, 0.40), 0.58)
                );
            }

            [$ph, $ps] = $this->rgbToHsl($primaryRgb[0], $primaryRgb[1], $primaryRgb[2]);

            $darkRgb = $this->hslToRgb($ph, min($ps * 0.65, 0.45), 0.11);
            $mutedRgb = $this->hslToRgb($ph, min($ps * 0.55, 0.38), 0.34);

            [$onPrimary, $contrastRatio] = $this->resolveOnPrimaryContrast($primaryRgb);

            return [
                'primary' => $this->rgbToString($primaryRgb),
                'secondary' => $this->rgbToString($secondaryRgb),
                'dark' => $this->rgbToString($darkRgb),
                'muted' => $this->rgbToString($mutedRgb),
                'on_primary' => $onPrimary,
                'contrast_ratio' => round($contrastRatio, 2),
                'swatches' => $swatches,
                'hue' => (int) round($ph) % 360,
                'is_monochrome' => false,
                'version' => self::CACHE_VERSION,
            ];
        } finally {
            imagedestroy($small);
        }
    }

    /**
     * Funde buckets muito próximos para gerar clusters perceptivelmente distintos.
     */
    private function mergeCloseBuckets(array $buckets): array
    {
        $clusters = [];

        foreach ($buckets as $bucket) {
            $w = $bucket['weight'];
            if ($w <= 0) {
                continue;
            }

            $r = (int) round($bucket['r'] / $w);
            $g = (int) round($bucket['g'] / $w);
            $b = (int) round($bucket['b'] / $w);

            $merged = false;
            foreach ($clusters as &$cluster) {
                if ($this->rgbDistance([$r, $g, $b], [$cluster['r'], $cluster['g'], $cluster['b']]) < self::MERGE_DISTANCE) {
                    $newWeight = $cluster['weight'] + $w;
                    $cluster['r'] = (int) round(($cluster['r'] * $cluster['weight'] + $r * $w) / $newWeight);
                    $cluster['g'] = (int) round(($cluster['g'] * $cluster['weight'] + $g * $w) / $newWeight);
                    $cluster['b'] = (int) round(($cluster['b'] * $cluster['weight'] + $b * $w) / $newWeight);
                    $cluster['weight'] = $newWeight;
                    $merged = true;
                    break;
                }
            }
            unset($cluster);

            if (! $merged) {
                $clusters[] = [
                    'r' => $r,
                    'g' => $g,
                    'b' => $b,
                    'weight' => $w,
                ];
            }

            if (count($clusters) >= 10) {
                break;
            }
        }

        foreach ($clusters as &$cluster) {
            [$h, $s, $l] = $this->rgbToHsl($cluster['r'], $cluster['g'], $cluster['b']);
            $cluster['h'] = $h;
            $cluster['s'] = $s;
            $cluster['l'] = $l;
        }
        unset($cluster);

        return $clusters;
    }

    private function selectPrimaryCluster(array $clusters): array
    {
        $best = $clusters[0];
        $bestScore = -1.0;

        foreach ($clusters as $cluster) {
            $s = $cluster['s'];
            $l = $cluster['l'];
            $w = $cluster['weight'];

            $satFactor = ($s < 0.18) ? ($s * 0.4) : (pow($s, 1.45) * 0.72 + 0.28);
            $lumFactor = max(0.15, 1.0 - abs($l - 0.50) * 1.45);
            $popFactor = log(1.0 + $w);

            $score = $satFactor * $lumFactor * $popFactor;

            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $cluster;
            }
        }

        return $best;
    }

    private function selectSecondaryCluster(array $clusters, array $primary): ?array
    {
        $best = null;
        $bestScore = -1.0;

        foreach ($clusters as $cluster) {
            $hueDiff = $this->hueDistance($primary['h'], $cluster['h']);
            $rgbDiff = $this->rgbDistance(
                [$primary['r'], $primary['g'], $primary['b']],
                [$cluster['r'], $cluster['g'], $cluster['b']]
            );

            if ($hueDiff < 32.0 && $rgbDiff < 75.0) {
                continue;
            }

            $hueFactor = min(1.0, $hueDiff / 120.0);
            $satFactor = max(0.20, $cluster['s']);
            $lumFactor = max(0.20, 1.0 - abs($cluster['l'] - 0.48) * 1.3);
            $score = ($hueFactor * 0.55 + $satFactor * 0.45) * $lumFactor * log(1.0 + $cluster['weight']);

            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $cluster;
            }
        }

        return $best;
    }

    private function buildSwatches(array $clusters): array
    {
        $sorted = $clusters;
        usort($sorted, static function (array $a, array $b): int {
            $scoreA = ($a['s'] * 0.6 + 0.4) * log(1.0 + $a['weight']);
            $scoreB = ($b['s'] * 0.6 + 0.4) * log(1.0 + $b['weight']);

            return $scoreB <=> $scoreA;
        });

        $swatches = [];
        foreach ($sorted as $cluster) {
            $rgb = [$cluster['r'], $cluster['g'], $cluster['b']];
            $tooClose = false;

            foreach ($swatches as $existing) {
                if ($this->rgbDistance($rgb, $existing) < 38.0) {
                    $tooClose = true;
                    break;
                }
            }

            if (! $tooClose) {
                $swatches[] = $rgb;
            }

            if (count($swatches) >= 5) {
                break;
            }
        }

        return array_map(fn (array $rgb): string => $this->rgbToString($rgb), $swatches);
    }

    private function tuneForDarkAccent(
        float $h,
        float $s,
        float $l,
        float $minS = 0.38,
        float $maxS = 0.84,
        float $minL = 0.46,
        float $maxL = 0.66
    ): array {
        $tunedS = max($minS, min($maxS, $s));
        $tunedL = max($minL, min($maxL, $l));

        return $this->hslToRgb($h, $tunedS, $tunedL);
    }

    /**
     * Calcula cor de texto (branco ou quase-preto) com maior contraste WCAG sobre o primary.
     */
    private function resolveOnPrimaryContrast(array $rgb): array
    {
        $lum = $this->relativeLuminance($rgb[0], $rgb[1], $rgb[2]);
        $contrastWhite = (1.0 + 0.05) / ($lum + 0.05);
        $darkLum = $this->relativeLuminance(15, 15, 15);
        $contrastDark = ($lum + 0.05) / ($darkLum + 0.05);

        if ($contrastWhite >= $contrastDark) {
            return ['255,255,255', $contrastWhite];
        }

        return ['15,15,15', $contrastDark];
    }

    private function relativeLuminance(int $r, int $g, int $b): float
    {
        $linearize = static function (int $channel): float {
            $c = $channel / 255.0;

            return ($c <= 0.03928)
                ? ($c / 12.92)
                : pow(($c + 0.055) / 1.055, 2.4);
        };

        return 0.2126 * $linearize($r)
            + 0.7152 * $linearize($g)
            + 0.0722 * $linearize($b);
    }

    private function rgbToHsl(int $r, int $g, int $b): array
    {
        $rf = $r / 255.0;
        $gf = $g / 255.0;
        $bf = $b / 255.0;

        $max = max($rf, $gf, $bf);
        $min = min($rf, $gf, $bf);
        $l = ($max + $min) / 2.0;

        if ($max === $min) {
            return [0.0, 0.0, $l];
        }

        $d = $max - $min;
        $s = $l > 0.5 ? ($d / (2.0 - $max - $min)) : ($d / ($max + $min));

        $h = match ($max) {
            $rf => (($gf - $bf) / $d) + ($gf < $bf ? 6.0 : 0.0),
            $gf => (($bf - $rf) / $d) + 2.0,
            default => (($rf - $gf) / $d) + 4.0,
        };

        return [fmod($h * 60.0 + 360.0, 360.0), $s, $l];
    }

    private function hslToRgb(float $h, float $s, float $l): array
    {
        $h = fmod($h + 360.0, 360.0) / 360.0;

        if ($s <= 0.0) {
            $v = (int) round($l * 255.0);

            return [$v, $v, $v];
        }

        $q = $l < 0.5 ? ($l * (1.0 + $s)) : ($l + $s - $l * $s);
        $p = 2.0 * $l - $q;

        $hueToRgb = static function (float $p, float $q, float $t): float {
            if ($t < 0.0) {
                $t += 1.0;
            }
            if ($t > 1.0) {
                $t -= 1.0;
            }
            if ($t < 1.0 / 6.0) {
                return $p + ($q - $p) * 6.0 * $t;
            }
            if ($t < 0.5) {
                return $q;
            }
            if ($t < 2.0 / 3.0) {
                return $p + ($q - $p) * (2.0 / 3.0 - $t) * 6.0;
            }

            return $p;
        };

        return [
            (int) round($hueToRgb($p, $q, $h + 1.0 / 3.0) * 255.0),
            (int) round($hueToRgb($p, $q, $h) * 255.0),
            (int) round($hueToRgb($p, $q, $h - 1.0 / 3.0) * 255.0),
        ];
    }

    private function hueDistance(float $h1, float $h2): float
    {
        $diff = abs($h1 - $h2);

        return min($diff, 360.0 - $diff);
    }

    private function rgbDistance(array $a, array $b): float
    {
        return sqrt(
            ($a[0] - $b[0]) ** 2 +
            ($a[1] - $b[1]) ** 2 +
            ($a[2] - $b[2]) ** 2
        );
    }

    private function colorDistanceString(string $a, string $b): float
    {
        [$r1, $g1, $b1] = array_map('intval', explode(',', $a));
        [$r2, $g2, $b2] = array_map('intval', explode(',', $b));

        return $this->rgbDistance([$r1, $g1, $b1], [$r2, $g2, $b2]);
    }

    private function rgbToString(array $rgb): string
    {
        return sprintf('%d,%d,%d', $rgb[0], $rgb[1], $rgb[2]);
    }
}
