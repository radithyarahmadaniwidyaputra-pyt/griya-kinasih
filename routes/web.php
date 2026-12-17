<?php

use App\Http\Controllers\Web\AdminController;
use App\Http\Controllers\Web\AuthWebController;
use App\Http\Controllers\Web\GaleriFotoController;
use App\Http\Controllers\Web\PageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'beranda'])->name('beranda');

Route::get('/login', [AuthWebController::class, 'showLogin'])->name('login');
Route::get('/verifikasi-whatsapp', [PageController::class, 'verifikasiWhatsapp'])->name('whatsapp.verify');
Route::post('/auth/session-sync', [AuthWebController::class, 'syncSession'])->name('auth.session-sync');
Route::post('/logout', [AuthWebController::class, 'logout'])->name('logout');

Route::get('/properti', [PageController::class, 'properti'])->name('properti');
Route::get('/properti/{slug}', [PageController::class, 'detailProperti'])->name('properti.detail');
Route::get('/properti/{slug}/review', [PageController::class, 'review'])->name('review');
Route::get('/kontak', [PageController::class, 'kontak'])->name('kontak');

Route::get('/profil', [PageController::class, 'profil'])->name('profil');
Route::get('/profil/edit', [PageController::class, 'editProfil'])->name('edit-profil');
Route::get('/sewaan', [PageController::class, 'sewaan'])->name('sewaan');

Route::get('/booking/{slug}', [PageController::class, 'booking'])->name('booking');
Route::get('/booking/{slug}/konfirmasi', [PageController::class, 'konfirmasi'])->name('konfirmasi');
Route::get('/booking/{slug}/pembayaran', [PageController::class, 'pembayaran'])->name('pembayaran');
Route::get('/booking/{slug}/pembayaran/berhasil', [PageController::class, 'pembayaranBerhasil'])->name('pembayaran-berhasil');
Route::get('/booking/{slug}/pembayaran/gagal', [PageController::class, 'pembayaranGagal'])->name('pembayaran-gagal');

Route::get('/detail-booking/{id}', [PageController::class, 'detailBooking'])->name('detail-booking');
Route::get('/detail-pembayaran/{id?}', [PageController::class, 'detailPembayaran'])->name('detail-pembayaran');
Route::get('/pembayaran/{payment}/invoice', [PageController::class, 'invoice'])->name('pembayaran.invoice');
Route::get('/notifikasi', [PageController::class, 'notifikasi'])->name('notifikasi');

Route::get('/tagihan/{id}', [PageController::class, 'detailTagihan'])->name('detail-tagihan');
Route::get('/tagihan/{id}/bayar', [PageController::class, 'tagihanBayar'])->name('tagihan-bayar');
Route::get('/tagihan/{id}/bayar/berhasil', [PageController::class, 'tagihanBerhasil'])->name('tagihan-berhasil');
Route::get('/tagihan/{id}/bayar/gagal', [PageController::class, 'tagihanGagal'])->name('tagihan-gagal');

Route::get('/waiting-list', [PageController::class, 'waitingList'])->name('waiting-list');

// Admin routes (dilindungi session Laravel + role admin)
Route::prefix('admin')->middleware('web.admin')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('admin.dashboard');
    Route::get('/properti', [AdminController::class, 'properti'])->name('admin.properti');
    Route::get('/sewaan', [AdminController::class, 'sewaan'])->name('admin.sewaan');
    Route::get('/penyewa', fn () => redirect()->route('admin.sewaan'))->name('admin.penyewa');
    Route::get('/tagihan', [AdminController::class, 'tagihan'])->name('admin.tagihan');
    Route::get('/pembayaran', [AdminController::class, 'pembayaran'])->name('admin.pembayaran');
    Route::get('/waiting-list', [AdminController::class, 'waitingList'])->name('admin.waiting-list');
    Route::get('/notifikasi', [AdminController::class, 'notifikasi'])->name('admin.notifikasi');
    Route::get('/notifikasi/pengguna', [AdminController::class, 'notifikasiPengguna'])->name('admin.notifikasi-pengguna');
    Route::get('/review', [AdminController::class, 'review'])->name('admin.review');
    Route::get('/laporan', [AdminController::class, 'laporan'])->name('admin.laporan');
    Route::get('/pengaturan', [AdminController::class, 'pengaturan'])->name('admin.pengaturan');

    Route::get('/galeri', [GaleriFotoController::class, 'index'])->name('admin.galeri');
    Route::get('/galeri/tambah', [GaleriFotoController::class, 'create'])->name('admin.galeri.tambah');
    Route::post('/galeri', [GaleriFotoController::class, 'store'])->name('admin.galeri.store');
    Route::get('/galeri/{foto}', [GaleriFotoController::class, 'show'])->name('admin.galeri.detail');
    Route::get('/galeri/{foto}/edit', [GaleriFotoController::class, 'edit'])->name('admin.galeri.edit');
    Route::put('/galeri/{foto}', [GaleriFotoController::class, 'update'])->name('admin.galeri.update');
    Route::get('/galeri/{foto}/hapus', [GaleriFotoController::class, 'confirmDelete'])->name('admin.galeri.hapus');
    Route::delete('/galeri/{foto}', [GaleriFotoController::class, 'destroy'])->name('admin.galeri.destroy');
});
