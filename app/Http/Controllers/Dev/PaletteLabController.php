<?php

namespace App\Http\Controllers\Dev;

use App\Http\Controllers\Controller;
use App\Models\Filme;
use App\Services\ColorThemeService;
use App\Services\TMDBService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PaletteLabController extends Controller
{
    public function index(Request $request, TMDBService $tmdb, ColorThemeService $colorTheme)
    {
        abort_unless(app()->environment('local'), 404);

        $limit = max(1, min(24, (int) $request->integer('limit', 12)));
        $source = $request->input('source', 'backdrop');
        if (! in_array($source, ['backdrop', 'poster'], true)) {
            $source = 'backdrop';
        }

        $filmes = Filme::where('user_id', Auth::id())
            ->whereNotNull('tmdb_id')
            ->orderByDesc('assistido')
            ->orderByDesc('updated_at')
            ->limit($limit)
            ->get();

        $samples = [];

        foreach ($filmes as $filme) {
            $imagePath = $this->resolveImagePath($filme, $tmdb, $source);
            $imageSize = $source === 'poster' ? 'w154' : 'w300';
            $previewUrl = $imagePath ? $tmdb->getImageUrl($imagePath, $source === 'poster' ? 'w342' : 'w780') : null;

            $bytes = $imagePath ? $tmdb->fetchImageBytes($imagePath, $imageSize) : null;

            $v2Start = hrtime(true);
            $v2 = is_string($bytes) && $bytes !== ''
                ? $colorTheme->extractLegacyFromBytes($bytes)
                : ['primary' => '34,34,34', 'secondary' => '18,18,18'];
            $v2Ms = (hrtime(true) - $v2Start) / 1_000_000;

            $v3Start = hrtime(true);
            $v3 = is_string($bytes) && $bytes !== ''
                ? $colorTheme->extractFromBytes($bytes)
                : $colorTheme->fallback();
            $v3Ms = (hrtime(true) - $v3Start) / 1_000_000;

            $samples[] = [
                'filme' => $filme,
                'preview_url' => $previewUrl,
                'has_image' => is_string($bytes) && $bytes !== '',
                'v2' => $v2,
                'v2_ms' => round($v2Ms, 2),
                'v3' => $v3,
                'v3_ms' => round($v3Ms, 2),
            ];
        }

        return view('dev.palette-lab', compact('samples', 'limit', 'source'));
    }

    private function resolveImagePath(Filme $filme, TMDBService $tmdb, string $source): ?string
    {
        if ($source === 'poster') {
            $fromModel = $this->normalizeTmdbPath($filme->poster);
            if ($fromModel) {
                return $fromModel;
            }
        } else {
            $fromModel = $this->normalizeTmdbPath($filme->poster_banner);
            if ($fromModel) {
                return $fromModel;
            }
        }

        $tmdbData = $tmdb->getMovie((int) $filme->tmdb_id);
        if (! is_array($tmdbData)) {
            return null;
        }

        if ($source === 'poster') {
            return $tmdbData['poster_path'] ?? $tmdbData['backdrop_path'] ?? null;
        }

        return $tmdbData['backdrop_path'] ?? $tmdbData['poster_path'] ?? null;
    }

    private function normalizeTmdbPath(?string $value): ?string
    {
        if (empty($value)) {
            return null;
        }

        if (str_starts_with($value, '/')) {
            return $value;
        }

        if (filter_var($value, FILTER_VALIDATE_URL)) {
            $filename = basename((string) parse_url($value, PHP_URL_PATH));

            return $filename !== '' ? '/' . $filename : null;
        }

        return null;
    }
}
