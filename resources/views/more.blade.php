{{-- resources/views/more.blade.php --}}
{{-- Everything that doesn't fit the bottom bar, grouped; only what this user can open. --}}
@extends('layouts.app')

@section('title', __('more.title'))

@section('content')
    <div class="teos-narrow">
        <h1 class="teos-page-title">{{ __('more.title') }}</h1>

        @foreach ($groups as $title => $links)
            <h2 class="h6 text-muted mt-3">{{ $title }}</h2>
            @foreach ($links as $link)
                <a href="{{ $link['url'] }}" class="teos-list-row"><span class="fw-semibold">{{ $link['label'] }}</span></a>
            @endforeach
        @endforeach

        @if (\App\Support\SupportMode::active())
            <form method="POST" action="{{ route('support.exit') }}" class="d-grid mt-4">
                @csrf
                <x-button variant="outline-secondary">{{ __('admin.support.exit') }}</x-button>
            </form>
        @else
            <form method="POST" action="{{ route('logout') }}" class="d-grid mt-4">
                @csrf
                <x-button variant="outline-secondary">{{ __('auth.logout') }}</x-button>
            </form>
        @endif
    </div>
@endsection
