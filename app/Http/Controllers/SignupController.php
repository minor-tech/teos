<?php

// app/Http/Controllers/SignupController.php

namespace App\Http\Controllers;

use App\Actions\Schools\CountColleagues;
use App\Actions\Schools\SearchSchools;
use App\Actions\Signup\CompleteSignup;
use App\Actions\Signup\SendSignupCode;
use App\Actions\Signup\StartSignup;
use App\Actions\Signup\VerifySignupCode;
use App\Enums\SchoolStatus;
use App\Enums\SchoolType;
use App\Exceptions\SimilarSchoolsFound;
use App\Http\Responses\FormSaved;
use App\Models\PendingSignup;
use App\Models\School;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Teacher signup. The pending signup's id lives only in the session, never in the URL.
 */
class SignupController extends Controller
{
    public const SESSION_KEY = 'signup.pending_id';

    private const DRAFT_KEY = 'signup.school_draft';

    private const SUGGESTIONS_KEY = 'signup.school_suggestions';

    private const BLOCKED_KEY = 'signup.school_blocked';

    public function create(): View
    {
        return view('signup.start');
    }

    public function store(Request $request, StartSignup $startSignup): FormSaved
    {
        $signup = $startSignup->handle(
            $request->only(['name', 'phone', 'tsc_number', 'password', 'accept_legal']),
            (string) $request->ip(),
            $request->session()->get(self::SESSION_KEY),
        );

        $request->session()->put(self::SESSION_KEY, $signup->id);

        return new FormSaved(__('signup.code_sent', ['phone' => $signup->phone_display]), route('signup.verify'));
    }

    public function showVerify(Request $request): View|RedirectResponse
    {
        $signup = $this->pendingSignup($request);

        if ($signup === null) {
            return redirect()->route('signup')->with('warning', __('signup.expired'));
        }

        if ($signup->isVerified()) {
            return redirect()->route('signup.school');
        }

        return view('signup.verify', ['signup' => $signup]);
    }

    public function verify(Request $request, VerifySignupCode $verifyCode): FormSaved
    {
        $request->validate(['code' => ['required', 'string', 'max:10']]);

        $signup = $this->pendingSignup($request);

        if ($signup === null) {
            return new FormSaved(__('signup.expired'), route('signup'), 'warning');
        }

        if ($verifyCode->handle($signup, $request->string('code')->toString()) === VerifySignupCode::PHONE_TAKEN) {
            $request->session()->forget(self::SESSION_KEY);

            return new FormSaved(__('signup.phone_taken'), route('login'), 'info');
        }

        return new FormSaved(__('signup.verified'), route('signup.school'));
    }

    public function resend(Request $request, SendSignupCode $sendCode): FormSaved
    {
        $signup = $this->pendingSignup($request);

        if ($signup === null) {
            return new FormSaved(__('signup.expired'), route('signup'), 'warning');
        }

        if (! $signup->isVerified()) {
            $sendCode->handle($signup, isResend: true);
        }

        return new FormSaved(__('signup.code_sent', ['phone' => $signup->phone_display]), route('signup.verify'));
    }

    public function showSchool(Request $request, SearchSchools $searchSchools): View|RedirectResponse
    {
        if ($this->verifiedSignup($request) === null) {
            return redirect()->route('signup')->with('warning', __('signup.expired'));
        }

        // Without JavaScript the search form submits here; with it, results load as you type.
        $county = $request->string('county')->toString();
        $term = $request->string('q')->toString();

        return view('signup.school', [
            'counties' => config('teos.counties'),
            'county' => $county,
            'term' => $term,
            'results' => $searchSchools->handle($county, $term),
            'searched' => $county !== '' && mb_strlen(trim($term)) >= 2,
        ]);
    }

    public function searchSchools(Request $request, SearchSchools $searchSchools): JsonResponse
    {
        if ($this->verifiedSignup($request) === null) {
            return response()->json(['message' => __('signup.expired'), 'redirect' => route('signup')], 403);
        }

        $results = $searchSchools->handle($request->string('county')->toString(), $request->string('q')->toString());

        return response()->json([
            'results' => $results->map(fn (School $school) => [
                'id' => $school->id,
                'name' => $school->name,
                'sub_county' => $school->sub_county,
                'colleagues' => trans_choice('signup.colleagues', $school->colleagues_count, ['count' => $school->colleagues_count]),
                'url' => route('signup.school.confirm', $school),
            ])->all(),
        ]);
    }

