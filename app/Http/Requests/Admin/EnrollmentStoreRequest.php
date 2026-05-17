<?php

namespace App\Http\Requests\Admin;

use App\Models\Enrollment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EnrollmentStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'student_id' => ['required', 'exists:students,id'],
            'unit_offering_id' => ['required', 'exists:unit_offerings,id'],
            'status' => ['nullable', Rule::in(Enrollment::STATUSES)],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            $exists = Enrollment::where('student_id', $this->student_id)
                ->where('unit_offering_id', $this->unit_offering_id)
                ->exists();
            if ($exists) {
                $v->errors()->add('student_id', 'This student is already enrolled in that offering.');
            }
        });
    }
}
