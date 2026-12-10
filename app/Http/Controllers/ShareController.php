<?php

namespace App\Http\Controllers;

use App\Models\Filme;
use App\Services\FilmeColorPaletteService;
use App\Services\TMDBService;
use App\Support\Toast\ToastMessages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Spatie\Browsershot\Browsershot;

class ShareController extends Controller
{
    private const ALLOWED_THEMES = [
        'movie-backdrop',
        'movie-palette',
        'full-poster',
        'custom-canvas',
        'noir',
        'deep-blue',
        'amber-gold',
        'emerald-night',
        'crimson-velvet',
        'golden-hour',
        'quiet-light',
    ];

    protected $tmdb;

    protected FilmeColorPaletteService $paletteService;

    public function __construct(TMDBService $tmdb, FilmeColorPaletteService $paletteService)
    {
        $this->middleware('auth');
        $this->tmdb = $tmdb;
        $this->paletteService = $paletteService;
    }

    private function resolveTheme(?string $theme): string
    {
        if (is_string($theme) && in_array($theme, self::ALLOWED_THEMES, true)) {
            return $theme;
        }

        return 'movie-backdrop';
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

    private function extractShareParams(Request $request): array
    {
        $clamp = static fn (float $value, float $min, float $max): float => max($min, min($max, $value));

        $bgType = $request->input('bg_type', 'backdrop');
        $ratingStyle = $request->input('rating_style', 'number');
        $titleStyle = $request->input('title_style', 'text');

        return [
            'theme' => $this->resolveTheme($request->input('theme')),
            'posterX' => $clamp((float) $request->input('poster_x', 50), 0.0, 100.0),
            'posterY' => $clamp((float) $request->input('poster_y', 40), 0.0, 100.0),
            'posterScale' => $clamp((float) $request->input('poster_scale', 1.0), 0.2, 2.0),
            'titleX' => $clamp((float) $request->input('title_x', 50), 0.0, 100.0),
            'titleY' => $clamp((float) $request->input('title_y', 85), 0.0, 100.0),
            'bgBlur' => $clamp((float) $request->input('bg_blur', 6), 0.0, 30.0),
            'bgBrightness' => $clamp((float) $request->input('bg_brightness', 0.68), 0.1, 2.0),
            'titleScale' => $clamp((float) $request->input('title_scale', 1.0), 0.3, 3.0),
            'ratingScale' => $clamp((float) $request->input('rating_scale', 1.0), 0.3, 3.0),
            'bgType' => in_array($bgType, ['backdrop', 'poster'], true) ? $bgType : 'backdrop',
            'titleStyle' => in_array($titleStyle, ['text', 'logo'], true) ? $titleStyle : 'text',
            'showTitle' => filter_var($request->input('show_title', true), FILTER_VALIDATE_BOOLEAN),
            'showRating' => filter_var($request->input('show_rating', true), FILTER_VALIDATE_BOOLEAN),
            'showPalette' => filter_var($request->input('show_palette', true), FILTER_VALIDATE_BOOLEAN),
            'ratingStyle' => in_array($ratingStyle, ['number', 'stars'], true) ? $ratingStyle : 'number',
        ];
    }

    private function cleanupOldShares(): void
    {
        try {
            $sharesDir = storage_path('app/public/shares');
            if (! is_dir($sharesDir)) {
                return;
            }

            $cutoff = time() - 86400;
            foreach (glob($sharesDir . DIRECTORY_SEPARATOR . '*.png') ?: [] as $file) {
                if (is_file($file) && @filemtime($file) < $cutoff) {
                    @unlink($file);
                }
            }
        } catch (\Throwable $e) {
            // Limpeza de arquivos antigos nunca deve impedir a geração do Story
        }
    }

    private function resolveBackdropUrl(Filme $filme, ?string $customUrl = null): string
    {
        $sanitizedCustom = $this->sanitizeImageUrl($customUrl);
        if ($sanitizedCustom !== null) {
            return $sanitizedCustom;
        }

        if (! empty($filme->poster_banner_url)) {
            return $filme->poster_banner_url;
        }

        if ($filme->tmdb_id) {
            try {
                $tmdbData = $this->tmdb->getMovie((int) $filme->tmdb_id);
                if (! empty($tmdbData['backdrop_path'])) {
                    return $this->tmdb->getImageUrl($tmdbData['backdrop_path'], 'w1280');
                }
            } catch (\Throwable $e) {
                // se falhar a chamada externa, continua pro fallback
            }
        }

        return $filme->poster_url ?? asset('imgs/poster-placeholder.svg');
    }

    private function resolvePosterUrl(Filme $filme, ?string $customUrl = null): string
    {
        $sanitizedCustom = $this->sanitizeImageUrl($customUrl);
        if ($sanitizedCustom !== null) {
            return $sanitizedCustom;
        }

        return $filme->poster_url ?? asset('imgs/poster-placeholder.svg');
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
            return $sanitizedCustom;
        }

        $logos = $this->getMovieLogosSafe($filme);

        return $logos[0]['preview_url'] ?? null;
    }

