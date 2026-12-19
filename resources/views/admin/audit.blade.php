@extends('layouts.app')
@section('title', __('app.nav.audit'))
@section('content')
<x-page-header :title="__('app.nav.audit') . ($library ? ' · ' . $library->name : '')" />
@if ($library)@include('libraries._tabs', ['library' => $library, 'active' => 'audit'])@endif
@if (! $library)
<form method="get" class="toolbar" role="search">
    <div class="search"><x-icon name="search" /><input type="search" name="action" value="{{ $action }}" placeholder="{{ __('app.audit.filter') }}" aria-label="{{ __('app.audit.filter') }}"></div>
    <button type="submit" class="secondary">{{ __('ui.search_btn') }}</button>
</form>
@endif
<div class="card flush">
@if ($logs->isEmpty())
    <x-empty>{{ __('ui.empty_audit') }}</x-empty>
@else
<div class="table-wrap">
<table class="stack">
    <thead><tr><th>{{ __('app.audit.when') }}</th><th>{{ __('app.audit.who') }}</th><th>{{ __('app.audit.action') }}</th><th>{{ __('app.audit.detail') }}</th><th>IP</th></tr></thead>
    <tbody>
    @foreach ($logs as $log)
    <tr>
        <td data-label="{{ __('app.audit.when') }}">{{ $log->created_at->format('Y-m-d H:i') }}</td>
        <td data-label="{{ __('app.audit.who') }}">{{ $log->user?->name ?? '—' }}</td>
        <td data-label="{{ __('app.audit.action') }}"><span class="badge">{{ $log->action }}</span></td>
        <td data-label="{{ __('app.audit.detail') }}">{{ $log->subject_type }} {{ $log->subject_id }} @if($log->properties)<span class="muted">{{ json_encode($log->properties, JSON_UNESCAPED_UNICODE) }}</span>@endif</td>
        <td data-label="IP">{{ $log->ip }}</td>
    </tr>
    @endforeach
    </tbody>
</table>
</div>
@if ($logs->hasPages())<div class="pagination-wrap">{{ $logs->links() }}</div>@endif
@endif
</div>
@endsection
