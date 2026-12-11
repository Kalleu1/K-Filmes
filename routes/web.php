<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Dev\PaletteLabController;
use App\Http\Controllers\Dev\SagaLabController;
use App\Http\Controllers\DiscoverController;
use App\Http\Controllers\EstatisticasController;
use App\Http\Controllers\FilmeController;
use App\Http\Controllers\FilmeDoDiaController;
use App\Http\Controllers\SagaController;
use App\Http\Controllers\ShareController;
use App\Http\Controllers\ColecaoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Redirecionamento inicial
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    return redirect()->route('dashboard');
});

/*
| Rotas protegidas
*/
Route::middleware(['auth'])->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    Route::get('/estatisticas', [EstatisticasController::class, 'index'])
        ->name('estatisticas.index');

    /*
    | Biblioteca / Filmes
    */
    Route::get('/biblioteca', [FilmeController::class, 'biblioteca'])
        ->name('filmes.biblioteca');

    Route::resource('colecoes', ColecaoController::class)->except(['show']);
    Route::get('/colecoes/{id}', [ColecaoController::class, 'show'])->name('colecoes.show');
    Route::post('/colecoes/{id}/filmes', [ColecaoController::class, 'addMovie'])->name('colecoes.filmes.store');
    Route::delete('/colecoes/{id}/filmes/{filmeId}', [ColecaoController::class, 'removeMovie'])->name('colecoes.filmes.destroy');
    Route::post('/filmes/{filmeId}/colecoes', [ColecaoController::class, 'syncMovieCollections'])->name('filmes.colecoes.sync');

    Route::get('/biblioteca/buscar', [FilmeController::class, 'buscarBiblioteca'])
        ->name('filmes.buscarBiblioteca');

    Route::get('/filmes/assistidos', [FilmeController::class, 'assistidos'])
        ->name('filmes.assistidos');

    Route::get('/filmes/nao-assistidos', [FilmeController::class, 'naoAssistidos'])
        ->name('filmes.naoAssistidos');

    Route::post('/filmes/{id}/marcar-assistido', [FilmeController::class, 'marcarAssistido'])
        ->name('filmes.marcarAssistido');

    Route::post('/filmes/{id}/favorito', [FilmeController::class, 'toggleFavorito'])
        ->name('filmes.toggleFavorito');

    /*
    | TMDB
    */
    Route::get('/filmes/tmdb/{tmdb_id}', [FilmeController::class, 'showTmdb'])
        ->name('filmes.showTmdb');

    Route::post('/filmes/tmdb/{tmdb_id}/save', [FilmeController::class, 'saveTmdb'])
        ->name('filmes.saveTmdb');

    Route::get('/filmes/busca', [FilmeController::class, 'busca'])
        ->name('filmes.busca');

    Route::get('/filmes/buscar', [FilmeController::class, 'buscarTmdb'])
        ->name('filmes.buscarTmdb');

    Route::get('/tmdb/movie/{tmdb_id}/posters', [FilmeController::class, 'getPosters'])
        ->name('filmes.tmdb.posters');

    Route::patch('/filmes/{id}/update-poster', [FilmeController::class, 'updatePoster'])
        ->name('filmes.updatePoster');

    Route::patch('/filmes/{id}/update-backdrop', [FilmeController::class, 'updateBackdrop'])
        ->name('filmes.updateBackdrop');

    Route::patch('/filmes/{id}/color-accent', [FilmeController::class, 'updateColorAccent'])
        ->name('filmes.updateColorAccent');


    Route::get('/tmdb/movie/{tmdb_id}/backdrops', [FilmeController::class, 'getBackdrops'])
        ->name('filmes.tmdb.backdrops');

    Route::get('/tmdb/movie/{tmdb_id}/logos', [FilmeController::class, 'getLogos'])
        ->name('filmes.tmdb.logos');

    if (app()->environment('local')) {
        Route::get('/dev/palette-lab', [PaletteLabController::class, 'index'])
            ->name('dev.palette-lab');

        Route::get('/dev/saga-lab', [SagaLabController::class, 'index'])
            ->name('dev.saga-lab');

        Route::get('/test-backdrop-selector', function () {
            return view('test-backdrop-selector');
        })->name('filmes.test-backdrop-selector');

        Route::get('/test-poster-selector', function () {
            return view('test-poster-selector');
        })->name('filmes.test-poster-selector');
    }

    /*
    | Compartilhamento (Share)
    */
    Route::get('/filmes/{id}/share', [ShareController::class, 'preview'])
        ->name('filme.share.preview');

    Route::post('/filmes/{id}/share-image', [ShareController::class, 'generate'])
        ->name('filme.share.generate');

    Route::get('/filmes/{id}/share-render', [ShareController::class, 'render'])
        ->name('filme.share.render');

    /*
    | Filme do Dia
    */
    Route::get('/filme-do-dia', [FilmeDoDiaController::class, 'index'])
        ->name('filmes.filme-do-dia');

    Route::get('/filme-do-dia/aleatorios', [FilmeDoDiaController::class, 'aleatorios'])
        ->name('filme-do-dia.aleatorios');

    Route::post('/filme-do-dia/sortear', [FilmeDoDiaController::class, 'sortear'])
        ->name('filme-do-dia.sortear');

    /*
    | Descobrir
    */
    Route::get('/descobrir', [DiscoverController::class, 'index'])
        ->name('discover.index');

    Route::get('/descobrir/colecao/{id}', [DiscoverController::class, 'collection'])
        ->name('discover.collection');

    /*
    | Mundos & Sagas
    */
    Route::get('/sagas/tmdb/{collection_id}', [SagaController::class, 'showTmdb'])
        ->whereNumber('collection_id')
        ->name('sagas.showTmdb');

    Route::get('/sagas/{slug}', [SagaController::class, 'show'])
        ->where('slug', '[a-z0-9-]+')
        ->name('sagas.show');


    Route::resource('filmes', FilmeController::class)->except(['create', 'store']);
});

/*
|--------------------------------------------------------------------------
| Rotas de autenticação (Breeze)
|--------------------------------------------------------------------------
*/
require __DIR__.'/auth.php';
