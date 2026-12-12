@extends('layouts.app')
@section('title', $library->name)
@section('content')
<h1>{{ $library->name }} @if($role)<span class="badge">{{ $role->label() }}</span>@endif</h1>
@if ($library->description)<p>{{ $library->description }}</p>@endif
<div class="card">
    @if ($role)
        <p><a class="btn" href="{{ route('works.index', $library) }}"><x-icon name="book" />{{ __('catalog.title') }}</a></p>
    @else
        <p class="muted">{{ __('app.library.no_catalog_access') }}</p>
    @endif
    @can('manage-library', $library)<p><a href="{{ route('libraries.audit', $library) }}">{{ __('app.nav.audit') }}</a></p>@endcan
</div>
@can('manage-library', $library)
<div class="card">
    <h2>{{ __('app.members.title') }}</h2>
    <table>
        <tr><th>{{ __('app.fields.name') }}</th><th>{{ __('app.fields.username') }}</th><th>{{ __('app.members.role') }}</th><th></th></tr>
        @foreach ($members as $m)
        <tr>
            <td>{{ $m->name }}</td><td>{{ $m->username }}</td>
            <td>
                <form method="post" action="{{ route('libraries.members.update', [$library, $m]) }}" class="inline">
                    @csrf @method('PUT')
                    <select name="role">@foreach ($roles as $r)<option value="{{ $r->value }}" @selected($m->pivot->role === $r->value)>{{ $r->label() }}</option>@endforeach</select>
                    <button class="secondary" type="submit">{{ __('app.save') }}</button>
                </form>
            </td>
            <td>
                <form method="post" action="{{ route('libraries.members.remove', [$library, $m]) }}" class="inline">
                    @csrf @method('DELETE')<button class="link" type="submit">{{ __('app.members.remove') }}</button>
                </form>
            </td>
        </tr>
        @endforeach
    </table>
    @error('role')<div class="error">{{ $message }}</div>@enderror
    <h2>{{ __('app.members.add') }}</h2>
    <form method="post" action="{{ route('libraries.members.add', $library) }}">
        @csrf
        <x-field name="username" :label="__('app.members.existing_username')" required />
        <label for="role">{{ __('app.members.role') }}</label>
        <select name="role" id="role">@foreach ($roles as $r)<option value="{{ $r->value }}" @selected($r->value === 'reader')>{{ $r->label() }}</option>@endforeach</select>
        <button type="submit">{{ __('app.members.add') }}</button>
    </form>
</div>
@endcan
@endsection
