<label>{{ __('catalog.location') }}
    <select name="location_id"><option value="">{{ __('catalog.no_location') }}</option>@foreach ($locations as $lid => $path)<option value="{{ $lid }}" @selected($copy->location_id == $lid)>{{ $path }}</option>@endforeach</select></label>
<label>{{ __('catalog.condition') }}
    <select name="condition">@foreach (\App\Models\Copy::CONDITIONS as $k)<option value="{{ $k }}" @selected($copy->condition === $k)>{{ __('catalog.conditions.'.$k) }}</option>@endforeach</select></label>
<div class="form-grid">
    <div><label>{{ __('catalog.acquired_on') }}<input type="date" name="acquired_on" value="{{ $copy->acquired_on?->format('Y-m-d') }}"></label></div>
    <div><label>{{ __('catalog.acquired_from') }}<input type="text" name="acquired_from" maxlength="255" value="{{ $copy->acquired_from }}"></label></div>
</div>
<div class="form-grid">
    <div><label>{{ __('catalog.signature') }}<input type="text" name="signature" maxlength="60" value="{{ $copy->signature }}" placeholder="{{ __('catalog.signature_auto') }}"></label></div>
    <div><label>{{ __('catalog.inventory_number') }}<input type="text" name="inventory_number" maxlength="40" value="{{ $copy->inventory_number }}"></label></div>
    <div><label>{{ __('catalog.barcode') }}<input type="text" name="barcode" maxlength="40" value="{{ $copy->barcode }}"></label></div>
    <div><label>{{ __('catalog.acquisition_method') }}<select name="acquisition_method"><option value="">—</option>@foreach (\App\Models\Copy::METHODS as $m)<option value="{{ $m }}" @selected($copy->acquisition_method === $m)>{{ __('catalog.methods.'.$m) }}</option>@endforeach</select></label></div>
    <div><label>{{ __('catalog.current_value') }}<input type="text" inputmode="decimal" name="current_value" value="{{ $copy->current_value }}"></label></div>
    <div><label>{{ __('catalog.price') }}<input type="text" inputmode="decimal" name="price" value="{{ $copy->price }}"></label></div>
    <div><label>{{ __('catalog.currency') }}<input type="text" name="currency" maxlength="3" value="{{ $copy->currency ?: 'EUR' }}"></label></div>
</div>
<label>{{ __('catalog.inscription') }}<input type="text" name="inscription" maxlength="255" value="{{ $copy->inscription }}" placeholder="{{ __('catalog.inscription_hint') }}"></label>
<label>{{ __('catalog.notes') }}<input type="text" name="notes" maxlength="5000" value="{{ $copy->notes }}"></label>
