@extends('layouts.app')
@section('title', 'MARC · '.$work->title)
@section('content')
<p class="breadcrumb"><a href="{{ route('works.show', [$library, $work]) }}">{{ $work->title }}</a></p>
<x-page-header title="MARC 21">
    <x-slot:actions><a class="btn" href="{{ route('works.marc.xml', [$library, $work]) }}">{{ __('catalog.marc_download') }}</a></x-slot:actions>
</x-page-header>
<p class="lead">{{ __('catalog.marc_help') }}</p>
@foreach ($records as $r)
<div class="card">
    <pre style="white-space:pre-wrap;overflow-x:auto;font-size:.85rem">@foreach ($r['fields'] as $f){{ $f['tag'] }} @if (isset($f['value'])){{ $f['value'] }}@else{{ str_replace(' ', '#', $f['ind']) }} @foreach ($f['subs'] as [$c, $v])${{ $c }}{{ $v }} @endforeach @endif

@endforeach</pre>
</div>
@endforeach
@endsection
