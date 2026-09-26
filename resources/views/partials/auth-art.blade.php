{{-- resources/views/partials/auth-art.blade.php --}}
{{-- The sign-in picture (after the reference's circle behind frosted glass): a blue circle, and a glass card
     showing a register that marks itself. Pure CSS shapes, no image to download. $large: the desktop version. --}}
<div @class(['teos-art', 'is-large' => $large ?? false])>
    <span class="teos-art-sun"></span>
    <span class="teos-art-glass">
        @if ($large ?? false)
            <span class="teos-art-row"><span class="teos-art-line"></span><span class="teos-art-chip is-present">P</span></span>
            <span class="teos-art-row"><span class="teos-art-line is-short"></span><span class="teos-art-chip is-absent">A</span></span>
            <span class="teos-art-row"><span class="teos-art-line"></span><span class="teos-art-chip is-present">P</span></span>
        @endif
    </span>
</div>
