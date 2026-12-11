@extends('layouts.app')
@section('title', __('app.twofactor.codes_title'))
@section('content')
<h1>{{ __('app.twofactor.codes_title') }}</h1>
<div class="card">
    <p>{{ __('app.twofactor.codes_help') }}</p>
    <ul class="codes">@foreach ($codes as $code)<li>{{ $code }}</li>@endforeach</ul>
    <a class="btn" href="{{ route('dashboard') }}">{{ __('app.twofactor.codes_saved') }}</a>
</div>
@endsection
