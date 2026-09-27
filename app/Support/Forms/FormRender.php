<?php

// app/Support/Forms/FormRender.php

namespace App\Support\Forms;

use App\Models\FormDocument;
use App\Models\FormTemplate;
use App\Models\Learner;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Term;

/**
 * Everything one form prints: the auto values (the snapshot of an issued form, otherwise worked out now), the
 * teacher's entries, ticks and approved texts, and, when an official template is switched on, each mapped field's
 * value at its place on the page. Without an official template the form prints on its TEOS layout.
 */
final class FormRender
{
    /**
     * @return array{document: FormDocument, definition: FormDefinition, auto: array<string, string>, template: FormTemplate|null, placed: list<array{page: int, x: float, y: float, width: float, height: float, kind: string, value: string}>, areas: list<array<string, mixed>>}
     */
    public static function for(FormDocument $document, School $school, ?Learner $learner, ?SchoolClass $class, ?Term $term): array
    {
        $definition = $document->definition();
        $auto = $document->isLocked() && ($document->data['auto'] ?? []) !== []
            ? (array) $document->data['auto']
            : FormData::auto($definition, $school, $learner, $class, $document->year, $term);

        $template = FormTemplate::activeFor($definition->key);
        $placed = [];

        if ($template !== null) {
            $live = [];
            foreach ($template->fields ?? [] as $field) {
                if (str_starts_with((string) $field['source'], 'data.')) {
                    $key = substr((string) $field['source'], 5);
                    $live[$key] ??= FormData::value($key, $school, $learner, $class, $document->year, $term);
                }
            }

            foreach ($template->fields ?? [] as $field) {
                if ($field['source'] === null) {
                    continue;
                }
                $placed[] = [...array_intersect_key($field, array_flip(['page', 'x', 'y', 'width', 'height', 'kind'])), 'value' => FormTemplateSources::value((string) $field['source'], $document, $live)];
            }
        }

        $areas = $definition->key === FormCatalog::TERMLY_REPORT ? ReportAreas::forReport($document, $learner, $class, $term) : [];

        return ['document' => $document, 'definition' => $definition, 'auto' => $auto, 'template' => $template, 'placed' => $placed, 'areas' => $areas];
    }

    /**
     * "Official template" with its source and date, or "TEOS template". A TEOS layout is never called official.
     */
    public static function templateLabel(string $formKey): string
    {
        $template = FormTemplate::activeFor($formKey);

        if ($template === null) {
            return __('forms.template_teos');
        }

        return __('forms.template_official', ['source' => $template->source, 'date' => $template->source_date?->translatedFormat('j M Y') ?? '—']);
    }
}
