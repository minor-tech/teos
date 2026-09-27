<?php

// app/Support/Knec/LearningAreaMatcher.php

namespace App\Support\Knec;

use App\Enums\Grade;
use App\Models\LearningArea;
use App\Models\LearningAreaLink;
use Illuminate\Support\Collection;

/**
 * Finds a school's own learning area for a name in KNEC's schedule, in one grade:
 *   1. the school's remembered link (a teacher answered "which of yours is this?", or "we don't teach it");
 *   2. the same name, ignoring case, "&" / "and", punctuation, a trailing "Activities", and the aliases in
 *      config('teos.knec.learning_area_aliases') ("Science & Technology" = "Science and Technology");
 *   3. otherwise unmatched: the teacher is asked once (LinkLearningAreas).
 * One matcher per request: it keeps each school's learning areas and links after the first look.
 */
final class LearningAreaMatcher
{
    public const MATCHED = 'matched';

    public const LINKED = 'linked';

    public const NOT_TAUGHT = 'not_taught';

    public const UNMATCHED = 'unmatched';

    /** @var array<int, Collection<int, LearningArea>> school id => learning areas */
    private array $areas = [];

    /** @var array<int, array<string, int|null>> school id => "grade|key" => learning area id (null = not taught) */
    private array $links = [];

    /**
     * @return array{status: string, area: LearningArea|null}
     */
    public function match(int $schoolId, Grade $grade, string $knecName): array
    {
        $key = self::key($knecName);
        $links = $this->links($schoolId);
        $areas = $this->areas($schoolId);

        if (array_key_exists($grade->value.'|'.$key, $links)) {
            $areaId = $links[$grade->value.'|'.$key];

            return $areaId === null
                ? ['status' => self::NOT_TAUGHT, 'area' => null]
                : ['status' => self::LINKED, 'area' => $areas->firstWhere('id', $areaId)];
        }

        $canonical = self::canonical($key);
        $area = $areas->first(fn (LearningArea $candidate) => $candidate->grade === $grade && self::canonical(self::key($candidate->name)) === $canonical);

        return $area !== null ? ['status' => self::MATCHED, 'area' => $area] : ['status' => self::UNMATCHED, 'area' => null];
    }

    /**
     * The school's learning area for this KNEC name and grade, or null (not taught, or not matched yet).
     */
    public function area(int $schoolId, Grade $grade, string $knecName): ?LearningArea
    {
        return $this->match($schoolId, $grade, $knecName)['area'];
    }

    /**
     * A name as compared: lower case, "&" read as "and", punctuation and brackets gone, one space
     * between words, a trailing "activities" dropped ("Mathematics Activities" = "Mathematics").
     */
    public static function key(string $name): string
    {
        $text = mb_strtolower(str_replace('&', ' and ', $name));
        $text = trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text));
        $text = (string) preg_replace('/\s+activities$/u', '', $text);

        return mb_substr($text, 0, 120);
    }

    /**
     * The first name of the alias group a key belongs to, or the key itself.
     */
    public static function canonical(string $key): string
    {
        foreach ((array) config('teos.knec.learning_area_aliases') as $group) {
            $keys = array_map(fn (string $alias) => self::key($alias), (array) $group);
            if (in_array($key, $keys, true)) {
                return $keys[0];
            }
        }

        return $key;
    }

    /**
     * Forgets what was loaded (after links are saved).
     */
    public function forget(int $schoolId): void
    {
        unset($this->areas[$schoolId], $this->links[$schoolId]);
    }

    /**
     * @return Collection<int, LearningArea>
     */
    private function areas(int $schoolId): Collection
    {
        return $this->areas[$schoolId] ??= LearningArea::acrossSchools()->where('school_id', $schoolId)->get(['id', 'school_id', 'grade', 'name']);
    }

    /**
     * @return array<string, int|null>
     */
    private function links(int $schoolId): array
    {
        return $this->links[$schoolId] ??= LearningAreaLink::acrossSchools()
            ->where('school_id', $schoolId)
            ->get(['grade', 'name_key', 'learning_area_id'])
            ->mapWithKeys(fn (LearningAreaLink $link) => [$link->grade->value.'|'.$link->name_key => $link->learning_area_id])
            ->all();
    }
}
