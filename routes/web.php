<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SsoLoginController;
use App\Http\Controllers\AssessmentController;

Route::get('/', function () {
    $user = auth()->user();

    if (!$user) {
        return redirect()->route('login');
    }

    return match ($user->role) {
        'superadmin' => redirect()->route('superadmin.assessment.dashboard'),
        'principal' => redirect()->route('principal.assessment.dashboard'),
        'teacher' => redirect()->route('assessment.dashboard'),
        default => redirect()->route('login'),
    };
})->middleware('auth');

Route::get('/superadmin', fn () => redirect()->route('superadmin.assessment.dashboard'))
    ->middleware(['auth', 'role.assessment:superadmin']);

Route::get('/principal', fn () => redirect()->route('principal.assessment.dashboard'))
    ->middleware(['auth', 'role.assessment:principal']);

Route::get('/teacher', fn () => redirect()->route('assessment.dashboard'))
    ->middleware(['auth', 'role.assessment:teacher']);

Route::prefix('teacher/assessment')
    ->middleware(['auth', 'role.assessment:teacher'])
    ->name('assessment.')
    ->group(function () {
        Route::get('/', [AssessmentController::class, 'dashboard'])->name('dashboard');
        Route::get('/create', [AssessmentController::class, 'create'])->name('create');
        Route::post('/store', [AssessmentController::class, 'store'])->name('store');
        Route::get('/{student}/edit', [AssessmentController::class, 'edit'])->name('edit');
        Route::put('/{student}', [AssessmentController::class, 'updateStudent'])->name('update-student');
        Route::post('/{student}/semester', [AssessmentController::class, 'saveSemester'])->name('save-semester');
        Route::post('/{student}/edit-semester', [AssessmentController::class, 'editSemester'])->name('edit-semester');
        Route::post('/{student}/submit-semester', [AssessmentController::class, 'submitSemester'])->name('submit-semester');
        Route::post('/{student}/report-fields', [AssessmentController::class, 'saveReportFields'])->name('save-report-fields');
    });

Route::prefix('principal/assessment')
    ->middleware(['auth', 'role.assessment:principal'])
    ->name('principal.assessment.')
    ->group(function () {
        Route::get('/', [AssessmentController::class, 'principalDashboard'])->name('dashboard');
        Route::get('/school/{schoolKey}', [AssessmentController::class, 'principalSchool'])->name('school');
        Route::get('/student/{student}/edit', [AssessmentController::class, 'edit'])->name('edit');
    });

Route::prefix('superadmin/assessment')
    ->middleware(['auth', 'role.assessment:superadmin'])
    ->name('superadmin.assessment.')
    ->group(function () {
        Route::get('/', [AssessmentController::class, 'superAdminDashboard'])->name('dashboard');
        Route::get('/school/{schoolKey}', [AssessmentController::class, 'superAdminSchool'])->name('school');
        Route::get('/student/{student}/edit', [AssessmentController::class, 'edit'])->name('edit');
    });

Route::get('/login', [SsoLoginController::class, 'login'])->name('login');
Route::post('/login', [SsoLoginController::class, 'loginSubmit'])->name('login.submit');

Route::get('/sso-login', [SsoLoginController::class, 'loginFromSystem1'])->name('sso.login');