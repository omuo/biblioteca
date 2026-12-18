@php $e = $edition; $mag = ($kind ?? 'book') === 'magazine'; $map = ($kind ?? 'book') === 'map'; @endphp
<div class="form-grid">
    @if ($mag)
    <div><x-field name="volume" :label="__('catalog.volume')" :value="$e->volume" maxlength="30" /></div>
    <div><x-field name="issue_number" :label="__('catalog.issue_number')" :value="$e->issue_number" maxlength="30" /></div>
    <div><x-field name="published" :label="__('catalog.issue_date')" :value="$e->published" :hint="__('catalog.published_hint')" maxlength="20" /></div>
    <div><x-field name="publisher" :label="__('catalog.publisher')" :value="$e->publisher" /></div>
    @elseif ($map)
    <div><x-field name="sheet_number" :label="__('catalog.sheet_number')" :value="$e->sheet_number" maxlength="30" /></div>
    <div><x-field name="scale" :label="__('catalog.scale')" :value="$e->scale" :hint="__('catalog.scale_hint')" maxlength="30" /></div>
    <div class="full"><x-field name="area" :label="__('catalog.area')" :value="$e->area" :hint="__('catalog.area_hint')" /></div>
    <div><x-field name="published" :label="__('catalog.published')" :value="$e->published" :hint="__('catalog.published_hint')" maxlength="20" /></div>
    <div><x-field name="publisher" :label="__('catalog.map_publisher')" :value="$e->publisher" /></div>
    <div><x-field name="format" :label="__('catalog.format')" :value="$e->format" :hint="__('catalog.map_format_hint')" /></div>
    @else
    <div><x-field name="isbn" label="ISBN" :value="$e->isbn" :hint="__('catalog.isbn_hint')" inputmode="numeric" maxlength="30" /></div>
    <div><x-field name="legal_deposit" :label="__('catalog.legal_deposit')" :value="$e->legal_deposit" maxlength="40" /></div>
    <div><x-field name="publisher" :label="__('catalog.publisher')" :value="$e->publisher" /></div>
    <div><x-field name="place" :label="__('catalog.place')" :value="$e->place" /></div>
    <div><x-field name="published" :label="__('catalog.published')" :value="$e->published" :hint="__('catalog.published_hint')" maxlength="20" /></div>
    <div><x-field name="edition_number" :label="__('catalog.edition_number')" :value="$e->edition_number" /></div>
    <div><x-field name="binding" :label="__('catalog.binding')" :value="$e->binding" :hint="__('catalog.binding_hint')" maxlength="50" /></div>
    <div><x-field name="oclc" label="OCLC" :value="$e->oclc" maxlength="30" /></div>
    <div><x-field name="lccn" label="LCCN" :value="$e->lccn" maxlength="30" /></div>
    <div class="full"><x-field name="url" type="url" :label="__('catalog.url')" :value="$e->url" maxlength="500" /></div>
    <div><x-field name="printing" :label="__('catalog.printing')" :value="$e->printing" maxlength="50" /></div>
    <div><x-field name="format" :label="__('catalog.format')" :value="$e->format" :hint="__('catalog.format_hint')" /></div>
    @endif
    <div><x-field name="pages" type="number" :label="__('catalog.pages')" :value="$e->pages" min="1" /></div>
    <div><x-field name="dimensions" :label="__('catalog.dimensions')" :value="$e->dimensions" :hint="__('catalog.dimensions_hint')" /></div>
    <div><x-field name="illustrations" :label="__('catalog.illustrations')" :value="$e->illustrations" :hint="__('catalog.illustrations_hint')" maxlength="100" /></div>
    <div><x-field name="weight_g" type="number" :label="__('catalog.weight')" :value="$e->weight_g" min="1" /></div>
    <div class="full"><x-field name="notes" :label="__('catalog.notes')" :value="$e->notes" /></div>
    <div class="full">
        <label for="cover">{{ __('catalog.cover') }}</label>
        <input type="file" id="cover" name="cover" accept="image/jpeg,image/png,image/webp">
        <div class="hint">{{ __('catalog.cover_hint') }}</div>
        @error('cover')<div class="error">{{ $message }}</div>@enderror
        @if ($e->cover_path)<label class="check"><input type="checkbox" name="remove_cover" value="1"> {{ __('catalog.remove_cover') }}</label>@endif
    </div>
</div>
