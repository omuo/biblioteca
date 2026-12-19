@extends('layouts.app')
@section('title', __('catalog.preview_title'))
@section('content')
<p class="breadcrumb"><a href="{{ route('import', $library) }}">{{ __('catalog.import_title') }}</a></p>
<x-page-header :title="__('catalog.preview_title')" />
@if ($skipped)<div class="flash warn"><x-icon name="alert" /><div>{{ __('catalog.import_skipped', ['n' => $skipped]) }}</div></div>@endif
<p class="lead">{{ __('catalog.preview_help') }}</p>
<form method="post" action="{{ route('import.store', $library) }}">
    @csrf
    @foreach ($rows as $i => $r)
    <div class="card import-row">
        @if ($r['status'] === 'found' || $r['status'] === 'notfound')
            <input type="hidden" name="rows[{{ $i }}][isbn]" value="{{ $r['isbn'] }}">
            <input type="hidden" name="rows[{{ $i }}][status]" value="{{ $r['status'] }}">
            <label class="check"><input type="checkbox" name="rows[{{ $i }}][include]" value="1" checked>
                <strong>{{ $r['isbn'] !== '' ? 'ISBN '.$r['isbn'] : __('catalog.no_isbn') }}</strong>
                @if ($r['status'] === 'found')<span class="badge ok">{{ __('catalog.found_in', ['source' => $r['source']]) }}</span>@else<span class="badge warn">{{ __('catalog.not_found') }}</span>@endif
            </label>
            @if ($r['status'] === 'found')
                @foreach (['subtitle', 'summary', 'language', 'pages', 'cover_url', 'source', 'series', 'genre', 'place', 'edition_number', 'illustrations', 'dimensions'] as $f)<input type="hidden" name="rows[{{ $i }}][{{ $f }}]" value="{{ $r[$f] ?? '' }}">@endforeach
                <div class="form-grid">
                    <div class="full"><label>{{ __('catalog.work_title') }}<input type="text" name="rows[{{ $i }}][title]" value="{{ $r['title'] }}" maxlength="255"></label></div>
                    <div><label>{{ __('catalog.authors_comma') }}<input type="text" name="rows[{{ $i }}][authors]" value="{{ $r['authors'] }}"></label></div>
                    <div><label>{{ __('catalog.publisher') }}<input type="text" name="rows[{{ $i }}][publisher]" value="{{ $r['publisher'] ?? '' }}"></label></div>
                    <div><label>{{ __('catalog.dewey') }}<input type="text" name="rows[{{ $i }}][dewey]" value="{{ $r['dewey'] ?? '' }}" maxlength="40"></label></div>
                    <div><label>{{ __('catalog.udc') }}<input type="text" name="rows[{{ $i }}][udc]" value="{{ $r['udc'] ?? '' }}" maxlength="60"></label></div>
                    <div class="full"><label>{{ __('catalog.subjects') }}<input type="text" name="rows[{{ $i }}][subjects]" value="{{ $r['subjects'] ?? '' }}"></label></div>
                    <div><label>{{ __('catalog.published') }}<input type="text" name="rows[{{ $i }}][published]" value="{{ $r['published'] ?? '' }}" maxlength="20"></label></div>
                </div>
            @else
                <p class="muted">{{ __('catalog.not_found_help') }}</p>
                @if (! empty($r['notes']))<p class="hint">{{ __('catalog.lookup_notes') }} @foreach ($r['notes'] as $src => $n)<span class="badge">{{ $src }}: {{ $n }}</span> @endforeach</p>@endif
            @endif
        @elseif ($r['status'] === 'duplicate')
            <strong>ISBN {{ $r['isbn'] }}</strong> <span class="badge">{{ __('catalog.duplicate') }}</span>
            <p class="muted"><a href="{{ route('works.show', [$library, $r['work_id']]) }}">{{ $r['title'] }}</a> — {{ __('catalog.duplicate_help') }}</p>
        @else
            <strong>{{ $r['isbn'] }}</strong> <span class="badge off">{{ __('catalog.isbn_invalid') }}</span>
        @endif
    </div>
    @endforeach
    <div class="card">
        <label for="location_id">{{ __('catalog.copies_location') }}</label>
        <select id="location_id" name="location_id"><option value="">{{ __('catalog.no_location') }}</option>@foreach ($locations as $lid => $path)<option value="{{ $lid }}">{{ $path }}</option>@endforeach</select>
        <div class="form-actions"><button type="submit">{{ __('catalog.confirm_import') }}</button><a class="btn secondary" href="{{ route('import', $library) }}">{{ __('catalog.cancel') }}</a></div>
    </div>
</form>
@endsection
