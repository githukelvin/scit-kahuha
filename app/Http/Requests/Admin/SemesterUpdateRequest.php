<?php

namespace App\Http\Requests\Admin;

use App\Models\Semester;
use Illuminate\Foundation\Http\FormRequest;

class SemesterUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:20'],
            'academic_year' => ['required', 'string', 'max:20'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'is_active' => ['boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            $exists = Semester::where('name', $this->name)
                ->where('academic_year', $this->academic_year)
                ->where('id', '!=', $this->route('semester')->id)
                ->exists();
            if ($exists) {
                $v->errors()->add('name', 'A semester with this name and academic year already exists.');
            }
        });
    }
}
