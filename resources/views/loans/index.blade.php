@extends('layouts.app')
@section('title', __('loans.title'))
@section('content')
<p class="breadcrumb"><a href="{{ route('works.index', $library) }}">{{ $library->name }}</a></p>
<x-page-header :title="__('loans.title')">
    <x-slot:actions>
        <a class="btn {{ $scope === 'open' ? '' : 'secondary' }}" href="{{ route('loans.index', $library) }}">{{ __('loans.open') }}</a>
        <a class="btn {{ $scope === 'history' ? '' : 'secondary' }}" href="{{ route('loans.index', [$library, 'ver' => 'historial']) }}">{{ __('loans.history') }}</a>
    </x-slot:actions>
</x-page-header>
@unless ($canEdit)<p class="muted">{{ __('loans.mine_only') }}</p>@endunless
<div class="card">
@forelse ($loans as $l)
    @php $work = $l->copy->edition->work; @endphp
    <div class="list-row">
        <div>
            <strong><a href="{{ route('works.show', [$library, $work]) }}">{{ $work->title }}</a></strong>
            <div class="muted">{{ __('loans.lent_to', ['name' => $l->borrowerLabel()]) }} · {{ $l->lent_on->format('d/m/Y') }}
                @if ($l->returned_on) → {{ $l->returned_on->format('d/m/Y') }} @elseif ($l->due_on) · {{ __('loans.until', ['date' => $l->due_on->format('d/m/Y')]) }}@endif</div>
            @if ($l->isOverdue())<span class="badge warn">{{ trans_choice('loans.overdue', (int) abs($l->due_on->diffInDays(today())), ['n' => (int) abs($l->due_on->diffInDays(today()))]) }}</span>@endif
            @if ($l->notes)<div class="muted">{{ $l->notes }}</div>@endif
        </div>
        @if ($canEdit && $l->isOpen())
        <div class="row-actions">
            <form method="post" action="{{ route('loans.update', [$library, $l]) }}">@csrf @method('PUT')
                <input type="date" name="due_on" value="{{ $l->due_on?->format('Y-m-d') }}" aria-label="{{ __('loans.due_on') }}"><button class="small secondary" type="submit">{{ __('loans.renew') }}</button></form>
            <form method="post" action="{{ route('loans.return', [$library, $l]) }}">@csrf<button class="small" type="submit">{{ __('loans.return') }}</button></form>
        </div>
        @endif
    </div>
@empty
    <x-empty icon="book">{{ $scope === 'open' ? __('loans.none_open') : __('loans.none_history') }}</x-empty>
@endforelse
</div>
{{ $loans->links() }}
@endsection
