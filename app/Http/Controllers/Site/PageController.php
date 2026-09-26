<?php

// app/Http/Controllers/Site/PageController.php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * The public website's simple pages, and the sitemap for search engines.
 */
class PageController extends Controller
{
    public function about(): View
    {
        return view('site.about');
    }

    public function sitemap(): Response
    {
        $urls = [
            url('/'), route('about'), route('contact'), route('demo'), route('demo.attendance'),
            route('demo.rubric'), route('demo.progress'), route('legal.terms'), route('legal.privacy'), route('signup'), route('login'),
        ];

        return response()
            ->view('site.sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
