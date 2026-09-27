{{-- resources/views/more.blade.php --}}
{{-- Everything that isn't in the bottom bar, grouped, with icons: the page behind "More" (the same list as the
     More sheet, for phones without JavaScript). Only what this user can open. --}}
@extends('layouts.app')

@section('title', __('more.title'))

@section('content')
    <div class="teos-narrow">
        <x-page-header :title="__('more.title')" />

        @foreach ($sections as $section)
            <section class="mb-4" aria-label="{{ $section['title'] ?? __('nav.groups.menu') }}">
                @if ($section['title'])
                    <h2 class="teos-menu-label px-0">{{ $section['title'] }}</h2>
                @endif
                <ul class="teos-list">
                    @foreach ($section['items'] as $link)
                        <li>
                            <a href="{{ $link['url'] }}" class="teos-list-row">
                                <span class="teos-list-row-lead">
                                    <span class="teos-list-row-icon"><x-icon :name="$link['icon'] ?? 'next'" /></span>
                                    <span class="fw-semibold">{{ $link['label'] }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach

        @if (\App\Support\SupportMode::active())
            <form method="POST" action="{{ route('support.exit') }}" class="d-grid">
                @csrf
                <x-button variant="outline-secondary">{{ __('admin.support.exit') }}</x-button>
            </form>
        @else
            <form method="POST" action="{{ route('logout') }}" class="d-grid">
                @csrf
                <x-button variant="outline-secondary"><x-icon name="sign-out" :size="18" />{{ __('auth.logout') }}</x-button>
            </form>
        @endif
    </div>
@endsection
