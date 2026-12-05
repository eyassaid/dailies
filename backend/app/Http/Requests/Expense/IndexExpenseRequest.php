<?php

namespace App\Http\Requests\Expense;

use Illuminate\Foundation\Http\FormRequest;

class IndexExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // The client picks the month in its own timezone, e.g. "2026-12"
            'month' => ['required', 'date_format:Y-m'],
        ];
    }
}
