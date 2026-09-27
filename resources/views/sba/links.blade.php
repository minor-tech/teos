{{-- resources/views/sba/links.blade.php --}}
{{-- "Which of your learning areas is KNEC's …?" for the names in this year's schedule TEOS couldn't match, in the
     teacher's grades. Answered once for the whole school. --}}
@extends('layouts.app')

@section('title', __('sba.links.title'))

@section('content')
    <div class="teos-narrow">
        <x-page-header :title="__('sba.links.title')" :back="route('sba.index')" :back-label="__('sba.back')" :description="__('sba.links.intro')" />

        @if ($unmatched === [])
            <x-empty-state icon="check" :title="__('sba.links.none')">
                <div class="d-grid"><x-button variant="outline-primary" :href="route('sba.index')">{{ __('sba.title') }}</x-button></div>
            </x-empty-state>
        @else
            <x-safe-form :action="route('sba.links.update')" method="PUT">
                <x-field-error for="links" class="d-block mb-2" />
                @foreach ($unmatched as $index => $item)
                    <x-select
                        :name="'links['.$item['key'].']'"
                        :id="'link-'.$index"
                        :label="__('sba.links.grade_name', ['grade' => $item['grade']->label(), 'name' => $item['name']])"
                        :options="$item['options'] + ['none' => __('sba.links.not_taught')]"
                        :placeholder="__('sba.links.choose')"
                    />
                @endforeach
                <div class="teos-sticky-actions d-grid"><x-button>{{ __('sba.links.save') }}</x-button></div>
            </x-safe-form>
        @endif
    </div>
@endsection
