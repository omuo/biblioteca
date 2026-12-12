<label>{{ __('catalog.location') }}
    <select name="location_id"><option value="">{{ __('catalog.no_location') }}</option>@foreach ($locations as $lid => $path)<option value="{{ $lid }}" @selected($copy->location_id == $lid)>{{ $path }}</option>@endforeach</select></label>
<label>{{ __('catalog.condition') }}
    <select name="condition">@foreach (\App\Models\Copy::CONDITIONS as $k)<option value="{{ $k }}" @selected($copy->condition === $k)>{{ __('catalog.conditions.'.$k) }}</option>@endforeach</select></label>
<div class="form-grid">
    <div><label>{{ __('catalog.acquired_on') }}<input type="date" name="acquired_on" value="{{ $copy->acquired_on?->format('Y-m-d') }}"></label></div>
    <div><label>{{ __('catalog.acquired_from') }}<input type="text" name="acquired_from" maxlength="255" value="{{ $copy->acquired_from }}"></label></div>
</div>
<label>{{ __('catalog.notes') }}<input type="text" name="notes" maxlength="5000" value="{{ $copy->notes }}"></label>
