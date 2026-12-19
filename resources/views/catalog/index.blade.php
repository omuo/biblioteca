@extends('layouts.app')
@section('title', __('catalog.title'))
@section('content')
<x-page-header :title="$library->name">
    <x-slot:actions>
        @if ($canEdit)<a class="btn" href="{{ route('works.create', $library) }}"><x-icon name="plus" />{{ __('catalog.add') }}</a>@endif
        <a class="btn secondary" href="{{ route('loans.index', $library) }}">{{ __('loans.title') }}</a>
        <a class="btn secondary" href="{{ route('readings.index', $library) }}">{{ __('readings.title') }}</a>
        <details class="more">
            <summary class="btn secondary">{{ __('ui.more') }}</summary>
            <div class="more-menu">
                @if ($canEdit)<a href="{{ route('works.create', [$library, 'tipo' => 'magazine']) }}">{{ __('catalog.add_magazine') }}</a><a href="{{ route('works.create', [$library, 'tipo' => 'map']) }}">{{ __('catalog.add_map') }}</a><a href="{{ route('import', $library) }}">{{ __('catalog.import_link') }}</a>@endif
                <a href="{{ route('organize', $library) }}">{{ __('catalog.organize') }}</a>
                @if ($canEdit)<a href="{{ route('catalog.trash', $library) }}">{{ __('app.nav.trash') }}</a>@endif
                <a href="{{ route('labels', $library) }}">{{ __('catalog.print_labels') }}</a>
                @if ($canEdit)<form method="post" action="{{ route('labels.fill', $library) }}">@csrf<button type="submit" class="linklike">{{ __('catalog.fill_signatures') }}</button></form>@endif
                <a href="{{ route('export', $library) }}">{{ __('catalog.export_link') }}</a>
            </div>
        </details>
    </x-slot:actions>
</x-page-header>
@include('libraries._tabs', ['library' => $library, 'active' => 'catalog'])

<div class="chips" aria-label="{{ __('catalog.kind') }}">
    <a href="{{ route('works.index', array_merge(['library' => $library], request()->except('tipo', 'page'))) }}" @class(['on' => ! $kind])>{{ __('catalog.all_kinds') }}</a>
    @foreach (\App\Models\Work::KINDS as $k)<a href="{{ route('works.index', array_merge(['library' => $library], request()->except('tipo', 'page'), ['tipo' => $k])) }}" @class(['on' => $kind === $k])>{{ __('catalog.kinds.'.$k) }}</a>@endforeach
