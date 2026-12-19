@extends('layouts.app')
@section('title', $work->title)
@section('content')
@php
    $mag = $work->kind === 'magazine'; $map = $work->kind === 'map';
    $main = $work->editions->first();
    $coverEd = $work->editions->first(fn ($e) => $e->cover_path);
    $dash = '<span class="empty">—</span>';
    $authors = $work->contributions->where('role', 'author');
@endphp
<p class="breadcrumb"><a href="{{ route('works.index', $library) }}">{{ $library->name }}</a></p>
<div class="book-hero card">
    <div class="hero-cover">
        @if ($coverEd)<img class="cover" src="{{ route('editions.cover', [$library, $coverEd]) }}" alt="{{ __('catalog.cover') }}">
        @else<div class="no-cover-lg" aria-hidden="true"><x-icon name="book" /></div>@endif
    </div>
    <div class="hero-info">
        <div class="hero-top">
            <h1>{{ $work->title }}</h1>
            <div class="actions">
                <a class="btn secondary" href="{{ route('works.marc', [$library, $work]) }}" data-modal>MARC</a>
                <a class="btn secondary" href="{{ route('labels', [$library, 'obra' => $work->id]) }}">{{ __('catalog.print_labels') }}</a>
                @if ($canEdit)
                    <a class="btn" href="{{ route('works.edit', [$library, $work]) }}">{{ __('app.edit') }}</a>
                    <form method="post" action="{{ route('works.destroy', [$library, $work]) }}" class="inline">@csrf @method('DELETE')<button class="outline-danger" type="submit">{{ __('app.delete') }}</button></form>
                @endif
            </div>
        </div>
        @if ($work->subtitle)<p class="hero-sub">{{ $work->subtitle }}</p>@endif
        @if ($work->contributions->isNotEmpty())
        <p class="hero-authors">
            @foreach ($work->contributions->groupBy('role') as $role => $list)
                <span @class(['role-other' => $role !== 'author'])>@if($role !== 'author')<small class="muted">{{ __('catalog.contributor_roles.'.$role) }}: </small>@endif
                @foreach ($list as $c)<a href="{{ route('works.index', [$library, 'person' => $c->person_id]) }}">{{ $c->person->name }}</a>@if(! $loop->last), @endif @endforeach</span>
            @endforeach
        </p>
        @endif
        <p class="hero-badges">
            <span class="badge accent">{{ __('catalog.kinds.'.$work->kind) }}</span>
            @if($work->pending)<span class="badge warn">{{ __('catalog.pending') }}</span>@endif
            @if($work->genre)<span class="badge">{{ $work->genre }}</span>@endif
            @if($work->series)<span class="badge">{{ $work->series }}@if($work->series_volume) · {{ $work->series_volume }}@endif</span>@endif
            @foreach ($work->subjects as $sj)<a class="badge" href="{{ route('works.index', [$library, 'subject' => $sj->id]) }}">{{ $sj->name }}</a>@endforeach
            @foreach ($work->tags as $t)<span class="badge off">#{{ $t->name }}</span>@endforeach
        </p>

        <dl class="quick">
            <div><dt>{{ __('catalog.publisher') }}</dt><dd title="{{ $main?->publisher }}">{!! $main?->publisher ? e($main?->publisher) : $dash !!}</dd></div>
            <div><dt>{{ __('catalog.published') }}</dt><dd>{!! $main?->published ? e($main?->published) : $dash !!}</dd></div>
            <div><dt>{{ __('catalog.pages') }}</dt><dd>{!! $main?->pages ? e($main?->pages) : $dash !!}</dd></div>
            <div><dt>{{ __('catalog.language') }}</dt><dd>{!! $work->language ? e(\App\Support\Languages::name($work->language)) : $dash !!}</dd></div>
            <div><dt>ISBN</dt><dd>{!! $main?->isbn ? e($main?->isbn) : $dash !!}</dd></div>
            <div><dt>{{ __('catalog.copies') }}</dt><dd>{{ $work->editions->sum(fn ($e) => $e->copies->count()) }}</dd></div>
        </dl>
    </div>
</div>

@if ($work->summary || $work->contents || $work->awards)
<div class="card">
    @if ($work->summary)<h2>{{ __('catalog.summary') }}</h2><p>{!! nl2br(e($work->summary)) !!}</p>@endif
    @if ($work->contents)<h2>{{ __('catalog.contents') }}</h2><p>{!! nl2br(e($work->contents)) !!}</p>@endif
    @if ($work->awards)<h2>{{ __('catalog.awards') }}</h2><p>{!! nl2br(e($work->awards)) !!}</p>@endif
