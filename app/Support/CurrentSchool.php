<?php

// app/Support/CurrentSchool.php

namespace App\Support;

use App\Models\School;

/**
 * Which school the current request, job or command is working for, and whether only
 * one teacher's own records are visible ("own records only").
 *
 * Set from the signed-in user by SetCurrentSchool, or by a queued job with runFor().
 * School-owned models are filtered by it; when no school is set they return nothing.
 */
class CurrentSchool
{
    private ?int $schoolId = null;

    private ?int $ownerId = null;

    /**
     * @param  int|null  $ownerId  When set, school-owned queries also only return this user's records.
     */
    public function set(School|int|null $school, ?int $ownerId = null): void
    {
        $this->schoolId = $school instanceof School ? $school->getKey() : $school;
        $this->ownerId = $this->schoolId === null ? null : $ownerId;
    }

    public function clear(): void
    {
        $this->schoolId = null;
        $this->ownerId = null;
    }

    public function id(): ?int
    {
        return $this->schoolId;
    }

    public function has(): bool
    {
        return $this->schoolId !== null;
    }

    public function ownerId(): ?int
    {
        return $this->ownerId;
    }

    public function ownerOnly(): bool
    {
        return $this->ownerId !== null;
    }

    /**
     * Run a callback for one school (optionally own records only), then restore what was set before.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public function runFor(School|int $school, callable $callback, ?int $ownerId = null): mixed
    {
        [$previousSchool, $previousOwner] = [$this->schoolId, $this->ownerId];
        $this->set($school, $ownerId);

        try {
            return $callback();
        } finally {
            [$this->schoolId, $this->ownerId] = [$previousSchool, $previousOwner];
        }
    }
}
