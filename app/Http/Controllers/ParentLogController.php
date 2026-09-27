<?php

// app/Http/Controllers/ParentLogController.php

namespace App\Http\Controllers;

use App\Actions\Records\ManageParentContacts;
use App\Http\Responses\FormSaved;
use App\Models\Learner;
use App\Models\ParentContact;
use App\Models\User;
use App\Support\Attendance\ClassRoll;
use App\Support\Records\RecordAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The parent communication log: the contacts the user may see (newest first, follow-ups due first), a class's
 * learners to pick from, one learner's contacts and the add form. Restricted records (RecordAccess).
 */
class ParentLogController extends Controller
{
    public function index(Request $request): View
    {
        $user = $this->user($request);
        abort_unless(RecordAccess::canUse($user), 403);

        $classes = RecordAccess::classes($user);
        $class = $classes->firstWhere('id', $request->integer('class')) ?? $classes->first();

        return view('records.parents.index', [
            'classes' => $classes,
            'class' => $class,
            'learners' => $class ? ClassRoll::learners($class) : collect(),
            'followUps' => self::visible($user)->whereNotNull('follow_up_on')->whereDate('follow_up_on', '>=', now()->toDateString())->with('learner:id,first_name,middle_name,last_name')->orderBy('follow_up_on')->limit(10)->get(),
            'contacts' => self::visible($user)->with(['learner:id,first_name,middle_name,last_name', 'author:id,name'])->orderByDesc('contacted_on')->orderByDesc('id')->paginate((int) config('teos.pagination.per_page')),
        ]);
    }

    public function learner(Request $request, Learner $learner): View
    {
        $user = $this->user($request);
        $class = RecordAccess::canUse($user) ? RecordAccess::classOf($user, $learner) : null;
        abort_if($class === null, 403);

        return view('records.parents.learner', [
            'learner' => $learner,
            'class' => $class,
            'contacts' => self::visible($user)->where('learner_id', $learner->id)->with('author:id,name')->orderByDesc('contacted_on')->orderByDesc('id')->paginate((int) config('teos.pagination.per_page')),
        ]);
    }

    public function store(Request $request, Learner $learner, ManageParentContacts $manage): FormSaved
    {
        $contact = $manage->add($this->user($request), $learner, $request->only(['contacted_on', 'guardian_name', 'channel', 'reason', 'summary', 'outcome', 'follow_up_on']));

        return new FormSaved($contact->task_id ? __('records.parents.saved_with_task') : __('records.parents.saved'), route('parent-log.learner', $learner));
    }

    public function destroy(Request $request, ParentContact $contact, ManageParentContacts $manage): FormSaved
    {
        $learnerId = $contact->learner_id;
        $manage->delete($this->user($request), $contact);

        return new FormSaved(__('records.parents.deleted'), route('parent-log.learner', $learnerId));
    }

    /**
     * @return Builder<ParentContact>
     */
    public static function visible(User $user): Builder
    {
        $classIds = RecordAccess::restrictedClassIds($user);

        return ParentContact::query()->when($classIds !== null, fn (Builder $query) => $query->where(fn (Builder $inner) => $inner->where('author_id', $user->id)->orWhereIn('school_class_id', $classIds)));
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
