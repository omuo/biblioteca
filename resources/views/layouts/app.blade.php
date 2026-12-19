<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-theme="{{ \App\Support\Theme::current() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<meta name="color-scheme" content="light">
<title>@yield('title') · {{ config('app.name') }}</title>
<link rel="icon" href="{{ asset('favicon.ico') }}">
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) }}">
</head>
<body>
@php
    $user = auth()->user();
    $showNav = $user && ! View::hasSection('bare');
    $links = $showNav ? array_filter([
        ['route' => 'dashboard', 'match' => 'dashboard', 'icon' => 'home', 'label' => __('app.nav.home')],
        $user->is_super_admin ? ['route' => 'admin.users.index', 'match' => 'admin.users.*', 'icon' => 'users', 'label' => __('app.nav.users')] : null,
        $user->is_super_admin ? ['route' => 'admin.libraries.index', 'match' => 'admin.libraries.*', 'icon' => 'library', 'label' => __('app.nav.libraries')] : null,
        $user->is_super_admin ? ['route' => 'admin.audit', 'match' => 'admin.audit', 'icon' => 'shield', 'label' => __('app.nav.audit')] : null,
        $user->is_super_admin ? ['route' => 'admin.trash', 'match' => 'admin.trash*', 'icon' => 'trash', 'label' => __('app.nav.trash')] : null,
        $user->is_super_admin ? ['route' => 'admin.settings', 'match' => 'admin.settings*', 'icon' => 'settings', 'label' => __('app.nav.settings')] : null,
        ['route' => 'profile.edit', 'match' => 'profile.*', 'icon' => 'user', 'label' => __('app.nav.profile')],
    ]) : [];
@endphp
<div class="shell @if($showNav) has-nav @endif">
<header class="topbar">
    <div class="topbar-inner">
        <a class="brand" href="{{ $user ? route('dashboard') : url('/') }}"><x-icon name="book" />{{ config('app.name') }}</a>
        @if ($user)
            <input type="checkbox" id="nav-toggle" class="nav-toggle" aria-label="{{ __('ui.menu') }}">
            <label for="nav-toggle" class="nav-burger" aria-hidden="true"><x-icon name="menu" /></label>
            <div class="nav-panel">
                <nav class="nav-links" aria-label="{{ __('ui.menu') }}">
                    @foreach ($links as $l)
                        <a href="{{ route($l['route']) }}" @if(request()->routeIs($l['match'])) aria-current="page" @endif><x-icon name="{{ $l['icon'] }}" />{{ $l['label'] }}</a>
                    @endforeach
                </nav>
                <div class="nav-user">
                    <span class="who"><span class="avatar">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>{{ $user->name }}</span>
                    <form method="post" action="{{ route('logout') }}">@csrf<button class="secondary small" type="submit"><x-icon name="logout" />{{ __('app.nav.logout') }}</button></form>
                </div>
            </div>
        @else
            <div class="lang" aria-label="{{ __('app.profile.locale') }}">
                @foreach (config('biblioteca.locales') as $code => $name)
                    <a href="{{ route('locale', $code) }}" title="{{ $name }}" @if(app()->getLocale() === $code) aria-current="true" @endif>{{ strtoupper($code) }}</a>
                @endforeach
            </div>
        @endif
    </div>
</header>
<main class="@yield('class')">
    @if (session('status'))<div class="flash ok" role="status"><x-icon name="check" /><div>{{ session('status') }}</div></div>@endif
    @if (session('warning'))<div class="flash warn" role="alert"><x-icon name="alert" /><div>{{ session('warning') }}</div></div>@endif
    @yield('content')
</main>
<dialog id="modal" class="modal" aria-label="{{ __('ui.details') }}"><div id="modal-body"></div></dialog>
<script src="{{ asset('js/modal.js') }}?v={{ @filemtime(public_path('js/modal.js')) }}" defer></script>
<script src="{{ asset('js/copy-form.js') }}?v={{ @filemtime(public_path('js/copy-form.js')) }}" defer></script>
</div>
</body>
</html>
