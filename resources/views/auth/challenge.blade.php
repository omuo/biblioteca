@extends('layouts.app')
@section('title', __('app.twofactor.title'))
@section('class', 'narrow')
@section('bare', '1')
@section('content')
<h1>{{ __('app.twofactor.title') }}</h1>
<form method="post" action="{{ route('2fa.verify') }}" class="card">
    @csrf
    <p>{{ __('app.twofactor.challenge_help') }}</p>
    <x-field name="code" :label="__('app.twofactor.code')" autocomplete="one-time-code" inputmode="numeric" required autofocus />
    <button type="submit">{{ __('app.twofactor.verify') }}</button>
</form>
@endsection
