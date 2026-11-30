<?php

namespace App\Modules\Academic\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Form request for validating Department (major/program) creation and update requests.
 *
 * Ensures department codes are unique per school and provides localized
 * validation error messages for form submissions.
 */
class DepartmentRequest extends FormRequest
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
     * Get the validation rules that apply to the department request payload.
     *
     * @return array<string, mixed> Validation rules keyed by input field name.
     */
    public function rules(): array
    {
        // Retrieve the route parameter ID (present on update) to exclude the current department from uniqueness checks.
        $id = $this->route('department');

        // Determine the current school context from session or the authenticated user.
        $schoolId = session('school_id') ?? auth()->user()?->school_id;

        return [
            'code' => [
                'required',
                'string',
                'max:50',
                // Ensure the department code is unique within the same school, ignoring the current record on update.
                Rule::unique('departments', 'code')
                    ->where(fn($q) => $schoolId ? $q->where('school_id', $schoolId) : $q)
                    ->ignore($id)
            ],
            'name' => 'required|string|max:100',
        ];
    }

    /**
     * Get custom localized validation error messages for department fields.
     *
     * @return array<string, string> Custom error messages keyed by "field.rule".
     */
    public function messages(): array
    {
        // Return user-facing validation messages for department code and name constraints.
        return [
            'code.required' => 'Kode jurusan wajib diisi.',
            'code.max' => 'Kode jurusan maksimal 50 karakter.',
            'code.unique' => 'Kode jurusan sudah digunakan.',
            'name.required' => 'Nama jurusan wajib diisi.',
            'name.max' => 'Nama jurusan maksimal 100 karakter.',
        ];
    }
}
