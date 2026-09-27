<?php

// app/Http/Controllers/Admin/FormTemplateController.php

namespace App\Http\Controllers\Admin;

use App\Actions\Forms\ManageFormTemplates;
use App\Http\Controllers\Controller;
use App\Http\Responses\FormSaved;
use App\Models\FormTemplate;
use App\Models\User;
use App\Support\Forms\FormCatalog;
use App\Support\Forms\FormTemplateSources;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The super admin's official form templates: each form with its official file (in docs/templates or uploaded),
 * upload page images, "Detect fields" (AI), map each field to TEOS data, switch the template on or off.
 */
class FormTemplateController extends Controller
{
    public function index(): View
    {
        return view('admin.form-templates.index', [
            'forms' => FormCatalog::all(),
            'templates' => FormTemplate::query()->latest('id')->get()->groupBy('form_key'),
        ]);
    }

    public function store(Request $request, ManageFormTemplates $manage): FormSaved
    {
        $template = $manage->upload($this->user($request), $request->only(['form_key', 'source', 'source_date', 'file', 'pages']));

        return new FormSaved(__('forms.templates.saved'), route('admin.form-templates.show', $template));
    }

    public function show(FormTemplate $template): View
    {
        return view('admin.form-templates.show', [
            'template' => $template,
            'definition' => FormCatalog::find($template->form_key),
            'sources' => FormTemplateSources::for($template->form_key),
        ]);
    }

    public function status(FormTemplate $template): JsonResponse
    {
        return response()->json(['status' => $template->status, 'in_progress' => $template->status === 'detecting']);
    }

    public function detect(Request $request, FormTemplate $template, ManageFormTemplates $manage): FormSaved
    {
        $manage->detect($this->user($request), $template);

        return new FormSaved(__('forms.templates.detecting'), route('admin.form-templates.show', $template), 'info');
    }

    public function map(Request $request, FormTemplate $template, ManageFormTemplates $manage): FormSaved
    {
        $saved = $manage->map($this->user($request), $template, $request->only(['fields', 'activate']));

        return new FormSaved(__($saved->status === FormTemplate::ACTIVE ? 'forms.templates.activated' : 'forms.templates.mapped'), route('admin.form-templates.show', $template));
    }

    public function destroy(Request $request, FormTemplate $template, ManageFormTemplates $manage): FormSaved
    {
        $manage->delete($this->user($request), $template);

        return new FormSaved(__('forms.templates.deleted'), route('admin.form-templates.index'));
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
