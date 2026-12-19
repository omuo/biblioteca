<p class="lead">{{ __('catalog.marc_help') }}</p>
@foreach ($records as $r)
<div class="card">
    <pre class="marc">@foreach ($r['fields'] as $f){{ $f['tag'] }} @if (isset($f['value'])){{ $f['value'] }}@else{{ str_replace(' ', '#', $f['ind']) }} @foreach ($f['subs'] as [$c, $v])${{ $c }}{{ $v }} @endforeach @endif

@endforeach</pre>
</div>
@endforeach
