<?php

// app/Support/Forms/FormDefinition.php

namespace App\Support\Forms;

use App\Enums\Grade;

/**
 * A form TEOS fills: who it is for (one learner, or a class for one week), the grades it applies to, its
 * fields, whether it is issued (locked, numbered) and where the official template file would be.
 */
final readonly class FormDefinition
{
    public const LEARNER = 'learner';

    public const CLASS_WEEK = 'class_week';

    /**
     * @param  list<Grade>|null  $grades  null = every grade
     * @param  list<FormField>  $fields
     */
    public function __construct(
        public string $key,
        public string $subject,
        public ?array $grades,
        public array $fields,
        public bool $issued,
        public string $numberPrefix,
        public ?string $officialFile = null,
    ) {}

    public function name(): string
    {
        return __('forms.catalog.'.$this->key.'.name');
    }

    public function description(): string
    {
        return __('forms.catalog.'.$this->key.'.description');
    }

    public function appliesTo(Grade $grade): bool
    {
        return $this->grades === null || in_array($grade, $this->grades, true);
    }

    public function field(string $key): ?FormField
    {
        foreach ($this->fields as $field) {
            if ($field->key === $key) {
                return $field;
            }
        }

        return null;
    }

    /**
     * @return list<FormField>
     */
    public function fieldsOfKind(string $kind): array
    {
        return array_values(array_filter($this->fields, fn (FormField $field) => $field->kind === $kind));
    }
}
