<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>@yield('title') · {{ config('app.name') }}</title>
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="top">
    <a class="brand" href="{{ auth()->check() ? route('dashboard') : url('/') }}">{{ config('app.name') }}</a>
    @auth
    @if (! View::hasSection('bare'))
    <nav>
        <a href="{{ route('dashboard') }}">{{ __('app.nav.home') }}</a>
        @if (auth()->user()->is_super_admin)
            <a href="{{ route('admin.users.index') }}">{{ __('app.nav.users') }}</a>
            <a href="{{ route('admin.libraries.index') }}">{{ __('app.nav.libraries') }}</a>
            <a href="{{ route('admin.audit') }}">{{ __('app.nav.audit') }}</a>
            <a href="{{ route('admin.trash') }}">{{ __('app.nav.trash') }}</a>
            <a href="{{ route('admin.settings') }}">{{ __('app.nav.settings') }}</a>
        @endif
        <a href="{{ route('profile.edit') }}">{{ __('app.nav.profile') }}</a>
    </nav>
    @else
    <nav></nav>
    @endif
    <form method="post" action="{{ route('logout') }}">@csrf<button class="link" type="submit">{{ __('app.nav.logout') }}</button></form>
    @else
    <nav></nav>
    @endauth
    @guest
    <span>
        @foreach (config('biblioteca.locales') as $code => $name)
            <a href="{{ route('locale', $code) }}">{{ strtoupper($code) }}</a>
        @endforeach
    </span>
    @endguest
</header>
<main class="@yield('class')">
    @if (session('status'))<div class="flash ok">{{ session('status') }}</div>@endif
    @if (session('warning'))<div class="flash warn">{{ session('warning') }}</div>@endif
    @yield('content')
</main>
</body>
</html>