    public function preview($id)
    {
        $filme = Filme::doUsuario()->with('user')->findOrFail($id);
        $this->authorize('view', $filme);

        $backdropUrl = $this->resolveBackdropUrl($filme);
        $posterUrl = $this->resolvePosterUrl($filme);
        $colorThemeData = $this->paletteService->ensureSynced($filme);
        $logos = $this->getMovieLogosSafe($filme);
        $logoUrl = $logos[0]['preview_url'] ?? null;
        $logosCount = count($logos);
        $defaultTitleStyle = $logoUrl !== null ? 'logo' : 'text';

        return view('filmes.share', compact(
            'filme',
            'backdropUrl',
            'posterUrl',
            'colorThemeData',
            'logoUrl',
            'logosCount',
            'defaultTitleStyle'
        ));
    }

    public function generate(Request $request, $id)
    {
        $filme = Filme::doUsuario()->with('user')->findOrFail($id);
        $this->authorize('view', $filme);

        $params = $this->extractShareParams($request);
        $theme = $params['theme'];
        $backdropUrl = $this->resolveBackdropUrl($filme, $request->input('custom_backdrop_url'));
        $posterUrl = $this->resolvePosterUrl($filme, $request->input('custom_poster_url'));
        $logoUrl = $params['titleStyle'] === 'logo'
            ? $this->resolveLogoUrl($filme, $request->input('custom_logo_url'))
            : null;
        if ($params['titleStyle'] === 'logo' && $logoUrl === null) {
            $params['titleStyle'] = 'text';
        }
        $colorThemeData = $this->paletteService->ensureSynced($filme);

        // LISTA DE CSS FIXOS + TEMA DINAMICO
        $cssFiles = [
            resource_path('css/pages/share.css'),
            resource_path('css/pages/shareThemes/share-base.css'),
            resource_path('css/pages/shareThemes/share-layout.css'),
            resource_path('css/pages/shareThemes/share-variables.css'),
            resource_path("css/pages/shareThemes/themes/{$theme}.css"),
        ];

        // Concatena os CSS existentes
        $cssContent = '';
        foreach ($cssFiles as $file) {
            if (file_exists($file)) {
                $cssContent .= file_get_contents($file) . "\n";
            }
        }

        // Renderiza a view Blade
        $html = view('filmes.share-render', [
            'filme' => $filme,
            'backdropUrl' => $backdropUrl,
            'posterUrl' => $posterUrl,
            'logoUrl' => $logoUrl,
            'colorThemeData' => $colorThemeData,
            ...$params,
        ])->render();

        // Injeta o CSS
        $htmlWithCss = str_replace('</head>', "<style>{$cssContent}</style></head>", $html);

        // Garante diretório e remove imagens antigas
        Storage::disk('public')->makeDirectory('shares');
        $this->cleanupOldShares();

        // Caminho final da imagem
        $filename = "share_{$id}_" . time() . '.png';
        $path = storage_path("app/public/shares/{$filename}");

        try {
            // Gera a imagem usando Browsershot (540x960 @ 2x = 1080x1920 Full HD Story)
            $browsershot = Browsershot::html($htmlWithCss)
                ->noSandbox()
                ->windowSize(540, 960)
                ->deviceScaleFactor(2);

            $chromePath = config('services.browsershot.chrome_path');
            if (! empty($chromePath)) {
                $browsershot->setChromePath($chromePath);
            }

            $browsershot->save($path);

            return response()->json([
                'success' => true,
                'url' => Storage::url("shares/{$filename}"),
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

        $params = $this->extractShareParams($request);
        $backdropUrl = $this->resolveBackdropUrl($filme, $request->input('custom_backdrop_url'));
        $posterUrl = $this->resolvePosterUrl($filme, $request->input('custom_poster_url'));
        $logoUrl = $params['titleStyle'] === 'logo'
            ? $this->resolveLogoUrl($filme, $request->input('custom_logo_url'))
            : null;
        if ($params['titleStyle'] === 'logo' && $logoUrl === null) {
            $params['titleStyle'] = 'text';
        }
        $colorThemeData = $this->paletteService->ensureSynced($filme);

        return view('filmes.share-render', [
            'filme' => $filme,
            'backdropUrl' => $backdropUrl,
            'posterUrl' => $posterUrl,
            'logoUrl' => $logoUrl,
            'colorThemeData' => $colorThemeData,
            ...$params,
        ]);
    }
}
