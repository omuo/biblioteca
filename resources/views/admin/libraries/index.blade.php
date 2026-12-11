@extends('layouts.app')
@section('title', __('app.nav.libraries'))
@section('content')
<x-page-header :title="__('app.nav.libraries')">
    <x-slot:actions><a class="btn" href="{{ route('admin.libraries.create') }}"><x-icon name="plus" width="18" height="18" />{{ __('app.libraries.new') }}</a></x-slot:actions>
</x-page-header>
<div class="card flush">
@if ($libraries->isEmpty())
    <x-empty icon="library">
        {{ __('ui.empty_libs') }}
        <x-slot:action><a class="btn" href="{{ route('admin.libraries.create') }}">{{ __('app.libraries.new') }}</a></x-slot:action>
    </x-empty>
@else
<div class="table-wrap">
<table class="stack">
    <thead><tr><th>{{ __('app.fields.name') }}</th><th>{{ __('app.members.title') }}</th><th class="actions"><span class="sr-only">{{ __('ui.actions') }}</span></th></tr></thead>
    <tbody>
    @foreach ($libraries as $l)
    <tr>
        <td data-label="{{ __('app.fields.name') }}"><a href="{{ route('libraries.show', $l) }}"><strong>{{ $l->name }}</strong></a></td>
        <td data-label="{{ __('app.members.title') }}">{{ $l->members_count }}</td>
        <td class="actions">
            <a class="btn secondary small" href="{{ route('admin.libraries.edit', $l) }}">{{ __('app.edit') }}</a>
            <form method="post" action="{{ route('admin.libraries.destroy', $l) }}">@csrf @method('DELETE')<button class="outline-danger small" type="submit">{{ __('app.delete') }}</button></form>
        </td>
    </tr>
    @endforeach
    </tbody>
</table>
</div>
@endif
</div>
@endsection
