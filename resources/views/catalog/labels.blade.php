@extends('layouts.app')
@section('title', __('catalog.labels'))
@section('content')
<style>
.labels{display:grid;grid-template-columns:repeat(auto-fill,minmax(3.2cm,1fr));gap:.25cm;margin-top:1rem}
.label{border:1px dashed #999;border-radius:3px;padding:.25cm .15cm;text-align:center;font-family:Georgia,serif;line-height:1.25;font-size:13pt;break-inside:avoid;min-height:3.5cm;display:flex;flex-direction:column;justify-content:center;background:#fff;color:#000}
.label span{display:block;word-break:break-all}
.label small{display:block;margin-top:.2cm;font-size:7pt;color:#555}
@media print{.labels{gap:0}.label{border:1px dotted #bbb;border-radius:0}.no-print{display:none!important}}
</style>
<h1 class="no-print">{{ __('catalog.labels') }}</h1>
<p class="muted no-print">{{ __('catalog.labels_help') }}</p>
<p class="no-print"><button type="button" onclick="window.print()">{{ __('catalog.print') }}</button></p>
@if ($labels->isEmpty())
    <p class="muted no-print">{{ __('catalog.labels_none') }}</p>
@else
    <div class="labels">
        @foreach ($labels as $l)
            <div class="label">@foreach (preg_split('/\s+/u', $l['signature']) as $part)<span>{{ $part }}</span>@endforeach<small>{{ \Illuminate\Support\Str::limit($l['copy']->edition->work->title, 24) }}</small></div>
        @endforeach
    </div>
@endif
@endsection
