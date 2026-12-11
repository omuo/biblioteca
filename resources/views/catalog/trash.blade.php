@extends('layouts.app')
@section('title', __('app.nav.trash'))
@section('content')
<p class="breadcrumb"><a href="{{ route('works.index', $library) }}">{{ $library->name }}</a></p>
<x-page-header :title="__('app.nav.trash')" />
<div class="card">
    @forelse ($works as $w)
        <div class="list-row"><div><strong>{{ $w->title }}</strong> <span class="muted">{{ $w->deleted_at->format('d/m/Y H:i') }}</span></div>
            <form method="post" action="{{ route('catalog.trash.work', [$library, $w->id]) }}">@csrf<button class="small secondary" type="submit">{{ __('catalog.restore') }}</button></form></div>
    @empty
    @endforelse
    @foreach ($editions as $e)
        <div class="list-row"><div><strong>{{ $e->work->title }}</strong> · {{ $e->label() }} <span class="muted">{{ $e->deleted_at->format('d/m/Y H:i') }}</span></div>
            <form method="post" action="{{ route('catalog.trash.edition', [$library, $e->id]) }}">@csrf<button class="small secondary" type="submit">{{ __('catalog.restore') }}</button></form></div>
    @endforeach
    @if ($works->isEmpty() && $editions->isEmpty())<x-empty icon="inbox">{{ __('catalog.trash_empty') }}</x-empty>@endif
</div>
@endsection
