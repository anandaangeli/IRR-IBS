<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InboxController;
use App\Http\Controllers\IrrReportController as Report;
use App\Http\Controllers\IrrDocumentController as Doc;
use Illuminate\Support\Facades\Route;

// Verifikasi tanda tangan dari QR di dokumen cetak: publik, tapi hanya tautan dengan tanda tangan HMAC yang benar yang terbuka.
Route::get('/v/{document}/{signer}/{sig}', [Doc::class, 'verify'])->name('verify');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::redirect('/', '/dashboard');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/documents', [Doc::class, 'index']);
    Route::get('/trash', [AdminController::class, 'trash']); // semua user: lihat saja; kembalikan tetap khusus admin
    Route::get('/documents/create', [Doc::class, 'create']);
    Route::get('/sites/search', [Doc::class, 'sites']);
    Route::get('/documents/site-history', [Doc::class, 'siteHistory']);
    Route::get('/documents/pnl-dummy', [Doc::class, 'pnlDummy']); // PDF contoh riwayat P&L
    Route::post('/documents', [Doc::class, 'store']);
    Route::get('/documents/{document}', [Doc::class, 'show']);
    Route::delete('/documents/{document}', [Doc::class, 'destroy']); // hapus draft (soft delete)
    Route::post('/documents/{document}/attachments', [Doc::class, 'upload']);
    Route::post('/documents/{document}/extra', [Doc::class, 'extra']);
    Route::put('/documents/{document}/site', [Doc::class, 'saveSite']);
    Route::put('/documents/{document}/data', [Doc::class, 'saveData']);
    Route::post('/documents/{document}/paraf', [Doc::class, 'paraf']);
    Route::get('/documents/{document}/pre-irr', [Doc::class, 'preIrr']);
    Route::post('/documents/{document}/submit', [Doc::class, 'submit']);
    Route::post('/documents/{document}/approve', [Doc::class, 'approve']);
    Route::post('/documents/{document}/reject', [Doc::class, 'reject']);
    Route::get('/inbox', InboxController::class);
    Route::post('/attachments/{attachment}/replace', [Doc::class, 'replace']);
    Route::delete('/attachments/{attachment}', [Doc::class, 'removeExtra']);
    Route::get('/attachments/{attachment}/view', [Doc::class, 'view']);
    Route::get('/attachments/{attachment}/download', [Doc::class, 'download']);
    Route::redirect('/reports', '/reports/timeline');
    Route::get('/reports/timeline', [Report::class, 'timelinePage']);
    Route::get('/reports/timeline/export', [Report::class, 'timelineExport']);
    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::redirect('/', '/admin/settings');
        Route::get('/settings', [AdminController::class, 'settings']);
        Route::put('/settings', [AdminController::class, 'saveSettings']);
        // Dokumen terhapus; harus di atas /{resource} agar tidak tertangkap CRUD master data
        Route::get('/trash', [AdminController::class, 'trash']);
        Route::post('/trash/{id}/restore', [AdminController::class, 'restore']);
        // Laporan riwayat dokumen; juga harus di atas /{resource}
        Route::get('/history', [Report::class, 'historyPage']);
        Route::get('/history/export', [Report::class, 'historyExport']);
        Route::get('/history/zip', [Report::class, 'historyZip']);
        Route::get('/permissions', [AdminController::class, 'permissions']);
        Route::put('/permissions', [AdminController::class, 'savePermissions']);
        // Hapus semua delegasi kedaluwarsa; juga harus di atas /{resource}/{id}
        Route::delete('/approvals/expired', [AdminController::class, 'destroyExpired']);
        Route::get('/{resource}', [AdminController::class, 'index']);
        Route::post('/{resource}', [AdminController::class, 'store']);
        Route::put('/{resource}/{id}', [AdminController::class, 'update']);
        Route::delete('/{resource}/{id}', [AdminController::class, 'destroy']);
    });
    Route::post('/logout', [AuthController::class, 'logout']);
});
