<?php

// app/Http/Controllers/Site/ContactController.php

namespace App\Http\Controllers\Site;

use App\Actions\Site\SaveContactMessage;
use App\Http\Controllers\Controller;
use App\Http\Responses\FormSaved;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function show(): View
    {
        return view('site.contact', ['honeypot' => SaveContactMessage::HONEYPOT]);
    }

    public function store(Request $request, SaveContactMessage $save): FormSaved
    {
        $save->handle($request->only(['name', 'phone', 'email', 'school', 'message', SaveContactMessage::HONEYPOT]), $request->ip());

        return new FormSaved(__('site.contact.thanks'), route('contact.thanks'));
    }

    public function thanks(): View
    {
        return view('site.contact-thanks');
    }
}
