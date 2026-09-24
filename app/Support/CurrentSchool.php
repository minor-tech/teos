<?php

// app/Support/CurrentSchool.php

namespace App\Support;

use App\Models\School;

/**
 * Which school the current request, job or command is working for.
 *
 * Set from the signed-in user by middleware (Sprint 0.2 Batch 2), or by a
 * queued job with runFor(). School-owned models are filtered by it; when it
 * is empty they return nothing.
 */
class CurrentSchool
{
    private ?int $schoolId = null;

    public function set(School|int|null $school): void
    {
        $this->schoolId = $school instanceof School ? $school->getKey() : $school;
    }

    public function clear(): void
    {
        $this->schoolId = null;
    }

    public function id(): ?int
    {
        return $this->schoolId;
    }

    public function has(): bool
    {
        return $this->schoolId !== null;
    }

    /**
     * Run a callback for one school, then restore the previous school.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public function runFor(School|int $school, callable $callback): mixed
    {
        $previous = $this->schoolId;
        $this->set($school);

        try {
            return $callback();
        } finally {
            $this->schoolId = $previous;
        }
    }
}
