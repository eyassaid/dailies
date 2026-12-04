<?php

namespace App\Http\Requests\Task;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:255'],
            'due' => ['sometimes', 'in:today,tomorrow'],
            'completed' => ['sometimes', 'boolean'],
            'date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:yesterday', 'before_or_equal:tomorrow'],
        ];
    }
}
