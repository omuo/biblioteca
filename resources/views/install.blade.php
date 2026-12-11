@extends('layouts.app')
@section('title', __('app.install.title'))
@section('content')
<h1>{{ __('app.install.title') }}</h1>
<div class="card">
    <h2>{{ __('app.install.requirements') }}</h2>
    <ul>
    @foreach ($checks as $name => $passed)
        <li class="{{ $passed ? 'ok-text' : 'bad-text' }}">{{ $passed ? '✓' : '✗' }} {{ $name }}</li>
    @endforeach
    </ul>
</div>
<form method="post" action="{{ route('install.store') }}" class="card">
    @csrf
    <h2>{{ __('app.install.site') }}</h2>
    <x-field name="app_url" type="url" :label="__('app.install.app_url')" :value="url('/')" required />
    <label for="locale">{{ __('app.profile.locale') }}</label>
    <select name="locale" id="locale">@foreach (config('biblioteca.locales') as $c => $n)<option value="{{ $c }}" @selected(old('locale', app()->getLocale()) === $c)>{{ $n }}</option>@endforeach</select>

    <h2>{{ __('app.install.database') }}</h2>
    <p class="muted">{{ __('app.install.database_help') }}</p>
    <x-field name="db_host" :label="__('app.install.db_host')" value="localhost" required />
    <x-field name="db_port" type="number" :label="__('app.install.db_port')" value="3306" required />
    <x-field name="db_database" :label="__('app.install.db_name')" required />
    <x-field name="db_username" :label="__('app.install.db_user')" required />
    <x-field name="db_password" type="password" :label="__('app.install.db_password')" autocomplete="off" />

    <h2>{{ __('app.install.admin') }}</h2>
    <x-field name="name" :label="__('app.fields.name')" required />
    <x-field name="username" :label="__('app.fields.username')" :hint="__('app.fields.username_hint')" required />
    <x-field name="email" type="email" :label="__('app.fields.email')" required />
    <x-field name="password" type="password" :label="__('app.fields.password')" :hint="__('app.password.rules', ['min' => config('biblioteca.password_min_length')])" autocomplete="new-password" required />
    <x-field name="password_confirmation" type="password" :label="__('app.fields.password_confirmation')" autocomplete="new-password" required />
    <button type="submit" @disabled(! $ok)>{{ __('app.install.submit') }}</button>
</form>
@endsection
