<?php

namespace App\Http\Requests\Admin;

use App\Models\UnitOffering;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UnitOfferingUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'unit_id' => ['required', 'exists:units,id'],
            'semester_id' => ['required', 'exists:semesters,id'],
            'lecturer_id' => ['required', 'exists:users,id'],
            'status' => ['nullable', Rule::in(UnitOffering::STATUSES)],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            $exists = UnitOffering::where('unit_id', $this->unit_id)
                ->where('semester_id', $this->semester_id)
                ->where('id', '!=', $this->route('unit_offering')->id)
                ->exists();
            if ($exists) {
                $v->errors()->add('unit_id', 'This unit is already offered in the selected semester.');
            }
        });
    }
}
