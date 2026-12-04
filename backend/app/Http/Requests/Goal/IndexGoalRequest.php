<?php

namespace App\Http\Requests\Goal;

use App\Enums\GoalFrequency;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexGoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'frequency' => ['nullable', Rule::enum(GoalFrequency::class)],
            'search' => ['nullable', 'string', 'max:255'],
            'date' => ['nullable', 'date_format:Y-m-d'], // the client's local "today"
        ];
    }
}
