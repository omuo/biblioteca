<div class="modal-head">
    <h2>MARC 21 · {{ $work->title }}</h2>
    <div class="modal-actions">
        <a class="btn small" href="{{ route('works.marc.xml', [$library, $work]) }}">{{ __('catalog.marc_download') }}</a>
        <button type="button" class="secondary small" data-modal-close>{{ __('ui.close') }}</button>
    </div>
</div>
@include('catalog._marc')
