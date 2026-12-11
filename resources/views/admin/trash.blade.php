@extends('layouts.app')
@section('title', __('app.nav.trash'))
@section('content')
<h1>{{ __('app.nav.trash') }}</h1>
<div class="card">
    <h2>{{ __('app.nav.users') }}</h2>
    @forelse ($users as $u)
        <form method="post" action="{{ route('admin.trash.users.restore', $u->id) }}">@csrf {{ $u->name }} ({{ $u->email }}) · {{ __('app.trash.deleted_at', ['date' => $u->deleted_at->format('Y-m-d')]) }} <button class="link" type="submit">{{ __('app.trash.restore') }}</button></form>
    @empty<p class="muted">—</p>@endforelse
</div>
<div class="card">
    <h2>{{ __('app.nav.libraries') }}</h2>
    @forelse ($libraries as $l)
        <form method="post" action="{{ route('admin.trash.libraries.restore', $l->id) }}">@csrf {{ $l->name }} · {{ __('app.trash.deleted_at', ['date' => $l->deleted_at->format('Y-m-d')]) }} <button class="link" type="submit">{{ __('app.trash.restore') }}</button></form>
    @empty<p class="muted">—</p>@endforelse
</div>
@endsection
