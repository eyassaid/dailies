<?php

namespace App\Http\Requests\Goal;

use App\Enums\GoalFrequency;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'frequency' => ['required', Rule::enum(GoalFrequency::class)],
            'unit' => ['nullable', 'string', 'max:30'],
            'min_target' => ['required', 'integer', 'min:1', 'max:100000'],
            'max_target' => ['nullable', 'integer', 'min:1', 'max:100000', 'gte:min_target'], // optional stretch target
            'date' => ['nullable', 'date_format:Y-m-d'],
        ];
    }
}
