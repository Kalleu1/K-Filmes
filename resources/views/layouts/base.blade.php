<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#0f0f0f">
        @vite('resources/css/app.css')
        @vite(['resources/js/app.js'])
        @stack('styles')
        <title>{{ config('app.name', 'K-Filmes') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@500;600;700&display=swap" rel="stylesheet">

        {{-- Icones --}}
        <link
            rel="stylesheet"
            href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
            integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA=="
            crossorigin="anonymous"
            referrerpolicy="no-referrer"
            />
    </head>
    <body class="@auth has-mobile-bottom-nav @endauth">
        @yield('header')

        @if (isset($slot))
            {{ $slot }}
        @else
            @yield('content')
        @endif

        @auth
            @include('components.bottom-nav')
        @endauth

        @include('components.toast')
        
        @stack('scripts')
    </body>
</html>
