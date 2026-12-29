<?php

namespace App\Http\Controllers;

use App\Models\Filme;
use App\Services\FilmeColorPaletteService;
use App\Services\TMDBService;
use App\Support\Toast\ToastMessages;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Browsershot\Browsershot;

class ShareController extends Controller
{
    public const ALLOWED_RATIOS = [
        '9:16' => [
            'width' => 540,
            'height' => 960,
            'export_label' => '1080×1920',
            'slug' => '9x16',
        ],
        '4:5' => [
            'width' => 540,
            'height' => 675,
            'export_label' => '1080×1350',
            'slug' => '4x5',
        ],
        '1:1' => [
            'width' => 540,
            'height' => 540,
            'export_label' => '1080×1080',
            'slug' => '1x1',
        ],
    ];

    private const ALLOWED_LAYOUTS = [
        'minimal',
        'full-poster',
        'custom-canvas',
    ];

    private const ALLOWED_THEMES = [
        'movie-backdrop',
        'movie-palette',
        'noir',
        'deep-blue',
        'amber-gold',
        'emerald-night',
        'crimson-velvet',
        'golden-hour',
        'quiet-light',
    ];

    private const ALLOWED_FONTS = [
        'outfit',
        'serif',
        'mono',
    ];

    private const ALLOWED_RATING_STYLES = [
        'number',
        'stars',
        'both',
    ];

    private const ALLOWED_FORMATS = [
        'png',
        'jpg',
    ];

    protected $tmdb;

    protected FilmeColorPaletteService $paletteService;

    public function __construct(TMDBService $tmdb, FilmeColorPaletteService $paletteService)
    {
        $this->middleware('auth');
        $this->tmdb = $tmdb;
        $this->paletteService = $paletteService;
    }

    private function resolveRatio(?string $ratio): string
    {
        if (is_string($ratio) && array_key_exists($ratio, self::ALLOWED_RATIOS)) {
            return $ratio;
        }

        return '9:16';
    }

    private function resolveLayoutAndTheme(?string $layout, ?string $theme): array
    {
        // Retrocompatibilidade: antigas rotas passavam full-poster ou custom-canvas em "theme"
        $legacyLayoutFromTheme = null;
        if (is_string($theme) && in_array($theme, ['full-poster', 'custom-canvas'], true)) {
            $legacyLayoutFromTheme = $theme;
            $theme = 'movie-backdrop';
        }

        $resolvedLayout = 'minimal';
        if (is_string($layout) && in_array($layout, self::ALLOWED_LAYOUTS, true)) {
            $resolvedLayout = $layout;
        } elseif ($legacyLayoutFromTheme !== null) {
            $resolvedLayout = $legacyLayoutFromTheme;
        }

        $resolvedTheme = (is_string($theme) && in_array($theme, self::ALLOWED_THEMES, true))
            ? $theme
            : 'movie-backdrop';

        return [$resolvedLayout, $resolvedTheme];
    }

    private function rgbStringToHex(?string $rgb, string $fallback = '#F59E0B'): string
    {
        if (! is_string($rgb)) {
            return $fallback;
        }

        $parts = array_map('trim', explode(',', $rgb));
        if (count($parts) !== 3) {
            return $fallback;
        }

        $r = max(0, min(255, (int) $parts[0]));
        $g = max(0, min(255, (int) $parts[1]));
        $b = max(0, min(255, (int) $parts[2]));

        return sprintf('#%02x%02x%02x', $r, $g, $b);
    }

    private function sanitizeHexColor(?string $hex, string $fallback): string
    {
        if (is_string($hex)) {
            $trimmed = trim($hex);
            if (preg_match('/^#[0-9a-fA-F]{6}$/', $trimmed) === 1) {
                return strtoupper($trimmed);
            }
        }

        return strtoupper($fallback);
    }

