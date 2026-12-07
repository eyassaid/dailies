<?php

namespace App\Http\Requests\Learning;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLearningRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:255'],
            'body' => ['sometimes', 'string', 'max:65000'],
            'learned_on' => ['sometimes', 'date'],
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
