<?php

namespace App\Http\Requests\Goal;

use App\Enums\GoalFrequency;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'frequency' => ['sometimes', Rule::enum(GoalFrequency::class)],
            'unit' => ['sometimes', 'nullable', 'string', 'max:30'],
            // Partial updates: compare against the other target as it will be after the update
            'min_target' => ['sometimes', 'bail', 'integer', 'min:1', 'max:100000', function (string $attribute, mixed $value, Closure $fail) {
                $max = $this->targetAfterUpdate('max_target');
                if ($max !== null && (int) $value > $max) {
                    $fail('The minimum can\'t be higher than the maximum.');
                }
            }],
            'max_target' => ['sometimes', 'nullable', 'bail', 'integer', 'min:1', 'max:100000', function (string $attribute, mixed $value, Closure $fail) {
                if ((int) $value < $this->targetAfterUpdate('min_target')) {
                    $fail('The maximum must be at least the minimum.');
                }
            }],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    /** The value a target will have after this update (null = no maximum). */
    private function targetAfterUpdate(string $field): ?int
    {
        $value = $this->has($field) ? $this->input($field) : $this->route('goal')->{$field};

        return $value === null || $value === '' ? null : (int) $value;
    }
}
