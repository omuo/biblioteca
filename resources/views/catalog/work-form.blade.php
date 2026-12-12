@extends('layouts.app')
@section('title', $work->exists ? __('catalog.edit_work') : __('catalog.add'))
@section('content')
<x-page-header :title="$work->exists ? __('catalog.edit_work') : __('catalog.add')" />
<form class="card" method="post" enctype="multipart/form-data" action="{{ $work->exists ? route('works.update', [$library, $work]) : route('works.store', $library) }}">
    @csrf @if($work->exists) @method('PUT') @endif
    <div class="form-grid">
        <div class="full"><x-field name="title" :label="__('catalog.work_title')" :value="$work->title" required maxlength="255" /></div>
        <div><x-field name="subtitle" :label="__('catalog.subtitle')" :value="$work->subtitle" /></div>
        <div><x-field name="original_title" :label="__('catalog.original_title')" :value="$work->original_title" /></div>
        <div><x-field name="series" :label="__('catalog.series')" :value="$work->series" /></div>
        <div><x-field name="series_volume" :label="__('catalog.series_volume')" :value="$work->series_volume" /></div>
        <div><x-field name="language" :label="__('catalog.language')" :value="$work->language" :hint="__('catalog.language_hint')" maxlength="10" /></div>
    </div>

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
    <x-field name="tags" :label="__('catalog.tags')" :value="$tagsText" :hint="__('catalog.tags_hint')" />
    <label for="summary">{{ __('catalog.summary') }}</label>
    <textarea id="summary" name="summary" rows="4" maxlength="10000">{{ old('summary', $work->summary) }}</textarea>

    @if ($withEdition)
        <h2 class="section-title">{{ __('catalog.first_edition') }}</h2>
        <p class="muted">{{ __('catalog.first_edition_help') }}</p>
        @include('catalog._edition-fields', ['edition' => new \App\Models\Edition])
        <label class="check"><input type="checkbox" name="add_copy" value="1" @checked(old('add_copy', true))> {{ __('catalog.i_have_copy') }}</label>
        <div class="form-grid">
            <div><label for="location_id">{{ __('catalog.location') }}</label>
                <select id="location_id" name="location_id"><option value="">{{ __('catalog.no_location') }}</option>@foreach ($locations as $lid => $path)<option value="{{ $lid }}" @selected(old('location_id') == $lid)>{{ $path }}</option>@endforeach</select></div>
            <div><label for="condition">{{ __('catalog.condition') }}</label>
                <select id="condition" name="condition">@foreach (\App\Models\Copy::CONDITIONS as $k)<option value="{{ $k }}" @selected(old('condition', 'good') === $k)>{{ __('catalog.conditions.'.$k) }}</option>@endforeach</select></div>
        </div>
    @endif
    <div class="form-actions"><button type="submit">{{ __('app.save') }}</button><a class="btn secondary" href="{{ $work->exists ? route('works.show', [$library, $work]) : route('works.index', $library) }}">{{ __('catalog.cancel') }}</a></div>
</form>
@endsection
