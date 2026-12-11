@extends('layouts.app')
@section('title', __('app.password.reset_title'))
@section('class', 'narrow')
@section('content')
<h1>{{ __('app.password.reset_title') }}</h1>
<form method="post" action="{{ route('password.update') }}" class="card">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <x-field name="email" type="email" :label="__('app.fields.email')" :value="$email" required />
    <x-field name="password" type="password" :label="__('app.fields.password')" :hint="__('app.password.rules', ['min' => config('biblioteca.password_min_length')])" autocomplete="new-password" required />
    <x-field name="password_confirmation" type="password" :label="__('app.fields.password_confirmation')" autocomplete="new-password" required />
    <button type="submit">{{ __('app.password.reset_submit') }}</button>
</form>
@endsection