</div>
@endif

<div class="card" id="ficha">
    <h2>{{ __('catalog.full_sheet') }} <small class="muted">{{ __('catalog.full_sheet_hint') }}</small></h2>
    <div class="sheet">
        <section>
            <h3>{{ __('catalog.sheet_work') }}</h3>
            <dl class="kv">
                <dt>{{ __('catalog.work_title') }}</dt><dd>{{ $work->title }}</dd>
                <dt>{{ __('catalog.subtitle') }}</dt><dd>{!! $work->subtitle ? e($work->subtitle) : $dash !!}</dd>
                @unless ($map)<dt>{{ __('catalog.original_title') }}</dt><dd>{!! $work->original_title ? e($work->original_title) : $dash !!}</dd>@endunless
                @if ($mag)<dt>ISSN</dt><dd>{!! $work->issn ? e($work->issn) : $dash !!}</dd>@endif
                @foreach (['author', 'translator', 'illustrator', 'editor'] as $role)@php $l = $work->contributions->where('role', $role); @endphp
                    @if ($l->isNotEmpty() || $role === 'author')<dt>{{ __('catalog.contributor_roles.'.$role) }}</dt><dd>{!! $l->isNotEmpty() ? e($l->pluck('person.name')->implode(', ')) : $dash !!}</dd>@endif
                @endforeach
                @foreach ($work->contributions->whereNotIn('role', ['author', 'translator', 'illustrator', 'editor'])->groupBy('role') as $role => $l)<dt>{{ __('catalog.contributor_roles.'.$role) }}</dt><dd>{{ $l->pluck('person.name')->implode(', ') }}</dd>@endforeach
                <dt>{{ __('catalog.series') }}</dt><dd>{!! $work->series ? e($work->series.($work->series_volume ? ' · '.$work->series_volume : '')) : $dash !!}</dd>
                <dt>{{ __('catalog.language') }}</dt><dd>{!! $work->language ? e(\App\Support\Languages::name($work->language)) : $dash !!}</dd>
                @unless ($mag || $map)
                <dt>{{ __('catalog.original_language') }}</dt><dd>{!! $work->original_language ? e(\App\Support\Languages::name($work->original_language)) : $dash !!}</dd>
                <dt>{{ __('catalog.first_published') }}</dt><dd>{!! $work->first_published ? e($work->first_published) : $dash !!}</dd>
                <dt>{{ __('catalog.country') }}</dt><dd>{!! $work->country ? e($work->country) : $dash !!}</dd>
                @endunless
                <dt>{{ __('catalog.audience') }}</dt><dd>{!! $work->audience ? e($work->audience) : $dash !!}</dd>
                <dt>{{ __('catalog.genre') }}</dt><dd>{!! $work->genre ? e($work->genre) : $dash !!}</dd>
            </dl>
        </section>
        <section>
            <h3>{{ __('catalog.classification') }}</h3>
            <dl class="kv">
                <dt>{{ __('catalog.dewey') }}</dt><dd>{!! $work->dewey ? e($work->dewey) : $dash !!}</dd>
                <dt>{{ __('catalog.udc') }}</dt><dd>{!! $work->udc ? e($work->udc) : $dash !!}</dd>
                <dt>{{ __('catalog.subjects') }}</dt><dd>@forelse ($work->subjects as $sj)<a class="badge" href="{{ route('works.index', [$library, 'subject' => $sj->id]) }}" title="{{ $sj->parent ? __('catalog.broader').': '.$sj->parent->name : '' }}">{{ $sj->name }}</a> @empty{!! $dash !!}@endforelse</dd>
                <dt>{{ __('catalog.categories') }}</dt><dd>{!! $work->categories->isNotEmpty() ? e($work->categories->pluck('name')->implode(', ')) : $dash !!}</dd>
                <dt>{{ __('catalog.tags') }}</dt><dd>@forelse ($work->tags as $t)<span class="badge">{{ $t->name }}</span> @empty{!! $dash !!}@endforelse</dd>
            </dl>
        </section>
    </div>
</div>

@include('readings._card', ['reading' => $reading])

