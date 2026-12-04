<?php

namespace App\Http\Requests\Summary;

use App\Services\Summary\SummaryService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ShowSummaryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'range' => ['nullable', Rule::in(SummaryService::RANGES)],
            // The browser's IANA timezone, e.g. "Europe/Amsterdam": decides "today" and local days
            'tz' => ['nullable', 'timezone:all'],
        ];
    }
}
