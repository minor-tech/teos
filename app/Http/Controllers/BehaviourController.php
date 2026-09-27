<?php

// app/Http/Controllers/BehaviourController.php

namespace App\Http\Controllers;

use App\Actions\Records\ManageBehaviour;
use App\Http\Responses\FormSaved;
use App\Models\BehaviourEntry;
use App\Models\Learner;
use App\Models\User;
use App\Support\Attendance\ClassRoll;
use App\Support\Records\RecordAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The behaviour tracking sheet: a class's learners with how many positive notes and concerns each has (those the
 * user may see), one learner's notes and the quick-add form. Restricted records (RecordAccess).
 */
class BehaviourController extends Controller
{
    public function index(Request $request): View
    {
        $user = $this->user($request);
        abort_unless(RecordAccess::canUse($user), 403);

        $classes = RecordAccess::classes($user);
        $class = $classes->firstWhere('id', $request->integer('class')) ?? $classes->first();
        $learners = $class ? ClassRoll::learners($class) : collect();

        $counts = $class
            ? self::visible($user)->whereIn('learner_id', $learners->pluck('id'))->whereYear('happened_on', now()->year)
                ->toBase()->selectRaw('learner_id, kind, count(*) as total')->groupBy('learner_id', 'kind')->get()
                ->groupBy('learner_id')->map(fn ($rows) => $rows->pluck('total', 'kind')->all())->all()
            : [];

        return view('records.behaviour.index', ['classes' => $classes, 'class' => $class, 'learners' => $learners, 'counts' => $counts]);
    }

    public function learner(Request $request, Learner $learner): View
    {
        $user = $this->user($request);
        $class = RecordAccess::canUse($user) ? RecordAccess::classOf($user, $learner) : null;
        abort_if($class === null, 403);

        return view('records.behaviour.learner', [
            'learner' => $learner,
            'class' => $class,
            'entries' => self::visible($user)->where('learner_id', $learner->id)->with('author:id,name')->orderByDesc('happened_on')->orderByDesc('id')->paginate((int) config('teos.pagination.per_page')),
        ]);
    }

    public function store(Request $request, Learner $learner, ManageBehaviour $manage): FormSaved
    {
        $manage->add($this->user($request), $learner, $request->only(['kind', 'category', 'note', 'action_taken', 'value', 'happened_on']));

        return new FormSaved(__('records.behaviour.saved'), route('behaviour.learner', $learner));
    }

    public function destroy(Request $request, BehaviourEntry $entry, ManageBehaviour $manage): FormSaved
    {
        $learnerId = $entry->learner_id;
        $manage->delete($this->user($request), $entry);

        return new FormSaved(__('records.behaviour.deleted'), route('behaviour.learner', $learnerId));
    }

    /**
     * The behaviour notes the user may see: their own, those of classes they are class teacher of, or all (school admin).
     *
     * @return Builder<BehaviourEntry>
     */
    public static function visible(User $user): Builder
    {
        $classIds = RecordAccess::restrictedClassIds($user);

        return BehaviourEntry::query()->when($classIds !== null, fn (Builder $query) => $query->where(fn (Builder $inner) => $inner->where('author_id', $user->id)->orWhereIn('school_class_id', $classIds)));
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
