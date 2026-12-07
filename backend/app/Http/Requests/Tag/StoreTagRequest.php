<?php

namespace App\Http\Requests\Tag;

use App\Enums\TagType;
use App\Models\Tag;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTagRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => Tag::normalizeName($this->input('name'))]);
        }

        // Older clients don't send a type: their tags are diary tags
        if (! $this->has('type')) {
            $this->merge(['type' => TagType::Diary->value]);
        }
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(TagType::class)],
            'name' => [
                'required', 'string', 'max:50',
                Rule::unique('tags', 'name')
                    ->where('user_id', $this->user()->id)
                    ->where('type', $this->input('type')),
            ],
        ];
    }
}