    public function confirmJoin(Request $request, School $school, CountColleagues $countColleagues): View|RedirectResponse
    {
        if ($this->verifiedSignup($request) === null) {
            return redirect()->route('signup')->with('warning', __('signup.expired'));
        }

        abort_if($school->status === SchoolStatus::Suspended || $school->is_personal, 404);

        return view('signup.join', [
            'school' => $school,
            'colleagues' => $countColleagues->handle($school),
            'managed' => $school->status === SchoolStatus::Claimed,
        ]);
    }

    public function join(Request $request, CompleteSignup $completeSignup): FormSaved
    {
        $request->validate(['school_id' => ['required', 'integer']]);

        $signup = $this->verifiedSignup($request);

        if ($signup === null) {
            return new FormSaved(__('signup.expired'), route('signup'), 'warning');
        }

        $user = $completeSignup->joinSchool($signup, $request->integer('school_id'));

        return $this->signInNewTeacher($request, $user);
    }

    public function showCreateSchool(Request $request): View|RedirectResponse
    {
        if ($this->verifiedSignup($request) === null) {
            return redirect()->route('signup')->with('warning', __('signup.expired'));
        }

        $draft = $request->session()->get(self::DRAFT_KEY, []);
        $suggestionIds = $request->session()->get(self::SUGGESTIONS_KEY, []);

        return view('signup.school-create', [
            'counties' => config('teos.counties'),
            'types' => collect(SchoolType::cases())->mapWithKeys(fn (SchoolType $type) => [$type->value => $type->label()])->all(),
            'draft' => [
                'name' => $draft['name'] ?? $request->string('name')->toString(),
                'county' => $draft['county'] ?? $request->string('county')->toString(),
                'sub_county' => $draft['sub_county'] ?? '',
                'type' => $draft['type'] ?? '',
                'knec_code' => $draft['knec_code'] ?? '',
            ],
            'suggestions' => $suggestionIds === []
                ? collect()
                : School::query()
                    ->whereKey($suggestionIds)
                    ->where('status', '!=', SchoolStatus::Suspended->value)
                    ->withCount(['users as colleagues_count' => fn ($query) => $query->where('is_active', true)->where('awaiting_approval', false)])
                    ->orderBy('name')
                    ->get(['id', 'name', 'sub_county']),
            'blocked' => (bool) $request->session()->get(self::BLOCKED_KEY, false),
        ]);
    }

    public function createSchool(Request $request, CompleteSignup $completeSignup): FormSaved
    {
        $signup = $this->verifiedSignup($request);

        if ($signup === null) {
            return new FormSaved(__('signup.expired'), route('signup'), 'warning');
        }

        $input = $request->only(['name', 'county', 'sub_county', 'type', 'knec_code']);

        try {
            $user = $completeSignup->createSchool($signup, $input, $request->boolean('confirm_new'));
        } catch (SimilarSchoolsFound $found) {
            // Keep what was typed and show the matches on the same screen.
            $request->session()->put(self::DRAFT_KEY, $input);
            $request->session()->flash(self::SUGGESTIONS_KEY, $found->schools->pluck('id')->all());
            $request->session()->flash(self::BLOCKED_KEY, $found->blocked);

            return new FormSaved(
                $found->blocked ? __('signup.school_exists') : __('signup.school_similar'),
                route('signup.school.create'),
                'warning',
            );
        }

        return $this->signInNewTeacher($request, $user);
    }

    public function startOnMyOwn(Request $request, CompleteSignup $completeSignup): FormSaved
    {
        $signup = $this->verifiedSignup($request);

        if ($signup === null) {
            return new FormSaved(__('signup.expired'), route('signup'), 'warning');
        }

        $user = $completeSignup->startOnMyOwn($signup, $request->string('county')->toString());

        return $this->signInNewTeacher($request, $user);
    }

    private function signInNewTeacher(Request $request, User $user): FormSaved
    {
        Auth::login($user, remember: true);
        $request->session()->regenerate();
        $request->session()->forget([self::SESSION_KEY, self::DRAFT_KEY]);

        return new FormSaved(__('signup.welcome', ['name' => $user->name]), route('home'));
    }

    /**
     * The pending signup for this browser once its phone is verified, or null.
     */
    private function verifiedSignup(Request $request): ?PendingSignup
    {
        $signup = $this->pendingSignup($request);

        return $signup?->isVerified() ? $signup : null;
    }

    /**
     * The pending signup for this browser, or null if there is none or it has expired.
     */
    private function pendingSignup(Request $request): ?PendingSignup
    {
        $id = $request->session()->get(self::SESSION_KEY);
        $signup = is_string($id) ? PendingSignup::query()->find($id) : null;

        if ($signup === null || $signup->isExpired()) {
            $request->session()->forget(self::SESSION_KEY);

            return null;
        }

        return $signup;
    }
}
