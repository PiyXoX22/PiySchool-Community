<?php

namespace App\Modules\Academic\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Form request for validating Course creation and update requests.
 *
 * A Course links a specific Subject, Classroom, and Teacher together.
 * This request ensures all three foreign-key references are provided
 * and point to valid existing records in the database.
 */
class CourseRequest extends FormRequest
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
     * Get the validation rules that apply to the course request payload.
     *
     * @return array<string, string> Validation rules keyed by input field name.
     */
    public function rules(): array
    {
        return [
            // Each course must reference an existing subject, classroom, and teacher.
            'subject_id' => 'required|exists:subjects,id',
            'classroom_id' => 'required|exists:classrooms,id',
            'teacher_id' => 'required|exists:teachers,id'
        ];
    }

    /**
     * Get custom localized validation error messages for course input fields.
     *
     * @return array<string, string> Custom error messages keyed by "field.rule".
     */
    public function messages(): array
    {
        // Return user-facing validation messages for required and existence checks.
        return [
            'subject_id.required' => 'Mata pelajaran wajib dipilih.',
            'subject_id.exists' => 'Mata pelajaran tidak valid.',
            'classroom_id.required' => 'Kelas wajib dipilih.',
            'classroom_id.exists' => 'Kelas tidak valid.',
            'teacher_id.required' => 'Guru wajib dipilih.',
            'teacher_id.exists' => 'Guru tidak valid.'
        ];
    }
}
