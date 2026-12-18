@extends('layouts.app')
@section('title', __('app.nav.home'))
@section('content')
@php $first = $libraries->first(); @endphp
<section class="hero">
    <h1>{{ __('app.dashboard.hello', ['name' => auth()->user()->name]) }}</h1>
    @if ($first)
        <p>{{ __('app.dashboard.search_in', ['name' => $first->name]) }}</p>
        <form method="get" action="{{ route('works.index', $first) }}">
            <div class="search"><x-icon name="search" /><input type="search" name="q" placeholder="{{ __('catalog.search_placeholder') }}" aria-label="{{ __('app.search') }}"></div>
            <button type="submit">{{ __('app.search') }}</button>
        </form>
    @endif
</section>
@if ($first)
<div class="stats">
    <div class="stat"><x-icon name="book" /><div><b>{{ $stats['works'] }}</b><span>{{ __('app.dashboard.stat_works') }}</span></div></div>
    <div class="stat"><x-icon name="clock" /><div><b>{{ $stats['reading'] }}</b><span>{{ __('app.dashboard.stat_reading') }}</span></div></div>
    <div class="stat"><x-icon name="users" /><div><b>{{ $stats['loans'] }}</b><span>{{ __('app.dashboard.stat_loans') }}</span></div></div>
    <div class="stat"><x-icon name="map" /><div><b>{{ $stats['maps'] }}</b><span>{{ __('app.dashboard.stat_maps') }}</span></div></div>
</div>
@endif
<h2>{{ __('app.dashboard.libraries') }}</h2>
@if ($libraries->isEmpty())
    <div class="card"><x-empty icon="library">{{ __('app.dashboard.none') }}</x-empty></div>
@else
    <div class="tiles">
        @foreach ($libraries as $library)
            <a class="tile" href="{{ route('libraries.show', $library) }}">
                <span class="tile-icon"><x-icon name="book" /></span>
                <strong>{{ $library->name }}</strong>
                <span class="tile-meta">{{ trans_choice('app.dashboard.works_n', $counts[$library->id] ?? 0, ['n' => $counts[$library->id] ?? 0]) }}</span>
                <span><span class="badge accent">{{ \App\Enums\LibraryRole::from($library->pivot->role)->label() }}</span></span>
            </a>
        @endforeach
    </div>
@endif
@endsection
