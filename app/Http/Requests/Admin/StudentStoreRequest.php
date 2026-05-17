<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StudentStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'reg_no' => ['required', 'string', 'max:50', 'unique:students,reg_no'],
            'programme_id' => ['required', 'exists:programmes,id'],
            'current_semester' => ['required', 'integer', 'min:1', 'max:12'],
            'year_admitted' => ['required', 'integer', 'min:2000', 'max:2100'],
        ];
    }
}
