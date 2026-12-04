<?php

namespace App\Http\Requests\Bill;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBillRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:255'],
            'amount' => ['sometimes', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'paid_on' => ['sometimes', 'date'],
            'expires_on' => ['sometimes', 'nullable', 'date', 'after:today'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'image' => ['sometimes', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
