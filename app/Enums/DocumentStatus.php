<?php

namespace App\Enums;

enum DocumentStatus: string
{
    case Queued = 'queued';
    case Processing = 'processing';
    case Done = 'done';
    case Failed = 'failed';

    /**
     * Whether processing has ended, successfully or not.
     */
    public function isFinished(): bool
    {
        return $this === self::Done || $this === self::Failed;
    }
}
