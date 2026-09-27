{{-- resources/views/assessments/evidence.blade.php --}}
{{-- Evidence for an SBA assessment: photos of learners' work or scored sheets (private to the school), and the
     upload form (several photos at once, optionally for one learner). --}}
@extends('layouts.app')

@section('title', __('sba.evidence.title', ['name' => $assessment->name]))

@section('content')
    <div class="teos-narrow">
        <x-page-header :title="__('sba.evidence.title', ['name' => $assessment->name])" :back="route('assessments.show', $assessment)" :back-label="__('sba.evidence.back')" :description="$class->name" />
        @include('assessments.partials.links', ['active' => 'evidence'])
        <p class="small text-muted">{{ __('sba.evidence.intro') }}</p>

        <x-safe-form :action="route('assessments.evidence.store', $assessment)" enctype="multipart/form-data" class="teos-card mb-4" :reset-on-success="true">
            <x-input name="photos[]" id="field-photos" type="file" accept="image/jpeg,image/png,image/webp" multiple :label="__('sba.evidence.photos')" required />
            <x-field-error for="photos" class="d-block mb-2" />
            <x-select name="learner_id" :label="__('sba.evidence.learner')" :options="$learners" :placeholder="__('sba.evidence.whole_class')" />
            <x-input name="caption" :label="__('sba.evidence.caption')" maxlength="120" autocomplete="off" />
            <div class="d-grid"><x-button><x-icon name="upload" :size="18" />{{ __('sba.evidence.upload') }}</x-button></div>
        </x-safe-form>

        <h2 class="h6">{{ trans_choice('sba.evidence.count', $evidence->total(), ['count' => $evidence->total(), 'max' => $max]) }}</h2>
        @if ($evidence->isEmpty())
            <x-empty-state icon="evidence" :title="__('sba.evidence.none')" :text="__('sba.evidence.none_help')" />
        @else
            <ul class="teos-evidence-grid">
                @foreach ($evidence as $photo)
                    <li>
                        <figure>
                            <a href="{{ route('evidence.show', $photo) }}" target="_blank" rel="noopener">
                                <img src="{{ route('evidence.show', $photo) }}" alt="{{ $photo->caption ?? $photo->learner?->full_name ?? __('sba.evidence.photos') }}" loading="lazy" width="120" height="160">
                            </a>
                            <figcaption>
                                {{ $photo->learner?->full_name ?? $photo->caption ?? $photo->created_at->translatedFormat('j M') }}
                                <x-safe-form :action="route('evidence.destroy', $photo)" method="DELETE" class="d-inline">
                                    <button type="submit" class="btn btn-link btn-sm p-0 text-danger">{{ __('sba.evidence.delete') }}</button>
                                </x-safe-form>
                            </figcaption>
                        </figure>
                    </li>
                @endforeach
            </ul>
            <div class="mt-3">{{ $evidence->onEachSide(1)->links() }}</div>
        @endif
    </div>
@endsection
