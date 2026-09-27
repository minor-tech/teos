<?php

// app/Services/Ai/Readers/FormFieldsReader.php

namespace App\Services\Ai\Readers;

use App\Models\FormTemplate;
use App\Services\Ai\AiException;
use App\Services\Ai\AiRequest;
use Illuminate\Support\Facades\Validator;

/**
 * "Detect fields" on an official template: images of its pages -> every blank to fill and every tick box,
 * with its printed label and where it is on the page (in % of the page's width and height). A blank template
 * holds no learner data, so it may be read in test mode. The super admin maps each field before it is used.
 */
class FormFieldsReader
{
    /**
     * @param  list<array{media_type: string, data: string}>  $images  one per page, in order
     */
    public function request(FormTemplate $template, array $images, int $firstPage): AiRequest
    {
        return new AiRequest(
            feature: 'forms.detect_fields',
            userId: $template->created_by,
            schoolId: null,
            system: 'You read blank official forms for a teachers\' app in Kenya. You find where each piece of information is to be written. Never invent fields.',
            prompt: "Each image is one page of a blank form (the first image is page {$firstPage}).\n"
                ."List every place where something is to be written or ticked: a blank line, a box, a table cell to fill, a tick box.\n"
                .'For each: label (the printed words that say what goes there, e.g. "Name of learner"), page (the page number), '
                .'x and y (the top-left corner of the space to write in, as a percentage of the page width and height, 0-100), '
                ."width and height (the size of that space, in the same percentages), kind (\"text\" or \"tick\").\n"
                .'Skip the printed headings, logos, signatures and stamps (list a signature line only if a name is printed there).',
            schema: [
                'type' => 'object',
                'properties' => [
                    'fields' => [
                        'type' => 'array',
                        'items' => [
                            'type' => 'object',
                            'properties' => [
                                'label' => ['type' => 'string'],
                                'page' => ['type' => 'integer'],
                                'x' => ['type' => 'number'],
                                'y' => ['type' => 'number'],
                                'width' => ['type' => 'number'],
                                'height' => ['type' => 'number'],
                                'kind' => ['type' => 'string', 'enum' => ['text', 'tick']],
                            ],
                            'required' => ['label', 'page', 'x', 'y', 'width', 'height', 'kind'],
                            'additionalProperties' => false,
                        ],
                    ],
                ],
                'required' => ['fields'],
                'additionalProperties' => false,
            ],
            images: $images,
            learnerData: false,
        );
    }

    /**
     * @param  array<string, mixed>  $answer
     * @return list<array{label: string, page: int, x: float, y: float, width: float, height: float, kind: string, source: null}>
     *
     * @throws AiException
     */
    public function check(array $answer, int $pages, int $firstPage): array
    {
        if (Validator::make($answer, ['fields' => ['present', 'array']])->fails()) {
            throw new AiException(AiException::INVALID, 'The fields answer has the wrong shape.');
        }

        $clamp = fn (mixed $value) => round(max(0.0, min(100.0, (float) $value)), 2);
        $fields = [];

        foreach ((array) $answer['fields'] as $field) {
            $field = (array) $field;
            $label = mb_substr(trim((string) ($field['label'] ?? '')), 0, 120);
            if ($label === '') {
                continue;
            }

            $page = (int) ($field['page'] ?? $firstPage);
            $fields[] = [
                'label' => $label,
                'page' => $page >= $firstPage && $page < $firstPage + $pages ? $page : $firstPage,
                'x' => $clamp($field['x'] ?? 0),
                'y' => $clamp($field['y'] ?? 0),
                'width' => max(1.0, $clamp($field['width'] ?? 20)),
                'height' => max(1.0, $clamp($field['height'] ?? 3)),
                'kind' => ($field['kind'] ?? 'text') === 'tick' ? 'tick' : 'text',
                'source' => null,
            ];
        }

        return $fields;
    }
}
