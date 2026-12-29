@extends('layouts.base')

@section('header')
    @include('components.header')
@endsection

@php
    $nameParts = preg_split('/\s+/u', trim($user->name ?? ''), -1, PREG_SPLIT_NO_EMPTY);
    $initials = '';
    if (!empty($nameParts)) {
        $initials .= mb_strtoupper(mb_substr($nameParts[0], 0, 1));
        if (count($nameParts) > 1) {
            $initials .= mb_strtoupper(mb_substr($nameParts[count($nameParts) - 1], 0, 1));
        }
    }
    $initials = $initials !== '' ? $initials : 'U';
@endphp

@section('content')
<main class="profile-page">
    <div class="profile-container">
        <header class="profile-header">
            <p class="profile-eyebrow">Conta</p>
            <h1 class="profile-title">Meu perfil</h1>
            <p class="profile-subtitle">Gerencie suas informações de acesso, senha e preferências da conta.</p>
        </header>

        <section class="profile-summary" aria-label="Resumo da conta">
            <div class="profile-summary__identity">
                <div class="profile-avatar" aria-hidden="true">{{ $initials }}</div>
                <div class="profile-summary__info">
                    <p class="profile-summary__name">{{ $user->name }}</p>
                    <p class="profile-summary__email">{{ $user->email }}</p>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}" class="profile-logout-form">
                @csrf
                <button type="submit" class="profile-btn profile-btn--logout">
                    <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                    <span>Sair da conta</span>
                </button>
            </form>
        </section>

        <div class="profile-sections">
            @include('profile.partials.update-profile-information-form')
            @include('profile.partials.update-password-form')
            @include('profile.partials.delete-user-form')
        </div>
    </div>
</main>
@endsection
