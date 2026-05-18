<?php

namespace App\Http\Requests\Student;

use App\Models\Complaint;
use App\Models\Enrollment;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreComplaintRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('student') ?? false;
    }

    public function rules(): array
    {
        $studentId = $this->user()?->student?->id;

        return [
            'enrollment_id' => [
                'required',
                'integer',
                Rule::exists('enrollments', 'id')->where(fn ($q) => $q->where('student_id', $studentId)),
                function (string $attribute, mixed $value, Closure $fail) {
                    $enrollment = Enrollment::with('unitOffering')->find($value);
                    if (! $enrollment || $enrollment->unitOffering?->status !== 'published') {
                        $fail('Complaints can only be raised against published units.');

                        return;
                    }
                    $hasActive = Complaint::query()
                        ->where('enrollment_id', $value)
                        ->whereIn('status', Complaint::ACTIVE_STATUSES)
                        ->exists();
                    if ($hasActive) {
                        $fail('You already have an open complaint on this unit.');
                    }
                },
            ],
            'subject' => ['required', 'string', 'min:5', 'max:150'],
            'description' => ['required', 'string', 'min:20', 'max:2000'],
        ];
    }
}
