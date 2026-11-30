<?php

namespace App\Http\Controllers;

use App\Core\Models\School;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Manages school profile settings, official letterhead metadata, school logo,
 * and the principal's digital signature (e-signature) used in generated PDFs.
 */
class SchoolSettingsController extends Controller implements HasMiddleware
{
    /**
     * Define controller-level middleware restricting access to school leadership.
     *
     * @return array<int, \Illuminate\Routing\Controllers\Middleware>
     */
    public static function middleware(): array
    {
        return [
            new Middleware(function ($request, $next) {
                // Determine the user's role from session first, then fallback to their first assigned role.
                $role = session('role') ?? auth()->user()?->roles?->first()?->name;
                $allowed = ['Kepala Sekolah', 'Admin'];
                $hasRole = in_array($role, $allowed, true)
                    || ($request->user() && $request->user()->roles()->whereIn('name', $allowed)->exists());

                // Deny access if the user is neither Kepala Sekolah nor Admin.
                if (!$hasRole) {
                    abort(403, 'Akses ditolak. Pengaturan sekolah hanya dapat diakses oleh Kepala Sekolah atau Admin.');
                }

                return $next($request);
            }),
        ];
    }

    /**
     * Resolve the School model associated with the current user's tenant context.
     *
     * @param  bool  $required  When true, aborts with 404 if the School record does not exist.
     * @return \App\Core\Models\School|null The resolved School instance, or null if optional and missing.
     */
    protected function resolveSettingsSchool(bool $required = true): ?School
    {
        // Retrieve the active school ID from session or the authenticated user.
        $schoolId = session('school_id') ?? auth()->user()?->school_id;
        abort_if(!$schoolId, 403, 'Akses ditolak. Konteks sekolah tidak valid.');

        $school = School::find($schoolId);
        if ($required) {
            abort_if(!$school, 404, 'Data sekolah tidak ditemukan.');
        }

        return $school;
    }

    /**
     * Display the school identity, official letterhead, and principal e-signature settings page.
     *
     * @return \Illuminate\View\View Rendered school settings view.
     */
    public function index()
    {
        // Load the current school without aborting if the record is not yet populated.
        $school = $this->resolveSettingsSchool(false);

        return view('settings.index', compact('school'));
    }

    /**
     * Validate and save school identity fields, uploaded logo, letterhead details,
     * and base64-encoded digital signature image.
     *
     * @param  \Illuminate\Http\Request  $request  Incoming form submission containing settings, optional logo, and optional signature.
     * @return \Illuminate\Http\RedirectResponse Redirect back to the settings page with a success notice.
     */
    public function saveSignature(Request $request)
    {
        // Validate text inputs, contact fields, and optional logo file constraints.
        $request->validate([
            'government_header' => 'nullable|string|max:255',
            'name' => 'required|string|max:255',
            'headmaster_name' => 'required|string|max:255',
            'headmaster_nip' => 'nullable|string|max:100',
            'signature_base64' => 'nullable|string',
            'address' => 'nullable|string|max:500',
            'postal_code' => 'nullable|string|max:10',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:150',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
        ]);

        // Load the school record and assign updated profile & letterhead fields.
        $school = $this->resolveSettingsSchool();
        $school->government_header = $request->government_header;
        $school->name = $request->name;
        $school->headmaster_name = $request->headmaster_name;
        $school->headmaster_nip = $request->headmaster_nip;
        $school->address = $request->address;
        $school->postal_code = $request->postal_code;
        $school->phone = $request->phone;
        $school->email = $request->email;

        // If a new logo is uploaded, delete the old file from public storage before saving the new one.
        if ($request->hasFile('logo')) {
            if ($school->logo && Storage::disk('public')->exists($school->logo)) {
                Storage::disk('public')->delete($school->logo);
            }
            $school->logo = $request->file('logo')->store('schools/logos', 'public');
        }

        // Process the drawn digital signature if a base64 data URI was submitted.
        if ($request->filled('signature_base64')) {
            $base64Image = (string) $request->input('signature_base64');
            // Split the data URI header (e.g., "data:image/png;base64,...") to isolate raw base64 payload.
            @list($type, $file_data) = explode(';', $base64Image);
            @list(, $file_data) = explode(',', (string) $file_data);

            // Decode strictly and verify size (<= 2 MB) and actual image MIME type to prevent invalid/malicious uploads.
            $image_data = base64_decode((string) $file_data, true);
            $imageInfo = ($image_data !== false && strlen($image_data) > 0 && strlen($image_data) <= 2 * 1024 * 1024)
                ? @getimagesizefromstring($image_data)
                : false;

            if ($imageInfo && in_array($imageInfo['mime'] ?? '', ['image/png', 'image/jpeg', 'image/webp'], true)) {
                $filename = 'signatures/sig_' . strtolower(Str::random(10)) . '_' . time() . '.png';

                // Remove the previous signature file if it exists so orphaned files do not accumulate.
                if ($school->signature_path && Storage::disk('public')->exists($school->signature_path)) {
                    Storage::disk('public')->delete($school->signature_path);
                }

                Storage::disk('public')->put($filename, $image_data);
                $school->signature_path = $filename;
            }
        }

        // Persist all changes to the database.
        $school->save();

        return redirect()->route('settings.index')
            ->with('success', 'Identitas sekolah, kop surat, dan tanda tangan digital pimpinan berhasil disimpan.');
    }
}
