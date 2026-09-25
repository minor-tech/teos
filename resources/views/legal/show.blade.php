{{-- resources/views/legal/show.blade.php --}}
@extends('layouts.app')

@section('title', $title)

@section('content')
    <article class="teos-legal">
        @if ($draft)
            <x-alert type="warning">{{ __('legal.draft_banner') }}</x-alert>
        @endif

        {{-- Markdown written by TEOS; raw HTML in it is escaped (App\Support\LegalDocuments). --}}
        {!! $html !!}
    </article>
@endsection
