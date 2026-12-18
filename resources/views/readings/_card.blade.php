<div class="card">
    <h2>{{ __('readings.mine') }}</h2>
    <p class="muted">{{ __('readings.private') }}</p>
    <form method="post" action="{{ route('readings.save', [$library, $work]) }}">@csrf @method('PUT')
        <label>{{ __('readings.status') }}
            <select name="status">@foreach (\App\Models\Reading::STATUSES as $s)<option value="{{ $s }}" @selected(($reading?->status ?? 'read') === $s)>{{ __('readings.statuses.'.$s) }}</option>@endforeach</select></label>
        <div class="form-grid">
            <div><label>{{ __('readings.started_on') }}<input type="date" name="started_on" value="{{ $reading?->started_on?->format('Y-m-d') }}"></label></div>
            <div><label>{{ __('readings.finished_on') }}<input type="date" name="finished_on" value="{{ $reading?->finished_on?->format('Y-m-d') }}"></label></div>
        </div>
        <label>{{ __('readings.rating') }}
            <select name="rating"><option value="">—</option>@for ($i = 1; $i <= 5; $i++)<option value="{{ $i }}" @selected($reading?->rating === $i)>{{ str_repeat('★', $i) }}</option>@endfor</select></label>
        <label>{{ __('catalog.notes') }}<textarea name="notes" rows="4" maxlength="10000">{{ $reading?->notes }}</textarea></label>
        <div class="form-actions"><button type="submit">{{ __('app.save') }}</button></div>
    </form>
    @if ($reading)
        <form method="post" action="{{ route('readings.destroy', [$library, $work]) }}">@csrf @method('DELETE')<button class="small outline-danger" type="submit">{{ __('readings.remove') }}</button></form>
    @endif
</div>
