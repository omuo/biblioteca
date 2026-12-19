@extends('layouts.app')
@section('title', __('catalog.export_title'))
@section('content')
<p class="breadcrumb"><a href="{{ route('works.index', $library) }}">{{ $library->name }}</a></p>
<x-page-header :title="__('catalog.export_title')" />
<p class="lead">{{ __('catalog.export_help') }}</p>
@if (! $zip)
    <div class="flash err"><x-icon name="alert" /><div>{{ __('catalog.export_no_zip') }}</div></div>
@else
<form class="card" method="post" action="{{ route('export.download', $library) }}">
    @csrf
    <label>{{ __('catalog.delimiter') }}</label>
    <label class="check"><input type="radio" name="delimiter" value=";" checked> {{ __('catalog.delimiter_semicolon') }}</label>
    <label class="check"><input type="radio" name="delimiter" value="comma"> {{ __('catalog.delimiter_comma') }}</label>
    <div class="form-actions"><button type="submit">{{ __('catalog.export_download') }}</button></div>
</form>
@endif
<div class="card">
    <h2>MARC 21</h2>
    <p class="muted">{{ __('catalog.marc_export_help') }}</p>
    <div class="form-actions"><a class="btn" href="{{ route('export.marc', [$library, 'xml']) }}">MARCXML (.xml)</a> <a class="btn secondary" href="{{ route('export.marc', [$library, 'mrc']) }}">ISO 2709 (.mrc)</a></div>
</div>
@endsection
