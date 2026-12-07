<?php

namespace App\Http\Requests\Learning;

use Illuminate\Foundation\Http\FormRequest;

class IndexLearningRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            // A category id, or "none" for learnings without one
            'category' => ['nullable', 'regex:/^(none|\d+)$/'],
            'tags' => ['nullable', 'array', 'max:20'],
            'tags.*' => ['integer'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
