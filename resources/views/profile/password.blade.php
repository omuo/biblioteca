@extends('layouts.app')
@section('title', __('app.profile.change_password'))
@section('class', 'narrow')
@section('content')
<h1>{{ __('app.profile.change_password') }}</h1>
<form method="post" action="{{ route('profile.password.update') }}" class="card">
    @csrf @method('PUT')
    <x-field name="current_password" type="password" :label="__('app.profile.current_password')" autocomplete="current-password" required />
    <x-field name="password" type="password" :label="__('app.fields.password')" :hint="__('app.password.rules', ['min' => config('biblioteca.password_min_length')])" autocomplete="new-password" required />
    <x-field name="password_confirmation" type="password" :label="__('app.fields.password_confirmation')" autocomplete="new-password" required />
    <button type="submit">{{ __('app.save') }}</button>
</form>
@endsection
