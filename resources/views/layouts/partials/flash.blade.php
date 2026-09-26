{{-- resources/views/layouts/partials/flash.blade.php --}}
{{-- Flash messages (redirect()->with('success'|'info'|'warning'|'error', $message)) as small toasts:
     top-right on desktops, top on phones. Success and info fade out; warnings and errors stay until closed. --}}
<div class="teos-flash" data-teos-flash>
    @foreach (['success' => 'success', 'info' => 'info', 'warning' => 'warning', 'error' => 'danger'] as $key => $type)
        @if (session()->has($key))
            <x-toast :type="$type">{{ session($key) }}</x-toast>
        @endif
    @endforeach
</div>
