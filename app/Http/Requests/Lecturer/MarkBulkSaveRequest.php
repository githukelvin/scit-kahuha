<?php

namespace App\Http\Requests\Lecturer;

use App\Models\Mark;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MarkBulkSaveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('lecturer') ?? false;
    }

    public function rules(): array
    {
        return [
            'marks' => ['required', 'array', 'max:500'],
            'marks.*.enrollment_id' => ['required', 'integer', 'exists:enrollments,id'],
            'marks.*.assessment_type' => ['required', Rule::in(array_keys(Mark::ASSESSMENTS))],
            'marks.*.score' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($v) {
            foreach ($this->input('marks', []) as $i => $row) {
                $type = $row['assessment_type'] ?? null;
                $score = $row['score'] ?? null;
                if ($type && $score !== null && $score !== '' && isset(Mark::ASSESSMENTS[$type])) {
                    if ((float) $score > Mark::ASSESSMENTS[$type]) {
                        $v->errors()->add(
                            "marks.{$i}.score",
                            "Score for {$type} cannot exceed ".Mark::ASSESSMENTS[$type],
                        );
                    }
                }
            }
        });
    }
}
