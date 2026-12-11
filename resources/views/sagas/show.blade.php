@extends('layouts.base')

@section('theme-color', app(\App\Services\ColorThemeService::class)->rgbStringToHex($saga['theme_dark_rgb'] ?? null))

@section('header')
    @include('components.header')
@endsection

@push('styles')
    @if(($saga['font_family'] ?? '') === 'Cinzel')
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&display=swap" rel="stylesheet">
    @endif
    @vite('resources/css/pages/sagas.css')
@endpush

@push('scripts')
    @vite('resources/js/sagas.js')
@endpush

@section('content')
<div
    class="saga-page"
    data-saga-theme="{{ $saga['theme'] }}"
    style="
        --saga-accent: {{ $saga['theme_accent_rgb'] }};
        --saga-secondary: {{ $saga['theme_secondary_rgb'] }};
        --saga-dark: {{ $saga['theme_dark_rgb'] }};
    "
>
    @include('sagas.partials.hero')

    <main class="saga-body">
        @include('sagas.partials.next-stop')
        @include('sagas.partials.timeline')
        @include('sagas.partials.rating-curve')
    </main>
</div>
@endsection
