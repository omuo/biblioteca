<label>{{ __('loans.borrower_member') }}
    <select name="borrower_user_id"><option value="">{{ __('loans.borrower_external') }}</option>@foreach ($members as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach</select></label>
<label>{{ __('loans.borrower_name') }}<input type="text" name="borrower_name" maxlength="255"></label>
<div class="form-grid">
    <div><label>{{ __('loans.lent_on') }}<input type="date" name="lent_on" value="{{ today()->format('Y-m-d') }}" required></label></div>
    <div><label>{{ __('loans.due_on') }}<input type="date" name="due_on" value="{{ today()->addDays(30)->format('Y-m-d') }}"></label></div>
</div>
<label>{{ __('catalog.notes') }}<input type="text" name="notes" maxlength="2000"></label>
