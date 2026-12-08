<?php

namespace App\Services;

use App\Models\Filme;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class FilmeBibliotecaService
{
    public function paginateBiblioteca(Request $request, int $userId): LengthAwarePaginator
    {
        $query = Filme::where('user_id', $userId);

        $assistido = $request->input('assistido');
        if ($assistido !== null && $assistido !== '') {
            $query->where('assistido', $request->boolean('assistido'));
        }

        $favorito = $request->input('favorito');
        if ($favorito !== null && $favorito !== '') {
            $query->where('favorito', $request->boolean('favorito'));
        }

        if ($request->filled('genero')) {
            $query->where('genero', 'LIKE', '%' . $request->genero . '%');
        }

        if ($request->filled('diretor')) {
            $query->where('diretor', 'LIKE', '%' . $request->diretor . '%');
        }

        if ($request->filled('ano_lancamento')) {
            $query->where('ano_lancamento', $request->ano_lancamento);
        }

        if ($request->filled('nota')) {
            if ($request->nota === 'none') {
                $query->whereNull('nota');
            } else {
                $query->where('nota', '>=', (float) $request->nota);
            }
        }

        if ($request->filled('plataforma')) {
            $query->where('plataforma', $request->plataforma);
        }

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('nome', 'LIKE', "%{$q}%")
                    ->orWhere('diretor', 'LIKE', "%{$q}%")
                    ->orWhere('descricao', 'LIKE', "%{$q}%");
            });
        }

        $sort = $request->input('ordenacao', 'recentes');
        switch ($sort) {
            case 'antigos':
                $query->orderBy('created_at', 'asc');
                break;
            case 'nota_max':
                $query->orderByRaw('nota IS NULL, nota DESC');
                break;
            case 'nota_min':
                $query->orderByRaw('nota IS NULL, nota ASC');
                break;
            case 'nome_az':
                $query->orderBy('nome', 'asc');
                break;
            case 'nome_za':
                $query->orderBy('nome', 'desc');
                break;
            case 'ano':
                $query->orderByRaw('ano_lancamento IS NULL, ano_lancamento DESC');
                break;
            case 'data_assistido':
                $query->orderByRaw('data_assistida IS NULL, data_assistida DESC');
                break;
            case 'recentes':
            default:
                $query->orderBy('created_at', 'desc');
                break;
        }

        return $query
            ->paginate(20)
            ->withQueryString();
    }

    public function searchBiblioteca(?string $search, int $userId): LengthAwarePaginator
    {
        return Filme::where('user_id', $userId)
            ->when($search, function ($qBuilder) use ($search) {
                $qBuilder->where(function ($sub) use ($search) {
                    $sub->where('nome', 'like', "%{$search}%")
                        ->orWhere('diretor', 'like', "%{$search}%")
                        ->orWhere('genero', 'like', "%{$search}%")
                        ->orWhere('ano_lancamento', 'like', "%{$search}%");
                });
            })
            ->orderBy('nome')
            ->paginate(20)
            ->withQueryString();
    }

    public function getDashboardStats(int $userId): array
    {
        $summary = Filme::where('user_id', $userId)
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN assistido = 1 THEN 1 ELSE 0 END) as watched')
            ->selectRaw('SUM(CASE WHEN favorito = 1 THEN 1 ELSE 0 END) as favorites')
            ->selectRaw('AVG(CASE WHEN assistido = 1 AND nota IS NOT NULL THEN nota ELSE NULL END) as avg_rating')
            ->first();

        return [
            'total' => (int) ($summary->total ?? 0),
            'watched' => (int) ($summary->watched ?? 0),
            'favorites' => (int) ($summary->favorites ?? 0),
            'average_rating' => ($summary && $summary->avg_rating !== null)
                ? round((float) $summary->avg_rating, 1)
                : 0.0,
            'favorite_genre' => $this->getFavoriteGenre($userId),
            'last_movie' => $this->getLastWatchedMovie($userId),
        ];
    }

    public function getWatchedCount(int $userId): int
    {
        return Filme::where('user_id', $userId)
            ->where('assistido', true)
            ->count();
    }

    public function getAverageRating(int $userId): float
    {
        $avg = Filme::where('user_id', $userId)
            ->where('assistido', true)
            ->whereNotNull('nota')
            ->avg('nota');

        return $avg ? round((float) $avg, 1) : 0.0;
    }

    public function getFavoriteGenre(int $userId): string
    {
        $allGenres = Filme::where('user_id', $userId)
            ->whereNotNull('genero')
            ->where('genero', '!=', '')
            ->pluck('genero');

        $genreCounts = [];
        foreach ($allGenres as $genreStr) {
            $genres = array_map('trim', explode(',', $genreStr));
            foreach ($genres as $g) {
                if ($g === '') continue;
                $genreCounts[$g] = ($genreCounts[$g] ?? 0) + 1;
            }
        }

        arsort($genreCounts);
        return !empty($genreCounts) ? (string) key($genreCounts) : 'Nenhum';
    }

    public function getLastWatchedMovie(int $userId): array
    {
        $movie = Filme::where('user_id', $userId)
            ->where('assistido', true)
            ->whereNotNull('data_assistida')
            ->orderBy('data_assistida', 'desc')
            ->first();

        return [
            'title' => $movie ? $movie->nome : 'Nenhum',
            'date' => $movie ? date('d/m/Y', strtotime($movie->data_assistida)) : '-',
        ];
    }

    public function getUserLibraryStatusByTmdbIds(int $userId, array $tmdbIds): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $tmdbIds),
            static fn (int $id): bool => $id > 0
        )));

        if ($ids === []) {
            return [];
        }

        return Filme::where('user_id', $userId)
            ->whereIn('tmdb_id', $ids)
            ->get(['id', 'tmdb_id', 'assistido', 'nota'])
            ->mapWithKeys(function (Filme $filme): array {
                return [
                    (int) $filme->tmdb_id => [
                        'id' => (int) $filme->id,
                        'assistido' => (bool) $filme->assistido,
                        'nota' => $filme->nota !== null ? (float) $filme->nota : null,
                    ],
                ];
            })
            ->all();
    }
}
