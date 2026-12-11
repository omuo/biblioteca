@extends('layouts.app')
@section('title', __('app.nav.profile'))
@section('content')
<h1>{{ __('app.nav.profile') }}</h1>
<form method="post" action="{{ route('profile.update') }}" class="card">
    @csrf @method('PUT')
    <x-field name="name" :label="__('app.fields.name')" :value="$user->name" required />
    <label>{{ __('app.fields.email') }}</label><div>{{ $user->email }}</div>
    <label for="locale">{{ __('app.profile.locale') }}</label>
    <select name="locale" id="locale">@foreach (config('biblioteca.locales') as $c => $n)<option value="{{ $c }}" @selected($user->locale === $c)>{{ $n }}</option>@endforeach</select>
    <button type="submit">{{ __('app.save') }}</button>
</form>
<div class="card">
    <h2>{{ __('app.profile.security') }}</h2>
    <p><a href="{{ route('profile.password') }}">{{ __('app.profile.change_password') }}</a></p>
    @if ($user->hasTotp())
        <p>{{ __('app.profile.totp_on') }} {{ __('app.profile.codes_left', ['n' => $codesLeft]) }}</p>
        <form method="post" action="{{ route('2fa.codes') }}">
            @csrf
            <x-field name="password" type="password" :label="__('app.profile.confirm_password')" autocomplete="current-password" required />
            <button type="submit" class="secondary">{{ __('app.profile.regenerate_codes') }}</button>
        </form>
    @else
        <p>{{ __('app.profile.totp_off') }} <a href="{{ route('2fa.setup') }}">{{ __('app.twofactor.enable') }}</a></p>
    @endif
</div>
@endsection
