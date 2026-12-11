@extends('layouts.app')
@section('title', $user->name)
@section('content')
<h1>{{ $user->name }}</h1>
@error('invite')<div class="flash warn">{{ $message }}</div>@enderror
<form method="post" action="{{ route('admin.users.update', $user) }}" class="card">
    @csrf @method('PUT')
    <x-field name="name" :label="__('app.fields.name')" :value="$user->name" required />
    <x-field name="username" :label="__('app.fields.username')" :value="$user->username" required />
    <x-field name="email" type="email" :label="__('app.fields.email')" :value="$user->email" required />
    <label for="locale">{{ __('app.profile.locale') }}</label>
    <select name="locale" id="locale">@foreach (config('biblioteca.locales') as $c => $n)<option value="{{ $c }}" @selected($user->locale === $c)>{{ $n }}</option>@endforeach</select>
    <x-check name="is_super_admin" :label="__('app.roles.super_admin')" :checked="$user->is_super_admin" />
    <x-check name="is_active" :label="__('app.users.active')" :checked="$user->is_active" />
    <button type="submit">{{ __('app.save') }}</button>
</form>
<div class="card">
    <h2>{{ __('app.nav.libraries') }}</h2>
    @forelse ($user->libraries as $l)<p>{{ $l->name }} <span class="badge">{{ \App\Enums\LibraryRole::from($l->pivot->role)->label() }}</span></p>@empty<p class="muted">—</p>@endforelse
</div>
@if ($user->id !== auth()->id())
<div class="card">
    <h2>{{ __('app.users.resend_invite') }}</h2>
    <p class="muted">{{ __('app.users.resend_invite_help') }}</p>
    <form method="post" action="{{ route('admin.users.invite', $user) }}">@csrf<button type="submit" class="secondary">{{ __('app.users.resend_invite') }}</button></form>
</div>
<div class="card">
    <h2>{{ __('app.users.reset_totp') }}</h2>
    <p class="muted">{{ __('app.users.reset_totp_help') }}</p>
    <form method="post" action="{{ route('admin.users.reset-totp', $user) }}">
        @csrf
        <x-field name="reason" :label="__('app.users.reason')" required />
        <x-field name="password" type="password" :label="__('app.users.admin_password')" :hint="__('app.users.admin_password_help')" autocomplete="current-password" required />
        <button type="submit" class="danger">{{ __('app.users.reset_totp') }}</button>
    </form>
</div>
<div class="card">
    <form method="post" action="{{ route('admin.users.destroy', $user) }}">
        @csrf @method('DELETE')
        <button type="submit" class="danger">{{ __('app.users.delete') }}</button>
        @error('user')<div class="error">{{ $message }}</div>@enderror
    </form>
</div>
@endif
@endsection
