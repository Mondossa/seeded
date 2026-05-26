<?php

namespace App\Enums;

enum TournamentFormat: string
{
    case SINGLE_ELIMINATION = 'single_elimination';
    case DOUBLE_ELIMINATION = 'double_elimination'; // Future support (currently // TODO)
}
