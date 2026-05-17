<?php

namespace App\Http\Requests\Admin;

use App\Models\Programme;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProgrammeStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:20', 'unique:programmes,code'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(Programme::TYPES)],
            'duration_semesters' => ['required', 'integer', 'min:1', 'max:12'],
        ];
    }
}
