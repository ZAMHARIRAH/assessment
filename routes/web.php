<?php

use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\AssessmentManagementController;
use App\Http\Controllers\SsoLoginController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('assessment.dashboard'));

Route::get('/master-admin', fn () => redirect()->route('system-admin.assessment.dashboard'));
Route::get('/super-admin', fn () => redirect()->route('admin.assessment.dashboard'));
Route::get('/system-admin', fn () => redirect()->route('system-admin.assessment.dashboard'));
Route::get('/admin', fn () => redirect()->route('assessment.dashboard'));
Route::get('/principal', fn () => redirect()->route('admin.assessment.dashboard'));
Route::get('/admin-operator', fn () => redirect()->route('admin.assessment.dashboard'));
Route::get('/teacher', fn () => redirect()->route('assessment.dashboard')); // legacy admin entry route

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

Route::prefix('admin-operator/assessment')->name('principal.assessment.')->group(function () {
    Route::get('/', [AssessmentController::class, 'principalDashboard'])->name('dashboard');
    Route::get('/playschool/{schoolKey}', [AssessmentController::class, 'principalSchool'])->name('school');
    Route::get('/school/{schoolKey}', [AssessmentController::class, 'principalSchool'])->name('school.legacy');
    Route::get('/student/{student}/edit', [AssessmentController::class, 'edit'])->name('edit');

    Route::prefix('management')->name('management.')->controller(AssessmentManagementController::class)->group(function () {
        Route::get('/', 'overview')->name('overview');
        Route::get('/classes', 'classes')->name('classes.index');
        Route::post('/classes', 'storeClass')->name('classes.store');
        Route::get('/classes/{classItem}/edit', 'editClass')->name('classes.edit');
        Route::put('/classes/{classItem}', 'updateClass')->name('classes.update');
        Route::delete('/classes/{classItem}', 'destroyClass')->name('classes.destroy');
        Route::get('/teachers', 'teachers')->name('teachers.index');
        Route::post('/staff', 'storeStaff')->name('staff.store');
        Route::get('/staff/{staff}/edit', 'editStaff')->name('staff.edit');
        Route::put('/staff/{staff}', 'updateStaff')->name('staff.update');
        Route::delete('/staff/{staff}', 'destroyStaff')->name('staff.destroy');
    });
});

Route::prefix('system-admin/assessment')->name('system-admin.assessment.')->group(function () {
    Route::get('/', [AssessmentController::class, 'systemAdminDashboard'])->name('dashboard');
    Route::get('/playschool/{schoolKey}', [AssessmentController::class, 'systemAdminSchool'])->name('school');
    Route::get('/school/{schoolKey}', [AssessmentController::class, 'systemAdminSchool'])->name('school.legacy');
    Route::get('/student/{student}/edit', [AssessmentController::class, 'edit'])->name('edit');

    Route::prefix('management')->name('management.')->controller(AssessmentManagementController::class)->group(function () {
        Route::get('/', 'overview')->name('overview');
        Route::get('/playschools', 'schools')->name('schools');
        Route::post('/playschools', 'storeSchool')->name('schools.store');
        Route::get('/playschools/template', 'downloadPlayschoolTemplate')->name('playschools.template');
        Route::post('/playschools/import', 'importPlayschools')->name('playschools.import');
        Route::get('/playschools/{school}/edit', 'editSchool')->name('schools.edit');
        Route::put('/playschools/{school}', 'updateSchool')->name('schools.update');
        Route::delete('/playschools/{school}', 'destroySchool')->name('schools.destroy');
        Route::get('/admin-operators', 'principalOperators')->name('principal-operators.index');
        Route::get('/admin-operators/template', 'downloadAdminOperatorTemplate')->name('admin-operators.template');
        Route::post('/admin-operators/import', 'importAdminOperators')->name('admin-operators.import');
        Route::get('/teachers', 'teachers')->name('teachers.index');
        Route::get('/teachers/template', 'downloadTeacherTemplate')->name('teachers.template');
        Route::post('/teachers/import', 'importTeachers')->name('teachers.import');
        Route::post('/staff', 'storeStaff')->name('staff.store');
        Route::get('/staff/{staff}/edit', 'editStaff')->name('staff.edit');
        Route::put('/staff/{staff}', 'updateStaff')->name('staff.update');
        Route::delete('/staff/{staff}', 'destroyStaff')->name('staff.destroy');
        Route::get('/classes', 'classes')->name('classes.index');
        Route::post('/classes', 'storeClass')->name('classes.store');
        Route::get('/classes/{classItem}/edit', 'editClass')->name('classes.edit');
        Route::put('/classes/{classItem}', 'updateClass')->name('classes.update');
        Route::delete('/classes/{classItem}', 'destroyClass')->name('classes.destroy');
    });
});

Route::prefix('admin/assessment')->name('admin.assessment.')->group(function () {
    Route::get('/', [AssessmentController::class, 'adminDashboard'])->name('dashboard');
    Route::get('/playschool/{schoolKey}', [AssessmentController::class, 'adminSchool'])->name('school');
    Route::get('/school/{schoolKey}', [AssessmentController::class, 'adminSchool'])->name('school.legacy');
    Route::get('/student/{student}/edit', [AssessmentController::class, 'edit'])->name('edit');

    Route::prefix('management')->name('management.')->controller(AssessmentManagementController::class)->group(function () {
        Route::get('/', 'overview')->name('overview');
        Route::get('/playschools', 'schools')->name('schools');
        Route::post('/playschools', 'storeSchool')->name('schools.store');
        Route::get('/playschools/{school}/edit', 'editSchool')->name('schools.edit');
        Route::put('/playschools/{school}', 'updateSchool')->name('schools.update');
        Route::delete('/playschools/{school}', 'destroySchool')->name('schools.destroy');
        Route::get('/admin-operators', 'principalOperators')->name('principal-operators.index');
        Route::get('/teachers', 'teachers')->name('teachers.index');
        Route::post('/staff', 'storeStaff')->name('staff.store');
        Route::get('/staff/{staff}/edit', 'editStaff')->name('staff.edit');
        Route::put('/staff/{staff}', 'updateStaff')->name('staff.update');
        Route::delete('/staff/{staff}', 'destroyStaff')->name('staff.destroy');
        Route::get('/classes', 'classes')->name('classes.index');
        Route::post('/classes', 'storeClass')->name('classes.store');
        Route::get('/classes/{classItem}/edit', 'editClass')->name('classes.edit');
        Route::put('/classes/{classItem}', 'updateClass')->name('classes.update');
        Route::delete('/classes/{classItem}', 'destroyClass')->name('classes.destroy');
    });
});

// Backward-compatible route names for older links. Display label is now Master Admin.
Route::prefix('super-admin/assessment')->name('super-admin.assessment.')->group(function () {
    Route::get('/', [AssessmentController::class, 'systemAdminDashboard'])->name('dashboard');
    Route::get('/playschool/{schoolKey}', [AssessmentController::class, 'systemAdminSchool'])->name('school');
    Route::get('/school/{schoolKey}', [AssessmentController::class, 'systemAdminSchool'])->name('school.legacy');
    Route::get('/student/{student}/edit', [AssessmentController::class, 'edit'])->name('edit');
});

Route::get('/login', [SsoLoginController::class, 'login'])->name('login');
Route::post('/login', [SsoLoginController::class, 'loginSubmit'])->name('login.submit');
Route::get('/sso-login', [SsoLoginController::class, 'loginFromSystem1'])->name('sso.login');
