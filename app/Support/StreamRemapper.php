<?php

// app/Support/StreamRemapper.php

namespace App\Support;

use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Stream;

/**
 * Streams belong to a school. When classes move to another school (teacher joins their school,
 * school merge), their stream must be the target school's stream with the same name.
 */
final class StreamRemapper
{
    /**
     * Point the given (already moved) classes at streams of $to, creating any missing names there.
     *
     * @param  list<int>  $classIds
     */
    public static function remapClasses(array $classIds, School $to): void
    {
        if ($classIds === []) {
            return;
        }

        $classes = SchoolClass::acrossSchools()->whereKey($classIds)->whereNotNull('stream_id')->get(['id', 'stream_id']);
        $oldStreams = Stream::acrossSchools()->whereKey($classes->pluck('stream_id')->unique())->get()->keyBy('id');

        foreach ($classes as $class) {
            $old = $oldStreams->get($class->stream_id);

            if ($old === null || $old->school_id === $to->id) {
                continue;
            }

            $target = self::findOrCreate($to, $old->name);
            SchoolClass::acrossSchools()->whereKey($class->id)->update(['stream_id' => $target->id]);
        }
    }

    /**
     * Merge one school's streams into another: same name (ignoring case) is reused, others move.
     */
    public static function mergeStreams(School $from, School $to): void
    {
        foreach (Stream::acrossSchools()->where('school_id', $from->id)->get() as $stream) {
            $match = Stream::acrossSchools()
                ->where('school_id', $to->id)
                ->whereRaw('lower(name) = ?', [mb_strtolower($stream->name)])
                ->first();

            if ($match === null) {
                Stream::acrossSchools()->whereKey($stream->id)->update(['school_id' => $to->id]);

                continue;
            }

            SchoolClass::acrossSchools()->where('stream_id', $stream->id)->update(['stream_id' => $match->id]);
            Stream::acrossSchools()->whereKey($stream->id)->delete();
        }
    }

    private static function findOrCreate(School $school, string $name): Stream
    {
        return Stream::acrossSchools()
            ->where('school_id', $school->id)
            ->whereRaw('lower(name) = ?', [mb_strtolower($name)])
            ->first()
            ?? app(CurrentSchool::class)->runFor($school, fn () => Stream::create(['name' => $name]));
    }
}
