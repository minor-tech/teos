<?php

// app/Support/Forms/FormTemplateSources.php

namespace App\Support\Forms;

use App\Models\FormDocument;

/**
 * What an official template's field can be mapped to: any TEOS data source (school, learner, class, term…) or
 * one of the form's own parts (a short entry, an AI-drafted text, one tick box).
 */
final class FormTemplateSources
{
    /**
     * @return array<string, string> source key => label, for the mapping dropdown
     */
    public static function for(string $formKey): array
    {
        $definition = FormCatalog::find($formKey);
        $options = [];

        foreach (FormData::sources() as $key => $label) {
            $options['data.'.$key] = $label;
        }

        foreach ($definition?->fields ?? [] as $field) {
            match ($field->kind) {
                FormField::INPUT => $options['input.'.$field->key] = $field->label,
                FormField::AI => $options['ai.'.$field->key] = $field->label,
                FormField::TICKS => $options += array_combine(
                    array_map(fn (string $option) => 'tick.'.$field->key.'.'.$option, array_keys($field->options)),
                    array_map(fn (string $label) => $field->label.': '.$label, array_values($field->options)),
                ),
                default => null,
            };
        }

        return $options;
    }

    /**
     * What a mapped field prints for this form: text, or "✓" / "" for a tick box.
     *
     * @param  array<string, string>  $live  FormData values by source key (for data.* sources)
     */
    public static function value(string $source, FormDocument $document, array $live): string
    {
        [$group, $rest] = array_pad(explode('.', $source, 2), 2, '');

        return match ($group) {
            'data' => (string) ($live[$rest] ?? ''),
            'input' => (string) $document->value('input', $rest, ''),
            'ai' => (string) data_get($document->data, 'ai.'.$rest.'.text', ''),
            'tick' => in_array(substr($rest, strpos($rest, '.') + 1), (array) $document->value('ticks', strstr($rest, '.', true), []), true) ? '✓' : '',
            default => '',
        };
    }
}
