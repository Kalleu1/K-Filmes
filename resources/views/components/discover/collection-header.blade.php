@props([
    'title',
    'subtitle' => null,
    'viewAllUrl' => null,
    'icon' => null
])

<div class="collection-header">
    <div class="collection-header-info">
        <h2 class="collection-header-title">
            @if($icon)
                @if(str_contains($icon, 'fa-'))
                    <i class="{{ $icon }} collection-header-icon" aria-hidden="true"></i>
                @else
                    <span class="collection-header-icon" aria-hidden="true">{{ $icon }}</span>
                @endif
            @endif
            {{ $title }}
        </h2>
        @if($subtitle)
            <p class="collection-header-subtitle">{{ $subtitle }}</p>
        @endif
    </div>
    @if($viewAllUrl)
        <a href="{{ $viewAllUrl }}" class="collection-view-all">
            Explorar <i class="fa-solid fa-arrow-right-long"></i>
        </a>
    @endif
</div>
