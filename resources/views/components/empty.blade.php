@props(['icon' => 'inbox'])
<div class="empty">
    <x-icon :name="$icon" />
    <p>{{ $slot }}</p>
    @isset($action){{ $action }}@endisset
</div>
