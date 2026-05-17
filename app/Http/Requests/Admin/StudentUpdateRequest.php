<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudentUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'reg_no' => [
                'required', 'string', 'max:50',
                Rule::unique('students', 'reg_no')->ignore($this->route('student')),
            ],
            'programme_id' => ['required', 'exists:programmes,id'],
            'current_semester' => ['required', 'integer', 'min:1', 'max:12'],
            'year_admitted' => ['required', 'integer', 'min:2000', 'max:2100'],
        ];
    }
}
