{{-- resources/views/layouts/partials/support-banner.blade.php --}}
{{-- Shown on every page while the super admin is signed in as someone else. --}}
@if (\App\Support\SupportMode::active() && auth()->check())
    <div class="teos-support-banner" role="status">
        <span>{{ __('admin.support.banner', ['name' => auth()->user()->name, 'school' => auth()->user()->school?->name ?? '—']) }}</span>
        <form method="POST" action="{{ route('support.exit') }}">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('admin.support.exit') }}</button>
        </form>
    </div>
@endif
