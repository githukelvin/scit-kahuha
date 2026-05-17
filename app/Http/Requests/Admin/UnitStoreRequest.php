<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UnitStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'programme_id' => ['required', 'exists:programmes,id'],
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('units', 'code')->where('programme_id', $this->programme_id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'credit_hours' => ['required', 'integer', 'min:1', 'max:6'],
        ];
    }
}
