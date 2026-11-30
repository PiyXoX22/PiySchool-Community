<?php

namespace App\Modules\Academic\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Form request for validating Semester creation and update requests.
 *
 * Ensures every semester belongs to an existing academic year, uses an
 * allowed semester name ("Odd" or "Even"), and has a valid status.
 */
class SemesterRequest extends FormRequest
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
     * Get the validation rules that apply to the semester request payload.
     *
     * @return array<string, string> Validation rules keyed by input field name.
     */
    public function rules(): array
    {
        return [
            // Validate parent academic year, semester type (Odd/Even), and activation status.
            'academic_year_id' => 'required|exists:academic_years,id',
            'name' => 'required|in:Odd,Even',
            'status' => 'required|in:active,inactive',
        ];
    }

    /**
     * Get custom localized validation error messages for semester fields.
     *
     * @return array<string, string> Custom error messages keyed by "field.rule".
     */
    public function messages(): array
    {
        // Return user-facing validation messages for semester input fields.
        return [
            'academic_year_id.required' => 'Tahun ajaran wajib dipilih.',
            'academic_year_id.exists' => 'Tahun ajaran tidak valid.',
            'name.required' => 'Nama semester wajib dipilih.',
            'name.in' => 'Nama semester harus Odd (Ganjil) atau Even (Genap).',
            'status.required' => 'Status wajib dipilih.',
            'status.in' => 'Status tidak valid.',
        ];
    }
}
