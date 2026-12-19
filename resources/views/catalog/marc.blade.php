@extends('layouts.app')
@section('title', 'MARC · '.$work->title)
@section('content')
<p class="breadcrumb"><a href="{{ route('works.show', [$library, $work]) }}">{{ $work->title }}</a></p>
<x-page-header title="MARC 21">
    <x-slot:actions><a class="btn" href="{{ route('works.marc.xml', [$library, $work]) }}">{{ __('catalog.marc_download') }}</a></x-slot:actions>
</x-page-header>
@include('catalog._marc')
@endsection
