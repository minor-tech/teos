{{-- resources/views/legal/partials/agree-checkbox.blade.php --}}
{{-- Consent checkbox with links to both documents. Never ticked by default. --}}
<x-checkbox name="accept_legal">
    {!! __('legal.agree', [
        'terms' => '<a href="'.e(route('legal.terms')).'" target="_blank">'.e(__('legal.terms_link')).'</a>',
        'privacy' => '<a href="'.e(route('legal.privacy')).'" target="_blank">'.e(__('legal.privacy_link')).'</a>',
    ]) !!}
</x-checkbox>
