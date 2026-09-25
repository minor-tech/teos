<?php

// app/Http/Controllers/LegalController.php

namespace App\Http\Controllers;

use App\Actions\Legal\RecordAcceptance;
use App\Http\Responses\FormSaved;
use App\Models\User;
use App\Support\LegalDocuments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LegalController extends Controller
{
    public function terms(): View
    {
        return $this->show(LegalDocuments::TERMS);
    }

    public function privacy(): View
    {
        return $this->show(LegalDocuments::PRIVACY);
    }

    public function showAccept(Request $request): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->isSuperAdmin() || RecordAcceptance::hasAcceptedCurrent($user)) {
            return redirect()->route('home');
        }

        return view('legal.accept');
    }

    public function accept(Request $request, RecordAcceptance $recordAcceptance): FormSaved
    {
        $request->validate(['accept_legal' => ['accepted']], ['accept_legal.accepted' => __('legal.must_accept')]);

        /** @var User $user */
        $user = $request->user();

        $recordAcceptance->handle($user, ip: $request->ip());

        return new FormSaved(__('legal.accepted'), route('home'));
    }

    private function show(string $document): View
    {
        return view('legal.show', [
            'title' => __("legal.{$document}_title"),
            'html' => LegalDocuments::html($document),
            'draft' => LegalDocuments::isDraft($document),
        ]);
    }
}
