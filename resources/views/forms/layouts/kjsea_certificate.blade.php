{{-- resources/views/forms/layouts/kjsea_certificate.blade.php --}}
{{-- KJSEA School Leaving Certificate on the TEOS template (the fields of the official certificate; no coat of arms:
     that only appears on an uploaded official template). --}}
<header class="teos-form-title">
    <p class="teos-form-school">{{ $auto['school_name'] ?? '' }}</p>
    <h1>{{ __('forms.catalog.kjsea_certificate.name') }}</h1>
    <p class="teos-form-kind">{{ __('forms.template_teos') }}</p>
</header>

<dl class="teos-form-fields">
    @foreach (['learner_name', 'upi', 'date_of_birth', 'assessment_number', 'year_completed'] as $key)
        <dt>{{ $definition->field($key)?->label }}</dt>
        <dd>{{ $auto[$key] ?? '' }}</dd>
    @endforeach
</dl>

<div class="teos-form-columns">
    @include('forms.layouts.partials.ticks', ['key' => 'competencies'])
    @include('forms.layouts.partials.ticks', ['key' => 'values'])
</div>

<div class="teos-form-block">
    <h2 class="teos-form-heading">{{ __('forms.pci_title') }}</h2>
    @foreach (['pci_citizenship', 'pci_health', 'pci_life_skills', 'pci_social_economic', 'cocurricular'] as $key)
        <p class="teos-form-comment"><strong>{{ $definition->field($key)?->label }}:</strong> {{ data_get($document->data, 'ai.'.$key.'.text') }}</p>
    @endforeach
</div>

<div class="teos-form-signatures">
    <p><span class="teos-form-line"></span>{{ __('forms.class_teacher_sign') }}</p>
    <p><span class="teos-form-line">{{ $auto['head_name'] ?? '' }}</span>{{ __('forms.head_sign') }}</p>
</div>
<p class="teos-form-note">{{ __('forms.kjsea_note') }}</p>
