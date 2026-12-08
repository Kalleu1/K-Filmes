<?php

namespace App\Http\Controllers;

use App\Models\Filme;
use App\Services\FilmeBibliotecaService;
use App\Services\TMDBService;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(TMDBService $tmdb, FilmeBibliotecaService $bibliotecaService)
    {
        $stats = $bibliotecaService->getDashboardStats(Auth::id());

        // Estatísticas rápidas para o sidebar
        $totalFilmes = $stats['total'];
        $totalAssistidos = $stats['watched'];
        $mediaNotas = number_format((float) $stats['average_rating'], 1, '.', '');
        $totalFavoritos = $stats['favorites'];

        // Banner Hero
        $destaques = Filme::doUsuario()
            ->inRandomOrder()
            ->take(6)
            ->get()
            ->map(function ($filme) use ($tmdb) {
                $posterUrl = $filme->poster_url;
                $backdropUrl = $filme->poster_banner_url;

                if ($posterUrl && $backdropUrl) {
                    $filme->responsiveBackdrop = (object) [
                        'mobile_url' => $posterUrl,
                        'desktop_url' => $backdropUrl,
                        'mobile_path' => $filme->poster,
                        'desktop_path' => $filme->poster_banner,
                    ];

                    return $filme;
                }

                if ($filme->tmdb_id) {
                    $tmdbMovie = $tmdb->getMovie((int) $filme->tmdb_id);
                    if ($tmdbMovie) {
                        $filme->responsiveBackdrop = $tmdb->getResponsiveBackdrop($tmdbMovie);
                    }
                }

                return $filme;
            });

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

        return view('pages.dashboard', compact(
            'melhoresAno',
            'assistidosRecentemente',
            'destaques',
            'totalFilmes',
            'totalAssistidos',
            'mediaNotas',
            'totalFavoritos',
            'stats'
        ));
    }
}
