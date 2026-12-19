@extends('layouts.app')
@section('title', $work->title)
@section('content')
<p class="breadcrumb"><a href="{{ route('works.index', $library) }}">{{ $library->name }}</a></p>
<x-page-header :title="$work->title">
    <x-slot:badge>@if($work->pending) <span class="badge warn">{{ __('catalog.pending') }}</span>@endif</x-slot:badge>
    <x-slot:actions>
        <a class="btn secondary" href="{{ route('works.marc', [$library, $work]) }}">MARC</a>
        @if ($canEdit)
            <a class="btn secondary" href="{{ route('works.edit', [$library, $work]) }}">{{ __('app.edit') }}</a>
            <form method="post" action="{{ route('works.destroy', [$library, $work]) }}" class="inline">@csrf @method('DELETE')<button class="outline-danger" type="submit">{{ __('app.delete') }}</button></form>
        @endif
    </x-slot:actions>
</x-page-header>
@if ($work->subtitle)<p class="lead">{{ $work->subtitle }}</p>@endif

<div class="card">
    <dl class="kv">
        @foreach ($work->contributions->groupBy('role') as $role => $list)
            <dt>{{ __('catalog.contributor_roles.'.$role) }}</dt><dd>{{ $list->pluck('person.name')->implode(', ') }}</dd>
        @endforeach
        @if ($work->issn)<dt>ISSN</dt><dd>{{ $work->issn }}</dd>@endif
        @if ($work->original_title)<dt>{{ __('catalog.original_title') }}</dt><dd>{{ $work->original_title }}</dd>@endif
        @if ($work->series)<dt>{{ __('catalog.series') }}</dt><dd>{{ $work->series }}@if($work->series_volume) · {{ $work->series_volume }}@endif</dd>@endif
        @if ($work->language)<dt>{{ __('catalog.language') }}</dt><dd>{{ $work->language }}</dd>@endif
        @if ($work->original_language)<dt>{{ __('catalog.original_language') }}</dt><dd>{{ $work->original_language }}</dd>@endif
        @if ($work->first_published)<dt>{{ __('catalog.first_published') }}</dt><dd>{{ $work->first_published }}</dd>@endif
        @if ($work->country)<dt>{{ __('catalog.country') }}</dt><dd>{{ $work->country }}</dd>@endif
        @if ($work->audience)<dt>{{ __('catalog.audience') }}</dt><dd>{{ $work->audience }}</dd>@endif
        @if ($work->genre)<dt>{{ __('catalog.genre') }}</dt><dd>{{ $work->genre }}</dd>@endif
        @if ($work->dewey)<dt>{{ __('catalog.dewey') }}</dt><dd>{{ $work->dewey }}</dd>@endif
        @if ($work->udc)<dt>{{ __('catalog.udc') }}</dt><dd>{{ $work->udc }}</dd>@endif
        @if ($work->subjects->isNotEmpty())<dt>{{ __('catalog.subjects') }}</dt><dd>@foreach ($work->subjects as $s)<a class="badge" href="{{ route('works.index', [$library, 'subject' => $s->id]) }}" title="{{ $s->parent ? __('catalog.broader').': '.$s->parent->name : '' }}">{{ $s->name }}</a> @endforeach</dd>@endif
        @if ($work->categories->isNotEmpty())<dt>{{ __('catalog.categories') }}</dt><dd>{{ $work->categories->pluck('name')->implode(', ') }}</dd>@endif
        @if ($work->tags->isNotEmpty())<dt>{{ __('catalog.tags') }}</dt><dd>@foreach ($work->tags as $t)<span class="badge">{{ $t->name }}</span> @endforeach</dd>@endif
    </dl>
    @if ($work->awards)<h2>{{ __('catalog.awards') }}</h2><p>{!! nl2br(e($work->awards)) !!}</p>@endif
    @if ($work->contents)<h2>{{ __('catalog.contents') }}</h2><p>{!! nl2br(e($work->contents)) !!}</p>@endif
    @if ($work->summary)<h2>{{ __('catalog.summary') }}</h2><p>{!! nl2br(e($work->summary)) !!}</p>@endif
