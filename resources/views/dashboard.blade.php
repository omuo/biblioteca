@extends('layouts.app')
@section('title', __('app.nav.home'))
@section('content')
<h1>{{ __('app.dashboard.hello', ['name' => auth()->user()->name]) }}</h1>
<div class="card">
    <h2>{{ __('app.dashboard.libraries') }}</h2>
    @forelse ($libraries as $library)
        <p><a href="{{ route('libraries.show', $library) }}">{{ $library->name }}</a> <span class="badge">{{ \App\Enums\LibraryRole::from($library->pivot->role)->label() }}</span></p>
    @empty
        <p class="muted">{{ __('app.dashboard.none') }}</p>
    @endforelse
</div>
@endsection