    private function sanitizeImageUrl(?string $url): ?string
    {
        if (! is_string($url)) {
            return null;
        }

        $trimmed = trim($url);
        if ($trimmed === '') {
            return null;
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return null;
        }

        $scheme = strtolower($parts['scheme']);
        $host = strtolower($parts['host']);
        $path = $parts['path'] ?? '';

        if ($scheme === 'https' && $host === 'image.tmdb.org' && str_starts_with($path, '/t/p/')) {
            return $trimmed;
        }

        $allowedLocalHosts = array_filter(array_unique([
            strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST)),
            strtolower((string) request()->getHost()),
        ]));

        if (
            in_array($scheme, ['http', 'https'], true)
            && in_array($host, $allowedLocalHosts, true)
            && (str_starts_with($path, '/storage/') || str_starts_with($path, '/imgs/'))
        ) {
            return $trimmed;
        }

        return null;
    }

    private function uploadedFileToDataUri(?UploadedFile $file): ?string
    {
        if (! $file || ! $file->isValid()) {
            return null;
        }

        $mime = $file->getMimeType();
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return null;
        }

        $content = @file_get_contents($file->getRealPath());
        if ($content === false || $content === '') {
            return null;
        }

        return "data:{$mime};base64,".base64_encode($content);
    }

    private function upgradeTmdbSize(string $url, string $fromSize, string $toSize): string
    {
        $needle = "https://image.tmdb.org/t/p/{$fromSize}/";
        if (str_starts_with($url, $needle)) {
            return "https://image.tmdb.org/t/p/{$toSize}/".substr($url, strlen($needle));
        }

        return $url;
    }

    private function extractShareParams(Request $request, Filme $filme, array $colorThemeData): array
    {
        $clamp = static fn (float $value, float $min, float $max): float => max($min, min($max, $value));

        $ratio = $this->resolveRatio($request->input('ratio'));
        $ratioConfig = self::ALLOWED_RATIOS[$ratio];
        [$layout, $theme] = $this->resolveLayoutAndTheme(
            $request->input('layout'),
            $request->input('theme')
        );

        $bgType = $request->input('bg_type', 'backdrop');
        $ratingStyle = $request->input('rating_style', 'number');
        $titleStyle = $request->input('title_style', 'text');
        $fontFamily = $request->input('font_family', 'outfit');
        $exportFormat = strtolower((string) $request->input('export_format', 'png'));

        $defaultAccentHex = $this->rgbStringToHex($colorThemeData['primary'] ?? null, '#F59E0B');

        $defaultPosterY = match ($ratio) {
            '4:5' => 38,
            '1:1' => 36,
            default => 40,
        };
        $defaultTitleY = match ($ratio) {
            '4:5' => $layout === 'minimal' ? 75 : 78,
            '1:1' => $layout === 'minimal' ? 74 : 76,
            default => $layout === 'minimal' ? 74 : 78,
        };
        $defaultRatingY = match ($ratio) {
            '4:5' => $layout === 'minimal' ? 86 : 88,
            '1:1' => $layout === 'minimal' ? 86 : 88,
            default => $layout === 'minimal' ? 84 : 88,
        };
        $defaultShowPoster = $layout === 'minimal';

        $rawCustomTitle = trim((string) $request->input('custom_title', $filme->nome));
        $customTitle = $rawCustomTitle !== '' ? mb_substr($rawCustomTitle, 0, 120) : $filme->nome;

        $defaultRating = $filme->nota !== null ? (float) $filme->nota : 0.0;
        $customRating = $request->has('custom_rating')
            ? $clamp((float) $request->input('custom_rating'), 0.0, 10.0)
            : $clamp($defaultRating, 0.0, 10.0);

        $watermarkInput = $request->has('watermark_text')
            ? trim((string) $request->input('watermark_text', ''))
            : 'K-Filmes';
        $watermarkText = mb_substr($watermarkInput, 0, 50);

        return [
            'ratio' => $ratio,
            'ratioSlug' => $ratioConfig['slug'],
            'ratioWidth' => $ratioConfig['width'],
            'ratioHeight' => $ratioConfig['height'],
            'exportLabel' => $ratioConfig['export_label'],
            'layout' => $layout,
            'theme' => $theme,
            'posterX' => $clamp((float) $request->input('poster_x', 50), 0.0, 100.0),
            'posterY' => $clamp((float) $request->input('poster_y', $defaultPosterY), 0.0, 100.0),
            'posterScale' => $clamp((float) $request->input('poster_scale', 1.0), 0.3, 2.2),
            'titleX' => $clamp((float) $request->input('title_x', 50), 0.0, 100.0),
            'titleY' => $clamp((float) $request->input('title_y', $defaultTitleY), 0.0, 100.0),
            'titleScale' => $clamp((float) $request->input('title_scale', 1.0), 0.35, 2.8),
            'ratingX' => $clamp((float) $request->input('rating_x', 50), 0.0, 100.0),
            'ratingY' => $clamp((float) $request->input('rating_y', $defaultRatingY), 0.0, 100.0),
            'ratingScale' => $clamp((float) $request->input('rating_scale', 1.0), 0.4, 2.8),
            'bgBlur' => $clamp((float) $request->input('bg_blur', 6), 0.0, 24.0),
            'bgBrightness' => $clamp((float) $request->input('bg_brightness', 0.72), 0.3, 1.4),
            'overlayDarkness' => $clamp((float) $request->input('overlay_darkness', 42), 0.0, 90.0),
            'vignette' => $clamp((float) $request->input('vignette', 35), 0.0, 100.0),
            'grain' => $clamp((float) $request->input('grain', 12), 0.0, 60.0),
            'fontFamily' => in_array($fontFamily, self::ALLOWED_FONTS, true) ? $fontFamily : 'outfit',
            'accentColor' => $this->sanitizeHexColor($request->input('accent_color'), $defaultAccentHex),
            'bgType' => in_array($bgType, ['backdrop', 'poster'], true) ? $bgType : 'backdrop',
            'titleStyle' => in_array($titleStyle, ['text', 'logo'], true) ? $titleStyle : 'text',
            'customTitle' => $customTitle,
            'showPoster' => $request->has('show_poster')
                ? filter_var($request->input('show_poster'), FILTER_VALIDATE_BOOLEAN)
                : $defaultShowPoster,
            'showTitle' => filter_var($request->input('show_title', true), FILTER_VALIDATE_BOOLEAN),
            'showRating' => filter_var($request->input('show_rating', true), FILTER_VALIDATE_BOOLEAN),
            'showPalette' => filter_var($request->input('show_palette', false), FILTER_VALIDATE_BOOLEAN),
            'ratingStyle' => in_array($ratingStyle, self::ALLOWED_RATING_STYLES, true) ? $ratingStyle : 'number',
            'hideEmptyStars' => filter_var($request->input('hide_empty_stars', false), FILTER_VALIDATE_BOOLEAN),
            'customRating' => $customRating,
            'showWatermark' => filter_var($request->input('show_watermark', false), FILTER_VALIDATE_BOOLEAN),
            'watermarkText' => $watermarkText,
            'exportFormat' => in_array($exportFormat, self::ALLOWED_FORMATS, true) ? $exportFormat : 'png',
        ];
    }

    private function compileShareCss(string $theme): string
    {
        $cssFiles = [
            resource_path('css/pages/shareThemes/share-variables.css'),
            resource_path('css/pages/shareThemes/share-base.css'),
            resource_path('css/pages/shareThemes/share-layout.css'),
            resource_path("css/pages/shareThemes/themes/{$theme}.css"),
        ];

        $cssContent = '';
        foreach ($cssFiles as $file) {
            if (file_exists($file)) {
                $raw = file_get_contents($file);
                if ($raw !== false) {
                    // Remove @import locais para CSS inline limpo no Browsershot e /share-render
                    $cleaned = preg_replace('/^\s*@import\s+["\']\.\/[^"\']+["\']\s*;\s*$/m', '', $raw);
                    $cssContent .= $cleaned."\n";
                }
            }
        }

        return $cssContent;
    }

    private function cleanupOldShares(): void
    {
        try {
            $sharesDir = storage_path('app/public/shares');
            if (! is_dir($sharesDir)) {
                return;
            }

            $cutoff = time() - 86400;
            $files = array_merge(
                glob($sharesDir.DIRECTORY_SEPARATOR.'*.png') ?: [],
                glob($sharesDir.DIRECTORY_SEPARATOR.'*.jpg') ?: []
            );

            foreach ($files as $file) {
                if (is_file($file) && @filemtime($file) < $cutoff) {
                    @unlink($file);
                }
            }
        } catch (\Throwable $e) {
            // Limpeza de arquivos antigos nunca deve impedir a geração da imagem
        }
    }

    private function resolveBackdropUrl(Filme $filme, ?string $customUrl = null, ?UploadedFile $uploadedFile = null): string
    {
        $uploadedUri = $this->uploadedFileToDataUri($uploadedFile);
        if ($uploadedUri !== null) {
            return $uploadedUri;
        }

        $sanitizedCustom = $this->sanitizeImageUrl($customUrl);
        if ($sanitizedCustom !== null) {
            return $this->upgradeTmdbSize($sanitizedCustom, 'w1280', 'original');
        }

        if (! empty($filme->poster_banner_url)) {
            return $this->upgradeTmdbSize($filme->poster_banner_url, 'w1280', 'original');
        }

        if ($filme->tmdb_id) {
            try {
                $tmdbData = $this->tmdb->getMovie((int) $filme->tmdb_id);
                if (! empty($tmdbData['backdrop_path'])) {
                    return $this->tmdb->getImageUrl($tmdbData['backdrop_path'], 'original');
                }
            } catch (\Throwable $e) {
                // fallback para pôster caso TMDB falhe
            }
        }

        return $this->resolvePosterUrl($filme);
    }

    private function resolvePosterUrl(Filme $filme, ?string $customUrl = null, ?UploadedFile $uploadedFile = null): string
    {
        $uploadedUri = $this->uploadedFileToDataUri($uploadedFile);
        if ($uploadedUri !== null) {
            return $uploadedUri;
        }

        $sanitizedCustom = $this->sanitizeImageUrl($customUrl);
        if ($sanitizedCustom !== null) {
            return $this->upgradeTmdbSize($sanitizedCustom, 'w500', 'w780');
        }

        if (! empty($filme->poster_url)) {
            return $this->upgradeTmdbSize($filme->poster_url, 'w500', 'w780');
        }

        return asset('imgs/poster-placeholder.svg');
    }

    private function getMovieLogosSafe(Filme $filme): array
    {
        if (! $filme->tmdb_id) {
            return [];
        }

        try {
            return $this->tmdb->getMovieLogos((int) $filme->tmdb_id);
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function resolveLogoUrl(Filme $filme, ?string $customUrl = null): ?string
    {
        $sanitizedCustom = $this->sanitizeImageUrl($customUrl);
        if ($sanitizedCustom !== null) {
            return $this->upgradeTmdbSize($sanitizedCustom, 'w500', 'original');
        }

        $logos = $this->getMovieLogosSafe($filme);
        $first = $logos[0]['preview_url'] ?? null;

        return $first ? $this->upgradeTmdbSize($first, 'w500', 'original') : null;
    }

    public function preview($id)
    {
        $filme = Filme::doUsuario()->with('user')->findOrFail($id);
        $this->authorize('view', $filme);

        $backdropUrl = $this->resolveBackdropUrl($filme);
        $posterUrl = $this->resolvePosterUrl($filme);
        $colorThemeData = $this->paletteService->ensureSynced($filme);
        $logos = $this->getMovieLogosSafe($filme);
        $logoUrl = isset($logos[0]['preview_url'])
            ? $this->upgradeTmdbSize($logos[0]['preview_url'], 'w500', 'original')
            : null;
        $logosCount = count($logos);
        $defaultTitleStyle = $logoUrl !== null ? 'logo' : 'text';
        $defaultAccentHex = $this->rgbStringToHex($colorThemeData['primary'] ?? null, '#F59E0B');

        return view('filmes.share', compact(
            'filme',
            'backdropUrl',
            'posterUrl',
            'colorThemeData',
            'logoUrl',
            'logosCount',
            'defaultTitleStyle',
            'defaultAccentHex'
        ));
    }

    public function generate(Request $request, $id)
    {
        $filme = Filme::doUsuario()->with('user')->findOrFail($id);
        $this->authorize('view', $filme);

        $request->validate([
            'uploaded_poster' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'uploaded_backdrop' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ]);

        $colorThemeData = $this->paletteService->ensureSynced($filme);
        $params = $this->extractShareParams($request, $filme, $colorThemeData);

        $backdropUrl = $this->resolveBackdropUrl(
            $filme,
            $request->input('custom_backdrop_url'),
            $request->file('uploaded_backdrop')
        );
        $posterUrl = $this->resolvePosterUrl(
            $filme,
            $request->input('custom_poster_url'),
            $request->file('uploaded_poster')
        );
        $logoUrl = $params['titleStyle'] === 'logo'
            ? $this->resolveLogoUrl($filme, $request->input('custom_logo_url'))
            : null;

        if ($params['titleStyle'] === 'logo' && $logoUrl === null) {
            $params['titleStyle'] = 'text';
        }

        $inlineCss = $this->compileShareCss($params['theme']);

        $html = view('filmes.share-render', [
            'filme' => $filme,
            'backdropUrl' => $backdropUrl,
            'posterUrl' => $posterUrl,
            'logoUrl' => $logoUrl,
            'colorThemeData' => $colorThemeData,
            'inlineCss' => $inlineCss,
            ...$params,
        ])->render();

        Storage::disk('public')->makeDirectory('shares');
        $this->cleanupOldShares();

        $ext = $params['exportFormat'];
        $serverFilename = "share_{$id}_".time().".{$ext}";
        $downloadSlug = Str::slug($params['customTitle']) ?: 'kfilmes';
        $downloadFilename = "kfilmes-{$downloadSlug}-{$params['ratioSlug']}.{$ext}";
        $path = storage_path("app/public/shares/{$serverFilename}");

        try {
            $browsershot = Browsershot::html($html)
                ->noSandbox()
                ->windowSize($params['ratioWidth'], $params['ratioHeight'])
                ->deviceScaleFactor(2)
                ->waitUntilNetworkIdle(false);

            if ($ext === 'jpg') {
                $browsershot->setScreenshotType('jpeg', 92);
            }

            $chromePath = config('services.browsershot.chrome_path');
            if (! empty($chromePath)) {
                $browsershot->setChromePath($chromePath);
            }

            $browsershot->save($path);

            return response()->json([
                'success' => true,
                'url' => Storage::url("shares/{$serverFilename}"),
                'format' => $ext,
                'filename' => $downloadFilename,
                'toast' => ToastMessages::shareImageGeneratedPayload(),
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'error' => 'Erro ao gerar imagem de compartilhamento.',
                'toast' => ToastMessages::shareImageGenerationFailedPayload(),
            ], 500);
        }
    }

    public function render(Request $request, $id)
    {
        $filme = Filme::doUsuario()->with('user')->findOrFail($id);
        $this->authorize('view', $filme);

        $colorThemeData = $this->paletteService->ensureSynced($filme);
        $params = $this->extractShareParams($request, $filme, $colorThemeData);

        $backdropUrl = $this->resolveBackdropUrl($filme, $request->input('custom_backdrop_url'));
        $posterUrl = $this->resolvePosterUrl($filme, $request->input('custom_poster_url'));
        $logoUrl = $params['titleStyle'] === 'logo'
            ? $this->resolveLogoUrl($filme, $request->input('custom_logo_url'))
            : null;

        if ($params['titleStyle'] === 'logo' && $logoUrl === null) {
            $params['titleStyle'] = 'text';
        }

        $inlineCss = $this->compileShareCss($params['theme']);

        return view('filmes.share-render', [
            'filme' => $filme,
            'backdropUrl' => $backdropUrl,
            'posterUrl' => $posterUrl,
            'logoUrl' => $logoUrl,
            'colorThemeData' => $colorThemeData,
            'inlineCss' => $inlineCss,
            ...$params,
        ]);
    }
}
