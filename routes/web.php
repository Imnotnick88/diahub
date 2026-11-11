<?php

use App\Http\Controllers\AdminPanelController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\Auth\FirebaseAuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ConfiguratorController;
use App\Http\Controllers\DiaboloProfileController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PracticePlanController;
use App\Http\Controllers\PreviewController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecordController;
use App\Http\Controllers\SimulatorController;
use App\Http\Controllers\TutorApplicationController;
use App\Http\Controllers\TutorController;
use App\Http\Controllers\TutorialChangeRequestController;
use App\Http\Controllers\TutorialController;
use App\Http\Controllers\TutorReviewController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

// Web Routes

// The two front doors.
Route::get('/', [HomeController::class, 'landing'])->name('landing');
Route::get('home', [HomeController::class, 'dashboard'])->middleware('auth')->name('home');

// User Management (FR01-FR03).
Route::middleware('guest')->group(function () {
    Route::get('/login', [FirebaseAuthController::class, 'showLogin'])->name('login');
    Route::get('/register', [FirebaseAuthController::class, 'showRegister'])->name('register');
    Route::get('/admin/login', [FirebaseAuthController::class, 'showAdminLogin'])->name('admin.login');
});

Route::post('/auth/session', [FirebaseAuthController::class, 'session'])->name('auth.session');
Route::post('/logout', [FirebaseAuthController::class, 'logout'])->name('logout');

// My profile.
Route::middleware('auth')->group(function () {
    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('profile/notifications', [ProfileController::class, 'updateNotifications'])->name('profile.notifications');
});

// Tutorial Hub (FR06-FR07).
Route::get('tutorials', [TutorialController::class, 'index'])->name('tutorials.index');

// Personal Practice Plan: the AI builds a four-week plan from the library's own
// tutorials. Registered before tutorials/{tutorial} so the address is not read as a tutorial.
Route::middleware('auth')->prefix('tutorials/practice-plan')->name('tutorials.plans.')->group(function () {
    Route::get('/', [PracticePlanController::class, 'index'])->name('index');
    Route::post('generate', [PracticePlanController::class, 'generate'])
        ->middleware('throttle:10,1')
        ->name('generate');
    Route::post('/', [PracticePlanController::class, 'store'])->name('store');
    Route::delete('draft', [PracticePlanController::class, 'discard'])->name('discard');
    Route::get('{plan}', [PracticePlanController::class, 'show'])->whereNumber('plan')->name('show');
    Route::patch('{plan}/progress', [PracticePlanController::class, 'toggle'])->whereNumber('plan')->name('progress');
    Route::delete('{plan}', [PracticePlanController::class, 'destroy'])->whereNumber('plan')->name('destroy');
});

Route::middleware(['auth', EnsureRole::class.':admin'])->group(function () {
    Route::get('tutorials/create', [TutorialController::class, 'create'])->name('tutorials.create');
    Route::post('tutorials', [TutorialController::class, 'store'])->name('tutorials.store');
    Route::get('tutorials/{tutorial}/edit', [TutorialController::class, 'edit'])->name('tutorials.edit');
    Route::put('tutorials/{tutorial}', [TutorialController::class, 'update'])->name('tutorials.update');
    Route::delete('tutorials/{tutorial}', [TutorialController::class, 'destroy'])->name('tutorials.destroy');
});

Route::get('tutorials/{tutorial}', [TutorialController::class, 'show'])->name('tutorials.show');

// Tutor change requests (FR29/FR30, tutor side).
Route::middleware(['auth', EnsureRole::class.':tutor'])->group(function () {
    Route::get('requests', [TutorialChangeRequestController::class, 'index'])->name('requests.index');
    Route::get('requests/create', [TutorialChangeRequestController::class, 'create'])->name('requests.create');
    Route::post('requests', [TutorialChangeRequestController::class, 'store'])->name('requests.store');

    Route::get('requests/tutorial/{tutorial}/edit', [TutorialChangeRequestController::class, 'edit'])->name('requests.edit');
    Route::post('requests/tutorial/{tutorial}', [TutorialChangeRequestController::class, 'update'])->name('requests.update');
    Route::post('requests/tutorial/{tutorial}/removal', [TutorialChangeRequestController::class, 'destroy'])->name('requests.destroy');

    Route::delete('requests/{changeRequest}', [TutorialChangeRequestController::class, 'withdraw'])->name('requests.withdraw');
});

