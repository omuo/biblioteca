@extends('layouts.app')
@section('title', __('catalog.title'))
@section('content')
<x-page-header :title="$library->name">
    <x-slot:actions>
        @if ($canEdit)<a class="btn" href="{{ route('works.create', $library) }}"><x-icon name="plus" />{{ __('catalog.add') }}</a><a class="btn secondary" href="{{ route('works.create', [$library, 'tipo' => 'magazine']) }}">{{ __('catalog.add_magazine') }}</a><a class="btn secondary" href="{{ route('works.create', [$library, 'tipo' => 'map']) }}">{{ __('catalog.add_map') }}</a><a class="btn secondary" href="{{ route('import', $library) }}">{{ __('catalog.import_link') }}</a>@endif
        <a class="btn secondary" href="{{ route('loans.index', $library) }}">{{ __('loans.title') }}</a>
        <a class="btn secondary" href="{{ route('readings.index', $library) }}">{{ __('readings.title') }}</a>
        <a class="btn secondary" href="{{ route('organize', $library) }}">{{ __('catalog.organize') }}</a>
        @if ($canEdit)<a class="btn secondary" href="{{ route('catalog.trash', $library) }}">{{ __('app.nav.trash') }}</a>@endif
        <a class="btn secondary" href="{{ route('export', $library) }}">{{ __('catalog.export_link') }}</a>
        <a class="btn secondary" href="{{ route('libraries.show', $library) }}">{{ __('catalog.library_page') }}</a>
    </x-slot:actions>
</x-page-header>

<form method="get" class="card filters">
    <div class="toolbar">
        <div class="search"><x-icon name="search" /><input type="search" name="q" value="{{ $q }}" placeholder="{{ __('catalog.search_placeholder') }}" aria-label="{{ __('app.search') }}"></div>
        <button type="submit">{{ __('app.search') }}</button>
    </div>
    <div class="filter-row">
        <div><label for="tipo">{{ __('catalog.kind') }}</label>
            <select name="tipo" id="tipo"><option value="">{{ __('catalog.all_kinds') }}</option>@foreach (\App\Models\Work::KINDS as $k)<option value="{{ $k }}" @selected($kind === $k)>{{ __('catalog.kinds.'.$k) }}</option>@endforeach</select></div>
        <div><label for="category">{{ __('catalog.categories') }}</label>
            <select name="category" id="category"><option value="">{{ __('catalog.all') }}</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
        <div><label for="tag">{{ __('catalog.tags') }}</label>
            <select name="tag" id="tag"><option value="">{{ __('catalog.all') }}</option>@foreach ($tags as $t)<option value="{{ $t->id }}" @selected(request('tag') == $t->id)>{{ $t->name }}</option>@endforeach</select></div>
        <div><label for="location">{{ __('catalog.location') }}</label>
            <select name="location" id="location"><option value="">{{ __('catalog.all') }}</option>@foreach ($locations as $id => $path)<option value="{{ $id }}" @selected(request('location') == $id)>{{ $path }}</option>@endforeach</select></div>
    </div>
    <label class="check"><input type="checkbox" name="pending" value="1" @checked(request('pending'))> {{ __('catalog.only_pending') }}</label>
</form>

@if ($works->isEmpty())
    <div class="card"><x-empty icon="book">
        @if ($total === 0){{ __('catalog.empty') }}@else{{ __('catalog.no_results') }}@endif
        @if ($canEdit && $total === 0)<br><a class="btn" href="{{ route('works.create', $library) }}">{{ __('catalog.add') }}</a>@endif
    </x-empty></div>
@else
    <div class="book-list">
        @foreach ($works as $w)
            @php $cover = $w->editions->first(fn ($e) => $e->cover_path); $copies = $w->editions->sum('copies_count'); @endphp
            <a class="book" href="{{ route('works.show', [$library, $w]) }}">
                @if ($cover)<img src="{{ route('editions.cover', [$library, $cover]) }}" alt="" loading="lazy">@else<span class="no-cover"><x-icon name="book" /></span>@endif
                <span class="book-info">
                    <strong>{{ $w->title }}</strong>
                    @if ($w->creditLine())<span class="muted">{{ $w->creditLine() }}</span>@endif
                    <span>
                        @if ($w->kind !== 'book')<span class="badge accent">{{ __('catalog.kinds.'.$w->kind) }}</span>@endif
                        @if ($w->pending)<span class="badge warn">{{ __('catalog.pending') }}</span>@endif
                        <span class="badge">{{ trans_choice('catalog.copies_n', $copies, ['n' => $copies]) }}</span>
                    </span>
                </span>
            </a>
        @endforeach
    </div>
    {{ $works->links() }}
@endif
@endsection
