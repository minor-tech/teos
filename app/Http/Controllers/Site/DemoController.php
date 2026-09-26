<?php

// app/Http/Controllers/Site/DemoController.php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Support\Site\GuestDemo;
use Illuminate\Http\Response;

/**
 * "Try the demo": the teacher's Today, a register, a rubric grid and a learner's progress, filled with fixed
 * sample data (App\Support\Site\GuestDemo), never the database. Read-only: nothing here saves; every
 * save button asks the visitor to sign up instead. Cached by browsers for an hour.
 */
class DemoController extends Controller
{
    public function today(): Response
    {
        return $this->page('site.demo.today', ['today' => GuestDemo::today()]);
    }

    public function attendance(): Response
    {
        return $this->page('site.demo.attendance', ['register' => GuestDemo::register()]);
    }

    public function rubric(): Response
    {
        return $this->page('site.demo.rubric', ['rubric' => GuestDemo::rubric()]);
    }

    public function progress(): Response
    {
        return $this->page('site.demo.progress', ['learner' => GuestDemo::learner()]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function page(string $view, array $data): Response
    {
        return response()->view($view, $data)->header('Cache-Control', 'public, max-age=3600');
    }
}
