{{-- resources/views/forms/layouts/termly_report.blade.php --}}
{{-- The termly report on the TEOS template: learner and term, attendance, competencies and values, co-curricular,
     the class teacher's and head's comments, closing and opening dates. Learning areas are added in Sprint F5. --}}
<header class="teos-form-title">
    <p class="teos-form-school">{{ $auto['school_name'] ?? '' }}</p>
    <h1>{{ __('forms.catalog.termly_report.name') }}</h1>
    <p class="teos-form-kind">{{ $auto['term'] ?? '' }} · {{ __('forms.template_teos') }}</p>
</header>

<dl class="teos-form-fields">
    @foreach (['learner_name', 'admission_number', 'class_name', 'attendance'] as $key)
        <dt>{{ $definition->field($key)?->label }}</dt>
        <dd>{{ $auto[$key] ?? '' }}</dd>
    @endforeach
</dl>

@includeWhen(View::exists('forms.layouts.partials.report-areas'), 'forms.layouts.partials.report-areas')

<div class="teos-form-columns">
    @include('forms.layouts.partials.ticks', ['key' => 'competencies'])
    @include('forms.layouts.partials.ticks', ['key' => 'values'])
</div>

@foreach (['cocurricular', 'class_teacher_comment', 'head_comment'] as $key)
    <div class="teos-form-block">
        <h2 class="teos-form-heading">{{ $definition->field($key)?->label }}</h2>
        <p class="teos-form-comment">{{ data_get($document->data, 'ai.'.$key.'.text') }}</p>
    </div>
@endforeach

<dl class="teos-form-fields">
    <dt>{{ $definition->field('closing_date')?->label }}</dt>
    <dd>{{ $document->value('input', 'closing_date') }}</dd>
    <dt>{{ $definition->field('opening_date')?->label }}</dt>
    <dd>{{ $document->value('input', 'opening_date') }}</dd>
</dl>

<div class="teos-form-signatures">
    <p><span class="teos-form-line"></span>{{ __('forms.class_teacher_sign') }}</p>
    <p><span class="teos-form-line">{{ $auto['head_name'] ?? '' }}</span>{{ __('forms.head_sign') }}</p>
</div>
