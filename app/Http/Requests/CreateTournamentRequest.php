<?php

namespace App\Http\Requests;

use App\Enums\TournamentFormat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class CreateTournamentRequest extends FormRequest
{
    /**
     * Only authenticated users may create tournaments.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Validation rules for tournament creation.
     *
     * Business invariants enforced here:
     *  - participant_count must be between 2 and 128 (power-of-2 capped for bracket sanity)
     *  - format must be a valid TournamentFormat enum value
     */
    public function rules(): array
    {
        return [
            'name'              => ['required', 'string', 'min:3', 'max:100'],
            'format'            => ['required', new Enum(TournamentFormat::class)],
            'participant_count' => ['required', 'integer', 'min:2', 'max:128'],
        ];
    }

    public function messages(): array
    {
        return [
            'participant_count.min' => 'A tournament needs at least 2 participants.',
            'participant_count.max' => 'Maximum 128 participants are supported.',
        ];
    }
}