</div>

@include('readings._card', ['reading' => $reading])

@php $mag = $work->kind === 'magazine'; $map = $work->kind === 'map'; @endphp
<h2>{{ $mag ? __('catalog.issues') : ($map ? __('catalog.sheets') : __('catalog.editions')) }}</h2>
@forelse ($work->editions as $e)
<div class="card edition">
    <div class="edition-head">
        @if ($e->cover_path)<img class="cover" src="{{ route('editions.cover', [$library, $e]) }}" alt="{{ __('catalog.cover') }}">@endif
        <div>
            <h3>{{ $e->label() }}</h3>
            <dl class="kv">
                @if ($e->isbn)<dt>ISBN</dt><dd>{{ $e->isbn }}</dd>@endif
                @if ($e->legal_deposit)<dt>{{ __('catalog.legal_deposit') }}</dt><dd>{{ $e->legal_deposit }}</dd>@endif
                @if ($e->binding)<dt>{{ __('catalog.binding') }}</dt><dd>{{ $e->binding }}</dd>@endif
                @if ($e->oclc)<dt>OCLC</dt><dd>{{ $e->oclc }}</dd>@endif
                @if ($e->lccn)<dt>LCCN</dt><dd>{{ $e->lccn }}</dd>@endif
                @if ($e->url)<dt>{{ __('catalog.url') }}</dt><dd><a href="{{ $e->url }}" rel="noopener noreferrer" target="_blank">{{ $e->url }}</a></dd>@endif
                @if ($e->printing)<dt>{{ __('catalog.printing') }}</dt><dd>{{ $e->printing }}</dd>@endif
                @if ($e->publisher && $mag)<dt>{{ __('catalog.publisher') }}</dt><dd>{{ $e->publisher }}</dd>@endif
                @if ($e->scale)<dt>{{ __('catalog.scale') }}</dt><dd>{{ $e->scaleLabel() }}</dd>@endif
                @if ($e->area)<dt>{{ __('catalog.area') }}</dt><dd>{{ $e->area }}</dd>@endif
                @if ($e->publisher && $map)<dt>{{ __('catalog.map_publisher') }}</dt><dd>{{ $e->publisher }}</dd>@endif
                @if ($e->place)<dt>{{ __('catalog.place') }}</dt><dd>{{ $e->place }}</dd>@endif
                @if ($e->format)<dt>{{ __('catalog.format') }}</dt><dd>{{ $e->format }}</dd>@endif
                @if ($e->pages)<dt>{{ __('catalog.pages') }}</dt><dd>{{ $e->pages }}</dd>@endif
                @if ($e->dimensions)<dt>{{ __('catalog.dimensions') }}</dt><dd>{{ $e->dimensions }}</dd>@endif
                @if ($e->illustrations)<dt>{{ __('catalog.illustrations') }}</dt><dd>{{ $e->illustrations }}</dd>@endif
                @if ($e->weight_g)<dt>{{ __('catalog.weight') }}</dt><dd>{{ $e->weight_g }} g</dd>@endif
                @if ($e->notes)<dt>{{ __('catalog.notes') }}</dt><dd>{{ $e->notes }}</dd>@endif
            </dl>
            @if ($canEdit)
                <p><a class="btn small secondary" href="{{ route('editions.edit', [$library, $work, $e]) }}">{{ __('app.edit') }}</a>
                <form method="post" action="{{ route('editions.destroy', [$library, $work, $e]) }}" class="inline">@csrf @method('DELETE')<button class="small outline-danger" type="submit">{{ __('app.delete') }}</button></form></p>
            @endif
        </div>
    </div>
    <h3>{{ __('catalog.copies') }}</h3>
    @forelse ($e->copies as $c)
        <div class="list-row">
            <div>
                <strong>{{ $c->location_id ? ($locations[$c->location_id] ?? '—') : __('catalog.no_location') }}</strong>
                <span class="badge">{{ __('catalog.conditions.'.$c->condition) }}</span>
                @if ($c->acquired_on || $c->acquired_from)<div class="muted">{{ __('catalog.acquired') }}: {{ $c->acquired_on?->format('d/m/Y') }} {{ $c->acquired_from }}</div>@endif
                @if ($c->signature || $c->inventory_number || $c->barcode)<div class="muted">{{ collect([$c->signature ? __('catalog.signature').': '.$c->signature : null, $c->inventory_number ? __('catalog.inventory_number').': '.$c->inventory_number : null, $c->barcode ? __('catalog.barcode').': '.$c->barcode : null])->filter()->implode(' · ') }}</div>@endif
                @if ($c->acquisition_method)<div class="muted">{{ __('catalog.acquisition_method') }}: {{ __('catalog.methods.'.$c->acquisition_method) }}</div>@endif
                @if ($c->current_value !== null)<div class="muted">{{ __('catalog.current_value') }}: {{ number_format((float) $c->current_value, 2, ',', '.') }} {{ $c->currency }}</div>@endif
                @if ($c->price !== null)<div class="muted">{{ __('catalog.price') }}: {{ number_format((float) $c->price, 2, ',', '.') }} {{ $c->currency }}</div>@endif
                @if ($c->inscription)<div class="muted">{{ $c->inscription }}</div>@endif
                @if ($c->notes)<div class="muted">{{ $c->notes }}</div>@endif
                @if ($c->openLoan)
                    <div><span class="badge {{ $c->openLoan->isOverdue() ? 'warn' : 'accent' }}">{{ __('loans.lent_to', ['name' => $c->openLoan->borrowerLabel()]) }}@if($c->openLoan->due_on) · {{ __('loans.until', ['date' => $c->openLoan->due_on->format('d/m/Y')]) }}@endif</span></div>
                @endif
            </div>
            @if ($canEdit)
            <div class="row-actions">
            @if ($c->openLoan)
                <form method="post" action="{{ route('loans.return', [$library, $c->openLoan]) }}">@csrf<button class="small" type="submit">{{ __('loans.return') }}</button></form>
            @else
                <details class="copy-edit"><summary class="btn small">{{ __('loans.lend') }}</summary>
                    <form method="post" action="{{ route('loans.store', [$library, $c]) }}">@csrf @include('loans._lend-fields', ['members' => $members])<div class="form-actions"><button type="submit">{{ __('loans.lend') }}</button></div></form>
                </details>
            @endif
            <details class="copy-edit"><summary class="btn small secondary">{{ __('app.edit') }}</summary>
                <form method="post" action="{{ route('copies.update', [$library, $c]) }}">@csrf @method('PUT') @include('catalog._copy-fields', ['copy' => $c])<div class="form-actions"><button type="submit">{{ __('app.save') }}</button></div></form>
                <form method="post" action="{{ route('copies.destroy', [$library, $c]) }}">@csrf @method('DELETE')<button class="small outline-danger" type="submit">{{ __('app.delete') }}</button></form>
            </details>
            </div>
            @endif
        </div>
    @empty
        <p class="muted">{{ __('catalog.no_copies') }}</p>
    @endforelse
    @if ($canEdit)
        <details class="copy-edit"><summary class="btn small">{{ __('catalog.add_copy') }}</summary>
            <form method="post" action="{{ route('copies.store', [$library, $e]) }}">@csrf @include('catalog._copy-fields', ['copy' => new \App\Models\Copy(['condition' => 'good'])])<div class="form-actions"><button type="submit">{{ __('catalog.add_copy') }}</button></div></form>
        </details>
    @endif
</div>
@empty
    <div class="card"><p class="muted">{{ $mag ? __('catalog.no_issues') : ($map ? __('catalog.no_sheets') : __('catalog.no_editions')) }}</p></div>
@endforelse
@if ($canEdit)<p><a class="btn secondary" href="{{ route('editions.create', [$library, $work]) }}"><x-icon name="plus" />{{ $mag ? __('catalog.add_issue') : ($map ? __('catalog.add_sheet') : __('catalog.add_edition')) }}</a></p>@endif
@endsection
