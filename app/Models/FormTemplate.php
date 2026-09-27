<?php

// app/Models/FormTemplate.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * An official template for one of TEOS's forms: the file, images of its pages (the print layout), the fields
 * "Detect fields" found and each one's mapping to TEOS data. Only an "active" template replaces the TEOS layout;
 * the form is then labelled "Official template" with this source and date. Changed only by ManageFormTemplates.
 *
 * @property int $id
 * @property string $form_key
 * @property string $source
 * @property Carbon|null $source_date
 * @property string|null $file_path
 * @property list<string>|null $page_images private-disk paths, one per page
 * @property list<array{label: string, page: int, x: float, y: float, width: float, height: float, kind: string, source: string|null}>|null $fields positions in % of the page
 * @property string $status draft | active
 * @property int|null $created_by
 */
class FormTemplate extends Model
{
    public const DRAFT = 'draft';

    public const ACTIVE = 'active';

    /** @var list<string> */
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source_date' => 'date',
            'page_images' => 'array',
            'fields' => 'array',
        ];
    }

    public static function activeFor(string $formKey): ?self
    {
        return self::query()->where('form_key', $formKey)->where('status', self::ACTIVE)->latest('id')->first();
    }
}
