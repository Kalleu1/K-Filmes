<?php

namespace App\Services;

use App\Models\Filme;
use Illuminate\Support\Facades\Log;

class FilmeColorPaletteService
{
    public function __construct(
        private readonly TMDBService $tmdb,
        private readonly ColorThemeService $colorTheme
    ) {}

    /**
     * Garante que o filme possua uma paleta v3 persistida no banco e retorna o tema resolvido.
     */
    public function ensureSynced(Filme $filme, ?array $tmdbData = null, bool $force = false): array
    {
        if (! $force && $filme->hasCurrentColorPalette()) {
            return $filme->resolved_color_theme;
        }

        $palette = $this->extractForFilme($filme, $tmdbData);

        if ($palette !== null) {
            $filme->color_palette = $palette;

            if ($filme->exists) {
                $encodedPalette = json_encode($palette, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                if ($encodedPalette !== false) {
                    Filme::whereKey($filme->getKey())->update([
                        'color_palette' => $encodedPalette,
                    ]);
                    $filme->syncOriginalAttribute('color_palette');
                }
            }
        }

        return $filme->resolved_color_theme;
    }

    /**
     * Extrai e persiste a paleta a partir de um path específico da TMDB (ex.: troca de backdrop/pôster).
     */
    public function syncFromTmdbPath(Filme $filme, string $imagePath, string $size = 'w300', bool $clearCustomAccent = false): array
    {
        $identifier = sprintf('tmdb:%s:%s:%s', $filme->tmdb_id ?? $filme->id, $size, $imagePath);

        $palette = $this->colorTheme->extractCachedFromBytes(
            $identifier,
            fn () => $this->tmdb->fetchImageBytes($imagePath, $size)
        );

        $filme->color_palette = $palette;
        if ($clearCustomAccent) {
            $filme->custom_accent_rgb = null;
        }

        if ($filme->exists) {
            $filme->save();
        }

        return $filme->resolved_color_theme;
    }

    /**
     * Define ou limpa a cor personalizada escolhida pelo usuário para este filme.
     */
    public function updateCustomAccent(Filme $filme, ?string $rgb): array
    {
        if ($rgb === null || trim($rgb) === '') {
            $filme->custom_accent_rgb = null;
            $filme->save();

            return $filme->resolved_color_theme;
        }

        if (! $this->colorTheme->isValidRgbString($rgb)) {
            throw new \InvalidArgumentException('Cor RGB inválida.');
        }

        $filme->custom_accent_rgb = trim($rgb);
        $filme->save();

        return $filme->resolved_color_theme;
    }

    public function extractForFilme(Filme $filme, ?array $tmdbData = null): ?array
    {
        try {
            [$imagePath, $imageSize] = $this->resolveSourceImage($filme, $tmdbData);

            if ($imagePath === null) {
                return null;
            }

            $identifier = sprintf('tmdb:%s:%s:%s', $filme->tmdb_id ?? $filme->id, $imageSize, $imagePath);

            return $this->colorTheme->extractCachedFromBytes(
                $identifier,
                fn () => $this->tmdb->fetchImageBytes($imagePath, $imageSize)
            );
        } catch (\Throwable $e) {
            Log::warning('Failed to extract color palette for filme', [
                'filme_id' => $filme->id,
                'tmdb_id' => $filme->tmdb_id,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * @return array{0: ?string, 1: string}
     */
    public function resolveSourceImage(Filme $filme, ?array $tmdbData = null): array
    {
        $backdropPath = $this->normalizeTmdbPath($filme->poster_banner);
        if ($backdropPath !== null) {
            return [$backdropPath, 'w300'];
        }

        if ($tmdbData === null && $filme->tmdb_id) {
            $tmdbData = $this->tmdb->getMovie((int) $filme->tmdb_id);
        }

        if (is_array($tmdbData) && ! empty($tmdbData['backdrop_path'])) {
            return [$tmdbData['backdrop_path'], 'w300'];
        }

        $posterPath = $this->normalizeTmdbPath($filme->poster);
        if ($posterPath !== null) {
            return [$posterPath, 'w154'];
        }

        if (is_array($tmdbData) && ! empty($tmdbData['poster_path'])) {
            return [$tmdbData['poster_path'], 'w154'];
        }

        return [null, 'w300'];
    }

    private function normalizeTmdbPath(?string $value): ?string
    {
        if (empty($value)) {
            return null;
        }

        $trimmed = trim($value);

        if (str_starts_with($trimmed, '/storage/') || str_starts_with($trimmed, 'storage/')) {
            return null;
        }

        if (str_starts_with($trimmed, '/')) {
            return $trimmed;
        }

        if (filter_var($trimmed, FILTER_VALIDATE_URL)) {
            $host = strtolower((string) parse_url($trimmed, PHP_URL_HOST));
            if ($host !== 'image.tmdb.org') {
                return null;
            }

            $filename = basename((string) parse_url($trimmed, PHP_URL_PATH));

            return $filename !== '' ? '/' . $filename : null;
        }

        return null;
    }
}
