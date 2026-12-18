@extends('layouts.app')
@section('title', __('catalog.import_title'))
@section('content')
<p class="breadcrumb"><a href="{{ route('works.index', $library) }}">{{ $library->name }}</a></p>
<x-page-header :title="__('catalog.import_title')" />
<p><a class="btn secondary" href="{{ route('search', $library) }}">{{ __('catalog.search_link') }}</a></p>
<p class="lead">{{ __('catalog.import_help', ['max' => $max]) }}</p>
<form class="card" method="post" action="{{ route('import.preview', $library) }}" id="isbn-form">
    @csrf
    <div id="scanner" class="scanner" hidden>
        <video id="scan-video" playsinline muted></video>
        <div class="muted" id="scan-status"></div>
        <button type="button" class="secondary small" id="scan-stop">{{ __('catalog.scan_stop') }}</button>
    </div>
    <label for="isbns">{{ __('catalog.isbn_list') }}</label>
    <textarea id="isbns" name="isbns" rows="6" required placeholder="978-84-376-0494-7&#10;9780306406157" inputmode="numeric">{{ old('isbns') }}</textarea>
    @error('isbns')<div class="error">{{ $message }}</div>@enderror
    <div class="hint">{{ __('catalog.isbn_list_hint') }}</div>
    <div class="form-actions">
        <button type="submit">{{ __('catalog.search_isbns') }}</button>
        <button type="button" class="secondary" id="scan-start" hidden data-unsupported="{{ __('catalog.scan_unsupported') }}" data-scanning="{{ __('catalog.scan_scanning') }}" data-added="{{ __('catalog.scan_added') }}" data-denied="{{ __('catalog.scan_denied') }}">{{ __('catalog.scan_start') }}</button>
    </div>
</form>
<script src="{{ asset('js/scan.js') }}?v=1" defer></script>
@endsection
