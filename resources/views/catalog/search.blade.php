@extends('layouts.app')
@section('title', __('catalog.search_title'))
@section('content')
<p class="breadcrumb"><a href="{{ route('works.index', $library) }}">{{ $library->name }}</a></p>
<x-page-header :title="__('catalog.search_title')" />
<p class="lead">{{ __('catalog.search_help') }}</p>
<form class="card" method="get" action="{{ route('search', $library) }}">
    <div class="form-grid">
        <div><x-field name="title" :label="__('catalog.work_title')" :value="$title" maxlength="200" /></div>
        <div><x-field name="author" :label="__('catalog.author')" :value="$author" maxlength="200" /></div>
    </div>
    <div class="form-actions"><button type="submit">{{ __('app.search') }}</button><a class="btn secondary" href="{{ route('import', $library) }}">{{ __('catalog.import_link') }}</a></div>
</form>
@if ($searched)
    @if ($results === [])
        <div class="card"><p class="muted">{{ __('catalog.no_results') }}</p></div>
    @else
        <div class="card">
        @foreach ($results as $r)
            @php $qs = array_filter(['prefill' => 1, 'title' => $r['title'], 'subtitle' => $r['subtitle'] ?? null, 'authors' => implode('|', $r['authors'] ?? []), 'publisher' => $r['publisher'] ?? null, 'published' => $r['published'] ?? null, 'pages' => $r['pages'] ?? null, 'isbn' => $r['isbn'] ?? null, 'language' => $r['language'] ?? null, 'summary' => \Illuminate\Support\Str::limit($r['summary'] ?? '', 1500, '')]); @endphp
            <div class="list-row">
                <div>
                    <strong>{{ $r['title'] }}</strong>@if (! empty($r['subtitle'])) <span class="muted">{{ $r['subtitle'] }}</span>@endif
                    <div class="muted">{{ implode(', ', $r['authors'] ?? []) }} · {{ $r['publisher'] ?? '—' }} · {{ $r['published'] ?? '—' }}@if (! empty($r['isbn'])) · ISBN {{ $r['isbn'] }}@endif</div>
                    <span class="badge">{{ $r['source'] }}</span>
                </div>
                <div class="row-actions"><a class="btn small" href="{{ route('works.create', $library) }}?{{ http_build_query($qs) }}">{{ __('catalog.use_data') }}</a></div>
            </div>
        @endforeach
        </div>
    @endif
    @if ($notes)<p class="muted">{{ __('catalog.lookup_notes') }} @foreach ($notes as $src => $n){{ $src }}: {{ $n }}@if (! $loop->last) · @endif @endforeach</p>@endif
@endif
@endsection
