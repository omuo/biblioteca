@extends('layouts.app')
@section('title', __('app.login.title'))
@section('class', 'narrow')
@section('content')
<h1>{{ __('app.login.title') }}</h1>
<form method="post" action="{{ route('login') }}" class="card">
    @csrf
    <x-field name="email" type="email" :label="__('app.fields.email')" autocomplete="username" required />
    <x-field name="password" type="password" :label="__('app.fields.password')" autocomplete="current-password" required />
    <button type="submit">{{ __('app.login.submit') }}</button>
    <p><a href="{{ route('password.request') }}">{{ __('app.login.forgot') }}</a></p>
</form>
@endsection
