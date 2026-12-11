@extends('layouts.app')
@section('title', __('app.twofactor.setup_title'))
@section('bare', '1')
@section('content')
<h1>{{ __('app.twofactor.setup_title') }}</h1>
<div class="card">
    <p>{{ __('app.twofactor.setup_help') }}</p>
    <div class="qr">{!! $qr !!}</div>
    <p>{{ __('app.twofactor.manual') }} <span class="secret">{{ $secret }}</span></p>
    <form method="post" action="{{ route('2fa.confirm') }}">
        @csrf
        <x-field name="code" :label="__('app.twofactor.code')" autocomplete="one-time-code" inputmode="numeric" required />
        <button type="submit">{{ __('app.twofactor.enable') }}</button>
    </form>
</div>
@endsection
