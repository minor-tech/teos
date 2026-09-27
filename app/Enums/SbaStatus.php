<?php

// app/Enums/SbaStatus.php

namespace App\Enums;

/**
 * Where an SBA schedule entry stands for one class (and learning area), worked out from the dates, the
 * SBA assessment linked to it in TEOS and the "uploaded to KNEC" mark. Follows the circular's process:
 * tools open on the CBA portal -> administer and score -> upload scores to KNEC by the last date.
 */
enum SbaStatus: string
{
    case NotOpen = 'not_open';
    case Open = 'open';
    case Scoring = 'scoring';
    case Uploaded = 'uploaded';
    case Overdue = 'overdue';

    public function label(): string
    {
        return __('sba.status.'.$this->value);
    }

    /**
     * Still something for the teacher to do (reminders, Today's "SBA gaps").
     */
    public function workLeft(): bool
    {
        return $this !== self::Uploaded;
    }

    /**
     * Needs the teacher now: open, being scored or late. Not yet open doesn't count.
     */
    public function needsAttention(): bool
    {
        return in_array($this, [self::Open, self::Scoring, self::Overdue], true);
    }

    /**
     * The order the tracker lists them in: late first, then what needs doing, then waiting, then done.
     */
    public function sortOrder(): int
    {
        return match ($this) {
            self::Overdue => 0,
            self::Scoring => 1,
            self::Open => 2,
            self::NotOpen => 3,
            self::Uploaded => 4,
        };
    }
}
