@extends('layouts.app')
@section('title', __('app.nav.trash'))
@section('content')
<x-page-header :title="__('app.nav.trash')" />
@foreach ([['users', $users], ['libraries', $libraries]] as [$kind, $items])
<div class="card">
    <h2>{{ __('app.nav.'.$kind) }}</h2>
    @if ($items->isEmpty())
        <p class="muted">{{ __('app.trash.empty') }}</p>
    @else
    <div class="table-wrap">
    <table class="stack">
        <tbody>
        @foreach ($items as $item)
        <tr>
            <td data-label="{{ __('app.fields.name') }}"><strong>{{ $item->name }}</strong> @if($kind === 'users')<span class="muted">({{ $item->username }})</span>@endif</td>
            <td data-label="{{ __('app.audit.when') }}">{{ __('app.trash.deleted_at', ['date' => $item->deleted_at->format('Y-m-d')]) }}</td>
            <td class="actions">
                <form method="post" action="{{ route('admin.trash.'.$kind.'.restore', $item->id) }}">@csrf<button class="btn secondary small" type="submit">{{ __('app.trash.restore') }}</button></form>
            </td>
        </tr>
        @endforeach
        </tbody>
    </table>
    </div>
    @endif
</div>
@endforeach
@endsection
