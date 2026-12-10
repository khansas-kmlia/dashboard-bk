<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CaseCategoryController;
use App\Http\Controllers\CounselingRecordController;
use App\Http\Controllers\CounselingScheduleController;
use App\Http\Controllers\HandlingStatusController;
use App\Http\Controllers\IdentityController;
use App\Http\Controllers\ProdiController;
use App\Http\Controllers\PsychologistController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:15,1')
        ->name('login.submit');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Dashboard Utama (Semua Role)
    Route::get('/', [CounselingRecordController::class, 'dashboard'])->name('bk.dashboard');

    // Pencatatan & Kelola Identitas + Export/Import Identitas + Input Pencatatan Konseling Baru (Super Admin, Psikologi, Staff)
    Route::middleware('role:super_admin,psikologi,staff')->group(function (): void {
        Route::get('/identitas', [IdentityController::class, 'index'])->name('bk.identitas');
        Route::get('/identitas/export', [IdentityController::class, 'exportCsv'])
            ->middleware('throttle:30,1')
            ->name('bk.identitas.export');
        Route::get('/identitas/template', [IdentityController::class, 'downloadTemplate'])
            ->middleware('throttle:30,1')
            ->name('bk.identitas.template');
        Route::post('/identitas/import', [IdentityController::class, 'importCsv'])
            ->middleware('throttle:15,1')
            ->name('bk.identitas.import');
        Route::post('/identitas', [IdentityController::class, 'store'])->name('bk.identitas.store');
        Route::get('/identitas/{identity}', [IdentityController::class, 'show'])->name('bk.identitas.show');
        Route::get('/identitas/{identity}/edit', [IdentityController::class, 'edit'])->name('bk.identitas.edit');
        Route::get('/identitas/{identity}/download', [IdentityController::class, 'downloadPdf'])->name('bk.identitas.download');
        Route::put('/identitas/{identity}', [IdentityController::class, 'update'])->name('bk.identitas.update');
        Route::delete('/identitas/{identity}', [IdentityController::class, 'destroy'])->name('bk.identitas.destroy');

        Route::get('/kasus/tambah', [CounselingRecordController::class, 'create'])->name('bk.create');
        Route::post('/kasus', [CounselingRecordController::class, 'store'])->name('bk.store');

        Route::get('/jadwal', [CounselingScheduleController::class, 'index'])->name('schedules.index');
        Route::post('/jadwal', [CounselingScheduleController::class, 'store'])->name('schedules.store');
        Route::get('/jadwal/whatsapp/status', [CounselingScheduleController::class, 'whatsappStatus'])
            ->middleware('throttle:60,1')
            ->name('schedules.whatsapp.status');
        Route::post('/jadwal/whatsapp/logout', [CounselingScheduleController::class, 'whatsappLogout'])
            ->middleware('throttle:10,1')
            ->name('schedules.whatsapp.logout');
        Route::get('/jadwal/{counselingSchedule}/edit', [CounselingScheduleController::class, 'edit'])->name('schedules.edit');
        Route::put('/jadwal/{counselingSchedule}', [CounselingScheduleController::class, 'update'])->name('schedules.update');
        Route::post('/jadwal/{counselingSchedule}/kirim-wa', [CounselingScheduleController::class, 'sendWhatsapp'])
            ->middleware('throttle:15,1')
            ->name('schedules.send-whatsapp');
        Route::delete('/jadwal/{counselingSchedule}', [CounselingScheduleController::class, 'destroy'])->name('schedules.destroy');
    });

    // Rekap, Detail, Edit, Hapus, Cetak, Download, Export/Import Kasus & Kategori Case + CSV Detail (Super Admin & Psikologi)
    Route::middleware('role:super_admin,psikologi')->group(function (): void {
        Route::get('/kasus/export', [CounselingRecordController::class, 'exportCasesCsv'])
            ->middleware('throttle:30,1')
            ->name('bk.export');
        Route::get('/kasus/template', [CounselingRecordController::class, 'downloadCaseTemplate'])
            ->middleware('throttle:30,1')
            ->name('bk.template');
        Route::post('/kasus/import', [CounselingRecordController::class, 'importCasesCsv'])
            ->middleware('throttle:15,1')
            ->name('bk.import');

        Route::get('/kasus/{counselingRecord}/edit', [CounselingRecordController::class, 'edit'])->name('bk.edit');
        Route::put('/kasus/{counselingRecord}', [CounselingRecordController::class, 'update'])->name('bk.update');
        Route::delete('/kasus/{counselingRecord}', [CounselingRecordController::class, 'destroy'])->name('bk.destroy');

        Route::get('/kasus', [CounselingRecordController::class, 'index'])->name('bk.index');
        Route::get('/kasus/{counselingRecord}', [CounselingRecordController::class, 'show'])->name('bk.show');
        Route::get('/kasus/{counselingRecord}/cetak-laporan', [CounselingRecordController::class, 'printReport'])->name('bk.print');
        Route::post('/kasus/{counselingRecord}/cetak-laporan', [CounselingRecordController::class, 'storePrintLog'])->name('bk.print.store');
        Route::match(['get', 'post'], '/kasus/{counselingRecord}/download', [CounselingRecordController::class, 'downloadCaseReport'])
            ->middleware('throttle:30,1')
            ->name('bk.download');

        Route::get('/kategori-case', [CaseCategoryController::class, 'index'])->name('categories.index');
        Route::post('/kategori-case', [CaseCategoryController::class, 'store'])->name('categories.store');
        Route::get('/kategori-case/{caseCategory}/edit', [CaseCategoryController::class, 'edit'])->name('categories.edit');
        Route::put('/kategori-case/{caseCategory}', [CaseCategoryController::class, 'update'])->name('categories.update');
        Route::delete('/kategori-case/{caseCategory}', [CaseCategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('/laporan-bulanan/export-csv', [CounselingRecordController::class, 'exportMonthlyCsv'])->name('bk.report.csv');
    });

    // Laporan BK & Cetak Resmi Periode (Super Admin, Psikologi, Staff, Kepala Unit Bimbingan Konseling)
    Route::middleware('role:super_admin,psikologi,staff,atasan')->group(function (): void {
        Route::get('/laporan-bulanan', [CounselingRecordController::class, 'monthlyReport'])->name('bk.report');
        Route::get('/laporan-bulanan/cetak', [CounselingRecordController::class, 'printPeriodReport'])->name('bk.report.print');
        Route::post('/laporan-bulanan/cetak', [CounselingRecordController::class, 'storePeriodPrintLog'])->name('bk.report.print.store');
        Route::match(['get', 'post'], '/laporan-bulanan/download', [CounselingRecordController::class, 'downloadPeriodReport'])
            ->middleware('throttle:30,1')
            ->name('bk.report.download');
    });

    // Manajemen Akun Pengguna & Master Data (Hanya Super Admin)
    Route::middleware('role:super_admin')->group(function (): void {
        Route::get('/akun', [UserManagementController::class, 'index'])->name('users.index');
        Route::post('/akun', [UserManagementController::class, 'store'])->name('users.store');
        Route::put('/akun/{user}', [UserManagementController::class, 'update'])->name('users.update');
        Route::delete('/akun/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');

        Route::get('/master-prodi', [ProdiController::class, 'index'])->name('prodi.index');
        Route::post('/master-prodi', [ProdiController::class, 'store'])->name('prodi.store');
        Route::get('/master-prodi/{prodiItem}/edit', [ProdiController::class, 'edit'])->name('prodi.edit');
        Route::put('/master-prodi/{prodiItem}', [ProdiController::class, 'update'])->name('prodi.update');
        Route::delete('/master-prodi/{prodiItem}', [ProdiController::class, 'destroy'])->name('prodi.destroy');

        Route::get('/master-status', [HandlingStatusController::class, 'index'])->name('statuses.index');
        Route::post('/master-status', [HandlingStatusController::class, 'store'])->name('statuses.store');
        Route::put('/master-status/{caseStatusItem}', [HandlingStatusController::class, 'update'])->name('statuses.update');
        Route::delete('/master-status/{caseStatusItem}', [HandlingStatusController::class, 'destroy'])->name('statuses.destroy');

        Route::get('/master-psikolog', [PsychologistController::class, 'index'])->name('psychologists.index');
        Route::post('/master-psikolog', [PsychologistController::class, 'store'])->name('psychologists.store');
        Route::get('/master-psikolog/{psychologistItem}/edit', [PsychologistController::class, 'edit'])->name('psychologists.edit');
        Route::put('/master-psikolog/{psychologistItem}', [PsychologistController::class, 'update'])->name('psychologists.update');
        Route::delete('/master-psikolog/{psychologistItem}', [PsychologistController::class, 'destroy'])->name('psychologists.destroy');
    });
});
