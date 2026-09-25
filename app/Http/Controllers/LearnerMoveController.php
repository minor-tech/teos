<?php

// app/Http/Controllers/LearnerMoveController.php

namespace App\Http\Controllers;

use App\Actions\Learners\MoveLearners;
use App\Actions\Learners\PromoteClass;
use App\Http\Responses\FormSaved;
use App\Models\Learner;
use App\Models\SchoolClass;
use App\Models\User;
use App\Support\Learners\ManagedClasses;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Moving learners between classes, and promoting a whole class to next year.
 * A class's learners are listed in full (a class is bounded, and every learner needs a tick box).
 */
class LearnerMoveController extends Controller
{
    public function move(Request $request): View
    {
        Gate::authorize('create', Learner::class);

        $user = $this->user($request);
        $class = ManagedClasses::find($user, $request->query('class'));

        return view('learners.move', [
            'classes' => ManagedClasses::options($user),
            'class' => $class,
            'learners' => $class ? PromoteClass::learnersOf($class) : collect(),
        ]);
    }

    public function storeMove(Request $request, MoveLearners $move): FormSaved
    {
        $count = $move->handle($this->user($request), $request->only(['learner_ids', 'class_id']));

        return new FormSaved(trans_choice('learners.move.moved', $count, ['count' => $count]), route('learners.index', ['class' => $request->integer('class_id')]));
    }

    public function promote(Request $request, PromoteClass $promote): View
    {
        Gate::authorize('create', Learner::class);

        $user = $this->user($request);
        $class = ManagedClasses::find($user, $request->query('class'));

        return view('learners.promote', [
            'classes' => ManagedClasses::options($user),
            'class' => $class,
            'learners' => $class ? PromoteClass::learnersOf($class) : collect(),
            'targets' => $class ? $promote->targets($user, $class) : null,
        ]);
    }

    public function storePromote(Request $request, SchoolClass $class, PromoteClass $promote): FormSaved
    {
        $result = $promote->handle($this->user($request), $class, $request->only(['learner_ids', 'target']));

        return $result['class'] === null
            ? new FormSaved(trans_choice('learners.promote.finished', $result['count'], ['count' => $result['count']]), route('learners.index', ['class' => $class->id]))
            : new FormSaved(trans_choice('learners.promote.done', $result['count'], ['count' => $result['count'], 'class' => ManagedClasses::label($result['class'])]), route('learners.index', ['class' => $result['class']->id]));
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
