<?php

namespace App\Http\Requests\Learning;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLearningRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:65000'],
            'learned_on' => ['required', 'date'],
            // Only one of the user's own categories
            'category_id' => [
                'sometimes', 'nullable', 'integer',
                Rule::exists('learning_categories', 'id')->where('user_id', $this->user()->id),
            ],
            'tags' => ['sometimes', 'nullable', 'array', 'max:20'],
            'tags.*' => ['string', 'max:50'],
        ];
    }
}
