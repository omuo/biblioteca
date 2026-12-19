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
            <input type="hidden" name="rows[{{ $i }}][source]" value="{{ $r['source'] ?? '' }}">
            <label class="check"><input type="checkbox" name="rows[{{ $i }}][include]" value="1" checked>
                <strong>{{ $r['isbn'] !== '' ? 'ISBN '.$r['isbn'] : __('catalog.no_isbn') }}</strong>
                @if ($r['status'] === 'found')<span class="badge ok">{{ __('catalog.found_in', ['source' => $r['source']]) }}</span>@else<span class="badge warn">{{ __('catalog.not_found') }}</span>@endif
            </label>
            @if ($r['status'] === 'found')
                @php
                    $cands = $r['candidates'] ?? [];
                    $fields = [
                        'title' => ['catalog.work_title', 'full'], 'subtitle' => ['catalog.subtitle', ''], 'original_title' => ['catalog.original_title', ''],
                        'authors' => ['catalog.authors_comma', ''], 'series' => ['catalog.series', ''],
                        'publisher' => ['catalog.publisher', ''], 'place' => ['catalog.place', ''], 'published' => ['catalog.published', ''],
                        'edition_number' => ['catalog.edition_number', ''], 'pages' => ['catalog.pages', ''], 'language' => ['catalog.language', ''],
                        'genre' => ['catalog.genre', ''], 'dewey' => ['catalog.dewey', ''], 'udc' => ['catalog.udc', ''],
                        'subjects' => ['catalog.subjects', 'full'], 'binding' => ['catalog.binding', ''], 'dimensions' => ['catalog.dimensions', ''],
                        'illustrations' => ['catalog.illustrations', ''], 'weight_g' => ['catalog.weight', ''], 'oclc' => ['OCLC', ''],
                        'signature' => ['catalog.signature', ''], 'lccn' => ['LCCN', ''], 'legal_deposit' => ['catalog.legal_deposit', ''], 'url' => ['catalog.url', 'full'],
                    ];
                @endphp
                <div class="lookup" data-candidates='@json($cands)'>
                    <div class="lookup-sources">
                        <span class="muted">{{ __('catalog.lookup_sources') }}</span>
                        @foreach ($r['notes_src'] ?? [] as $src => $n)<span class="badge {{ $n === 'ok' ? 'ok' : 'off' }}" title="{{ $n }}">{{ $src }}: {{ $n === 'ok' ? '✓' : '—' }}</span>@endforeach
                        @if (count($cands) > 1)
                            <span class="muted">· {{ __('catalog.use_all_from') }}</span>
                            @foreach ($cands as $ci => $c)<button type="button" class="chip" data-use-source="{{ $ci }}">{{ $c['source'] }}</button>@endforeach
                        @endif
                    </div>
                    <div class="lookup-body">
                        <div class="lookup-cover">
                            <strong>{{ __('catalog.cover') }}</strong>
                            <div class="cover-gallery">
                                @foreach ($r['covers'] ?? [] as $ci => $url)
                                <label class="cover-opt"><input type="radio" name="rows[{{ $i }}][cover_url]" value="{{ $url }}" @checked($url === ($r['cover_url'] ?? null))><img src="{{ $url }}" alt="" loading="lazy" referrerpolicy="no-referrer"></label>
                                @endforeach
                                <label class="cover-opt none"><input type="radio" name="rows[{{ $i }}][cover_url]" value="" @checked(empty($r['cover_url']))><span>{{ __('catalog.no_cover') }}</span></label>
                            </div>
                        </div>
                        <div class="form-grid lookup-fields">
                            @foreach ($fields as $f => [$label, $cls])
                            <div class="{{ $cls }}"><label>{{ str_contains($label, '.') ? __($label) : $label }}@if ($f === 'language')<select data-field="language" name="rows[{{ $i }}][language]"><option value="">—</option>@foreach (\App\Support\Languages::options($r['language'] ?? null) as $code => $name)<option value="{{ $code }}" @selected(($r['language'] ?? '') === $code)>{{ $name }}</option>@endforeach</select>@else<input type="text" data-field="{{ $f }}" @if ($f === 'authors' && ! empty($r['author_sort_first'])) data-sort="{{ $r['author_sort_first'] }}" @endif name="rows[{{ $i }}][{{ $f }}]" value="{{ $r[$f] ?? '' }}">@endif</label><div class="alts" data-alts="{{ $f }}"></div></div>
                            @endforeach
                            <div class="full unesco" data-search="{{ route('subjects.unesco', $library) }}" data-add="{{ route('subjects.unesco.add', $library) }}" data-token="{{ csrf_token() }}" data-error="{{ __('catalog.unesco_error') }}">
                                <label>{{ __('catalog.unesco_search') }}<input type="search" autocomplete="off" maxlength="100" placeholder="{{ __('catalog.unesco_placeholder') }}" data-unesco-input></label>
                                <div class="chips" data-unesco-results></div>
                            </div>
                            <div class="full"><label>{{ __('catalog.summary') }}<textarea data-field="summary" name="rows[{{ $i }}][summary]" rows="4">{{ $r['summary'] ?? '' }}</textarea></label><div class="alts" data-alts="summary"></div></div>
                            <div class="full"><label>{{ __('catalog.contents') }}<textarea data-field="contents" name="rows[{{ $i }}][contents]" rows="2">{{ $r['contents'] ?? '' }}</textarea></label></div>
                        </div>
                    </div>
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
<script src="{{ asset('js/lookup.js') }}?v={{ @filemtime(public_path('js/lookup.js')) }}" defer></script>
<script src="{{ asset('js/unesco.js') }}?v={{ @filemtime(public_path('js/unesco.js')) }}" defer></script>
@endsection
