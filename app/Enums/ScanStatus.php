<?php

// app/Enums/ScanStatus.php

namespace App\Enums;

/**
 * Where a scan is: waiting in the queue, being read, read and waiting for the teacher's review,
 * failed (can be tried again while the photos exist), saved, or cancelled.
 */
enum ScanStatus: string
{
    case Waiting = 'waiting';
    case Reading = 'reading';
    case Ready = 'ready';
    case Failed = 'failed';
    case Saved = 'saved';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __('scans.status.'.$this->value);
    }

    /**
     * Still being read: the status page keeps checking.
     */
    public function inProgress(): bool
    {
        return $this === self::Waiting || $this === self::Reading;
    }

    /**
     * Finished for good: nothing more to review or retry.
     */
    public function closed(): bool
    {
        return $this === self::Saved || $this === self::Cancelled;
    }
}
