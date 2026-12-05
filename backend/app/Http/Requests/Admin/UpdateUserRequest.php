<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'bills_approved' => ['sometimes', 'boolean'],
            // Bill picture storage in megabytes (up to 100 GB)
            'storage_quota_mb' => ['sometimes', 'integer', 'min:1', 'max:102400'],
        ];
    }
}
