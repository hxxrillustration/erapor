<?php

use App\Http\Controllers\AcademicController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClassController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReportCardController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\TeacherController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/password', [AuthController::class, 'showPassword'])->name('password.edit');
    Route::put('/password', [AuthController::class, 'updatePassword'])->name('password.update');

    // Data siswa: admin mengelola, wali kelas dan kepala sekolah melihat.
    Route::middleware('role:admin,wali_kelas,kepala_sekolah')->group(function () {
        Route::get('/siswa', [StudentController::class, 'index'])->name('students.index');
        Route::get('/siswa/export', [StudentController::class, 'export'])->name('students.export');
    });

    // Rapor: semua peran dengan pembatasan kelas di controller.
    Route::middleware('role:admin,wali_kelas,kepala_sekolah')->group(function () {
        Route::get('/rapor', [ReportCardController::class, 'index'])->name('reports.index');
        Route::get('/rapor/{report}/preview', [ReportCardController::class, 'preview'])->name('reports.preview');
        Route::get('/rapor/{report}/pdf', [ReportCardController::class, 'pdf'])->name('reports.pdf');
    });

    // Tambah siswa: wali kelas hanya untuk kelasnya sendiri (dibatasi di controller).
    Route::middleware('role:admin,wali_kelas')->group(function () {
        Route::get('/siswa/tambah', [StudentController::class, 'create'])->name('students.create');
        Route::post('/siswa', [StudentController::class, 'store'])->name('students.store');
    });

    // Pengisian rapor: wali kelas dan admin.
    Route::middleware('role:admin,wali_kelas')->group(function () {
        Route::post('/rapor/siapkan', [ReportCardController::class, 'generate'])->name('reports.generate');
        Route::get('/rapor/{report}/edit', [ReportCardController::class, 'edit'])->name('reports.edit');
        Route::put('/rapor/{report}', [ReportCardController::class, 'update'])->name('reports.update');
        Route::get('/rapor/{report}/deskripsi', [ReportCardController::class, 'autoDescription'])->name('reports.auto-description');
        Route::get('/rapor/{report}/word', [ReportCardController::class, 'word'])->name('reports.word');
    });

    // Pengesahan: kepala sekolah dan admin.
    Route::middleware('role:admin,kepala_sekolah')->group(function () {
        Route::post('/rapor/{report}/sahkan', [ReportCardController::class, 'approve'])->name('reports.approve');
        Route::post('/rapor/{report}/batal-sahkan', [ReportCardController::class, 'unapprove'])->name('reports.unapprove');
        Route::post('/kelas/{schoolClass}/sahkan-semua', [ReportCardController::class, 'bulkApprove'])->name('reports.approve-class');
    });

    // Khusus admin.
    Route::middleware('role:admin')->group(function () {
        Route::get('/siswa/{student}/edit', [StudentController::class, 'edit'])->name('students.edit');
        Route::put('/siswa/{student}', [StudentController::class, 'update'])->name('students.update');
        Route::delete('/siswa/{student}', [StudentController::class, 'destroy'])->name('students.destroy');
        Route::get('/siswa-import', [StudentController::class, 'importForm'])->name('students.import');
        Route::post('/siswa-import', [StudentController::class, 'import'])->name('students.import.process');
        Route::get('/siswa-template', [StudentController::class, 'template'])->name('students.template');

        Route::get('/classes', [ClassController::class, 'index'])->name('classes.index');
        Route::post('/classes', [ClassController::class, 'store'])->name('classes.store');
        Route::put('/classes/{schoolClass}', [ClassController::class, 'update'])->name('classes.update');
        Route::delete('/classes/{schoolClass}', [ClassController::class, 'destroy'])->name('classes.destroy');

        Route::get('/subjects', [SubjectController::class, 'index'])->name('subjects.index');
        Route::post('/subjects', [SubjectController::class, 'store'])->name('subjects.store');
        Route::put('/subjects/{subject}', [SubjectController::class, 'update'])->name('subjects.update');
        Route::delete('/subjects/{subject}', [SubjectController::class, 'destroy'])->name('subjects.destroy');

        Route::get('/academic', [AcademicController::class, 'index'])->name('academic.index');
        Route::post('/academic/years', [AcademicController::class, 'storeYear'])->name('academic.years.store');
        Route::put('/academic/years/{year}', [AcademicController::class, 'updateYear'])->name('academic.years.update');
        Route::post('/academic/years/{year}/activate', [AcademicController::class, 'activateYear'])->name('academic.years.activate');
        Route::delete('/academic/years/{year}', [AcademicController::class, 'destroyYear'])->name('academic.years.destroy');
        Route::post('/academic/semesters', [AcademicController::class, 'storeSemester'])->name('academic.semesters.store');
        Route::post('/academic/semesters/{semester}/activate', [AcademicController::class, 'activateSemester'])->name('academic.semesters.activate');
        Route::delete('/academic/semesters/{semester}', [AcademicController::class, 'destroySemester'])->name('academic.semesters.destroy');

        Route::get('/teachers', [TeacherController::class, 'index'])->name('teachers.index');
        Route::post('/teachers', [TeacherController::class, 'store'])->name('teachers.store');
        Route::put('/teachers/{teacher}', [TeacherController::class, 'update'])->name('teachers.update');
        Route::post('/teachers/{teacher}/reset', [TeacherController::class, 'resetPassword'])->name('teachers.reset');
        Route::delete('/teachers/{teacher}', [TeacherController::class, 'destroy'])->name('teachers.destroy');

        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
        Route::post('/settings/templates', [SettingController::class, 'storeTemplate'])->name('settings.templates.store');
        Route::delete('/settings/templates/{template}', [SettingController::class, 'destroyTemplate'])->name('settings.templates.destroy');
        Route::get('/settings/backup', [SettingController::class, 'backup'])->name('settings.backup');
    });
});
