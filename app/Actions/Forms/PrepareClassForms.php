<?php

// app/Actions/Forms/PrepareClassForms.php

namespace App\Actions\Forms;

use App\Models\Learner;
use App\Models\SchoolClass;
use App\Models\Term;
use App\Models\User;
use App\Support\Attendance\ClassRoll;
use App\Support\Forms\FormDefinition;
use App\Support\Forms\FormSuggestions;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Prepares a form for every learner of a class in one go (a draft each, with ticks pre-suggested from TEOS
 * records), leaving the forms already there as they are. AI drafts are asked for separately (DraftFormTexts).
 */
class PrepareClassForms
{
    public function __construct(private PrepareForm $prepare) {}

    /**
     * @return int drafts made now
     *
     * @throws AuthorizationException
     */
    public function handle(User $actor, FormDefinition $definition, SchoolClass $class, ?Term $term = null): int
    {
        $made = 0;

        foreach (ClassRoll::learners($class) as $learner) {
            if (PrepareForm::current($definition->key, $learner->id, $class->year, $term?->id) !== null) {
                continue;
            }

            $this->prepare->start($actor, $definition, $learner, $class, $term, self::suggestions($definition, $learner, $class));
            $made++;
        }

        return $made;
    }

    /**
     * Ticks TEOS suggests from the learner's records, for the teacher to confirm.
     *
     * @return array<string, list<string>>
     */
    public static function suggestions(FormDefinition $definition, Learner $learner, SchoolClass $class): array
    {
        return FormSuggestions::for($definition, $learner, $class);
    }
}
