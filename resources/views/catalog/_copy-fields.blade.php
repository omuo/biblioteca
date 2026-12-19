<div data-copy-form>
<label>{{ __('catalog.digital.medium') }}
    <select name="medium" data-medium><option value="physical" @selected(! $copy->isDigital())>{{ __('catalog.digital.physical') }}</option><option value="digital" @selected($copy->isDigital())>{{ __('catalog.digital.digital') }}</option></select></label>
<fieldset data-digital @hidden(! $copy->isDigital())>
    <legend>{{ __('catalog.digital.badge') }}</legend>
    <div class="form-grid">
        <div><label>{{ __('catalog.digital.source') }}
            <select name="digital_source" data-source>@foreach (\App\Models\Copy::SOURCES as $src)<option value="{{ $src }}" @selected(($copy->digital_source ?? 'path') === $src)>{{ __('catalog.digital.sources.'.$src) }}</option>@endforeach</select></label></div>
        <div><label>{{ __('catalog.digital.format') }}<input type="text" name="file_format" maxlength="20" value="{{ $copy->file_format }}" placeholder="PDF, EPUB, DWG…"></label></div>
    </div>
    <label data-for="path url paperless">{{ __('catalog.digital.location') }}<input type="text" name="digital_location" maxlength="1000" value="{{ $copy->digital_source === 'upload' ? '' : $copy->digital_location }}" placeholder="{{ __('catalog.digital.location_hint') }}"></label>
    <label data-for="upload">{{ __('catalog.digital.file') }}<input type="file" name="file">
        <small class="muted">{{ __('catalog.digital.file_hint') }}@if($copy->file_path) {{ __('catalog.digital.file_current', ['name' => $copy->file_name]) }}@endif</small></label>
    @if ($copy->file_path)<label data-for="upload"><input type="checkbox" name="remove_file" value="1"> {{ __('catalog.digital.remove_file') }}</label>@endif
</fieldset>
<div data-physical @hidden($copy->isDigital())>
<label>{{ __('catalog.location') }}
    <select name="location_id"><option value="">{{ __('catalog.no_location') }}</option>@foreach ($locations as $lid => $path)<option value="{{ $lid }}" @selected($copy->location_id == $lid)>{{ $path }}</option>@endforeach</select></label>
<label>{{ __('catalog.condition') }}
    <select name="condition">@foreach (\App\Models\Copy::CONDITIONS as $k)<option value="{{ $k }}" @selected($copy->condition === $k)>{{ __('catalog.conditions.'.$k) }}</option>@endforeach</select></label>
</div>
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
</div>
