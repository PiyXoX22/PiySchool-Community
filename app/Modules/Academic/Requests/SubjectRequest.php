<?php

namespace App\Modules\Academic\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Form request for validating Subject creation and update requests.
 *
 * Ensures subject codes are unique per school and enforces character
 * limits on both the subject code and subject name.
 */
class SubjectRequest extends FormRequest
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
     * Get the validation rules that apply to the subject request payload.
     *
     * @return array<string, mixed> Validation rules keyed by input field name.
     */
    public function rules(): array
    {
        // Retrieve the subject ID from the route (used when updating an existing subject).
        $id = $this->route('subject');

        // Resolve the active school ID from the session or authenticated user.
        $schoolId = session('school_id') ?? auth()->user()?->school_id;

        return [
            'code' => [
                'required',
                'string',
                'max:50',
                // Ensure the subject code is unique within the school, ignoring the current subject on update.
                Rule::unique('subjects', 'code')
                    ->where(fn($q) => $schoolId ? $q->where('school_id', $schoolId) : $q)
                    ->ignore($id)
            ],
            'name' => 'required|string|max:100',
        ];
    }

    /**
     * Get custom localized validation error messages for subject fields.
     *
     * @return array<string, string> Custom error messages keyed by "field.rule".
     */
    public function messages(): array
    {
        // Return user-facing validation messages for subject code and name rules.
        return [
            'code.required' => 'Kode mata pelajaran wajib diisi.',
            'code.max' => 'Kode mata pelajaran maksimal 50 karakter.',
            'code.unique' => 'Kode mata pelajaran sudah digunakan.',
            'name.required' => 'Nama mata pelajaran wajib diisi.',
            'name.max' => 'Nama mata pelajaran maksimal 100 karakter.',
        ];
    }
}
