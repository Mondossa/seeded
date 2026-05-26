<?php

namespace App\Models;

use App\Enums\MatchStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TournamentMatch extends Model
{
    use HasFactory, HasUuids;

    /**
     * The relationships that should be touched when the match is updated.
     *
     * @var array<int, string>
     */
    protected $touches = ['tournament'];

    /**
     * The database table used by the model.
     * Explicitly set because the class name no longer matches the table name.
     */
    protected $table = 'matches';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'tournament_id',
        'round',
        'match_number',
        'home_participant_id',
        'away_participant_id',
        'winner_id',
        'home_score',
        'away_score',
        'status',
        'is_bye',
        'next_match_id',
        'next_match_slot',
        'losers_match_id',
        'losers_match_slot',
        'simulation_log',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'round'        => 'integer',
            'match_number' => 'integer',
            'home_score'   => 'integer',
            'away_score'   => 'integer',
            'status'       => MatchStatus::class,
            'is_bye'       => 'boolean',
            'simulation_log' => 'array',
        ];
    }

    /**
     * Get the tournament this match belongs to.
     */
    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    /**
     * Get the home participant.
     */
    public function homeParticipant(): BelongsTo
    {
        return $this->belongsTo(Participant::class, 'home_participant_id');
    }

    /**
     * Get the away participant.
     */
    public function awayParticipant(): BelongsTo
    {
        return $this->belongsTo(Participant::class, 'away_participant_id');
    }

    /**
     * Get the winner of this match.
     */
    public function winner(): BelongsTo
    {
        return $this->belongsTo(Participant::class, 'winner_id');
    }

    /**
     * Get the next match that the winner advances to.
     */
    public function nextMatch(): BelongsTo
    {
        return $this->belongsTo(self::class, 'next_match_id');
    }
}
