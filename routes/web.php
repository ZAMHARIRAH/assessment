<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SsoLoginController;
use App\Http\Controllers\AssessmentController;

Route::get('/', fn () => redirect()->route('assessment.dashboard'));

Route::prefix('teacher/assessment')->middleware('auth')->name('assessment.')->group(function () {
Route::get('/super-admin', fn () => redirect()->route('super-admin.assessment.dashboard'));
Route::get('/principal', fn () => redirect()->route('principal.assessment.dashboard'));
Route::get('/teacher', fn () => redirect()->route('assessment.dashboard'));

Route::prefix('teacher/assessment')->name('assessment.')->group(function () {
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

Route::get('/login', [SsoLoginController::class, 'login'])->name('login');
Route::get('/sso-login', [SsoLoginController::class, 'loginFromSystem1'])->name('sso.login');
Route::prefix('principal/assessment')->name('principal.assessment.')->group(function () {
    Route::get('/', [AssessmentController::class, 'principalDashboard'])->name('dashboard');
    Route::get('/school/{schoolKey}', [AssessmentController::class, 'principalSchool'])->name('school');
    Route::get('/student/{student}/edit', [AssessmentController::class, 'edit'])->name('edit');
});

Route::prefix('super-admin/assessment')->name('super-admin.assessment.')->group(function () {
    Route::get('/', [AssessmentController::class, 'superAdminDashboard'])->name('dashboard');
    Route::get('/school/{schoolKey}', [AssessmentController::class, 'superAdminSchool'])->name('school');
    Route::get('/student/{student}/edit', [AssessmentController::class, 'edit'])->name('edit');
});