</div>
<form method="get" class="card filters">
    <input type="hidden" name="tipo" value="{{ $kind }}">
    <div class="toolbar">
        <div class="search"><x-icon name="search" /><input type="search" name="q" value="{{ $q }}" placeholder="{{ __('catalog.search_placeholder') }}" aria-label="{{ __('app.search') }}"></div>
        <button type="submit">{{ __('app.search') }}</button>
    </div>
    <div class="filter-row">
        <div><label for="category">{{ __('catalog.categories') }}</label>
            <select name="category" id="category"><option value="">{{ __('catalog.all') }}</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
        <div><label for="tag">{{ __('catalog.tags') }}</label>
            <select name="tag" id="tag"><option value="">{{ __('catalog.all') }}</option>@foreach ($tags as $t)<option value="{{ $t->id }}" @selected(request('tag') == $t->id)>{{ $t->name }}</option>@endforeach</select></div>
        @if ($subjects->isNotEmpty())<div><label for="subject">{{ __('catalog.subjects') }}</label>
            <select name="subject" id="subject"><option value="">{{ __('catalog.all') }}</option>@foreach ($subjects as $t)<option value="{{ $t->id }}" @selected(request('subject') == $t->id)>{{ $t->name }}</option>@endforeach</select></div>@endif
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
    @php
        $keep = request()->except('vista', 'orden', 'por_pagina', 'cols', 'page');
        $viewUrl = fn ($v) => route('works.index', array_merge(['library' => $library], $keep, ['vista' => $v, 'orden' => $sort, 'por_pagina' => $perPage]));
    @endphp
    <form method="get" class="view-bar" aria-label="{{ __('catalog.view.label') }}">
        @foreach ($keep as $k => $v)@if (is_scalar($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
        <input type="hidden" name="vista" value="{{ $view }}">
        <div class="seg" role="group">
            @foreach (\App\Support\CatalogColumns::VIEWS as $v)<a href="{{ $viewUrl($v) }}" @class(['on' => $view === $v]) @if ($view === $v) aria-current="true" @endif>{{ __('catalog.view.'.$v) }}</a>@endforeach
        </div>
        <label>{{ __('catalog.view.sort') }}
            <select name="orden" onchange="this.form.submit()">@foreach (\App\Support\CatalogColumns::SORTS as $o)<option value="{{ $o }}" @selected($sort === $o)>{{ __('catalog.view.sorts.'.$o) }}</option>@endforeach</select></label>
        <label>{{ __('catalog.view.per_page') }}
            <select name="por_pagina" onchange="this.form.submit()">@foreach ([24, 48, 100] as $n)<option value="{{ $n }}" @selected($perPage === $n)>{{ $n }}</option>@endforeach</select></label>
        @if ($view === 'tabla')
        <details class="more cols-menu">
            <summary class="btn secondary">{{ __('catalog.view.columns') }}</summary>
            <div class="more-menu cols-list">
                @foreach (array_keys(\App\Support\CatalogColumns::ALL) as $c)<label class="check"><input type="checkbox" name="cols[]" value="{{ $c }}" @checked(in_array($c, $cols))> {{ __('catalog.cols.'.$c) }}</label>@endforeach
                <button type="submit">{{ __('catalog.view.apply') }}</button>
            </div>
        </details>
        @endif
        <noscript><button type="submit">{{ __('catalog.view.apply') }}</button></noscript>
    </form>

    @if ($view === 'portadas')
    <div class="book-list">
        @foreach ($works as $w)
            @php $cover = $w->editions->first(fn ($e) => $e->cover_path); $copies = $w->editions->sum('copies_count'); @endphp
            <a class="book" href="{{ route('works.show', [$library, $w]) }}">
                @if ($cover)<img src="{{ route('editions.cover', [$library, $cover]) }}" alt="" loading="lazy">@else<span class="no-cover c{{ crc32($w->title) % 6 }}"><x-icon name="{{ $w->kind === 'map' ? 'map' : 'book' }}" /><span>{{ $w->title }}</span></span>@endif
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
    @elseif ($view === 'lista')
    <div class="card row-list">
        @foreach ($works as $w)
            @php $cover = $w->editions->first(fn ($e) => $e->cover_path); $main = $w->editions->first(); $copies = $w->editions->sum('copies_count'); @endphp
            <a class="row-item" href="{{ route('works.show', [$library, $w]) }}">
                @if ($cover)<img src="{{ route('editions.cover', [$library, $cover]) }}" alt="" loading="lazy">@else<span class="no-cover c{{ crc32($w->title) % 6 }}"><x-icon name="{{ $w->kind === 'map' ? 'map' : 'book' }}" /></span>@endif
                <span class="row-main">
                    <strong>{{ $w->title }}</strong>
                    <span class="muted">{{ $w->creditLine() ?: '—' }}</span>
                </span>
                <span class="row-meta muted">{{ collect([$main?->publisher, $main?->published])->filter()->implode(' · ') }}</span>
                <span class="row-badges">
                    @if ($w->kind !== 'book')<span class="badge accent">{{ __('catalog.kinds.'.$w->kind) }}</span>@endif
                    @if ($w->pending)<span class="badge warn">{{ __('catalog.pending') }}</span>@endif
                    <span class="badge">{{ trans_choice('catalog.copies_n', $copies, ['n' => $copies]) }}</span>
                </span>
            </a>
        @endforeach
    </div>
    @else
    <div class="card table-wrap"><table class="cat-table">
        <thead><tr><th>{{ __('catalog.work_title') }}</th>@foreach ($cols as $c)<th>{{ __('catalog.cols.'.$c) }}</th>@endforeach</tr></thead>
        <tbody>
        @foreach ($works as $w)
            @php
                $main = $w->editions->first();
                $copyList = $w->editions->flatMap->copies;
            @endphp
            <tr>
                <td class="t-title"><a href="{{ route('works.show', [$library, $w]) }}">{{ $w->title }}</a>@if ($w->pending) <span class="badge warn">{{ __('catalog.pending') }}</span>@endif</td>
                @foreach ($cols as $c)
                    <td>{{ match ($c) {
                        'kind' => __('catalog.kinds.'.$w->kind),
                        'author' => $w->creditLine(),
                        'publisher' => $w->editions->pluck('publisher')->filter()->unique()->implode(', '),
                        'published' => $w->editions->pluck('published')->filter()->unique()->implode(', '),
                        'isbn' => $w->editions->pluck('isbn')->filter()->implode(', '),
                        'language' => $w->language ? \App\Support\Languages::name($w->language) : '',
                        'pages' => $main?->pages,
                        'series' => trim($w->series.($w->series_volume ? ' · '.$w->series_volume : '')),
                        'dewey' => $w->dewey, 'udc' => $w->udc, 'genre' => $w->genre,
                        'categories' => $w->categories->pluck('name')->implode(', '),
                        'subjects' => $w->subjects->pluck('name')->implode(', '),
                        'tags' => $w->tags->pluck('name')->implode(', '),
                        'signature' => $copyList->pluck('signature')->filter()->unique()->implode(', '),
                        'location' => $copyList->map(fn ($x) => $x->location?->name)->filter()->unique()->implode(', '),
                        'copies' => $copyList->count(),
                        'first_published' => $w->first_published,
                        'country' => $w->country,
                        default => '',
                    } ?: '—' }}</td>
                @endforeach
            </tr>
        @endforeach
        </tbody>
    </table></div>
    @endif
    {{ $works->links() }}
@endif
@endsection
