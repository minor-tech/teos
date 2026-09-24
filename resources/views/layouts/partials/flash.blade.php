{{-- resources/views/layouts/partials/flash.blade.php --}}
{{-- Flash messages: redirect()->with('success'|'info'|'warning'|'error', $message) --}}
<div class="teos-flash" data-teos-flash>
    @foreach (['success' => 'success', 'info' => 'info', 'warning' => 'warning', 'error' => 'danger'] as $key => $type)
        @if (session()->has($key))
            <x-alert :type="$type" dismissible>{{ session($key) }}</x-alert>
        @endif
    @endforeach
</div>
