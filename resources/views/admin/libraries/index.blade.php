@extends('layouts.app')
@section('title', __('app.nav.libraries'))
@section('content')
<h1>{{ __('app.nav.libraries') }} <a class="btn right" href="{{ route('admin.libraries.create') }}">{{ __('app.libraries.new') }}</a></h1>
<div class="card">
<table>
    <tr><th>{{ __('app.fields.name') }}</th><th>{{ __('app.members.title') }}</th><th></th></tr>
    @foreach ($libraries as $l)
    <tr>
        <td><a href="{{ route('libraries.show', $l) }}">{{ $l->name }}</a></td><td>{{ $l->members_count }}</td>
        <td>
            <a href="{{ route('admin.libraries.edit', $l) }}">{{ __('app.edit') }}</a>
            <form method="post" action="{{ route('admin.libraries.destroy', $l) }}" class="inline">@csrf @method('DELETE')<button class="link" type="submit">{{ __('app.delete') }}</button></form>
        </td>
    </tr>
    @endforeach
</table>
</div>
@endsection
