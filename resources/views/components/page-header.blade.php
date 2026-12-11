@props(['title'])
<div class="page-header">
    <h1>{{ $title }}{{ $badge ?? '' }}</h1>
    @isset($actions)<div class="actions">{{ $actions }}</div>@endisset
</div>
