<?php

namespace App\Models;
use App\Services\ColorThemeService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class Filme extends Model
{
    protected $table = 'filmes';
    
    protected $fillable = [
        'user_id',
        'tmdb_id',
        'nome',
        'descricao',
        'plataforma',
        'data_assistida',
        'diretor',
        'genero',
        'nota',
        'comentarios',
        'poster',
        'poster_banner',
        'color_palette',
        'custom_accent_rgb',
        'assistido',
        'favorito',
        'generos',
        'ano_lancamento',
    ];

    protected $casts = [
        'assistido' => 'boolean',
        'favorito' => 'boolean',
        'ano_lancamento' => 'integer',
        'color_palette' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function colecoes(): BelongsToMany
    {
        return $this->belongsToMany(Colecao::class, 'colecao_filme')
            ->withPivot('position')
            ->withTimestamps();
    }


    // Buscar Banner 
    public function getPosterBannerUrlAttribute()
    {
        if (empty($this->poster_banner)) {
            return null;
        }

        $val = trim($this->poster_banner);

        if (Str::startsWith($val, ['http://', 'https://', '//'])) {
            return $val;
        }

        if (Str::startsWith($val, '/storage/')) {
            return asset(ltrim($val, '/'));
        }

        if (Str::startsWith($val, 'storage/')) {
            return asset($val);
        }

        if (Str::startsWith($val, 'posters_banners/')) {
            return asset('storage/' . $val);
        }

        if (Str::startsWith($val, '/')) {
            return 'https://image.tmdb.org/t/p/w1280' . $val;
        }

        return asset('storage/posters_banners/' . ltrim($val, '/'));
    }

    public function getPosterBannerHdUrlAttribute(): ?string
    {
        return $this->rewriteTmdbImageSize($this->poster_banner_url, 'original');
    }

    // Buscar Poster
    public function getPosterUrlAttribute()
    {
        if (empty($this->poster)) {
            return null;
        }

        $val = trim($this->poster);

        if (Str::startsWith($val, ['http://', 'https://', '//'])) {
            return $val;
        }

        if (Str::startsWith($val, '/storage/')) {
            return asset(ltrim($val, '/'));
        }

        if (Str::startsWith($val, 'storage/')) {
            return asset($val);
        }

        if (Str::startsWith($val, 'posters/')) {
            return asset('storage/' . $val);
        }

        if (Str::startsWith($val, '/')) {
            return 'https://image.tmdb.org/t/p/w500' . $val;
        }

        return asset('storage/posters/' . ltrim($val, '/'));
    }

    public function getPosterHdUrlAttribute(): ?string
    {
        return $this->rewriteTmdbImageSize($this->poster_url, 'w780');
    }

    private function rewriteTmdbImageSize(?string $url, string $targetSize): ?string
    {
        if (empty($url)) {
            return null;
        }

        return preg_replace(
            '#^https?://image\.tmdb\.org/t/p/[^/]+/#',
            "https://image.tmdb.org/t/p/{$targetSize}/",
            $url
        ) ?? $url;
    }

    

    public function hasCurrentColorPalette(): bool
    {
        $palette = $this->color_palette;

        return is_array($palette)
            && ($palette['version'] ?? null) === ColorThemeService::CACHE_VERSION
            && isset($palette['primary'], $palette['secondary'], $palette['dark']);
    }

    public function getResolvedColorThemeAttribute(): array
    {
        $service = app(ColorThemeService::class);

        $base = is_array($this->color_palette) && isset($this->color_palette['primary'])
            ? array_merge($service->fallback(), $this->color_palette)
            : $service->fallback();

        if (! empty($this->custom_accent_rgb) && $service->isValidRgbString($this->custom_accent_rgb)) {
            return $service->buildThemeFromCustomAccent($this->custom_accent_rgb, $base);
        }

        return $base;
    }

    public function scopeDoUsuario($query)
{
    return $query->where('user_id', Auth::id());
}

    public function scopeNaoAssistidos($query)
    {
        return $query->where('assistido', false);
    }


}


