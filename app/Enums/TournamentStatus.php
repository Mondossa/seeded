<?php

namespace App\Enums;

enum TournamentStatus: string
{
    case DRAFT = 'draft';
    case REGISTRATION = 'registration';
    case BRACKET_GENERATED = 'bracket_generated';
    case IN_PROGRESS = 'in_progress';
    case COMPLETED = 'completed';

    /**
     * Checks if the tournament allows registration of new participants.
     */
    public function canRegister(): bool
    {
        return $this === self::DRAFT || $this === self::REGISTRATION;
    }

    /**
     * Checks if a bracket can be generated for this tournament.
     */
    public function canGenerateBracket(): bool
    {
        return $this === self::REGISTRATION;
    }

    /**
     * Checks if results can be recorded for matches in this tournament.
     */
    public function canRecordResult(): bool
    {
        return $this === self::BRACKET_GENERATED || $this === self::IN_PROGRESS;
    }
}
