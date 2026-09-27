{{-- resources/views/forms/layouts/kpsea_certificate.blade.php --}}
{{-- KPSEA Transition Leaving Certificate on the TEOS template (the official certificate's fields; no coat of arms). --}}
<header class="teos-form-title">
    <p class="teos-form-school">{{ $auto['school_name'] ?? '' }}</p>
    <h1>{{ __('forms.catalog.kpsea_certificate.name') }}</h1>
    <p class="teos-form-kind">{{ __('forms.template_teos') }}</p>
</header>

<dl class="teos-form-fields">
    @foreach (['assessment_number', 'learner_name', 'date_of_birth', 'school_name', 'admitted_on', 'admitted_grade', 'left_on', 'left_grade'] as $key)
        <dt>{{ $definition->field($key)?->label }}</dt>
        <dd>{{ $auto[$key] ?? '' }}</dd>
    @endforeach
    <dt>{{ $definition->field('course_completed')?->label }}</dt>
    <dd>{{ $document->value('input', 'course_completed') }}</dd>
</dl>

@foreach (['head_report', 'behaviour_report', 'csl'] as $key)
    <div class="teos-form-block">
        <h2 class="teos-form-heading">{{ $definition->field($key)?->label }}</h2>
        <p class="teos-form-comment">{{ data_get($document->data, 'ai.'.$key.'.text') }}</p>
    </div>
@endforeach

<div class="teos-form-signatures">
    <p><span class="teos-form-line"></span>{{ __('forms.class_teacher_sign') }}</p>
    <p><span class="teos-form-line">{{ $auto['head_name'] ?? '' }}</span>{{ __('forms.head_sign') }}</p>
</div>
