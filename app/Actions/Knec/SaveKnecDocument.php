<?php

// app/Actions/Knec/SaveKnecDocument.php

namespace App\Actions\Knec;

use App\Enums\Grade;
use App\Enums\KnecDocumentType;
use App\Enums\Permission;
use App\Models\KnecDocument;
use App\Models\User;
use App\Support\Audit;
use App\Support\Knec\KnecFiles;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The super admin adds, corrects or deletes a KNEC document: title, issuer (KNEC by default),
 * reference number, date issued, type, the grades it applies to (none = every grade), source link,
 * and the PDF (required when adding; replacing it is optional).
 */
class SaveKnecDocument
{
    /**
     * @param  array<string, mixed>  $input
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function save(User $actor, array $input, ?KnecDocument $existing = null): KnecDocument
    {
        $this->authorize($actor);

        $data = Validator::make($input, [
            'title' => ['required', 'string', 'max:200'],
            'issuer' => ['nullable', 'string', 'max:100'],
            'reference' => ['nullable', 'string', 'max:100'],
            'issued_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'type' => ['required', Rule::enum(KnecDocumentType::class)],
            'grades' => ['nullable', 'array'],
            'grades.*' => [Rule::enum(Grade::class)],
            'source_url' => ['nullable', 'url:https,http', 'max:500'],
            'file' => [$existing ? 'nullable' : 'required', 'file', 'max:'.(int) config('teos.knec.max_file_kb'), 'mimes:pdf', 'extensions:pdf'],
        ], ['file.mimes' => __('knec.admin.pdf_only'), 'file.extensions' => __('knec.admin.pdf_only')])->validate();

        /** @var UploadedFile|null $file */
        $file = $data['file'] ?? null;
        $oldPath = null;

        $document = DB::transaction(function () use ($actor, $data, $existing, $file, &$oldPath): KnecDocument {
            $document = $existing ?? new KnecDocument;
            $values = [
                'title' => trim($data['title']),
                'issuer' => trim((string) ($data['issuer'] ?? '')) ?: 'KNEC',
                'reference' => trim((string) ($data['reference'] ?? '')) ?: null,
                'issued_on' => $data['issued_on'],
                'type' => $data['type'],
                'source_url' => trim((string) ($data['source_url'] ?? '')) ?: null,
                'uploaded_by' => $existing?->uploaded_by ?? $actor->id,
            ];

            if ($file !== null) {
                $oldPath = $existing?->file_path;
                $values += [
                    'file_path' => KnecFiles::store($file),
                    'file_name' => mb_substr($file->getClientOriginalName(), 0, 200),
                    'file_size' => (int) $file->getSize(),
                    'pages' => KnecFiles::countPages((string) $file->getRealPath()),
                ];
            }

            $document->forceFill($values)->save();
            $document->syncGrades(array_map('intval', $data['grades'] ?? []));

            Audit::record($existing ? 'knec_document.updated' : 'knec_document.created', $actor, $document, ['title' => $document->title]);

            return $document;
        });

        if ($oldPath !== null) {
            KnecFiles::delete($oldPath);
        }

        return $document;
    }

    /**
     * Deletes the document and its PDF. Its SBA schedule entries stay (they keep their dates) but lose the link.
     *
     * @throws AuthorizationException
     */
    public function delete(User $actor, KnecDocument $document): void
    {
        $this->authorize($actor);

        Audit::record('knec_document.deleted', $actor, $document, ['title' => $document->title]);
        $path = $document->file_path;
        $document->delete();
        KnecFiles::delete($path);
    }

    /**
     * @throws AuthorizationException
     */
    private function authorize(User $actor): void
    {
        if (! $actor->checkPermissionTo(Permission::KnecDocumentsManage->value)) {
            throw new AuthorizationException;
        }
    }
}
