<?php

namespace App\Http\Controllers;

use App\Core\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Handles user authentication and password recovery for PiySchool Community Edition.
 *
 * Responsibilities include:
 * - Rendering the login page and authenticating users into the `web` guard
 * - Populating application session context (user ID, role, school/tenant ID)
 * - Logging users out and invalidating their session
 * - Handling forgot-password requests and password reset submissions
 */
class AuthController extends Controller
{
    /**
     * Display the login page, or redirect authenticated users to the dashboard.
     *
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\View\View
     */
    public function index()
    {
        // If the session flag indicates the user is already signed in, skip the login screen.
        if (session('logged_in')) {
            return redirect('/dashboard');
        }

        return view('auth.login');
    }

    /**
     * Authenticate a user using their email (submitted as `username`) and password.
     *
     * Validates input, looks up the user across all school scopes, verifies
     * account status and password hash, logs the user into the `web` guard,
     * and initializes custom session variables used throughout the app.
     *
     * @param  \Illuminate\Http\Request  $request  Incoming HTTP login request.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function login(Request $request)
    {
        // Normalize the submitted email/username to lowercase without surrounding spaces.
        $emailInput = strtolower(trim((string) $request->username));
        $request->merge([
            'username' => $emailInput,
        ]);

        // Validate that both email/username and password were provided.
        $request->validate([
            'username' => 'required',
            'password' => 'required',
        ], [
            'username.required' => 'Email tidak boleh kosong.',
            'password.required' => 'Password wajib diisi.',
        ]);

        // Query the user bypassing the global 'school' scope because no tenant is in session yet.
        $user = User::withoutGlobalScope('school')->with('roles')
            ->whereRaw('LOWER(email) = ?', [$emailInput])
            ->first();

        // Fail early with a generic error if no matching user record exists.
        if (!$user) {
            return back()
                ->withInput(['username' => $emailInput])
                ->with('error', 'Email atau password salah.');
        }

        // Prevent deactivated or suspended accounts from signing in.
        if ($user->status !== 'active') {
            return back()->with('error', 'Akun Anda sedang dinonaktifkan. Silakan hubungi admin sekolah.');
        }

        // Verify the plain-text password against the stored bcrypt/argon hash.
        if (!Hash::check($request->password, $user->password)) {
            return back()
                ->withInput(['username' => $emailInput])
                ->with('error', 'Password salah.');
        }

        // Resolve the user's primary role (defaulting to 'User' if none is assigned).
        $role = $user->roles->first();
        $roleId = $role ? $role->id : null;
        $roleName = $role ? $role->name : 'User';

        // Sign the user into Laravel's standard web authentication guard.
        Auth::guard('web')->login($user);

        // Store user, role, and school context in the session for quick access by controllers/views.
        session([
            'user_id' => $user->id,
            'nama' => $user->name,
            'username' => $user->email,
            'role_id' => $roleId,
            'role' => $roleName,
            'school_id' => $user->school_id,
            'tenant_id' => $user->school_id,
            'logged_in' => true,
        ]);

        // Regenerate the session ID to protect against session fixation attacks.
        $request->session()->regenerate();

        return redirect()->intended('/dashboard');
    }

    /**
     * Log the user out of the application and destroy their current session.
     *
     * @param  \Illuminate\Http\Request  $request  Incoming HTTP request.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function logout(Request $request)
    {
        // Clear authentication state from the web guard.
        Auth::guard('web')->logout();

        // Invalidate the entire session and issue a fresh CSRF token.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    /**
     * Show the "Forgot Password" form where users can request a reset link.
     *
     * @return \Illuminate\View\View
     */
    public function forgotPasswordView()
    {
        return view('auth.forgot-password');
    }

    /**
     * Send a password reset link to the user's registered email address.
     *
     * @param  \Illuminate\Http\Request  $request  Incoming request containing the `email` field.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function sendResetLinkEmail(Request $request)
    {
        // Ensure a valid email address was submitted.
        $request->validate(['email' => 'required|email']);

        // Delegate token creation and email delivery to Laravel's password broker.
        $status = Password::broker()->sendResetLink(
            $request->only('email')
        );

        // Redirect back with either a success flash message or field validation error.
        return $status === Password::RESET_LINK_SENT
            ? back()->with(['success' => __($status)])
            : back()->withErrors(['email' => __($status)]);
    }

    /**
     * Display the password reset form pre-filled with the reset token and email.
     *
     * @param  \Illuminate\Http\Request  $request  Incoming request containing optional `email` query param.
     * @param  string|null               $token    Password reset token from the emailed URL.
     * @return \Illuminate\View\View
     */
    public function resetPasswordView(Request $request, $token = null)
    {
        return view('auth.reset-password')->with([
            'token' => $token,
            'email' => $request->email,
        ]);
    }

    /**
     * Validate and apply a password reset using the provided token.
     *
     * Updates the user's hashed password, rotates their remember token, fires
     * Laravel's {@see \Illuminate\Auth\Events\PasswordReset} event, and removes
     * existing database sessions so old logins are invalidated.
     *
     * @param  \Illuminate\Http\Request  $request  Incoming request with `token`, `email`, and `password`.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function resetPassword(Request $request)
    {
        // Validate token, email, and new password confirmation rules.
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|string|min:8|max:128|confirmed',
        ]);

        // Attempt to reset the password via Laravel's Password broker.
        $status = Password::broker()->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                // Hash the new password and rotate the remember-me token.
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->setRememberToken(Str::random(60));

                $user->save();

                // Dispatch Laravel's built-in PasswordReset event for any listeners.
                event(new PasswordReset($user));

                // Revoke all active database sessions for this user for security.
                if (\Illuminate\Support\Facades\Schema::hasTable('sessions')) {
                    DB::table('sessions')
                        ->where('user_id', $user->id)
                        ->delete();
                }
            }
        );

        // Redirect to login on success, or back to the reset form with the error status.
        return $status === Password::PASSWORD_RESET
            ? redirect('/login')->with('success', __($status))
            : back()->withErrors(['email' => [__($status)]]);
    }
}
