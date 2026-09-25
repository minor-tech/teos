<?php

// app/Http/Controllers/Admin/SupportController.php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\EndSupportSession;
use App\Actions\Admin\StartSupportSession;
use App\Http\Controllers\Controller;
use App\Http\Responses\FormSaved;
use App\Models\SupportSession;
use App\Models\User;
use App\Support\SupportMode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SupportController extends Controller
{
    public function confirm(User $user): View
    {
        Gate::authorize('impersonate', $user);

        return view('admin.support.confirm', ['target' => $user->loadMissing('school:id,name')]);
    }

    public function start(Request $request, User $user, StartSupportSession $startSupport): FormSaved
    {
        $request->validate(['reason' => ['required', 'string', 'max:500']], ['reason.required' => __('admin.support.reason_required')]);

        /** @var User $superAdmin */
        $superAdmin = $request->user();

        $startSupport->handle($superAdmin, $user, $request->string('reason')->toString(), $request->ip());
        $request->session()->regenerate();

        return new FormSaved(__('admin.support.started', ['name' => $user->name]), route('home'));
    }

    public function exit(Request $request, EndSupportSession $endSupport): FormSaved
    {
        abort_unless(SupportMode::active(), 404);

        $endSupport->handle(SupportSession::ENDED_BY_EXIT);
        $request->session()->regenerate();

        return new FormSaved(__('admin.support.ended'), route('admin.home'), 'info');
    }
}
