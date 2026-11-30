{{--
    Template: Reset Password Page (auth/reset-password.blade.php)
    Purpose: Allows users to set a new password using a password reset token sent to their email.
    Key Variables:
      - $token: Password reset verification token from the reset link.
      - $email: Pre-filled email address from the reset link (falls back to old('email')).
      - $errors: Laravel validation errors displayed in the error summary banner.
    Main User Actions:
      - Switch UI language via the language switcher partial.
      - Verify/enter email address, enter a new password and confirmation (with show/hide toggles), and submit.
--}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Atur Ulang Kata Sandi — PiySchool ERP</title>
    <meta name="description" content="Masukkan kata sandi baru untuk akun sistem informasi sekolah PiySchool Anda.">
    <meta name="robots" content="noindex, nofollow">
    <link rel="canonical" href="{{ url()->current() }}">
    {{-- Logo Meta & Google-Compliant Favicons --}}
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('favicon-192x192.png') }}">
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('favicon-96x96.png') }}">
    <link rel="icon" type="image/png" sizes="48x48" href="{{ asset('favicon-48x48.png') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('manifest.json') }}">

    {{-- Open Graph / WhatsApp Link Preview Metadata --}}
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="Atur Ulang Kata Sandi — PiySchool ERP">
    <meta property="og:description" content="Masukkan kata sandi baru untuk akun sistem informasi sekolah PiySchool Anda.">
    <meta property="og:image" content="{{ asset('assets/logo.png') }}">
    <meta property="og:site_name" content="PiySchool">
    <meta property="og:locale" content="id_ID">

    {{-- Twitter Card Metadata --}}
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="Atur Ulang Kata Sandi — PiySchool ERP">
    <meta name="twitter:description" content="Masukkan kata sandi baru untuk akun sistem informasi sekolah PiySchool Anda.">
    <meta name="twitter:image" content="{{ asset('assets/logo.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100 flex items-center justify-center min-h-screen">
    {{-- Centered Password Reset Card --}}
    <div class="bg-white p-8 rounded-lg shadow-md w-full max-w-md">
        {{-- Public Language Switcher --}}
        <div class="flex justify-end mb-3">
            @include('partials.language_switcher', ['variant' => 'public'])
        </div>

        {{-- Page Heading --}}
        <h2 class="text-2xl font-bold mb-6 text-center">{{ __('Reset Password') }}</h2>

        {{-- Server-Side Validation Error List --}}
        @if ($errors->any())
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Password Update Form --}}
        <form action="{{ route('password.update') }}" method="POST">
            @csrf
            {{-- Hidden Reset Token Required by Laravel Password Broker --}}
            <input type="hidden" name="token" value="{{ $token }}">

            {{-- Email Address Input --}}
            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="email">{{ __("Alamat Email") }}</label>
                <input
                    class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                    id="email" type="email" name="email" value="{{ $email ?? old('email') }}" required autofocus>
            </div>

            {{-- New Password Input with Visibility Toggle --}}
            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="password">{{ __("Password Baru") }}</label>
                <div class="relative w-full">
                    <input
                        class="shadow appearance-none border rounded w-full py-2 px-3 pr-10 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                        id="password" type="password" name="password" required>
                    <button type="button" class="erp-password-toggle absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-slate-600 transition-colors focus:outline-none"
                        data-target="password" tabindex="-1" aria-label="Toggle password visibility">
                        <svg class="w-5 h-5 eye-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    </button>
                </div>
            </div>

            {{-- Password Confirmation Input with Visibility Toggle --}}
            <div class="mb-6">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="password_confirmation">{{ __("Konfirmasi Password") }}</label>
                <div class="relative w-full">
                    <input
                        class="shadow appearance-none border rounded w-full py-2 px-3 pr-10 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                        id="password_confirmation" type="password" name="password_confirmation" required>
                    <button type="button" class="erp-password-toggle absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-slate-600 transition-colors focus:outline-none"
                        data-target="password_confirmation" tabindex="-1" aria-label="Toggle password confirmation visibility">
                        <svg class="w-5 h-5 eye-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    </button>
                </div>
            </div>

            {{-- Submit Button --}}
            <div class="flex items-center justify-between">
                <button
                    class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline w-full"
                    type="submit">
                    Reset Password
                    {{ __('Simpan Password Baru') }}
                </button>
            </div>
        </form>
    </div>

    {{-- Global Frontend Validation Engine & Client-Side i18n Script --}}
    <script src="{{ asset('assets/form-validation.js') }}"></script>
    @include('partials.i18n_script')
</body>

</html>