<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\IcisDashboardController;
use App\Http\Controllers\KnownPersonController;
use App\Http\Controllers\RecognitionAlertController;
use App\Http\Controllers\RecognitionController;
use App\Http\Controllers\RecognitionDetectionController;
use App\Http\Controllers\StaffAdminController;
use App\Http\Controllers\StaffAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/welcome', function () {
    return redirect()->route('icis.dashboard');
})->name('welcome');

Route::middleware(['auth', 'staff.access', 'mfa'])->group(function () {
    Route::get('/mfa', [\App\Http\Controllers\MfaController::class, 'index'])->name('mfa.index');
    Route::post('/mfa', [\App\Http\Controllers\MfaController::class, 'verify'])->name('mfa.verify');

    Route::get('/', [IcisDashboardController::class, 'index'])->name('icis.dashboard');
    Route::get('/dashboard/stats', [IcisDashboardController::class, 'stats'])->name('icis.dashboard.stats');

    Route::resource('persons', KnownPersonController::class)
        ->only(['index', 'create', 'store', 'show', 'destroy'])
        ->names('icis.persons');
    Route::post('/persons/analyze', [KnownPersonController::class, 'analyzeFrame'])->name('icis.persons.analyze');

    Route::get('/recognition/upload', [RecognitionController::class, 'create'])->name('icis.recognition.create');
    Route::get('/recognition/live', [RecognitionController::class, 'live'])->name('icis.recognition.live');
    Route::post('/recognition/live-frame', [RecognitionController::class, 'liveFrame'])->name('icis.recognition.live-frame');
    Route::post('/recognition/jobs', [RecognitionController::class, 'store'])->name('icis.recognition.store');
    Route::get('/recognition/jobs/{job}', [RecognitionController::class, 'show'])->name('icis.recognition.show');
    Route::post('/recognition/extract-frames', [RecognitionController::class, 'extractFrames'])->name('icis.recognition.extract-frames');
    // SEARCH ROUTE (AJAX)
    Route::post('/recognition/search', [RecognitionController::class, 'search'])->name('icis.recognition.search');

    Route::get('/recognition/detections', [RecognitionDetectionController::class, 'index'])->name('icis.detections.index');

    Route::get('/alerts', [RecognitionAlertController::class, 'index'])->name('icis.alerts.index');
    Route::post('/alerts/{alert}/review', [RecognitionAlertController::class, 'review'])->name('icis.alerts.review');
    Route::get('/alerts/recent', [RecognitionAlertController::class, 'recent'])->name('icis.alerts.recent');
    Route::get('/investigator/alerts', [RecognitionAlertController::class, 'confirmed'])->name('icis.investigator.alerts');
    Route::patch('/alerts/{alert}/useful', [RecognitionAlertController::class, 'markUseful'])->name('icis.alerts.useful');
    Route::patch('/alerts/{alert}/escalate', [RecognitionAlertController::class, 'escalate'])->name('icis.alerts.escalate');
    Route::delete('/alerts/{alert}', [RecognitionAlertController::class, 'destroy'])->name('icis.alerts.destroy');

    Route::get('/patrol', [\App\Http\Controllers\PatrolManagementController::class, 'index'])->name('icis.patrol.index');
    Route::get('/persons/{person}/journey', [\App\Http\Controllers\JourneyController::class, 'show'])->name('icis.persons.journey');
    Route::get('/investigation/search', [\App\Http\Controllers\AdvancedSearchController::class, 'index'])->name('icis.investigation.search');

    Route::get('/audit', [AuditLogController::class, 'index'])->name('icis.audit.index');
    Route::get('/audit/export', [AuditLogController::class, 'export'])->name('icis.audit.export');
    Route::prefix('enrollment')->group(function () {
        Route::get('/', [EnrollmentController::class, 'create'])->name('enrollment.create');
        Route::post('/analyze-frame', [EnrollmentController::class, 'analyzeFrame'])->name('enrollment.analyze-frame');
        Route::post('/', [EnrollmentController::class, 'store'])->name('enrollment.store');
    });
});

Route::prefix('staff')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [StaffAuthController::class, 'showLogin'])->name('staff.login');
        Route::post('/login', [StaffAuthController::class, 'login'])->name('staff.login.submit');
    });

    Route::middleware(['auth', 'staff.access'])->group(function () {
        Route::post('/logout', [StaffAuthController::class, 'logout'])->name('staff.logout');
        Route::get('/admin', fn () => redirect()->route('staff.admin.users'))->name('staff.admin.overview');
        Route::get('/admin/users', [StaffAdminController::class, 'users'])->name('staff.admin.users');
        Route::post('/admin/users', [StaffAdminController::class, 'storeUser'])->name('staff.admin.users.store');
        Route::delete('/admin/users/{user}', [StaffAdminController::class, 'destroy'])->name('staff.admin.users.destroy');
    });
});

Route::post('/recognition/search', [RecognitionController::class, 'search'])->name('icis.recognition.search');

Route::get('/storage/file', function (\Illuminate\Http\Request $request) {
    $path = $request->query('path');
    if (!$path || !\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
        abort(404);
    }
    return \Illuminate\Support\Facades\Storage::disk('public')->response($path);
})->name('storage.file');
