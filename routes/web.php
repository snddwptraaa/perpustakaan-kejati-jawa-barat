<?php

use App\Livewire\Admin\AuditLogViewer;
use App\Livewire\Admin\BookManager;
use App\Livewire\Admin\CategoryManager;
use App\Livewire\Admin\Dashboard as AdminDashboard;
use App\Livewire\Admin\LoanManager;
use App\Livewire\Admin\MemberHistory;
use App\Livewire\Admin\MemberManager;
use App\Livewire\Admin\UserManager;
use App\Livewire\Admin\VisitorReport;
use App\Livewire\Guest\BookDetail;
use App\Livewire\Guest\CatalogBrowser;
use App\Livewire\Guest\VisitorForm;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware('auth')->group(function (): void {
    Route::view('/profile', 'profile')->name('profile');
});
Route::get('/kunjungan', VisitorForm::class)->middleware('throttle:30,1')->name('kunjungan');
Route::get('/katalog', CatalogBrowser::class)->middleware('visitor.checked')->name('katalog');
Route::get('/katalog/{book}', BookDetail::class)->middleware('visitor.checked')->name('buku.detail');

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/dashboard', AdminDashboard::class)->name('dashboard');
    Route::get('/buku', BookManager::class)->name('books');
    Route::get('/kategori', CategoryManager::class)->name('categories');
    Route::get('/peminjaman', LoanManager::class)->name('loans');
    Route::get('/anggota', MemberManager::class)->name('members');
    Route::get('/riwayat-sirkulasi', MemberHistory::class)->name('history');
    Route::get('/audit-log', AuditLogViewer::class)->middleware('superadmin')->name('audit');
    Route::get('/pengunjung', VisitorReport::class)->name('visitors');
    Route::get('/pengguna', UserManager::class)->middleware('superadmin')->name('users');
});

require __DIR__.'/auth.php';
