{{-- resources/views/layouts/partials/nav-slots.blade.php --}}
{{-- Empty placeholders; real navigation items arrive with later sprints. --}}
<ul class="teos-nav-list">
    @for ($i = 1; $i <= 4; $i++)
        <li class="teos-nav-slot" aria-hidden="true">
            <span class="teos-nav-slot-icon"></span>
            <span class="teos-nav-slot-label"></span>
        </li>
    @endfor
</ul>
