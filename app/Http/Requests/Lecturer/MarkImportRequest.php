<?php

namespace App\Http\Requests\Lecturer;

use Illuminate\Foundation\Http\FormRequest;

class MarkImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('lecturer') ?? false;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:2048'],
        ];
    }
}
