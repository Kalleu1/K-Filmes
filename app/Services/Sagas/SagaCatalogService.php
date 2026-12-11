<?php

namespace App\Services\Sagas;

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
        foreach ($this->featured() as $item) {
            if ((int) ($item['tmdb_collection_id'] ?? 0) === $collectionId) {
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
