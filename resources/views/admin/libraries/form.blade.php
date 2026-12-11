@extends('layouts.app')
@section('title', $library->exists ? $library->name : __('app.libraries.new'))
@section('class', 'narrow')
@section('content')
<x-page-header :title="$library->exists ? $library->name : __('app.libraries.new')" />
<form method="post" action="{{ $library->exists ? route('admin.libraries.update', $library) : route('admin.libraries.store') }}" class="card">
    @csrf @if($library->exists) @method('PUT') @endif
    <x-field name="name" :label="__('app.fields.name')" :value="$library->name" required />
    <label for="description">{{ __('app.fields.description') }}</label>
    <textarea name="description" id="description" rows="4">{{ old('description', $library->description) }}</textarea>
    @error('description')<div class="error">{{ $message }}</div>@enderror
    <div class="form-actions">
        <button type="submit">{{ __('app.save') }}</button>
        <a class="btn secondary" href="{{ route('admin.libraries.index') }}">{{ __('ui.cancel') }}</a>
    </div>
</form>
@endsection
