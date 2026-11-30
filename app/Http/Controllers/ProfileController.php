<?php

namespace App\Http\Controllers;

use App\Core\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * Manages the authenticated user's personal profile settings.
 *
 * Allows any logged-in user (staff, teacher, student, parent, or admin)
 * to view and update their display name, email address, phone number,
 * and account password.
 */
class ProfileController extends Controller
{
    /**
     * Display the profile edit form for the currently authenticated user.
     *
     * @param  \Illuminate\Http\Request  $request  Incoming HTTP request.
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\View\View
     */
    public function edit(Request $request)
    {
        // Resolve the active user ID from session or Laravel Auth, bypassing global school scope.
        $userId = session('user_id') ?? Auth::id();
        $user = User::withoutGlobalScope('school')->with('roles', 'school')->find($userId);

        // Redirect to login if the user record cannot be resolved.
        if (!$user) {
            return redirect()->route('login')->with('error', 'Sesi login telah berakhir. Silakan login kembali.');
        }

        // Resolve display role name and associated school for the profile view.
        $role = session('role') ?? $user->roles->first()?->name ?? 'Pengguna';
        $school = $user->school;

        return view('profile.edit', compact('user', 'role', 'school'));
    }

    /**
     * Update the authenticated user's profile information and optional password.
     *
     * Validates profile fields, verifies the current password if a new password
     * is provided, persists changes to the database, and refreshes session metadata.
     *
     * @param  \Illuminate\Http\Request  $request  Submitted profile form request.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request)
    {
        // Look up the logged-in user without global school scope.
        $userId = session('user_id') ?? Auth::id();
        $user = User::withoutGlobalScope('school')->find($userId);

        if (!$user) {
            return redirect()->route('login')->with('error', 'Sesi pengguna tidak valid.');
        }

        // Base validation rules for name, unique email (ignoring current user), and phone.
        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+]+$/'],
        ];

        // Require current password verification and confirmation when changing password.
        if ($request->filled('password')) {
            $rules['current_password'] = 'required';
            $rules['password'] = 'required|string|min:8|max:32|confirmed';
        }

        // Custom Indonesian validation error messages shown on the profile form.
        $messages = [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah digunakan oleh akun lain.',
            'phone.regex' => 'Format nomor WhatsApp/Telepon tidak valid. Gunakan angka atau tanda +.',
            'current_password.required' => 'Password saat ini wajib diisi jika ingin mengubah password.',
            'password.min' => 'Password baru minimal harus 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ];

        $request->validate($rules, $messages);

        // Verify the existing password before hashing and saving the new password.
        if ($request->filled('password')) {
            if (!Hash::check($request->current_password, $user->password)) {
                return back()->withErrors(['current_password' => 'Password saat ini salah.'])->withInput();
            }
            $user->password = Hash::make($request->password);
        }

        // Persist updated profile attributes.
        $user->name = $request->name;
        $user->email = $request->email;
        $user->phone = $request->phone;
        $user->save();

        // Synchronize the updated name and email in the active session.
        session([
            'nama' => $user->name,
            'username' => $user->email,
        ]);

        return back()->with('success', 'Profil Anda berhasil diperbarui!');
    }
}
