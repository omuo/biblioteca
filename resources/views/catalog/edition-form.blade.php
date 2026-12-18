@extends('layouts.app')
@php $mag = $work->kind === 'magazine'; @endphp
@section('title', $edition->exists ? ($mag ? __('catalog.edit_issue') : __('catalog.edit_edition')) : ($mag ? __('catalog.add_issue') : __('catalog.add_edition')))
@section('content')
<p class="breadcrumb"><a href="{{ route('works.show', [$library, $work]) }}">{{ $work->title }}</a></p>
<x-page-header :title="$edition->exists ? ($mag ? __('catalog.edit_issue') : __('catalog.edit_edition')) : ($mag ? __('catalog.add_issue') : __('catalog.add_edition'))" />
<form class="card" method="post" enctype="multipart/form-data" action="{{ $edition->exists ? route('editions.update', [$library, $work, $edition]) : route('editions.store', [$library, $work]) }}">
    @csrf @if($edition->exists) @method('PUT') @endif
    @include('catalog._edition-fields', ['kind' => $work->kind])
    <div class="form-actions"><button type="submit">{{ __('app.save') }}</button><a class="btn secondary" href="{{ route('works.show', [$library, $work]) }}">{{ __('catalog.cancel') }}</a></div>
</form>
@endsection
