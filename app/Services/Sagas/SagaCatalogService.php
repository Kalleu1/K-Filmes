<?php

namespace App\Services\Sagas;

use Illuminate\Support\Str;

class SagaCatalogService
{
    public function featured(): array
    {
        return config('sagas.featured', []);
    }

    public function curated(): array
    {
        return config('sagas.curated', []);
    }

    public function categories(): array
    {
        return config('sagas.categories', []);
    }

    /**
     * Filtra itens de featured ou curated por busca textual, categoria e tipo, preservando as chaves.
     *
     * @param  array<string|int, array<string, mixed>>  $items
     * @return array<string|int, array<string, mixed>>
     */
    public function filterItems(array $items, ?string $query = null, ?string $category = null, ?string $kind = null): array
    {
        $normalizedQuery = mb_strtolower(trim((string) $query), 'UTF-8');
        $foldedQuery = $normalizedQuery !== '' ? Str::ascii($normalizedQuery) : '';
        $normalizedCategory = trim((string) $category);
        $normalizedKind = trim((string) $kind);

        $filtered = [];

        foreach ($items as $key => $item) {
            if ($normalizedCategory !== '' && $normalizedCategory !== 'todas') {
                if (($item['category'] ?? '') !== $normalizedCategory) {
                    continue;
                }
            }

            if ($normalizedKind !== '' && $normalizedKind !== 'todos') {
                if (($item['kind'] ?? 'saga') !== $normalizedKind) {
                    continue;
                }
            }

            if ($normalizedQuery !== '') {
                $haystack = mb_strtolower(implode(' ', [
                    (string) ($item['label'] ?? ''),
                    (string) ($item['title'] ?? ''),
                    (string) ($item['name'] ?? ''),
                    (string) ($item['portal_tagline'] ?? ''),
                    (string) ($item['tagline'] ?? ''),
                    (string) ($item['unit_label'] ?? ''),
                ]), 'UTF-8');

                $foldedHaystack = Str::ascii($haystack);

                if (! str_contains($haystack, $normalizedQuery) && ! str_contains($foldedHaystack, $foldedQuery)) {
                    continue;
                }
            }

            $filtered[$key] = $item;
        }

        return $filtered;
    }

    public function defaultRanks(): array
    {
        return config('sagas.default_ranks', [
            'Início da jornada',
            'Explorador',
            'Em maratona',
            'Quase lá',
            'Saga concluída',
        ]);
    }

    public function findFeaturedBySlug(string $slug): ?array
    {
        $featured = $this->featured();

        return $featured[$slug] ?? null;
    }

    public function findFeaturedByCollectionId(int $collectionId): ?array
    {
        if ($collectionId <= 0) {
            return null;
        }

        foreach ($this->featured() as $item) {
            if ((int) ($item['tmdb_collection_id'] ?? 0) === $collectionId) {
                return $item;
            }

            $extraIds = array_map('intval', $item['extra_collection_ids'] ?? []);
            if (in_array($collectionId, $extraIds, true)) {
                return $item;
            }
        }

        return null;
    }

    public function findFeaturedByMovieId(int $movieId): ?array
    {
        if ($movieId <= 0) {
            return null;
        }

        foreach ($this->featured() as $item) {
            $movieIds = array_map('intval', $item['tmdb_movie_ids'] ?? []);
            if ($movieIds !== [] && in_array($movieId, $movieIds, true)) {
                return $item;
            }
        }

        return null;
    }

    public function resolveRouteTargetForCollection(int $collectionId): array
    {
        $featured = $this->findFeaturedByCollectionId($collectionId);
        if ($featured !== null) {
            return [
                'name' => 'sagas.show',
                'params' => ['slug' => $featured['slug']],
                'featured' => true,
            ];
        }

        return [
            'name' => 'sagas.showTmdb',
            'params' => ['collection_id' => $collectionId],
            'featured' => false,
        ];
    }
}
