<?php

namespace App\Http\Controllers;

use App\Models\Colecao;
use App\Models\Filme;
use App\Services\ColorThemeService;
use App\Services\TMDBService;
use App\Support\Toast\ToastMessages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FilmeDoDiaController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(TMDBService $tmdbService)
    {
        $userId = Auth::id();

        // Pôster aleatório da biblioteca do próprio usuário logado para servir de placeholder
        $randomFilme = Filme::doUsuario()
            ->whereNotNull('poster')
            ->where('poster', '!=', '')
            ->inRandomOrder()
            ->first();

        $placeholderPoster = ($randomFilme && $randomFilme->poster_url)
            ? $randomFilme->poster_url
            : asset('imgs/poster-placeholder.svg');

        // Gêneros da biblioteca do próprio usuário
        $allGenres = Filme::doUsuario()
            ->whereNotNull('genero')
            ->where('genero', '!=', '')
            ->pluck('genero');

        $bibliotecaGeneros = [];
        foreach ($allGenres as $genreStr) {
            $genres = array_map('trim', explode(',', $genreStr));
            foreach ($genres as $g) {
                if ($g !== '' && !in_array($g, $bibliotecaGeneros, true)) {
                    $bibliotecaGeneros[] = $g;
                }
            }
        }
        sort($bibliotecaGeneros);

        // Coleções pessoais do próprio usuário
        $userColecoes = Colecao::where('user_id', $userId)
            ->withCount('filmes')
            ->orderBy('nome')
            ->get(['id', 'nome']);

        // Gêneros oficiais da TMDB
        $tmdbGeneros = $tmdbService->getGenres('pt-BR') ?? [];

        return view('filmes.filme-do-dia', compact(
            'placeholderPoster',
            'bibliotecaGeneros',
            'tmdbGeneros',
            'userColecoes'
        ));
    }

    public function aleatorios(Request $request, TMDBService $tmdbService)
    {
        try {
            $fonte = $request->input('fonte', 'biblioteca');
            $ano = $request->input('ano');
            $diretor = $request->input('diretor');
            $genero = $request->input('genero');
            $colecaoId = (int) $request->input('colecao_id', 0);

            if ($fonte === 'colecao') {
                if ($colecaoId <= 0) {
                    return response()->json(['results' => []]);
                }

                $query = $this->queryCollectionMovies($colecaoId, $ano, $diretor, $genero, true);
                $filmes = $query
                    ? $query->inRandomOrder()->take(10)->get(['filmes.id', 'filmes.nome', 'filmes.poster'])
                    : collect();

                if ($filmes->isEmpty()) {
                    $fallbackQuery = $this->queryCollectionMovies($colecaoId, $ano, $diretor, $genero, false);
                    $filmes = $fallbackQuery
                        ? $fallbackQuery->inRandomOrder()->take(10)->get(['filmes.id', 'filmes.nome', 'filmes.poster'])
                        : collect();
                }

                $results = $filmes->map(function ($filme) {
                    return [
                        'id' => $filme->id,
                        'titulo' => $filme->nome,
                        'poster' => $filme->poster_url ?? asset('imgs/poster-placeholder.svg'),
                    ];
                })->values();

                return response()->json(['results' => $results]);
            }

            if ($fonte === 'biblioteca') {
                $query = Filme::doUsuario()->naoAssistidos();

                if ($ano) {
                    $query->where('ano_lancamento', $ano);
                }
                if ($diretor) {
                    $query->where('diretor', 'like', "%{$diretor}%");
                }
                if ($genero) {
                    $query->where('genero', 'like', "%{$genero}%");
                }

                $filmes = $query
                    ->inRandomOrder()
                    ->take(10)
                    ->get(['id', 'nome', 'poster']);

                if ($filmes->isEmpty()) {
                    $filmes = Filme::doUsuario()
                        ->inRandomOrder()
                        ->take(10)
                        ->get(['id', 'nome', 'poster']);
                }

                $results = $filmes->map(function ($filme) {
                    return [
                        'id' => $filme->id,
                        'titulo' => $filme->nome,
                        'poster' => $filme->poster_url ?? asset('imgs/poster-placeholder.svg'),
                    ];
                })->values();
            } else {
                // TMDB - Buscar filmes do gênero selecionado com filtros extras
                if ($diretor) {
                    $directorMovies = $tmdbService->getMoviesByDirector($diretor, 40, 'pt-BR');
                    $filtered = collect($directorMovies);

                    if ($ano) {
                        $filtered = $filtered->filter(fn ($m) => $m->ano == $ano);
                    }
                    if ($genero) {
                        $tmdbGenresList = $tmdbService->getGenres('pt-BR') ?? [];
                        $selectedGenreName = null;
                        foreach ($tmdbGenresList as $g) {
                            if ($g['id'] == $genero) {
                                $selectedGenreName = $g['name'];
                                break;
                            }
                        }
                        if ($selectedGenreName) {
                            $filtered = $filtered->filter(fn ($m) => $m->genero && strtolower($m->genero) === strtolower($selectedGenreName));
                        }
                    }

                    $filmes = $filtered->isEmpty() ? collect() : $filtered->shuffle()->take(10);
                } else {
                    $params = [
                        'language' => 'pt-BR',
                        'include_adult' => false,
                        'page' => rand(1, 10),
                    ];
                    if ($genero) {
                        $params['with_genres'] = $genero;
                    }
                    if ($ano) {
                        $params['primary_release_year'] = $ano;
                    }

                    $response = $tmdbService->discoverMovies($params);
                    $resultsList = $response['results'] ?? [];
                    if (empty($resultsList)) {
                        $params['page'] = 1;
                        $response = $tmdbService->discoverMovies($params);
                        $resultsList = $response['results'] ?? [];
                    }

                    $filmes = collect($resultsList)->shuffle()->take(10);
                }

                $results = $filmes->map(function ($filme) use ($tmdbService) {
                    $isObj = is_object($filme);

                    return [
                        'id' => $isObj ? $filme->tmdb_id : $filme['id'],
                        'titulo' => $isObj ? $filme->nome : ($filme['title'] ?? 'Sem título'),
                        'poster' => $isObj
                            ? ($filme->poster_url ?? asset('imgs/poster-placeholder.svg'))
                            : (isset($filme['poster_path']) ? $tmdbService->getImageUrl($filme['poster_path'], 'w500') : asset('imgs/poster-placeholder.svg')),
                    ];
                })->values();
            }

            return response()->json(['results' => $results]);
        } catch (\Exception $e) {
            return response()->json([
                'results' => [],
                'error' => 'Erro interno no servidor',
                'toast' => ToastMessages::customPayload('error', 'Não foi possível carregar os filmes no momento.'),
            ], 500);
        }
    }

    public function sortear(Request $request, TMDBService $tmdbService, ColorThemeService $colorTheme)
    {
        $fonte = $request->input('fonte', 'biblioteca');
        $ano = $request->input('ano');
        $diretor = $request->input('diretor');
        $genero = $request->input('genero');
        $colecaoId = (int) $request->input('colecao_id', 0);

        if ($fonte === 'colecao') {
            if ($colecaoId <= 0 || !Colecao::where('user_id', Auth::id())->whereKey($colecaoId)->exists()) {
                return response()->json([
                    'error' => 'Selecione uma coleção válida.',
                    'toast' => ToastMessages::customPayload('warning', 'Selecione uma coleção válida.'),
                ], 404);
            }

            $query = $this->queryCollectionMovies($colecaoId, $ano, $diretor, $genero, true);
            $filme = $query?->inRandomOrder()->first();

            if (!$filme) {
                $fallbackQuery = $this->queryCollectionMovies($colecaoId, $ano, $diretor, $genero, false);
                $filme = $fallbackQuery?->inRandomOrder()->first();
            }

            if (!$filme) {
                return response()->json([
                    'error' => 'Nenhum filme encontrado nesta coleção com estes filtros.',
                    'toast' => ToastMessages::customPayload('warning', 'Nenhum filme encontrado nesta coleção com estes filtros.'),
                ], 404);
            }

            return response()->json([
                'fonte' => 'biblioteca',
                'id' => $filme->id,
                'nome' => $filme->nome,
                'poster' => $filme->poster_url ?? asset('imgs/poster-placeholder.svg'),
                'theme' => $filme->resolved_color_theme,
            ]);
        }

        if ($fonte === 'biblioteca') {
            $query = Filme::doUsuario()->naoAssistidos();

            if ($ano) {
                $query->where('ano_lancamento', $ano);
            }
            if ($diretor) {
                $query->where('diretor', 'like', "%{$diretor}%");
            }
            if ($genero) {
                $query->where('genero', 'like', "%{$genero}%");
            }

            $filme = $query->inRandomOrder()->first();

            if (!$filme) {
                return response()->json([
                    'error' => 'Nenhum filme encontrado.',
                    'toast' => ToastMessages::customPayload('warning', 'Nenhum filme encontrado.'),
                ], 404);
            }

            return response()->json([
                'fonte' => 'biblioteca',
                'id' => $filme->id,
                'nome' => $filme->nome,
                'poster' => $filme->poster_url ?? asset('imgs/poster-placeholder.svg'),
                'theme' => $filme->resolved_color_theme,
            ]);
        }

        // TMDB (exclui filmes já marcados como assistidos pelo usuário quando possível)
        $watchedTmdbIds = Filme::doUsuario()
            ->where('assistido', true)
            ->whereNotNull('tmdb_id')
            ->pluck('tmdb_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        $params = [
            'language' => 'pt-BR',
            'include_adult' => false,
        ];
        if ($genero) {
            $params['with_genres'] = $genero;
        }
        if ($ano) {
            $params['primary_release_year'] = $ano;
        }

        if ($diretor) {
            $directorMovies = $tmdbService->getMoviesByDirector($diretor, 40, 'pt-BR');
            $filtered = collect($directorMovies);

            if ($ano) {
                $filtered = $filtered->filter(fn ($m) => $m->ano == $ano);
            }
            if ($genero) {
                $tmdbGenresList = $tmdbService->getGenres('pt-BR') ?? [];
                $selectedGenreName = null;
                foreach ($tmdbGenresList as $g) {
                    if ($g['id'] == $genero) {
                        $selectedGenreName = $g['name'];
                        break;
                    }
                }
                if ($selectedGenreName) {
                    $filtered = $filtered->filter(fn ($m) => $m->genero && strtolower($m->genero) === strtolower($selectedGenreName));
                }
            }

            if ($filtered->isEmpty()) {
                return response()->json([
                    'error' => 'Nenhum filme encontrado na TMDB com estes filtros.',
                    'toast' => ToastMessages::customPayload('warning', 'Nenhum filme encontrado na TMDB com estes filtros.'),
                ], 404);
            }

            $unwatched = $filtered->reject(fn ($m) => in_array((int) ($m->tmdb_id ?? 0), $watchedTmdbIds, true));
            $pool = $unwatched->isNotEmpty() ? $unwatched : $filtered;
            $filme = $pool->random();

            return response()->json([
                'fonte' => 'tmdb',
                'id' => $filme->tmdb_id,
                'nome' => $filme->nome,
                'poster' => $filme->poster_url ?? asset('imgs/poster-placeholder.svg'),
                'theme' => $this->resolveTmdbTheme($tmdbService, $colorTheme, (int) $filme->tmdb_id, $filme->poster_banner ?? null, $filme->poster ?? null),
            ]);
        }

        $params['page'] = rand(1, 15);
        $response = $tmdbService->discoverMovies($params);
        $results = $response['results'] ?? [];
        if (empty($results)) {
            $params['page'] = 1;
            $response = $tmdbService->discoverMovies($params);
            $results = $response['results'] ?? [];
        }

        if (empty($results)) {
            return response()->json([
                'error' => 'Nenhum filme encontrado na TMDB.',
                'toast' => ToastMessages::customPayload('warning', 'Nenhum filme encontrado na TMDB.'),
            ], 404);
        }

        $all = collect($results);
        $unwatched = $all->reject(fn ($m) => in_array((int) ($m['id'] ?? 0), $watchedTmdbIds, true));
        $pool = $unwatched->isNotEmpty() ? $unwatched : $all;
        $filme = $pool->random();

        return response()->json([
            'fonte' => 'tmdb',
            'id' => $filme['id'],
            'nome' => $filme['title'] ?? 'Sem título',
            'poster' => isset($filme['poster_path'])
                ? $tmdbService->getImageUrl($filme['poster_path'], 'w500')
                : asset('imgs/poster-placeholder.svg'),
            'theme' => $this->resolveTmdbTheme(
                $tmdbService,
                $colorTheme,
                (int) $filme['id'],
                $filme['backdrop_path'] ?? null,
                $filme['poster_path'] ?? null
            ),
        ]);
    }

    private function resolveTmdbTheme(
        TMDBService $tmdbService,
        ColorThemeService $colorTheme,
        int $tmdbId,
        ?string $backdropPath,
        ?string $posterPath
    ): array {
        $path = $backdropPath ?: $posterPath;
        $size = $backdropPath ? 'w300' : 'w154';

        if (! $path || ! str_starts_with($path, '/')) {
            return $colorTheme->fallback();
        }

        return $colorTheme->extractCachedFromBytes(
            "tmdb:{$tmdbId}:{$size}:{$path}",
            fn () => $tmdbService->fetchImageBytes($path, $size)
        );
    }

    private function queryCollectionMovies(
        int $colecaoId,
        ?string $ano,
        ?string $diretor,
        ?string $genero,
        bool $onlyUnwatched
    ) {
        $colecao = Colecao::where('user_id', Auth::id())->find($colecaoId);
        if (!$colecao) {
            return null;
        }

        $query = $colecao->filmes()->where('filmes.user_id', Auth::id());

        if ($onlyUnwatched) {
            $query->where('filmes.assistido', false);
        }
        if ($ano) {
            $query->where('filmes.ano_lancamento', $ano);
        }
        if ($diretor) {
            $query->where('filmes.diretor', 'like', "%{$diretor}%");
        }
        if ($genero) {
            $query->where('filmes.genero', 'like', "%{$genero}%");
        }

        return $query;
    }
}
