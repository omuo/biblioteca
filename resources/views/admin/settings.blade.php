@extends('layouts.app')
@section('title', __('app.nav.settings'))
@section('class', 'narrow')
@section('content')
<x-page-header :title="__('app.nav.settings')" />
<form method="post" action="{{ route('admin.settings.update') }}" class="card">
    @csrf @method('PUT')
    <h2>{{ __('app.settings.appearance') }}</h2>
    <p class="muted">{{ __('app.settings.theme_help') }}</p>
    <fieldset class="swatches">
        <legend class="sr-only">{{ __('app.settings.appearance') }}</legend>
        @foreach (\App\Support\Theme::ALL as $t)
            <label class="swatch"><input type="radio" name="theme" value="{{ $t }}" @checked(old('theme', $s['theme']) === $t)><i class="sw-{{ $t }}"></i>{{ __('app.settings.themes.'.$t) }}</label>
        @endforeach
    </fieldset>
    <h2 class="section-title">{{ __('app.settings.smtp') }}</h2>
    <x-field name="mail_host" :label="__('app.settings.host')" :value="$s['host']" />
    <div class="form-grid">
        <div><x-field name="mail_port" type="number" :label="__('app.settings.port')" :value="$s['port']" /></div>
        <div>
            <label for="mail_scheme">{{ __('app.settings.scheme') }}</label>
            <select name="mail_scheme" id="mail_scheme"><option value="smtp" @selected($s['scheme']==='smtp')>STARTTLS (587)</option><option value="smtps" @selected($s['scheme']==='smtps')>SSL/TLS (465)</option></select>
        </div>
    </div>
    <x-field name="mail_username" :label="__('app.settings.username')" :value="$s['username']" autocomplete="off" data-lpignore="true" data-1p-ignore />
    <x-field name="mail_password" type="password" :label="__('app.settings.password')" :hint="$s['has_password'] ? __('app.settings.password_kept').' '.__('app.settings.password_length', ['n' => $s['password_length']]) : null" autocomplete="new-password" data-lpignore="true" data-1p-ignore />
    <x-field name="mail_from_address" type="email" :label="__('app.settings.from_address')" :value="$s['from_address']" />
    <x-field name="mail_from_name" :label="__('app.settings.from_name')" :value="$s['from_name']" />
    <h2 class="section-title">{{ __('app.settings.books') }}</h2>
    <p class="muted">{{ __('app.settings.books_help') }}</p>
    <x-field name="google_books_key" :label="__('app.settings.google_key')" :hint="$s['has_google_key'] ? __('app.settings.google_key_set') : null" autocomplete="off" data-lpignore="true" data-1p-ignore />
    @if ($s['has_google_key'])<x-check name="clear_google_key" :label="__('app.settings.google_key_clear')" :checked="false" />@endif
    <h2 class="section-title">{{ __('app.settings.docs') }}</h2>
    <x-field name="paperless_url" type="url" :label="__('app.settings.paperless_url')" :value="$s['paperless_url']" :hint="__('app.settings.paperless_hint')" />
    <h2 class="section-title">{{ __('app.settings.security') }}</h2>
    <x-check name="totp_required_readers" :label="__('app.settings.totp_readers')" :checked="$s['totp_required_readers']" />
    <div class="form-actions"><button type="submit">{{ __('app.save') }}</button></div>
</form>
<form method="post" action="{{ route('admin.settings.test-mail') }}" class="card">
    @csrf
    <p>{{ __('app.settings.test_help') }}</p>
    @error('mail')<div class="error">{{ $message }}</div>@enderror
    <div class="form-actions"><button type="submit" class="secondary">{{ __('app.settings.test') }}</button></div>
</form>
<form method="post" action="{{ route('admin.settings.test-isbn') }}" class="card">
    @csrf
    <p>{{ __('app.settings.isbn_test_help') }}</p>
    <div class="form-actions"><button type="submit" class="secondary">{{ __('app.settings.isbn_test') }}</button></div>
</form>
@endsection
