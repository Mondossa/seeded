<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RecordResultRequest extends FormRequest
{
    /**
     * Only authenticated users may record results.
     * Match-ownership authorization is delegated to MatchPolicy.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Scores must be non-negative integers.
     * The tie-draw constraint is a domain rule enforced by the RecordMatchResult use case.
     */
    public function rules(): array
    {
        return [
            'home_score' => ['required', 'integer', 'min:0'],
            'away_score' => ['required', 'integer', 'min:0'],
        ];
    }
}
