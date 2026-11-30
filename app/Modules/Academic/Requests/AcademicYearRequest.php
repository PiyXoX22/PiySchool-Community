<?php

namespace App\Modules\Academic\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Form Request validator for creating and updating academic year records.
 *
 * Ensures that the academic year name is unique within the active school (tenant)
 * while ignoring the current record on updates, and validates the active/inactive status.
 */
class AcademicYearRequest extends FormRequest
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
     * Get the validation rules that apply to the academic year payload.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        // Retrieve the route parameter ID so updates ignore the current record in uniqueness checks.
        $id = $this->route('academic_year');
        // Resolve the active school ID from session or authenticated user for tenant-scoped uniqueness.
        $schoolId = session('school_id') ?? auth()->user()?->school_id;

        return [
            'name' => [
                'required',
                'string',
                'max:50',
                // Scope uniqueness to the current school so different schools can share names like "2025/2026".
                Rule::unique('academic_years', 'name')
                    ->where(fn($q) => $schoolId ? $q->where('school_id', $schoolId) : $q)
                    ->ignore($id)
            ],
            'status' => 'required|in:active,inactive'
        ];
    }
}
