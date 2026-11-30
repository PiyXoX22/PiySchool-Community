<?php

namespace App\Modules\Academic\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Form request for validating Teacher creation and update requests.
 *
 * Validates both the linked User account fields (name, unique email, password)
 * and teacher-specific attributes (NIK, 18-digit NIP, phone, RFID card number, status).
 */
class TeacherRequest extends FormRequest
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
     * Get the validation rules that apply to the teacher request payload.
     *
     * @return array<string, mixed> Validation rules keyed by input field name.
     */
    public function rules(): array
    {
        // Retrieve the teacher ID from the route when updating an existing teacher.
        $teacherId = $this->route('teacher');

        // Look up the corresponding user ID so the email uniqueness rule ignores the teacher's own account on update.
        $userId = 'NULL';
        if ($teacherId) {
            $teacher = \App\Modules\Academic\Models\Teacher::find($teacherId);
            if ($teacher) {
                $userId = $teacher->user_id;
            }
        }

        return [
            // User account credentials.
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $userId . ',id',
            'password' => $teacherId ? 'nullable|string|min:8|max:12' : 'required|string|min:8|max:12',

            // Civil and employee identifiers (16-digit NIK optional, 18-digit NIP required and unique).
            'nik' => 'nullable|string|size:16|regex:/^[0-9]+$/',
            'nip' => 'required|string|digits:18|unique:teachers,nip,' . ($teacherId ?? 'NULL') . ',id',

            // Personal and contact details.
            'gender' => 'required|in:male,female',
            'address' => 'nullable|string',
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9]+$/'],

            // Optional RFID card identifier for tap-in attendance, unique across teachers.
            'rfid_card_num' => 'nullable|string|max:50|unique:teachers,rfid_card_num,' . ($teacherId ?? 'NULL') . ',id',
            'status' => 'required|in:active,inactive'
        ];
    }

    /**
     * Get custom localized validation error messages for teacher identity numbers.
     *
     * @return array<string, string> Custom error messages keyed by "field.rule".
     */
    public function messages(): array
    {
        // Return clear validation messages for NIK and NIP digit requirements.
        return [
            'nik.size' => 'NIK Guru/Pegawai harus tepat 16 digit angka.',
            'nik.regex' => 'NIK hanya boleh berisi karakter angka.',
            'nip.digits' => 'NIP harus tepat 18 digit angka.',
        ];
    }
}
