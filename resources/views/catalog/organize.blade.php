@extends('layouts.app')
@section('title', __('catalog.organize'))
@section('content')
<p class="breadcrumb"><a href="{{ route('works.index', $library) }}">{{ $library->name }}</a></p>
<x-page-header :title="__('catalog.organize')" />

<div class="card">
    <h2>{{ __('catalog.locations') }}</h2>
    <p class="muted">{{ __('catalog.locations_help') }}</p>
    @forelse ($locations as $id => $path)
        <div class="list-row">
            <div><strong>{{ $path }}</strong> <span class="badge">{{ trans_choice('catalog.copies_n', $counts[$id] ?? 0, ['n' => $counts[$id] ?? 0]) }}</span></div>
            @if ($canEdit)
            <details class="copy-edit"><summary class="btn small secondary">{{ __('app.edit') }}</summary>
                <form method="post" action="{{ route('locations.update', [$library, $id]) }}">@csrf @method('PUT')
                    <label>{{ __('app.fields.name') }}<input type="text" name="name" value="{{ last(explode(' › ', $path)) }}" required maxlength="255"></label>
                    <label>{{ __('catalog.inside') }}<select name="parent_id"><option value="">{{ __('catalog.top_level') }}</option>@foreach ($locations as $pid => $ppath)@if($pid != $id)<option value="{{ $pid }}" @selected(($parents[$id] ?? null) == $pid)>{{ $ppath }}</option>@endif @endforeach</select></label>
                    <div class="form-actions"><button type="submit">{{ __('app.save') }}</button></div>
                </form>
                <form method="post" action="{{ route('locations.destroy', [$library, $id]) }}">@csrf @method('DELETE')<button class="small outline-danger" type="submit">{{ __('app.delete') }}</button></form>
            </details>
            @endif
        </div>
    @empty
        <p class="muted">{{ __('catalog.no_locations') }}</p>
    @endforelse
    @error('parent_id')<div class="error">{{ $message }}</div>@enderror
    @if ($canEdit)
        <h2>{{ __('catalog.add_location') }}</h2>
        <form method="post" action="{{ route('locations.store', $library) }}" class="add-loc">
            @csrf
            <div><label for="loc-name">{{ __('app.fields.name') }}</label><input id="loc-name" type="text" name="name" required maxlength="255" placeholder="{{ __('catalog.location_example') }}"></div>
            <div><label for="loc-parent">{{ __('catalog.inside') }}</label><select id="loc-parent" name="parent_id"><option value="">{{ __('catalog.top_level') }}</option>@foreach ($locations as $pid => $ppath)<option value="{{ $pid }}">{{ $ppath }}</option>@endforeach</select></div>
            <button type="submit">{{ __('catalog.add_location') }}</button>
        </form>
    @endif
</div>

<div class="card">
    <h2>{{ __('catalog.categories') }}</h2>
    @forelse ($categories as $c)
        <div class="list-row">
            <div><strong>{{ $c->name }}</strong> <span class="badge">{{ $c->n }}</span></div>
            @if ($canEdit)<form method="post" action="{{ route('categories.destroy', [$library, $c]) }}">@csrf @method('DELETE')<button class="small outline-danger" type="submit">{{ __('app.delete') }}</button></form>@endif
        </div>
    @empty
        <p class="muted">{{ __('catalog.no_categories') }}</p>
    @endforelse
    @if ($canEdit)
        <h2>{{ __('catalog.add_category') }}</h2>
        <form method="post" action="{{ route('categories.store', $library) }}" class="add-loc">
            @csrf
            <div><label for="cat-name">{{ __('app.fields.name') }}</label><input id="cat-name" type="text" name="name" required maxlength="255"></div>
            <button type="submit">{{ __('catalog.add_category') }}</button>
        </form>
        @error('name')<div class="error">{{ $message }}</div>@enderror
    @endif
</div>
@endsection
