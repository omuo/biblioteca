@extends('layouts.app')
@section('title', __('app.users.new'))
@section('class', 'narrow')
@section('content')
<h1>{{ __('app.users.new') }}</h1>
<form method="post" action="{{ route('admin.users.store') }}" class="card">
    @csrf
    <x-field name="name" :label="__('app.fields.name')" required />
    <x-field name="username" :label="__('app.fields.username')" :hint="__('app.fields.username_hint')" required />
    <x-field name="email" type="email" :label="__('app.fields.email')" required />
    <label for="locale">{{ __('app.profile.locale') }}</label>
    <select name="locale" id="locale">@foreach (config('biblioteca.locales') as $c => $n)<option value="{{ $c }}">{{ $n }}</option>@endforeach</select>
    <x-check name="is_super_admin" :label="__('app.roles.super_admin')" />
    <x-check name="invite" :label="__('app.users.invite')" />
    <x-field name="password" type="password" :label="__('app.users.temp_password')" :hint="__('app.users.temp_password_help')" autocomplete="new-password" />
    <button type="submit">{{ __('app.save') }}</button>
</form>
@endsection
