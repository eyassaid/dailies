<?php

namespace App\Http\Requests\Goal;

use Illuminate\Foundation\Http\FormRequest;

class UpdateGoalProgressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Absolute count for the period (idempotent, safe to retry); clamped to max_target by the service
            'value' => ['required', 'integer', 'min:0', 'max:100000'],
            // Client's local date; decides which day/week/month is being logged. No logging ahead of time.
            'date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:tomorrow'],
        ];
    }
}