<h2>{{ $mag ? __('catalog.issues') : ($map ? __('catalog.sheets') : __('catalog.editions')) }}</h2>
@forelse ($work->editions as $e)
<div class="card edition">
    <div class="edition-head">
        @if ($e->cover_path)<img class="cover" src="{{ route('editions.cover', [$library, $e]) }}" alt="{{ __('catalog.cover') }}">@endif
        <div class="edition-body">
            <h3>{{ $e->label() }}</h3>
            @php
                $rows = $mag
                    ? [[__('catalog.volume'), $e->volume], [__('catalog.issue_number'), $e->issue_number], [__('catalog.issue_date'), $e->published], [__('catalog.publisher'), $e->publisher]]
                    : ($map
                        ? [[__('catalog.sheet_number'), $e->sheet_number], [__('catalog.scale'), $e->scaleLabel()], [__('catalog.area'), $e->area], [__('catalog.published'), $e->published], [__('catalog.map_publisher'), $e->publisher], [__('catalog.format'), $e->format]]
                        : [['ISBN', $e->isbn], [__('catalog.publisher'), $e->publisher], [__('catalog.place'), $e->place], [__('catalog.published'), $e->published], [__('catalog.edition_number'), $e->edition_number], [__('catalog.binding'), $e->binding], [__('catalog.format'), $e->format], [__('catalog.printing'), $e->printing], [__('catalog.legal_deposit'), $e->legal_deposit], ['OCLC', $e->oclc], ['LCCN', $e->lccn]]);
                $rows = array_merge($rows, [[__('catalog.pages'), $e->pages], [__('catalog.dimensions'), $e->dimensions], [__('catalog.illustrations'), $e->illustrations], [__('catalog.weight'), $e->weight_g ? $e->weight_g.' g' : null]]);
            @endphp
            <dl class="kv sheet-kv">
                @foreach ($rows as [$label, $val])<dt>{{ $label }}</dt><dd>{!! filled($val) ? e($val) : $dash !!}</dd>@endforeach
                <dt>{{ __('catalog.url') }}</dt><dd>@if ($e->url)<a href="{{ $e->url }}" rel="noopener noreferrer" target="_blank">{{ $e->url }}</a>@else{!! $dash !!}@endif</dd>
                <dt>{{ __('catalog.notes') }}</dt><dd>{!! filled($e->notes) ? e($e->notes) : $dash !!}</dd>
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
                @if ($c->isDigital())
                    <strong>{{ __('catalog.digital.badge') }}@if($c->file_format) · {{ strtoupper($c->file_format) }}@endif</strong>
                    <span class="badge accent">{{ __('catalog.digital.sources.'.$c->digital_source) }}</span>
                    @if ($c->file_size)<span class="badge">{{ number_format($c->file_size / 1048576, 1, ',', '.') }} MB</span>@endif
                    <div>
                        @if ($link = $c->digitalLink($library->id))
                            <a href="{{ $link }}" @if($c->digital_source !== 'upload') target="_blank" rel="noopener noreferrer" @endif>{{ $c->digital_source === 'upload' ? ($c->file_name ?: __('catalog.digital.download')) : ($c->digital_source === 'paperless' ? __('catalog.digital.open_paperless', ['id' => $c->digital_location]) : $c->digital_location) }}</a>
                        @else
                            <code>{{ $c->digital_location }}</code>@if($c->digital_source === 'paperless') <span class="muted">({{ __('catalog.digital.no_paperless_url') }})</span>@endif
                        @endif
                    </div>
                @else
                <strong>{{ $c->location_id ? ($locations[$c->location_id] ?? '—') : __('catalog.no_location') }}</strong>
                <span class="badge">{{ __('catalog.conditions.'.$c->condition) }}</span>
                @endif
                @if ($c->signature)<span class="badge ok" title="{{ __('catalog.signature') }}">{{ $c->signature }}</span>@endif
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
                <form method="post" enctype="multipart/form-data" action="{{ route('copies.update', [$library, $c]) }}">@csrf @method('PUT') @include('catalog._copy-fields', ['copy' => $c])<div class="form-actions"><button type="submit">{{ __('app.save') }}</button></div></form>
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
            <form method="post" enctype="multipart/form-data" action="{{ route('copies.store', [$library, $e]) }}">@csrf @include('catalog._copy-fields', ['copy' => new \App\Models\Copy(['condition' => 'good'])])<div class="form-actions"><button type="submit">{{ __('catalog.add_copy') }}</button></div></form>
        </details>
    @endif
</div>
@empty
    <div class="card"><p class="muted">{{ $mag ? __('catalog.no_issues') : ($map ? __('catalog.no_sheets') : __('catalog.no_editions')) }}</p></div>
@endforelse
@if ($canEdit)<p><a class="btn secondary" href="{{ route('editions.create', [$library, $work]) }}"><x-icon name="plus" />{{ $mag ? __('catalog.add_issue') : ($map ? __('catalog.add_sheet') : __('catalog.add_edition')) }}</a></p>@endif
@endsection
