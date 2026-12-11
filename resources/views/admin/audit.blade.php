@extends('layouts.app')
@section('title', __('app.nav.audit'))
@section('content')
<h1>{{ __('app.nav.audit') }}@if($library) · {{ $library->name }}@endif</h1>
@if (! $library)
<form method="get" class="card"><input type="text" name="action" value="{{ $action }}" placeholder="{{ __('app.audit.filter') }}"></form>
@endif
<div class="card">
<table>
    <tr><th>{{ __('app.audit.when') }}</th><th>{{ __('app.audit.who') }}</th><th>{{ __('app.audit.action') }}</th><th>{{ __('app.audit.detail') }}</th><th>IP</th></tr>
    @foreach ($logs as $log)
    <tr>
        <td>{{ $log->created_at->format('Y-m-d H:i') }}</td>
        <td>{{ $log->user?->name ?? '—' }}</td>
        <td>{{ $log->action }}</td>
        <td>{{ $log->subject_type }} {{ $log->subject_id }} @if($log->properties)<span class="muted">{{ json_encode($log->properties, JSON_UNESCAPED_UNICODE) }}</span>@endif</td>
        <td>{{ $log->ip }}</td>
    </tr>
    @endforeach
</table>
{{ $logs->links() }}
</div>
@endsection
