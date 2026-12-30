<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveTmdbFilmeRequest;
use App\Http\Requests\UpdateFilmeRequest;
use App\Models\Colecao;
use App\Models\Filme;
use App\Services\ColorThemeService;
use App\Services\FilmeBibliotecaService;
use App\Services\FilmeColorPaletteService;
use App\Services\FilmeMediaService;
use App\Services\OMDbService;
use App\Services\RecomendacaoPessoalService;
use App\Services\Sagas\SagaCatalogService;
use App\Services\Sagas\SagaJourneyService;
use App\Services\TmdbMovieMapperService;
use App\Services\TMDBService;
use App\Support\Toast\ToastMessages;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

class FilmeController extends Controller
{
    protected $tmdb;

    protected $tmdbMovieMapper;

    public function __construct(TMDBService $tmdb, TmdbMovieMapperService $tmdbMovieMapper)
    {
        $this->tmdb = $tmdb;
        $this->tmdbMovieMapper = $tmdbMovieMapper;
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return redirect()->route('filmes.biblioteca');
    }

    /**
     * Display the specified resource.
     */
    public function show(
        string $id,
        FilmeColorPaletteService $paletteService,
        FilmeBibliotecaService $bibliotecaService,
        RecomendacaoPessoalService $recomendacaoService,
        OMDbService $omdbService,
        SagaCatalogService $sagaCatalog,
        SagaJourneyService $sagaJourney
    ) {

        $filme = $this->findUserFilmeOrFail($id);

        $tmdbData = null;
        $director = null;
        $genres = null;
        $posterUrl = null;
        $posterHdUrl = null;
        $backdropUrl = null;
        $backdropOriginalUrl = null;
        $tmdbRating = null;
        $selectedBackdropPath = null;
        $similarMovies = [];
        $directorMovies = [];

        // Se o filme tem tmdb_id, busca os dados do TMDB
        if ($filme->tmdb_id) {
            $tmdbData = $this->tmdb->getMovie((int) $filme->tmdb_id);

            if ($tmdbData) {
                [
                    'director' => $director,
                    'genres' => $genres,
                    'posterUrl' => $posterUrl,
                    'posterHdUrl' => $posterHdUrl,
                    'backdropUrl' => $backdropUrl,
                    'backdropOriginalUrl' => $backdropOriginalUrl,
                    'tmdbRating' => $tmdbRating,
                ] = $this->tmdbMovieMapper->mapDetails($tmdbData);

                $selectedBackdropPath = $this->normalizeBackdropPath(
                    $filme->poster_banner
                ) ?? ($tmdbData['backdrop_path'] ?? null);

                // Filmes recomendados a partir deste filme (com fallback para similares)
                $similarMovies = $this->tmdb->getRecommendedMovies((int) $filme->tmdb_id, 'pt-BR', 10, true);
                // Filmes do mesmo diretor
                if ($director) {
                    $directorMovies = $this->tmdb->getMoviesByDirector($director, 7);
                }

                [$similarMovies, $directorMovies] = $this->enrichRelatedMovies(
                    $bibliotecaService,
                    $similarMovies,
                    $directorMovies,
                    (int) $filme->tmdb_id
                );
            }
        }

        $colorThemeData = $paletteService->ensureSynced($filme, $tmdbData);

        $userColecoes = Colecao::where('user_id', Auth::id())
            ->orderBy('nome')
            ->get(['id', 'nome']);

        $filmeColecaoIds = $filme->colecoes()
            ->where('colecoes.user_id', Auth::id())
            ->pluck('colecoes.id')
            ->all();

        $watchProviders = $tmdbData
            ? $this->tmdbMovieMapper->extractWatchProviders($tmdbData)
            : ['link' => null, 'flatrate' => [], 'free' => [], 'ads' => [], 'rent' => [], 'buy' => []];
        $trailer = $tmdbData ? $this->tmdbMovieMapper->extractTrailer($tmdbData) : null;
        $cast = $tmdbData ? $this->tmdbMovieMapper->extractCast($tmdbData) : [];
        $sagaBanner = $this->resolveSagaBanner($tmdbData, $sagaCatalog, $sagaJourney);

        // Escolhe a view com base no status do filme
        if ($filme->assistido) {
            return view('filmes.show', compact(
                'filme', 'tmdbData', 'director', 'genres', 'posterUrl', 'posterHdUrl', 'backdropUrl', 'backdropOriginalUrl', 'similarMovies', 'directorMovies', 'tmdbRating', 'colorThemeData', 'userColecoes', 'filmeColecaoIds', 'sagaBanner'
            ));
        } else {
            $genreList = ! empty($tmdbData['genres'])
                ? array_column($tmdbData['genres'], 'name')
                : array_filter(array_map('trim', explode(',', (string) $filme->genero)));

            $movieAffinity = $filme->tmdb_id
                ? $recomendacaoService->getMovieAffinity(Auth::id(), [
                    'tmdb_id' => (int) $filme->tmdb_id,
                    'director' => $director ?? $filme->diretor,
                    'genres' => $genreList,
                ])
                : null;

            $externalRatings = ! empty($tmdbData['imdb_id'])
                ? $omdbService->getRatingsByImdbId($tmdbData['imdb_id'])
                : $omdbService->emptyRatings();

            return view('filmes.show_tmdb', compact(
                'filme', 'tmdbData', 'director', 'genres', 'posterUrl', 'posterHdUrl', 'backdropUrl', 'backdropOriginalUrl', 'similarMovies', 'directorMovies', 'tmdbRating', 'colorThemeData', 'userColecoes', 'filmeColecaoIds', 'watchProviders', 'trailer', 'cast', 'movieAffinity', 'externalRatings', 'sagaBanner'
            ));
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Filme $filme)
    {
        $this->authorize('update', $filme);

        return redirect()->route('filmes.show', $filme);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateFilmeRequest $request, Filme $filme)
    {
        $this->authorize('update', $filme);

        $data = $request->validated();

        $filme->update($data);

        return back()->with(ToastMessages::movieUpdated());
    }

    public function destroy(Filme $filme, FilmeMediaService $filmeMediaService)
    {
        $this->authorize('delete', $filme);
        $filmeMediaService->deleteMovieImages($filme);
        $filme->delete();

        return redirect()->route('filmes.biblioteca')
            ->with(ToastMessages::movieDeleted());
    }

    public function biblioteca(Request $request, FilmeBibliotecaService $filmeBibliotecaService)
    {
        $userId = Auth::id();
        $filmes = $filmeBibliotecaService->paginateBiblioteca($request, $userId);

        $plataformas = Filme::where('user_id', $userId)
            ->whereNotNull('plataforma')
            ->where('plataforma', '!=', '')
            ->distinct()
            ->orderBy('plataforma', 'asc')
            ->pluck('plataforma')
            ->toArray();

        $anos = Filme::where('user_id', $userId)
            ->whereNotNull('ano_lancamento')
            ->distinct()
            ->orderBy('ano_lancamento', 'desc')
            ->pluck('ano_lancamento')
            ->toArray();

        return view('filmes.biblioteca', compact('filmes', 'plataformas', 'anos'));
    }

    public function buscarBiblioteca(Request $request)
    {
        return redirect()->route('filmes.biblioteca', $request->query());
    }

    public function toggleFavorito(Request $request, $id)
    {
        $filme = $this->findUserFilmeOrFail($id);

        $filme->favorito = $request->boolean('favorito');
        $filme->save();

        return response()->json([
            'success' => true,
            'favorito' => (bool) $filme->favorito,
        ]);
    }

    public function search(Request $request)
    {
        $q = $request->input('q');
        if (! $q) {
            return response()->json(['results' => []]);
        }

        $res = $this->tmdb->searchMovies($q, 1);
        $results = [];

        if ($res && isset($res['results'])) {
            foreach ($res['results'] as $r) {
                $results[] = $this->tmdbMovieMapper->mapSearchResult($r);
            }
        }

        return response()->json(['results' => $results]);
    }

    public function showTmdb(
        $tmdb_id,
        FilmeColorPaletteService $paletteService,
        ColorThemeService $colorTheme,
        FilmeBibliotecaService $bibliotecaService,
        RecomendacaoPessoalService $recomendacaoService,
        OMDbService $omdbService,
        SagaCatalogService $sagaCatalog,
        SagaJourneyService $sagaJourney
    ) {
        $tmdbData = $this->tmdb->getMovie((int) $tmdb_id);

        if (! $tmdbData) {
            abort(404, 'Filme não encontrado na TMDB.');
        }

        [
            'director' => $director,
            'genres' => $genres,
            'posterUrl' => $posterUrl,
            'posterHdUrl' => $posterHdUrl,
            'backdropUrl' => $backdropUrl,
            'backdropOriginalUrl' => $backdropOriginalUrl,
            'tmdbRating' => $tmdbRating,
        ] = $this->tmdbMovieMapper->mapDetails($tmdbData);

        $filme = $this->userFilmesQuery()
            ->where('tmdb_id', $tmdb_id)
            ->first();

        $userColecoes = Colecao::where('user_id', Auth::id())
            ->orderBy('nome')
            ->get(['id', 'nome']);

        $filmeColecaoIds = $filme
            ? $filme->colecoes()
                ->where('colecoes.user_id', Auth::id())
                ->pluck('colecoes.id')
                ->all()
            : [];

        $similarMovies = $this->tmdb->getRecommendedMovies((int) $tmdb_id, 'pt-BR', 10, true);
        $directorMovies = [];
        if ($director) {
            $directorMovies = $this->tmdb->getMoviesByDirector($director, 7);
        }

        [$similarMovies, $directorMovies] = $this->enrichRelatedMovies(
            $bibliotecaService,
            $similarMovies,
            $directorMovies,
            (int) $tmdb_id
        );

        $watchProviders = $this->tmdbMovieMapper->extractWatchProviders($tmdbData);
        $trailer = $this->tmdbMovieMapper->extractTrailer($tmdbData);
        $cast = $this->tmdbMovieMapper->extractCast($tmdbData);

        $movieAffinity = (! $filme || ! $filme->assistido)
            ? $recomendacaoService->getMovieAffinity(Auth::id(), [
                'tmdb_id' => (int) $tmdb_id,
                'director' => $director,
                'genres' => array_column($tmdbData['genres'] ?? [], 'name'),
            ])
            : null;

        $externalRatings = ! empty($tmdbData['imdb_id'])
            ? $omdbService->getRatingsByImdbId($tmdbData['imdb_id'])
            : $omdbService->emptyRatings();

        if ($filme) {
            $colorThemeData = $paletteService->ensureSynced($filme, $tmdbData);
        } else {
            $previewPath = $tmdbData['backdrop_path'] ?? $tmdbData['poster_path'] ?? null;
            $previewSize = ! empty($tmdbData['backdrop_path']) ? 'w300' : 'w154';
            $colorThemeData = $previewPath
                ? $colorTheme->extractCachedFromBytes(
                    "tmdb:{$tmdb_id}:{$previewSize}:{$previewPath}",
                    fn () => $this->tmdb->fetchImageBytes($previewPath, $previewSize)
                )
                : $colorTheme->fallback();
        }

        $sagaBanner = $this->resolveSagaBanner($tmdbData, $sagaCatalog, $sagaJourney);

        return view('filmes.show_tmdb', compact(
            'tmdbData', 'director', 'genres', 'posterUrl', 'posterHdUrl', 'backdropUrl', 'backdropOriginalUrl', 'filme', 'tmdb_id', 'similarMovies', 'directorMovies', 'tmdbRating', 'colorThemeData', 'userColecoes', 'filmeColecaoIds', 'watchProviders', 'trailer', 'cast', 'movieAffinity', 'externalRatings', 'sagaBanner'
        ));
    }

    private function resolveSagaBanner(
        ?array $tmdbData,
        SagaCatalogService $sagaCatalog,
        SagaJourneyService $sagaJourney
    ): ?array {
        if (! is_array($tmdbData)) {
            return null;
        }

        $movieId = (int) ($tmdbData['id'] ?? 0);
        $belongsToCollection = $tmdbData['belongs_to_collection'] ?? null;

        if ($movieId <= 0 && (! is_array($belongsToCollection) || empty($belongsToCollection['id']))) {
            return null;
        }

        try {
            return $sagaJourney->buildBannerForMovie(
                (int) Auth::id(),
                is_array($belongsToCollection) ? $belongsToCollection : null,
                $sagaCatalog,
                $movieId
            );
        } catch (\Throwable) {
            return null;
        }
    }

    // Salvar/atualizar no banco
    public function saveTmdb(SaveTmdbFilmeRequest $request, $tmdb_id, FilmeColorPaletteService $paletteService)
    {
        $validated = $request->validated();

        $data['assistido'] = $request->input('assistido', 0) ? 1 : 0;

        $tmdbData = $this->tmdb->getMovie((int) $tmdb_id);

        if (! $tmdbData) {
            return back()->with(ToastMessages::tmdbUnavailable());
        }

        $filme = Filme::updateOrCreate(
            [
                'tmdb_id' => $tmdb_id,
                'user_id' => Auth::id(),
            ],
            $this->tmdbMovieMapper->mapLocalMovieAttributesFromTmdb(
                $tmdbData,
                $validated,
                $data['assistido'],
                $request->input('descricao')
            )
        );

        $paletteService->ensureSynced($filme, $tmdbData);

        $toast = $filme->wasRecentlyCreated
            ? ToastMessages::movieAdded()
            : ToastMessages::movieUpdated();

        return redirect()
            ->route('filmes.showTmdb', $filme->tmdb_id)
            ->with($toast);
    }

    public function assistidos()
    {
        return redirect()->route('filmes.biblioteca', ['assistido' => 1]);
    }

    public function naoAssistidos()
    {
        return redirect()->route('filmes.biblioteca', ['assistido' => 0]);
    }

    public function marcarAssistido(Request $request, $id)
    {
        $filme = $this->findUserFilmeOrFail($id);

        $validated = $request->validate([
            'nota' => 'nullable|numeric|min:0|max:10',
            'comentarios' => 'nullable|string|max:5000',
            'comentario' => 'nullable|string|max:5000',
            'data_assistida' => 'nullable|date',
            'data_visualizacao' => 'nullable|date',
            'plataforma' => 'nullable|string|max:255',
        ]);

        $filme->assistido = true;
        $filme->nota = $validated['nota'] ?? $filme->nota;
        $filme->comentarios = $validated['comentarios']
            ?? $validated['comentario']
            ?? $filme->comentarios;
        $filme->data_assistida = $validated['data_assistida']
            ?? $validated['data_visualizacao']
            ?? $filme->data_assistida;

        if (array_key_exists('plataforma', $validated)) {
            $filme->plataforma = $validated['plataforma'];
        }

        $filme->save();

        return redirect()->route('filmes.show', $filme->id)
            ->with(ToastMessages::markedAsWatched());
    }

    // Tela inicial da busca
    public function busca()
    {
        return view('filmes.busca');
    }

    // Executa a pesquisa na TMDB
    public function buscarTmdb(Request $request, FilmeBibliotecaService $bibliotecaService)
    {
        $query = $request->input('q');

        if (! $query) {
            return redirect()->route('filmes.busca')->with(ToastMessages::missingData());
        }

        $page = (int) $request->get('page', 1);

        $response = $this->tmdb->searchMovies($query, $page);

        $raw = $response['results'] ?? [];
        $totalPages = $response['total_pages'] ?? 1;
        $totalResults = $response['total_results'] ?? count($raw);

        $results = collect($raw)->map(function ($r) {
            return (object) $this->tmdbMovieMapper->mapSearchResult($r);
        });

        $libraryStatuses = $bibliotecaService->getUserLibraryStatusByTmdbIds(
            Auth::id(),
            $results->pluck('tmdb_id')->all()
        );

        $results = $results->map(function ($item) use ($libraryStatuses) {
            $item->library_status = $libraryStatuses[(int) ($item->tmdb_id ?? 0)] ?? null;

            return $item;
        });

        $paginator = new LengthAwarePaginator(
            $results,
            $totalResults,
            20,
            $page,
            [
                'path' => route('filmes.buscarTmdb'),
                'query' => $request->query(),
            ]
        );

        return view('filmes.busca', [
            'results' => $paginator,
            'query' => $query,
        ]);
    }

    public function getPosters($tmdb_id)
    {
        $posters = $this->tmdb->getMoviePosters((int) $tmdb_id);

        return response()->json([
            'success' => true,
            'posters' => $posters,
        ]);
    }

    public function getBackdrops($tmdb_id)
    {
        $backdrops = $this->tmdb->getMovieBackdrops((int) $tmdb_id);

        return response()->json([
            'success' => true,
            'backdrops' => $backdrops,
        ]);
    }

    public function getLogos($tmdb_id)
    {
        $logos = $this->tmdb->getMovieLogos((int) $tmdb_id);

        return response()->json([
            'success' => true,
            'logos' => $logos,
        ]);
    }

    public function updatePoster(Request $request, $id, FilmeColorPaletteService $paletteService)
    {
        $filme = $this->findUserFilmeOrFail($id);

        $request->validate([
            'poster_path' => 'required|string',
        ]);

        $posterPath = $request->input('poster_path');
        $fullUrl = $this->tmdb->getImageUrl($posterPath, 'w500');
        $hdUrl = $this->tmdb->getImageUrl($posterPath, 'w780') ?? $fullUrl;

        $filme->poster = $fullUrl;
        $filme->save();

        $theme = empty($filme->poster_banner)
            ? $paletteService->syncFromTmdbPath($filme, $posterPath, 'w154')
            : $filme->resolved_color_theme;

        return response()->json([
            'success' => true,
            'new_url' => $hdUrl,
            'theme' => $theme,
        ]);
    }

    public function updateBackdrop(Request $request, $id, FilmeColorPaletteService $paletteService)
    {
        $filme = $this->findUserFilmeOrFail($id);

        $request->validate([
            'backdrop_path' => 'required|string',
        ]);

        $backdropPath = $request->input('backdrop_path');
        $fullUrl = $this->tmdb->getImageUrl($backdropPath, 'w1280');
        $originalUrl = $this->tmdb->getImageUrl($backdropPath, 'original') ?? $fullUrl;

        $filme->poster_banner = $fullUrl;
        $filme->save();

        $theme = $paletteService->syncFromTmdbPath($filme, $backdropPath, 'w300', true);

        return response()->json([
            'success' => true,
            'new_url' => $originalUrl,
            'theme' => $theme,
        ]);
    }

    public function updateColorAccent(Request $request, $id, FilmeColorPaletteService $paletteService, ColorThemeService $colorTheme)
    {
        $filme = $this->findUserFilmeOrFail($id);

        $validated = $request->validate([
            'accent_rgb' => ['nullable', 'string', 'max:20'],
        ]);

        $accentRgb = $validated['accent_rgb'] ?? null;

        if ($accentRgb !== null && trim($accentRgb) !== '' && ! $colorTheme->isValidRgbString($accentRgb)) {
            return response()->json([
                'success' => false,
                'message' => 'Formato de cor RGB inválido.',
            ], 422);
        }

        $theme = $paletteService->updateCustomAccent($filme, $accentRgb);

        return response()->json([
            'success' => true,
            'theme' => $theme,
            'custom_accent_rgb' => $filme->custom_accent_rgb,
        ]);
    }

    private function enrichRelatedMovies(
        FilmeBibliotecaService $bibliotecaService,
        array $similarMovies,
        array $directorMovies,
        int $excludeTmdbId
    ): array {
        $filterSelf = static fn (array $list): array => array_values(array_filter(
            $list,
            static fn ($movie): bool => (int) ($movie->tmdb_id ?? 0) !== $excludeTmdbId
        ));

        $similarMovies = $filterSelf($similarMovies);
        $directorMovies = $filterSelf($directorMovies);

        $relatedIds = [];
        foreach (array_merge($similarMovies, $directorMovies) as $movie) {
            $id = (int) ($movie->tmdb_id ?? 0);
            if ($id > 0) {
                $relatedIds[] = $id;
            }
        }

        $libraryStatuses = $bibliotecaService->getUserLibraryStatusByTmdbIds(Auth::id(), $relatedIds);

        foreach ($similarMovies as $movie) {
            $movie->library_status = $libraryStatuses[(int) ($movie->tmdb_id ?? 0)] ?? null;
        }

        foreach ($directorMovies as $movie) {
            $movie->library_status = $libraryStatuses[(int) ($movie->tmdb_id ?? 0)] ?? null;
        }

        return [$similarMovies, $directorMovies];
    }

    private function userFilmesQuery()
    {
        return Filme::where('user_id', Auth::id());
    }

    private function findUserFilmeOrFail($id): Filme
    {
        return $this->userFilmesQuery()
            ->where('id', $id)
            ->firstOrFail();
    }

    private function normalizeBackdropPath(?string $value): ?string
    {
        if (empty($value)) {
            return null;
        }

        if (str_starts_with($value, '/')) {
            return $value;
        }

        if (filter_var($value, FILTER_VALIDATE_URL)) {
            $filename = basename((string) parse_url($value, PHP_URL_PATH));

            return $filename !== '' ? '/'.$filename : null;
        }

        return null;
    }
}
