{{-- resources/views/curriculum/show.blade.php --}}
@extends('layouts.app')

@section('title', $area->name)

@section('content')
    <p class="mb-1"><a href="{{ route('curriculum.index', ['grade' => $area->grade->value]) }}">{{ __('curriculum.back') }}</a></p>
    <h1 class="teos-page-title">{{ $area->grade->label() }} · {{ $area->name }}</h1>
    <p class="text-muted small">
        @if ($area->creator)
            {{ __('curriculum.added_by', ['name' => $area->creator->name]) }}
        @endif
        @can('change', [$area, $area])
            · <a href="{{ route('curriculum.show', [$area, 'edit' => 'area']) }}">{{ __('curriculum.edit') }}</a>
        @endcan
    </p>

    @if ($editing)
        <div class="card mb-3">
            <div class="card-body">
                <h2 class="h6">{{ __('curriculum.editing') }}</h2>
                <x-safe-form :action="route('curriculum.items.update', $area)" method="PUT">
                    <input type="hidden" name="item" value="{{ $editKey }}">
                    @unless ($editKey === 'area')
                        <x-input name="number" :label="__('curriculum.number')" :value="$editing->number" maxlength="10" required />
                    @endunless
                    <x-input name="name" :label="__('curriculum.name')" :value="$editing->name" maxlength="150" required />
                    <div class="d-grid gap-2">
                        <x-button>{{ __('curriculum.save') }}</x-button>
                        <x-button variant="outline-secondary" :href="route('curriculum.show', $area)">{{ __('curriculum.cancel') }}</x-button>
                    </div>
                </x-safe-form>
                <x-safe-form :action="route('curriculum.items.destroy', $area)" method="DELETE" class="mt-3">
                    <input type="hidden" name="item" value="{{ $editKey }}">
                    <x-field-error for="item" class="d-block mb-2" />
                    <div class="d-grid">
                        <x-button variant="outline-danger">{{ $editKey === 'area' ? __('curriculum.delete_area') : __('curriculum.delete') }}</x-button>
                    </div>
                </x-safe-form>
            </div>
        </div>
    @endif

    @forelse ($area->strands as $strand)
        <div class="teos-list-row">
            <span class="d-flex justify-content-between align-items-center gap-2">
                <span class="fw-semibold">{{ $strand->number }} {{ $strand->name }}</span>
                @can('change', [$area, $strand])
                    <a href="{{ route('curriculum.show', [$area, 'edit' => 'strand-'.$strand->id]) }}" class="small">{{ __('curriculum.edit') }}</a>
                @endcan
            </span>
            @foreach ($strand->subStrands as $sub)
                <span class="d-flex justify-content-between align-items-center gap-2 ps-3 small">
                    <span>{{ $sub->number }} {{ $sub->name }}</span>
                    @can('change', [$area, $sub])
                        <a href="{{ route('curriculum.show', [$area, 'edit' => 'sub-'.$sub->id]) }}">{{ __('curriculum.edit') }}</a>
                    @endcan
                </span>
            @endforeach
        </div>
    @empty
        <p class="text-muted">{{ __('curriculum.no_strands_school') }}</p>
    @endforelse

    <h2 class="h6 mt-4">{{ __('curriculum.add_strand') }}</h2>
    <x-safe-form :action="route('curriculum.items.store', $area)">
        <x-input name="number" id="strand-number" :label="__('curriculum.number')" :help="__('curriculum.number_help')" maxlength="10" required />
        <x-input name="name" id="strand-name" :label="__('curriculum.name')" maxlength="150" required />
        <div class="d-grid"><x-button variant="outline-primary">{{ __('curriculum.add') }}</x-button></div>
    </x-safe-form>

    @if ($area->strands->isNotEmpty())
        <h2 class="h6 mt-4">{{ __('curriculum.add_sub_strand') }}</h2>
        <x-safe-form :action="route('curriculum.items.store', $area)">
            <x-select name="strand_id" :label="__('curriculum.strand')" :placeholder="__('curriculum.choose')" :options="$area->strands->mapWithKeys(fn ($strand) => [$strand->id => $strand->number.' '.$strand->name])->all()" required />
            <x-input name="number" id="sub-number" :label="__('curriculum.number')" maxlength="10" required />
            <x-input name="name" id="sub-name" :label="__('curriculum.name')" maxlength="150" required />
            <div class="d-grid"><x-button variant="outline-primary">{{ __('curriculum.add') }}</x-button></div>
        </x-safe-form>
    @endif
@endsection
