<?php

namespace App\Enums;

/**
 * Where someone is in today's line. Stored as a string in queue_entries.status.
 *
 *   waiting --Call next--> serving --Call next--> done
 *                             \--Skip--> skipped --Recall--> waiting (at the front)
 */
enum QueueStatus: string
{
    case Waiting = 'waiting';
    case Serving = 'serving';
    case Done = 'done';
    case Skipped = 'skipped';

    public function label(): string
    {
        return match ($this) {
            self::Waiting => 'Waiting',
            self::Serving => 'With the doctor',
            self::Done => 'Done',
            self::Skipped => 'Skipped',
        };
    }
}
