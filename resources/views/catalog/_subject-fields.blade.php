<div class="form-grid">
    <div><label>{{ __('app.fields.name') }}<input type="text" name="name" value="{{ $s->name }}" required maxlength="200"></label></div>
    <div><label>{{ __('catalog.scheme') }}<select name="scheme">@foreach (\App\Models\Subject::SCHEMES as $k)<option value="{{ $k }}" @selected($s->scheme === $k)>{{ __('catalog.schemes.'.$k) }}</option>@endforeach</select></label></div>
    <div><label>{{ __('catalog.code') }}<input type="text" name="code" value="{{ $s->code }}" maxlength="60"></label></div>
    <div><label>{{ __('catalog.broader') }}<select name="parent_id"><option value="">—</option>@foreach ($subjectOptions as $pid => $pname)@if($pid != $s->id)<option value="{{ $pid }}" @selected($s->parent_id == $pid)>{{ $pname }}</option>@endif @endforeach</select></label></div>
    <div class="full"><label>{{ __('catalog.scope_note') }}<input type="text" name="note" value="{{ $s->note }}" maxlength="2000"></label></div>
</div>
@error('name')<div class="error">{{ $message }}</div>@enderror
@error('parent_id')<div class="error">{{ $message }}</div>@enderror
