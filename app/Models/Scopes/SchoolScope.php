<?php

// app/Models/Scopes/SchoolScope.php

namespace App\Models\Scopes;

use App\Models\Concerns\BelongsToSchool;
use App\Support\CurrentSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Limits school-owned models to the current school, and to the current user's own records when
 * "own records only" is set (teacher-mode schools, personal workspaces, unconfirmed members).
 * Fails closed: with no current school, the query returns nothing.
 */
class SchoolScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $current = app(CurrentSchool::class);

        if (! $current->has()) {
            $builder->whereRaw('1 = 0');

            return;
        }

        $builder->where($model->qualifyColumn('school_id'), $current->id());

        /** @var Model&BelongsToSchool $model */
        if ($current->ownerOnly() && ($ownerColumn = $model->ownerColumn()) !== null) {
            $builder->where($model->qualifyColumn($ownerColumn), $current->ownerId());
        }
    }
}
