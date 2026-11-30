<?php

namespace App\Modules\Academic\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Form request for validating Curriculum creation and update requests.
 *
 * Ensures each curriculum has a unique code within the active school,
 * a descriptive name, and a valid activation status.
 */
class CurriculumRequest extends FormRequest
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
     * Get the validation rules that apply to the curriculum request payload.
     *
     * @return array<string, mixed> Validation rules keyed by input field name.
     */
    public function rules(): array
    {
        // Retrieve the route parameter ID (present on update, null on create) so we can exclude the current record from uniqueness checks.
        $id = $this->route('curriculum');

        // Resolve the active school context from session first, falling back to the authenticated user's school.
        $schoolId = session('school_id') ?? auth()->user()?->school_id;

        return [
            'code' => [
                'required',
                'string',
                'max:50',
                // Enforce unique curriculum codes per school while ignoring the current record during edits.
                Rule::unique('curriculums', 'code')
                    ->where(fn($q) => $schoolId ? $q->where('school_id', $schoolId) : $q)
                    ->ignore($id)
            ],
            'name' => 'required|string|max:100',
            'status' => 'required|in:active,inactive',
        ];
    }
}
