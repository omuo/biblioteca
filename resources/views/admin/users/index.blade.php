@extends('layouts.app')
@section('title', __('app.nav.users'))
@section('content')
<h1>{{ __('app.nav.users') }} <a class="btn right" href="{{ route('admin.users.create') }}">{{ __('app.users.new') }}</a></h1>
<form method="get" class="card"><input type="text" name="q" value="{{ $q }}" placeholder="{{ __('app.search') }}"></form>
<div class="card">
<table>
    <tr><th>{{ __('app.fields.name') }}</th><th>{{ __('app.fields.username') }}</th><th>2FA</th><th></th></tr>
    @foreach ($users as $u)
    <tr>
        <td>{{ $u->name }} @if($u->is_super_admin)<span class="badge">{{ __('app.roles.super_admin') }}</span>@endif @unless($u->is_active)<span class="badge">{{ __('app.users.inactive') }}</span>@endunless</td>
        <td>{{ $u->username }}</td>
        <td>{{ $u->hasTotp() ? '✓' : '—' }}</td>
        <td><a href="{{ route('admin.users.edit', $u) }}">{{ __('app.edit') }}</a></td>
    </tr>
    @endforeach
</table>
{{ $users->links() }}
</div>
@endsection