// Tutor verification.
Route::middleware('auth')->group(function () {
    Route::get('become-a-tutor', [TutorApplicationController::class, 'create'])->name('tutor-application.create');
    Route::post('become-a-tutor', [TutorApplicationController::class, 'store'])->name('tutor-application.store');
    Route::get('become-a-tutor/status', [TutorApplicationController::class, 'show'])->name('tutor-application.show');
    Route::get('tutor-applications/{application}/evidence', [TutorApplicationController::class, 'evidence'])->name('tutor-application.evidence');
});

// Siteswap Simulator (FR08, FR09).
Route::get('siteswap', [SimulatorController::class, 'index'])->name('simulator.index');

// AI Pattern Coach in the simulator: members only, as every question costs a Gemini call.
Route::post('siteswap/coach', [SimulatorController::class, 'coach'])
    ->middleware(['auth', 'throttle:20,1'])
    ->name('simulator.coach');

// AI Chatbot (FR14-FR16).
Route::middleware('auth')->group(function () {
    Route::get('ask-ai', [ChatController::class, 'index'])->name('chat.index');
    Route::get('ask-ai/new', [ChatController::class, 'create'])->name('chat.create');
    Route::post('ask-ai', [ChatController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('chat.store');
    Route::get('ask-ai/{conversation}', [ChatController::class, 'show'])->name('chat.show');
    Route::delete('ask-ai/{conversation}', [ChatController::class, 'destroy'])->name('chat.destroy');
});

// Diabololist (FR23-FR26).
Route::get('diabololist', [DiaboloProfileController::class, 'index'])->name('diabololist.index');

Route::middleware('auth')->group(function () {
    Route::get('diabololist/create', [DiaboloProfileController::class, 'create'])->name('diabololist.create');
    Route::post('diabololist', [DiaboloProfileController::class, 'store'])->name('diabololist.store');
    Route::get('diabololist/{profile}/edit', [DiaboloProfileController::class, 'edit'])->name('diabololist.edit');
    Route::put('diabololist/{profile}', [DiaboloProfileController::class, 'update'])->name('diabololist.update');
    Route::delete('diabololist/{profile}', [DiaboloProfileController::class, 'destroy'])->name('diabololist.destroy');
});

Route::get('diabololist/{profile}', [DiaboloProfileController::class, 'show'])->name('diabololist.show');

// Community Records (FR27, FR28).
Route::get('records', [RecordController::class, 'index'])->name('records.index');

Route::middleware('auth')->group(function () {
    Route::get('records/log', [RecordController::class, 'create'])->name('records.create');
    Route::post('records', [RecordController::class, 'store'])->name('records.store');
    Route::delete('records/{record}', [RecordController::class, 'destroy'])->name('records.destroy');
});

// Tutor Scheduling (FR10-FR13).
Route::get('tutors', [TutorController::class, 'index'])->name('tutors.index');

Route::middleware(['auth', EnsureRole::class.':tutor'])->group(function () {
    Route::get('tutors/me', [TutorController::class, 'edit'])->name('tutors.edit');
    Route::post('tutors/me', [TutorController::class, 'save'])->name('tutors.save');
    Route::post('tutors/me/listing', [TutorController::class, 'toggleListing'])->name('tutors.listing');

    Route::post('tutors/me/slots', [TutorController::class, 'storeSlot'])->name('tutors.slots.store');
    Route::delete('tutors/me/slots/{slot}', [TutorController::class, 'destroySlot'])->name('tutors.slots.destroy');
    Route::delete('tutors/me/series/{series}', [TutorController::class, 'destroySeries'])
        ->where('series', '[0-9a-f-]{36}')
        ->name('tutors.series.destroy');
});

Route::get('tutors/{profile}', [TutorController::class, 'show'])->name('tutors.show');

// Bookings (FR12, FR13).
Route::middleware('auth')->group(function () {
    Route::get('bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::post('bookings', [BookingController::class, 'store'])->name('bookings.store');
    Route::delete('bookings/{booking}', [BookingController::class, 'cancel'])->name('bookings.cancel');

    // Ratings after a finished lesson.
    Route::post('bookings/{booking}/review', [TutorReviewController::class, 'save'])
        ->middleware('throttle:10,1')
        ->name('bookings.review');
    Route::delete('reviews/{review}', [TutorReviewController::class, 'destroy'])->name('reviews.destroy');
});

Route::middleware(['auth', EnsureRole::class.':tutor'])->group(function () {
    Route::post('bookings/{booking}/approve', [BookingController::class, 'approve'])->name('bookings.approve');
    Route::post('bookings/{booking}/reject', [BookingController::class, 'reject'])->name('bookings.reject');
});

// 3D Diabolo Configurator and AI Colour Customiser (FR17-FR22).
Route::get('configurator', [ConfiguratorController::class, 'index'])->name('configurator.index');
Route::get('configurator/d/{design}', [ConfiguratorController::class, 'show'])->name('configurator.show');

Route::middleware('auth')->group(function () {
    Route::post('configurator', [ConfiguratorController::class, 'store'])->name('configurator.store');
    Route::delete('configurator/d/{design}', [ConfiguratorController::class, 'destroy'])->name('configurator.destroy');

    Route::post('configurator/recommend', [ConfiguratorController::class, 'recommend'])
        ->middleware('throttle:20,1')
        ->name('configurator.recommend');
});

// Admin Panel (FR29/FR30, administrator side).
Route::middleware(['auth', EnsureRole::class.':admin'])->group(function () {
    Route::get('admin/panel', [AdminPanelController::class, 'index'])->name('admin.panel');

    // Manage users (FR29): find accounts, change roles, suspend, delete.
    Route::get('admin/users', [AdminUserController::class, 'index'])->name('admin.users.index');
    Route::put('admin/users/{user}/role', [AdminUserController::class, 'updateRole'])->name('admin.users.role');
    Route::post('admin/users/{user}/suspend', [AdminUserController::class, 'suspend'])->name('admin.users.suspend');
    Route::post('admin/users/{user}/reactivate', [AdminUserController::class, 'reactivate'])->name('admin.users.reactivate');
    Route::post('admin/users/{user}/looks-fine', [AdminUserController::class, 'clearSuspicion'])->name('admin.users.clear');
    Route::delete('admin/users/{user}', [AdminUserController::class, 'destroy'])->name('admin.users.destroy');

    Route::post('admin/panel/{changeRequest}/approve', [AdminPanelController::class, 'approve'])->name('admin.panel.approve');
    Route::post('admin/panel/{changeRequest}/reject', [AdminPanelController::class, 'reject'])->name('admin.panel.reject');

    Route::post('admin/panel/applications/{application}/approve', [AdminPanelController::class, 'approveApplication'])->name('admin.panel.applications.approve');
    Route::post('admin/panel/applications/{application}/reject', [AdminPanelController::class, 'rejectApplication'])->name('admin.panel.applications.reject');

    // Interface preview.
    Route::post('admin/panel/profiles/{profile}/approve', [AdminPanelController::class, 'approveProfile'])->name('admin.panel.profiles.approve');
    Route::post('admin/panel/profiles/{profile}/reject', [AdminPanelController::class, 'rejectProfile'])->name('admin.panel.profiles.reject');

    // Moderating the leaderboard (Table 3.4).
    Route::post('admin/panel/records/{record}/approve', [AdminPanelController::class, 'approveRecord'])->name('admin.panel.records.approve');
    Route::post('admin/panel/records/{record}/reject', [AdminPanelController::class, 'rejectRecord'])->name('admin.panel.records.reject');

    Route::post('preview/{role}', [PreviewController::class, 'start'])->name('preview.start');
    Route::delete('preview', [PreviewController::class, 'stop'])->name('preview.stop');
});
