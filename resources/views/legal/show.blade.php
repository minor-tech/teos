{{-- resources/views/legal/show.blade.php --}}
{{-- Terms and privacy as a readable document on the public website (the content stays DRAFT until approved). --}}
@extends('layouts.public')

@section('title', $title.' · '.__('ui.app_name'))

@section('content')
    <section class="teos-site-section">
        <div class="teos-site-container">
            <article class="teos-legal teos-card">
                @if ($draft)
                    <x-alert type="warning">{{ __('legal.draft_banner') }}</x-alert>
                @endif

                {{-- Markdown written by TEOS; raw HTML in it is escaped (App\Support\LegalDocuments). --}}
                {!! $html !!}
            </article>
        </div>
    </section>
@endsection
