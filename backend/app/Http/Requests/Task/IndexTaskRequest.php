<?php

namespace App\Http\Requests\Task;

use Illuminate\Foundation\Http\FormRequest;

class IndexTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['nullable', 'in:open,completed'],
            // The user's local "today" (may differ from the server's by up to a day)
            'date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:yesterday', 'before_or_equal:tomorrow'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
