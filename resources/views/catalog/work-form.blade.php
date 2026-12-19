@extends('layouts.app')
@php $mag = $work->kind === 'magazine'; $map = $work->kind === 'map'; @endphp
@section('title', $work->exists ? ($mag ? __('catalog.edit_magazine') : ($map ? __('catalog.edit_map') : __('catalog.edit_work'))) : ($mag ? __('catalog.add_magazine') : ($map ? __('catalog.add_map') : __('catalog.add'))))
@section('content')
<x-page-header :title="$work->exists ? ($mag ? __('catalog.edit_magazine') : ($map ? __('catalog.edit_map') : __('catalog.edit_work'))) : ($mag ? __('catalog.add_magazine') : ($map ? __('catalog.add_map') : __('catalog.add')))" />
<form class="card" method="post" enctype="multipart/form-data" action="{{ $work->exists ? route('works.update', [$library, $work]) : route('works.store', $library) }}">
    @csrf @if($work->exists) @method('PUT') @else <input type="hidden" name="kind" value="{{ $work->kind }}"> @endif
    <div class="form-grid">
        <div class="full"><x-field name="title" :label="$mag ? __('catalog.magazine_title') : ($map ? __('catalog.map_title') : __('catalog.work_title'))" :value="$work->title" required maxlength="255" /></div>
        <div><x-field name="subtitle" :label="__('catalog.subtitle')" :value="$work->subtitle" /></div>
        @if ($mag)
        <div><x-field name="issn" label="ISSN" :value="$work->issn" :hint="__('catalog.issn_hint')" maxlength="9" /></div>
        @elseif ($map)
        @else
        <div><x-field name="original_title" :label="__('catalog.original_title')" :value="$work->original_title" /></div>
        <div><x-field name="series" :label="__('catalog.series')" :value="$work->series" /></div>
        <div><x-field name="series_volume" :label="__('catalog.series_volume')" :value="$work->series_volume" /></div>
        @endif
        <div><label for="language">{{ __('catalog.language') }}</label>
            <select id="language" name="language"><option value="">—</option>@foreach (\App\Support\Languages::options(old('language', $work->language)) as $code => $lname)<option value="{{ $code }}" @selected(\App\Support\Languages::normalize(old('language', $work->language)) === $code)>{{ $lname }}</option>@endforeach</select></div>
        @if (! $mag && ! $map)
        <div><label for="original_language">{{ __('catalog.original_language') }}</label>
            <select id="original_language" name="original_language"><option value="">—</option>@foreach (\App\Support\Languages::options(old('original_language', $work->original_language)) as $code => $lname)<option value="{{ $code }}" @selected(\App\Support\Languages::normalize(old('original_language', $work->original_language)) === $code)>{{ $lname }}</option>@endforeach</select></div>
        <div><x-field name="first_published" :label="__('catalog.first_published')" :value="$work->first_published" :hint="__('catalog.first_published_hint')" maxlength="20" /></div>
        @endif
        @if (! $mag && ! $map)<div><x-field name="country" :label="__('catalog.country')" :value="$work->country" maxlength="60" /></div>@endif
        <div><x-field name="audience" :label="__('catalog.audience')" :value="$work->audience" :hint="__('catalog.audience_hint')" maxlength="60" /></div>
        <div><x-field name="genre" :label="__('catalog.genre')" :value="$work->genre" :hint="__('catalog.genre_hint')" maxlength="100" list="genres" /></div>
    </div>
    <datalist id="genres">@foreach (__('catalog.genre_suggestions') as $g)<option value="{{ $g }}">@endforeach</datalist>

    <h2 class="section-title">{{ __('catalog.contributors') }}</h2>
    <datalist id="people">@foreach ($people as $p)<option value="{{ $p }}">@endforeach</datalist>
    @php $rows = array_values($rows); $rows[] = ['name' => '', 'role' => 'author']; $rows[] = ['name' => '', 'role' => 'author']; @endphp
    @foreach ($rows as $i => $r)
        <div class="contrib-row">
            <input type="text" name="contributors[{{ $i }}][name]" list="people" value="{{ $r['name'] ?? '' }}" placeholder="{{ __('catalog.person_name') }}" aria-label="{{ __('catalog.person_name') }}" maxlength="255">
            <select name="contributors[{{ $i }}][role]" aria-label="{{ __('catalog.role') }}">@foreach (\App\Enums\ContributorRole::options() as $k => $l)<option value="{{ $k }}" @selected(($r['role'] ?? 'author') === $k)>{{ $l }}</option>@endforeach</select>
        </div>
    @endforeach
    <div class="hint">{{ __('catalog.contributors_hint') }}</div>

    <h2 class="section-title">{{ __('catalog.classification') }}</h2>
    @if ($categories->isNotEmpty())
        <div class="checks">@foreach ($categories as $c)<label class="check"><input type="checkbox" name="categories[]" value="{{ $c->id }}" @checked(in_array($c->id, array_map('intval', (array) $selectedCategories)))> {{ $c->name }}</label>@endforeach</div>
    @else
        <p class="muted">{{ __('catalog.no_categories') }}</p>
    @endif
    <div class="form-grid">
        <div><x-field name="dewey" :label="__('catalog.dewey')" :value="$work->dewey" :hint="__('catalog.dewey_hint')" maxlength="40" /></div>
        <div><x-field name="udc" :label="__('catalog.udc')" :value="$work->udc" :hint="__('catalog.udc_hint')" maxlength="60" /></div>
    </div>
    <x-field name="subjects" :label="__('catalog.subjects')" :value="$subjectsText" :hint="__('catalog.subjects_hint')" maxlength="2000" />
    <div class="unesco" data-search="{{ route('subjects.unesco', $library) }}" data-add="{{ route('subjects.unesco.add', $library) }}" data-token="{{ csrf_token() }}" data-target="subjects" data-error="{{ __('catalog.unesco_error') }}">
        <label>{{ __('catalog.unesco_search') }}<input type="search" autocomplete="off" maxlength="100" placeholder="{{ __('catalog.unesco_placeholder') }}" data-unesco-input></label>
        <p class="muted">{{ __('catalog.unesco_help') }}</p>
        <div class="chips" data-unesco-results></div>
    </div>
    <script src="{{ asset('js/unesco.js') }}?v={{ @filemtime(public_path('js/unesco.js')) }}" defer></script>
    <x-field name="tags" :label="__('catalog.tags')" :value="$tagsText" :hint="__('catalog.tags_hint')" />
    <label for="summary">{{ __('catalog.summary') }}</label>
    <textarea id="summary" name="summary" rows="4" maxlength="10000">{{ old('summary', $work->summary) }}</textarea>

    <label for="awards">{{ __('catalog.awards') }}</label>
    <textarea id="awards" name="awards" rows="2" maxlength="5000">{{ old('awards', $work->awards) }}</textarea>
    <label for="contents">{{ __('catalog.contents') }}</label>
    <textarea id="contents" name="contents" rows="3" maxlength="10000">{{ old('contents', $work->contents) }}</textarea>

    @if (! $withEdition && ($editEdition ?? false))
        <h2 class="section-title">{{ $mag ? __('catalog.main_issue') : ($map ? __('catalog.main_sheet') : __('catalog.main_edition')) }}</h2>
        @if (($editionCount ?? 0) > 1)<p class="muted">{{ __('catalog.main_edition_help') }}</p>@endif
        @include('catalog._edition-fields', ['edition' => $edition, 'kind' => $work->kind])
    @endif
    @if ($withEdition)
        <h2 class="section-title">{{ $mag ? __('catalog.first_issue') : ($map ? __('catalog.first_sheet') : __('catalog.first_edition')) }}</h2>
        <p class="muted">{{ $mag ? __('catalog.first_issue_help') : ($map ? __('catalog.first_sheet_help') : __('catalog.first_edition_help')) }}</p>
        @include('catalog._edition-fields', ['edition' => $edition ?? new \App\Models\Edition, 'kind' => $work->kind])
        <label class="check"><input type="checkbox" name="add_copy" value="1" @checked(old('add_copy', true))> {{ $mag ? __('catalog.i_have_issue') : ($map ? __('catalog.i_have_sheet') : __('catalog.i_have_copy')) }}</label>
        <div class="form-grid">
            <div><label for="location_id">{{ __('catalog.location') }}</label>
                <select id="location_id" name="location_id"><option value="">{{ __('catalog.no_location') }}</option>@foreach ($locations as $lid => $path)<option value="{{ $lid }}" @selected(old('location_id') == $lid)>{{ $path }}</option>@endforeach</select></div>
            <div><label for="condition">{{ __('catalog.condition') }}</label>
                <select id="condition" name="condition">@foreach (\App\Models\Copy::CONDITIONS as $k)<option value="{{ $k }}" @selected(old('condition', 'good') === $k)>{{ __('catalog.conditions.'.$k) }}</option>@endforeach</select></div>
        </div>
        <div class="form-grid">
            <div><x-field name="signature" :label="__('catalog.signature')" :value="old('signature')" :hint="__('catalog.signature_hint')" maxlength="60" /></div>
            <div><x-field name="inventory_number" :label="__('catalog.inventory_number')" :value="old('inventory_number')" maxlength="40" /></div>
            <div><label for="acquired_on">{{ __('catalog.acquired_on') }}</label><input type="date" id="acquired_on" name="acquired_on" value="{{ old('acquired_on') }}"></div>
            <div><x-field name="acquired_from" :label="__('catalog.acquired_from')" :value="old('acquired_from')" maxlength="255" /></div>
            <div><label for="acquisition_method">{{ __('catalog.acquisition_method') }}</label><select id="acquisition_method" name="acquisition_method"><option value="">—</option>@foreach (\App\Models\Copy::METHODS as $m)<option value="{{ $m }}" @selected(old('acquisition_method') === $m)>{{ __('catalog.methods.'.$m) }}</option>@endforeach</select></div>
            <div><x-field name="current_value" inputmode="decimal" :label="__('catalog.current_value')" :value="old('current_value')" /></div>
            <div><x-field name="price" inputmode="decimal" :label="__('catalog.price')" :value="old('price')" /></div>
            <div><x-field name="currency" :label="__('catalog.currency')" :value="old('currency', 'EUR')" maxlength="3" /></div>
        </div>
    @endif
    <div class="form-actions"><button type="submit">{{ __('app.save') }}</button><a class="btn secondary" href="{{ $work->exists ? route('works.show', [$library, $work]) : route('works.index', $library) }}">{{ __('catalog.cancel') }}</a></div>
</form>
@endsection
