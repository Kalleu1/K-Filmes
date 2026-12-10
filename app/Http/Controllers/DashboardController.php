<?php

namespace App\Http\Controllers;

use App\Models\Filme;
use App\Services\FilmeBibliotecaService;
use App\Services\FilmeColorPaletteService;
use App\Services\RecomendacaoPessoalService;
use App\Services\TMDBService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(
        TMDBService $tmdb,
        FilmeBibliotecaService $bibliotecaService,
        FilmeColorPaletteService $paletteService,
        RecomendacaoPessoalService $recomendacaoService
    ) {
        $userId = Auth::id();
        $stats = $bibliotecaService->getDashboardStats($userId);

        // Estatísticas rápidas para o sidebar
        $totalFilmes = $stats['total'];
        $totalAssistidos = $stats['watched'];
        $mediaNotas = number_format((float) $stats['average_rating'], 1, '.', '');
        $totalFavoritos = $stats['favorites'];

        // Banner Hero único: último filme assistido (fallback: último adicionado)
        $heroFilme = Filme::doUsuario()
            ->where('assistido', true)
            ->orderByRaw('data_assistida IS NULL, data_assistida DESC')
            ->orderByDesc('updated_at')
            ->first();

        if (! $heroFilme) {
            $heroFilme = Filme::doUsuario()
                ->latest('updated_at')
                ->first();
        }

        $dashboardTheme = null;
        $heroBadgeLabel = null;
        $heroBackdrop = null;

        if ($heroFilme) {
            $dashboardTheme = $paletteService->ensureSynced($heroFilme);

            $posterUrl = $heroFilme->poster_url;
            $backdropUrl = $heroFilme->poster_banner_url;

            if ($posterUrl && $backdropUrl) {
                $heroBackdrop = (object) [
                    'mobile_url' => $posterUrl,
                    'desktop_url' => $backdropUrl,
                    'mobile_path' => $heroFilme->poster,
                    'desktop_path' => $heroFilme->poster_banner,
                ];
            } elseif ($heroFilme->tmdb_id) {
                $tmdbMovie = $tmdb->getMovie((int) $heroFilme->tmdb_id);
                if ($tmdbMovie) {
                    $heroBackdrop = $tmdb->getResponsiveBackdrop($tmdbMovie);
                }
            }

            $heroBadgeLabel = $heroFilme->assistido
                ? 'Último assistido' . ($heroFilme->data_assistida ? ' · ' . Carbon::parse($heroFilme->data_assistida)->format('d/m') : '')
                : 'Último adicionado';
        }

        // Seções Dashboard
        $melhoresAno = Filme::doUsuario()
            ->whereYear('data_assistida', now()->year)
            ->whereNotNull('nota')
            ->orderBy('nota', 'desc')
            ->take(10)
            ->get();

        $assistidosRecentemente = Filme::doUsuario()
            ->whereNotNull('data_assistida')
            ->orderBy('data_assistida', 'desc')
            ->take(10)
            ->get();

        try {
            $dailyPicks = $recomendacaoService->getDailyRecommendations($userId);
        } catch (\Throwable $e) {
            report($e);
            $dailyPicks = null;
        }

        return view('pages.dashboard', compact(
            'melhoresAno',
            'assistidosRecentemente',
            'dailyPicks',
            'heroFilme',
            'heroBackdrop',
            'dashboardTheme',
            'heroBadgeLabel',
            'totalFilmes',
            'totalAssistidos',
            'mediaNotas',
            'totalFavoritos',
            'stats'
        ));
    }
}
