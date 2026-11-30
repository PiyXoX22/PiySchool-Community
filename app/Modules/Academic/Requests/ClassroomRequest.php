<?php

namespace App\Modules\Academic\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Form Request validator for creating and updating classroom records.
 *
 * Validates that the selected department and grade level exist in the database
 * and that the classroom name meets length requirements, with localized messages.
 */
class ClassroomRequest extends FormRequest
{
    /**
     * Determine whether the current user is authorized to make this request.
     *
     * Authorization is enforced upstream by route middleware/policies.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the classroom payload.
     *
     * @return array<string, string>
     */
    public function rules(): array
    {
        return [
            // Ensure foreign keys reference existing department and grade_level rows.
            'department_id' => 'required|exists:departments,id',
            'grade_level_id' => 'required|exists:grade_levels,id',
            'name' => 'required|string|max:100',
        ];
    }

    /**
     * Get custom localized validation error messages for classroom fields.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'department_id.required' => 'Jurusan wajib dipilih.',
            'department_id.exists' => 'Jurusan tidak valid.',
            'grade_level_id.required' => 'Tingkat Kelas wajib dipilih.',
            'grade_level_id.exists' => 'Tingkat Kelas tidak valid.',
            'name.required' => 'Nama kelas wajib diisi.',
            'name.max' => 'Nama kelas maksimal 100 karakter.',
        ];
    }
}
