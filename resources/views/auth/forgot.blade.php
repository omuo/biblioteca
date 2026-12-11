@extends('layouts.app')
@section('title', __('app.password.forgot_title'))
@section('class', 'narrow')
@section('content')
<h1>{{ __('app.password.forgot_title') }}</h1>
<form method="post" action="{{ route('password.email') }}" class="card">
    @csrf
    <p>{{ __('app.password.forgot_help') }}</p>
    <x-field name="email" type="email" :label="__('app.fields.email')" required />
    <button type="submit">{{ __('app.password.send_link') }}</button>
</form>
@endsection
