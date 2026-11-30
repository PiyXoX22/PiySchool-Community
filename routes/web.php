<?php

/**
 * Primary Web Routes for PiySchool Community Edition (Single-School Open Source).
 *
 * Defines public landing, localization, PWA offline fallback, authentication
 * (login, logout, password reset), and all core authenticated routes.
 * Domain module routes (Academic, Library, Archive) are loaded separately by their providers.
 */

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KepsekQuickActionController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Public\LandingController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SchoolSettingsController;
use App\Http\Controllers\TutorialController;
use App\Http\Controllers\UniversalPdfController;
use App\Http\Controllers\UserController;
use App\Modules\Academic\Controllers\ParentController;
use Illuminate\Support\Facades\Route;

// Public Landing Page for PiySchool Community Edition (Single-School Open Source)
Route::get('/', [LandingController::class, 'index'])->name('landing');

// Multi-Language Switcher & JSON Translation Dictionary (ID / EN / ZH / FR / ES / RU)
Route::match(['get', 'post'], '/lang/{locale}', [LanguageController::class, 'switch'])
    ->whereIn('locale', ['id', 'en', 'zh', 'fr', 'es', 'ru'])
    ->name('lang.switch');
Route::get('/lang-dict/{locale}.json', [LanguageController::class, 'dictionary'])
    ->whereIn('locale', ['id', 'en', 'zh', 'fr', 'es', 'ru'])
    ->name('lang.dictionary');

// Progressive Web App (PWA) Offline Fallback Page
Route::view('/offline', 'pwa.offline')->name('offline');

// Single-School Authentication Views (Login, Logout, Forgot & Reset Password)
Route::get('/login', [AuthController::class, 'index'])->name('login');
Route::match(['get', 'post'], '/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/forgot-password', [AuthController::class, 'forgotPasswordView'])->name('password.request');
Route::get('/reset-password/{token}', [AuthController::class, 'resetPasswordView'])->name('password.reset');

// Rate-limited authentication submission endpoints to prevent brute-force attempts
Route::middleware('throttle:login-limiter')->group(function () {
    Route::post('/login/process', [AuthController::class, 'login'])->name('login.process');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLinkEmail'])->name('password.email');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

// Authenticated Area for PiySchool Community Edition (protected by `auth.session`)
Route::middleware('auth.session')->group(function () {
    // Role-Specific Dashboard & School Readiness Checklist
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Logged-in User Profile Management
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // Interactive Guided Tour Progress Endpoints (Per-Role)
    Route::post('/tutorials/tour/complete', [TutorialController::class, 'completeTour'])->name('tutorials.tour.complete');
    Route::post('/tutorials/tour/reset', [TutorialController::class, 'resetTour'])->name('tutorials.tour.reset');

    // Universal PDF Export Initiation (rate-limited) & Async Job Status/Download Endpoints
    Route::middleware('throttle:exports')->group(function () {
        Route::get('/export/pdf/universal', [UniversalPdfController::class, 'export'])->name('export.pdf.universal');
    });
    Route::get('/export/status/{uuid}', [UniversalPdfController::class, 'statusView'])->name('export.status.view');
    Route::get('/export/status/{uuid}/check', [UniversalPdfController::class, 'statusCheck'])->name('export.status.check');
    Route::get('/export/download/{uuid}', [UniversalPdfController::class, 'download'])->name('export.download');

    // School Profile Settings, Official Letterhead, and Digital Signature (E-Signature)
    Route::middleware('throttle:15,1')->group(function () {
        Route::get('/settings', [SchoolSettingsController::class, 'index'])->name('settings.index');
        Route::post('/settings/signature', [SchoolSettingsController::class, 'saveSignature'])->name('settings.signature.save');
    });

    // Basic School Role / RBAC Management (Principal / Kepala Sekolah)
    Route::resource('/roles', RoleController::class)->except(['show', 'edit']);

    // Principal (Kepala Sekolah) / Admin: 1-Click Academic Quick Setup, Staff Creation, Semester Lock & Executive Report
    Route::prefix('kepsek')->name('kepsek.')->group(function () {
        Route::post('/quick-setup', [KepsekQuickActionController::class, 'quickSetupAcademic'])->name('quick-setup');
        Route::post('/users/{userId}/reset-password', [KepsekQuickActionController::class, 'resetStaffPassword'])->name('users.reset-password');
        Route::post('/staff/quick-create', [KepsekQuickActionController::class, 'quickCreateStaff'])->name('staff.quick-create');
        Route::post('/semesters/{semesterId}/toggle-lock', [KepsekQuickActionController::class, 'toggleSemesterLock'])->name('semester.toggle-lock');
        Route::get('/executive-report', [KepsekQuickActionController::class, 'executiveReport'])->name('executive-report');
    });

    // Internal School Announcements CRUD & Active Status Toggle
    Route::prefix('school/announcements')->name('school.announcements.')->group(function () {
        Route::get('/', [KepsekQuickActionController::class, 'announcementsIndex'])->name('index');
        Route::post('/', [KepsekQuickActionController::class, 'storeAnnouncement'])->name('store');
        Route::post('/{id}/toggle', [KepsekQuickActionController::class, 'toggleAnnouncement'])->name('toggle');
        Route::delete('/{id}', [KepsekQuickActionController::class, 'destroyAnnouncement'])->name('destroy');
    });

    // School Staff / Employee Account Management
    Route::get('/users/index-employee', [UserController::class, 'indexEmployee'])->name('users.index-employee');
    Route::get('/users/create-employee', [UserController::class, 'createEmployee'])->name('users.create-employee');
    Route::post('/users/create-employee', [UserController::class, 'storeEmployee'])->name('users.store-employee');
    Route::get('/users/edit-employee/{id}', [UserController::class, 'editEmployee'])->name('users.edit-employee');
    Route::put('/users/update-employee/{id}', [UserController::class, 'updateEmployee'])->name('users.update-employee');
    Route::delete('/users/destroy-employee/{id}', [UserController::class, 'destroyEmployee'])->name('users.destroy-employee');

    // Parent / Guardian (Wali Murid) Account Management
    Route::get('/users/index-parent', [ParentController::class, 'index'])->name('users.index-parent');
    Route::get('/users/index-parent/create', [ParentController::class, 'create'])->name('users.index-parent.create');
    Route::post('/users/index-parent/store', [ParentController::class, 'store'])->name('users.index-parent.store');
    Route::get('/users/index-parent/edit/{id}', [ParentController::class, 'edit'])->name('users.index-parent.edit');
    Route::put('/users/index-parent/update/{id}', [ParentController::class, 'update'])->name('users.index-parent.update');
    Route::delete('/users/index-parent/destroy/{id}', [ParentController::class, 'destroy'])->name('users.index-parent.destroy');
});
