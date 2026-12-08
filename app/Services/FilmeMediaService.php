<?php

namespace App\Services;

use App\Models\Filme;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FilmeMediaService
{
    public function deleteMovieImages(Filme $filme): void
    {
        $posterPath = $this->normalizeLocalPublicPath($filme->poster);
        if ($posterPath !== null) {
            Storage::disk('public')->delete($posterPath);
        }

        $backdropPath = $this->normalizeLocalPublicPath($filme->poster_banner);
        if ($backdropPath !== null) {
            Storage::disk('public')->delete($backdropPath);
        }
    }

    private function normalizeLocalPublicPath(?string $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $path = trim($value);
        if ($path === '' || Str::startsWith($path, ['http://', 'https://', '//'])) {
            return null;
        }

        if (Str::startsWith($path, '/storage/')) {
            $path = substr($path, strlen('/storage/'));
        } elseif (Str::startsWith($path, 'storage/')) {
            $path = substr($path, strlen('storage/'));
        }

        if (Str::startsWith($path, ['posters/', 'posters_banners/'])) {
            return $path;
        }

        return null;
    }
}
