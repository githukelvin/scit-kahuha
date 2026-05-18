<?php

namespace App\Http\Requests\Lecturer;

use App\Models\Complaint;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ResolveComplaintRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $complaint = $this->route('complaint');
        if (! $user || ! $user->hasRole('lecturer') || ! $complaint instanceof Complaint) {
            return false;
        }

        return $complaint->lecturer_id === $user->id && $complaint->isActive();
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in([Complaint::STATUS_RESOLVED, Complaint::STATUS_REJECTED])],
            'resolution' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }
}
