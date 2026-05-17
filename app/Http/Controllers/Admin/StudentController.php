<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StudentStoreRequest;
use App\Http\Requests\Admin\StudentUpdateRequest;
use App\Models\Programme;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class StudentController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/students/index', [
            'students' => Student::with('user:id,name,email', 'programme:id,code,name')
                ->orderBy('reg_no')
                ->get(),
            'programmes' => Programme::orderBy('code')->get(['id', 'code', 'name']),
        ]);
    }

    public function store(StudentStoreRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data): void {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            $user->assignRole('student');

            Student::create([
                'user_id' => $user->id,
                'reg_no' => $data['reg_no'],
                'programme_id' => $data['programme_id'],
                'current_semester' => $data['current_semester'],
                'year_admitted' => $data['year_admitted'],
            ]);
        });

        return to_route('admin.students.index')->with('toast', [
            'type' => 'success', 'message' => 'Student created (temp password: password).',
        ]);
    }

    public function update(StudentUpdateRequest $request, Student $student): RedirectResponse
    {
        $student->update($request->validated());

        return to_route('admin.students.index')->with('toast', [
            'type' => 'success', 'message' => 'Student updated.',
        ]);
    }

    public function destroy(Student $student): RedirectResponse
    {
        // Cascade-deletes via FK
        $student->user?->delete();

        return to_route('admin.students.index')->with('toast', [
            'type' => 'success', 'message' => 'Student + user deleted.',
        ]);
    }
}
