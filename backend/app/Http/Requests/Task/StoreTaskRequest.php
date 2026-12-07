<?php

namespace App\Http\Requests\Task;

use Illuminate\Foundation\Http\FormRequest;

class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            // Any day from the user's local today onwards
            'due_date' => ['required', 'date_format:Y-m-d', $this->filled('date') ? 'after_or_equal:date' : 'after_or_equal:yesterday'],
            'date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:yesterday', 'before_or_equal:tomorrow'],
        ];
    }
}
