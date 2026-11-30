<?php

namespace App\Modules\Academic\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Form request for validating lesson Schedule creation and update requests.
 *
 * Validates foreign-key relationships (academic year, semester, classroom,
 * subject, teacher) as well as the scheduled day and 24-hour time range.
 */
class ScheduleRequest extends FormRequest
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
     * Get the validation rules that apply to the schedule request payload.
     *
     * @return array<string, string> Validation rules keyed by input field name.
     */
    public function rules(): array
    {
        return [
            // Verify all referenced academic entities exist in their respective tables.
            'academic_year_id' => 'required|exists:academic_years,id',
            'semester_id' => 'required|exists:semesters,id',
            'classroom_id' => 'required|exists:classrooms,id',
            'subject_id' => 'required|exists:subjects,id',
            'teacher_id' => 'required|exists:teachers,id',

            // Restrict day to valid school days (Monday through Saturday).
            'day' => 'required|in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday',

            // Require HH:MM 24-hour time format and ensure end_time occurs after start_time.
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time'
        ];
    }
}
