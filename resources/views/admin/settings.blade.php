@extends('layouts.app')
@section('title', __('app.nav.settings'))
@section('content')
<h1>{{ __('app.nav.settings') }}</h1>
<form method="post" action="{{ route('admin.settings.update') }}" class="card">
    @csrf @method('PUT')
    <h2>{{ __('app.settings.smtp') }}</h2>
    <x-field name="mail_host" :label="__('app.settings.host')" :value="$s['host']" />
    <x-field name="mail_port" type="number" :label="__('app.settings.port')" :value="$s['port']" />
    <label for="mail_scheme">{{ __('app.settings.scheme') }}</label>
    <select name="mail_scheme" id="mail_scheme"><option value="smtp" @selected($s['scheme']==='smtp')>STARTTLS (587)</option><option value="smtps" @selected($s['scheme']==='smtps')>SSL/TLS (465)</option></select>
    <x-field name="mail_username" :label="__('app.settings.username')" :value="$s['username']" autocomplete="off" />
    <x-field name="mail_password" type="password" :label="__('app.settings.password')" :hint="$s['has_password'] ? __('app.settings.password_kept') : null" autocomplete="new-password" />
    <x-field name="mail_from_address" type="email" :label="__('app.settings.from_address')" :value="$s['from_address']" />
    <x-field name="mail_from_name" :label="__('app.settings.from_name')" :value="$s['from_name']" />
    <h2>{{ __('app.settings.security') }}</h2>
    <x-check name="totp_required_readers" :label="__('app.settings.totp_readers')" :checked="$s['totp_required_readers']" />
    <button type="submit">{{ __('app.save') }}</button>
</form>
<form method="post" action="{{ route('admin.settings.test-mail') }}" class="card">
    @csrf
    <p>{{ __('app.settings.test_help') }}</p>
    @error('mail')<div class="error">{{ $message }}</div>@enderror
    <button type="submit" class="secondary">{{ __('app.settings.test') }}</button>
</form>
@endsection
