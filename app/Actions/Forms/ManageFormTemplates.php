<?php

// app/Actions/Forms/ManageFormTemplates.php

namespace App\Actions\Forms;

use App\Enums\Permission;
use App\Jobs\DetectFormFields;
use App\Models\FormTemplate;
use App\Models\User;
use App\Services\Ai\AiSpend;
use App\Support\Audit;
use App\Support\Forms\FormCatalog;
use App\Support\Forms\FormTemplateSources;
use App\Support\Knec\KnecFiles;
use App\Support\Scans\ScanImages;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The super admin brings in an official template: the source (who publishes it, the date), the PDF when there
 * is one, and an image of each page (the layout TEOS prints on; TEOS can't turn PDF pages into images itself).
 * "Detect fields" asks AI to find the blanks (no learner data: allowed in test mode); the super admin maps each
 * one to TEOS data and switches the template on. Only then is the form labelled "Official template".
 */
class ManageFormTemplates
{
    /**
     * @param  array<string, mixed>  $input  form_key, source, source_date, file (PDF, optional), pages[] (images)
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function upload(User $actor, array $input): FormTemplate
    {
        self::authorize($actor);

        $data = Validator::make($input, [
            'form_key' => ['required', Rule::in(array_map(fn ($definition) => $definition->key, FormCatalog::all()))],
            'source' => ['required', 'string', 'max:200'],
            'source_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'file' => ['nullable', 'file', 'max:20480', 'mimes:pdf', 'extensions:pdf'],
            'pages' => ['required', 'array', 'min:1', 'max:6'],
            'pages.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:'.(int) config('teos.scans.max_photo_kb')],
        ], ['pages.required' => __('forms.templates.need_pages')])->validate();

        /** @var UploadedFile|null $file */
        $file = $data['file'] ?? null;

        $template = (new FormTemplate)->forceFill([
            'form_key' => $data['form_key'],
            'source' => trim($data['source']),
            'source_date' => $data['source_date'] ?? null,
            'file_path' => $file !== null ? KnecFiles::store($file) : null,
            'page_images' => array_map(fn (UploadedFile $page) => ScanImages::storeIn($page, 'form-templates'), array_values($data['pages'])),
            'status' => FormTemplate::DRAFT,
            'created_by' => $actor->id,
        ]);
        $template->save();

        Audit::record('form_template.uploaded', $actor, $template, ['form' => $template->form_key]);

        return $template;
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function detect(User $actor, FormTemplate $template): void
    {
        self::authorize($actor);

        if (! AiSpend::configured() || ! AiSpend::withinBudget()) {
            throw ValidationException::withMessages(['template' => __(AiSpend::configured() ? 'scans.errors.over_budget' : 'scans.errors.not_configured')]);
        }

        $template->forceFill(['status' => 'detecting', 'error' => null])->save();
        DetectFormFields::dispatch($template->id);
    }

    /**
     * Saves each field's mapping (and position corrections). With activate, the template replaces the TEOS layout
     * (any other active template for the same form is switched off).
     *
     * @param  array<string, mixed>  $input  fields[i][label|page|x|y|width|height|kind|source|include], activate
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function map(User $actor, FormTemplate $template, array $input): FormTemplate
    {
        self::authorize($actor);

        $sources = array_keys(FormTemplateSources::for($template->form_key));
        $data = Validator::make($input, [
            'fields' => ['nullable', 'array', 'max:120'],
            'fields.*.label' => ['nullable', 'string', 'max:120'],
            'fields.*.page' => ['required', 'integer', 'between:1,'.count($template->page_images ?? [1])],
            'fields.*.x' => ['required', 'numeric', 'between:0,100'],
            'fields.*.y' => ['required', 'numeric', 'between:0,100'],
            'fields.*.width' => ['required', 'numeric', 'between:0.5,100'],
            'fields.*.height' => ['required', 'numeric', 'between:0.5,100'],
            'fields.*.kind' => ['required', 'in:text,tick'],
            'fields.*.source' => ['nullable', Rule::in($sources)],
            'activate' => ['nullable', 'boolean'],
        ])->validate();

        $fields = [];
        foreach ($data['fields'] ?? [] as $field) {
            // The empty "add a field" row, or a row cleared on purpose.
            if (trim((string) ($field['label'] ?? '')) === '') {
                continue;
            }
            $fields[] = [
                'label' => trim($field['label']),
                'page' => (int) $field['page'],
                'x' => (float) $field['x'], 'y' => (float) $field['y'], 'width' => (float) $field['width'], 'height' => (float) $field['height'],
                'kind' => $field['kind'],
                'source' => ($field['source'] ?? '') !== '' ? $field['source'] : null,
            ];
        }

        $activate = (bool) ($data['activate'] ?? false);
        if ($activate && collect($fields)->whereNotNull('source')->isEmpty()) {
            throw ValidationException::withMessages(['fields' => __('forms.templates.map_one')]);
        }

        if ($activate) {
            FormTemplate::query()->where('form_key', $template->form_key)->whereKeyNot($template->id)->where('status', FormTemplate::ACTIVE)->update(['status' => FormTemplate::DRAFT]);
        }

        $template->forceFill(['fields' => $fields, 'status' => $activate ? FormTemplate::ACTIVE : FormTemplate::DRAFT])->save();
        Audit::record($activate ? 'form_template.activated' : 'form_template.mapped', $actor, $template, ['form' => $template->form_key, 'fields' => count($fields)]);

        return $template;
    }

    /**
     * @throws AuthorizationException
     */
    public function delete(User $actor, FormTemplate $template): void
    {
        self::authorize($actor);

        Audit::record('form_template.deleted', $actor, $template, ['form' => $template->form_key]);
        Storage::disk('local')->delete(array_filter([$template->file_path, ...($template->page_images ?? [])]));
        $template->delete();
    }

    /**
     * @throws AuthorizationException
     */
    private static function authorize(User $actor): void
    {
        if (! $actor->checkPermissionTo(Permission::FormTemplatesManage->value)) {
            throw new AuthorizationException;
        }
    }
}
