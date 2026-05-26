<?php

namespace App\Enums;

enum MatchStatus: string
{
    case PENDING = 'pending';
    case READY = 'ready';
    case COMPLETED = 'completed';

    /**
     * Checks if the match is completed.
     */
    public function isCompleted(): bool
    {
        return $this === self::COMPLETED;
    }

    /**
     * Checks if the match is ready to be played.
     */
    public function isReady(): bool
    {
        return $this === self::READY;
    }

    /**
     * Checks if the match is pending participants.
     */
    public function isPending(): bool
    {
        return $this === self::PENDING;
    }
}
