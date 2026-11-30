<?php

namespace App\Modules\Academic\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Form request for validating Student creation and update requests.
 *
 * Handles both the student profile fields (NIK, KK, NISN, NIS, gender,
 * birth info, classroom, status) and the linked User account fields
 * (name, unique email, phone, and password).
 */
class StudentRequest extends FormRequest
{
    /**
     * Determine whether the current user is authorized to make this request.
     *
     * @return bool Always returns true; route/controller middleware handles access control.
     */
    public function authorize(): bool
    {
        // Allow all authenticated users who pass the route middleware.
        return true;
    }

    /**
     * Get the validation rules that apply to the student request payload.
     *
     * @return array<string, mixed> Validation rules keyed by input field name.
     */
    public function rules(): array
    {
        // Retrieve the student ID from the route when updating an existing student.
        $studentId = $this->route('student');

        // Look up the linked user_id so the email uniqueness rule ignores the student's own user record during updates.
        $userId = 'NULL';
        if ($studentId) {
            $student = \App\Modules\Academic\Models\Student::find($studentId);
            if ($student) {
                $userId = $student->user_id;
            }
        }

        return [
            // User account credentials and contact info.
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $userId . ',id',
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9]+$/'],

            // Password is required when creating a student, optional when updating an existing student.
            'password' => $studentId ? 'nullable|string|min:8|max:12' : 'required|string|min:8|max:12',

            // Optional classroom assignment.
            'classroom_id' => 'nullable|exists:classrooms,id',

            // Indonesian civil identity numbers (NIK & Family Card / No KK must be exactly 16 digits if provided).
            'nik' => 'nullable|string|size:16|regex:/^[0-9]+$/',
            'no_kk' => 'nullable|string|size:16|regex:/^[0-9]+$/',

            // Student school/national identifiers (unique in students table, ignoring current student on update).
            'nisn' => 'nullable|string|max:20|unique:students,nisn,' . ($studentId ?? 'NULL') . ',id',
            'nis' => 'nullable|string|max:20|unique:students,nis,' . ($studentId ?? 'NULL') . ',id',

            // Personal details and enrollment status.
            'gender' => 'required|in:male,female',
            'birth_place' => 'nullable|string|max:100',
            'birth_date' => 'nullable|date',
            'status' => 'required|in:active,inactive,graduated,transferred'
        ];
    }

    /**
     * Get custom localized validation error messages for student identity fields.
     *
     * @return array<string, string> Custom error messages keyed by "field.rule".
     */
    public function messages(): array
    {
        // Provide clear guidance for 16-digit numeric NIK and No KK formatting.
        return [
            'nik.size' => 'NIK harus berjumlah tepat 16 digit angka.',
            'nik.regex' => 'NIK hanya boleh berisi karakter angka.',
            'no_kk.size' => 'Nomor KK harus berjumlah tepat 16 digit angka.',
            'no_kk.regex' => 'Nomor KK hanya boleh berisi karakter angka.',
        ];
    }
}
