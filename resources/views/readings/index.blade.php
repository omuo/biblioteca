@extends('layouts.app')
@section('title', __('readings.title'))
@section('content')
<p class="breadcrumb"><a href="{{ route('works.index', $library) }}">{{ $library->name }}</a></p>
<x-page-header :title="__('readings.title')">
    <x-slot:actions>
        <a class="btn {{ $status ? 'secondary' : '' }}" href="{{ route('readings.index', $library) }}">{{ __('catalog.all') }}</a>
        @foreach (\App\Models\Reading::STATUSES as $s)
            <a class="btn {{ $status === $s ? '' : 'secondary' }}" href="{{ route('readings.index', [$library, 'estado' => $s]) }}">{{ __('readings.statuses.'.$s) }} ({{ $counts[$s] ?? 0 }})</a>
        @endforeach
    </x-slot:actions>
</x-page-header>
<p class="muted">{{ __('readings.private') }}</p>
<div class="card">
@forelse ($readings as $r)
    <div class="list-row">
        <div>
            <strong><a href="{{ route('works.show', [$library, $r->work]) }}">{{ $r->work->title }}</a></strong>
            <span class="badge accent">{{ __('readings.statuses.'.$r->status) }}</span>
            @if ($r->rating)<span class="muted">{{ str_repeat('★', $r->rating) }}</span>@endif
            <div class="muted">{{ $r->work->contributions->pluck('person.name')->implode(', ') }}
                @if ($r->started_on) · {{ $r->started_on->format('d/m/Y') }}@endif @if ($r->finished_on) → {{ $r->finished_on->format('d/m/Y') }}@endif</div>
            @if ($r->notes)<div class="muted">{{ \Illuminate\Support\Str::limit($r->notes, 160) }}</div>@endif
        </div>
    </div>
@empty
    <x-empty icon="book">{{ __('readings.none') }}</x-empty>
@endforelse
</div>
{{ $readings->links() }}
@endsection
