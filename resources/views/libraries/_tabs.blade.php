@php $canManage = \Illuminate\Support\Facades\Gate::allows('manage-library', $library); $hasRole = auth()->user()->roleIn($library); @endphp
<nav class="tabs" aria-label="{{ $library->name }}">
    @if ($hasRole)<a href="{{ route('works.index', $library) }}" @if($active === 'catalog') aria-current="page" @endif><x-icon name="book" />{{ __('catalog.title') }}</a>@endif
    @if ($hasRole)<a href="{{ route('loans.index', $library) }}" @if($active === 'loans') aria-current="page" @endif>{{ __('loans.title') }}</a>@endif
    @if ($hasRole)<a href="{{ route('readings.index', $library) }}" @if($active === 'readings') aria-current="page" @endif>{{ __('readings.title') }}</a>@endif
    @if ($hasRole)<a href="{{ route('organize', $library) }}" @if($active === 'organize') aria-current="page" @endif>{{ __('catalog.organize') }}</a>@endif
    @if ($canManage)
        <span class="tabs-sep" aria-hidden="true"></span>
        <a href="{{ route('libraries.manage', $library) }}" @if($active === 'members') aria-current="page" @endif><x-icon name="users" />{{ __('app.members.title') }}</a>
        <a href="{{ route('libraries.audit', $library) }}" @if($active === 'audit') aria-current="page" @endif><x-icon name="shield" />{{ __('app.nav.audit') }}</a>
    @endif
</nav>
