@extends('layouts.app')
@section('title', __('app.nav.home'))
@section('content')
<x-page-header :title="__('app.dashboard.hello', ['name' => auth()->user()->name])" />
<h2>{{ __('app.dashboard.libraries') }}</h2>
@if ($libraries->isEmpty())
    <div class="card"><x-empty icon="library">{{ __('app.dashboard.none') }}</x-empty></div>
@else
    <div class="tiles">
        @foreach ($libraries as $library)
            <a class="tile" href="{{ route('libraries.show', $library) }}">
                <span class="tile-icon"><x-icon name="book" /></span>
                <strong>{{ $library->name }}</strong>
                <span><span class="badge accent">{{ \App\Enums\LibraryRole::from($library->pivot->role)->label() }}</span></span>
            </a>
        @endforeach
    </div>
@endif
@endsection
