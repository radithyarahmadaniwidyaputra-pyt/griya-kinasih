<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Web\GaleriFotoController;

Route::get('/', fn() => view('pages.beranda'))->name('beranda');

Route::get('/login', function () {
    if (session('user')) return redirect()->route('beranda');
    return view('pages.login');
})->name('login');

Route::post('/login', function () {
    session(['user' => [
        'name' => 'Hanivia',
        'email' => 'hanivia@example.com',
        'phone' => '08xxxxxxxxxx',
        'initials' => 'HA',
    ]]);
    return redirect()->route('profil');
})->name('login.process');

Route::post('/logout', function () {
    session()->forget('user');
    return redirect()->route('beranda');
})->name('logout');

Route::get('/properti', fn() => view('pages.properti'))->name('properti');

Route::get('/properti/{slug}', fn(string $slug) => view('pages.detail-properti', ['slug' => $slug]))->name('properti.detail');

Route::get('/properti/{slug}/review', fn(string $slug) => view('pages.review', ['slug' => $slug]))->name('review');

Route::get('/kontak', fn() => view('pages.kontak'))->name('kontak');

Route::get('/profil', fn() => view('pages.profil'))->name('profil');

Route::get('/profil/edit', fn() => view('pages.edit-profil'))->name('edit-profil');

Route::get('/sewaan', fn() => view('pages.sewaan'))->name('sewaan');

Route::get('/booking/{slug}', fn(string $slug) => view('pages.booking', ['slug' => $slug]))->name('booking');

Route::get('/booking/{slug}/konfirmasi', fn(string $slug) => view('pages.konfirmasi', ['slug' => $slug]))->name('konfirmasi');

Route::get('/booking/{slug}/pembayaran', fn(string $slug) => view('pages.pembayaran', ['slug' => $slug]))->name('pembayaran');

Route::get('/booking/{slug}/pembayaran/berhasil', fn(string $slug) => view('pages.pembayaran-berhasil', ['slug' => $slug]))->name('pembayaran-berhasil');

Route::get('/booking/{slug}/pembayaran/gagal', fn(string $slug) => view('pages.pembayaran-gagal', ['slug' => $slug]))->name('pembayaran-gagal');

Route::get('/detail-booking/{id}', fn(string $id) => view('pages.detail-booking', ['id' => $id]))->name('detail-booking');

Route::get('/detail-pembayaran', fn() => view('pages.detail-pembayaran'))->name('detail-pembayaran');

Route::get('/notifikasi', fn() => view('pages.notifikasi'))->name('notifikasi');

Route::get('/tagihan/{id}', fn(string $id) => view('pages.detail-tagihan', ['id' => $id]))->name('detail-tagihan');
Route::get('/tagihan/{id}/bayar', fn(string $id) => view('pages.tagihan-pembayaran', ['id' => $id]))->name('tagihan-bayar');
Route::get('/tagihan/{id}/bayar/berhasil', fn(string $id) => view('pages.tagihan-berhasil', ['id' => $id]))->name('tagihan-berhasil');
Route::get('/tagihan/{id}/bayar/gagal', fn(string $id) => view('pages.tagihan-gagal', ['id' => $id]))->name('tagihan-gagal');

Route::get('/waiting-list', function () {
    if (!session('user')) return view('pages.waiting-list', ['state' => 'guest']);
    return view('pages.waiting-list', ['state' => 'item']);
})->name('waiting-list');

// Admin routes
Route::prefix('admin')->group(function () {
    Route::get('/', fn() => view('admin.dashboard', ['active' => 'dashboard']))->name('admin.dashboard');
    Route::get('/properti', fn() => view('admin.properti', ['active' => 'properti']))->name('admin.properti');
    Route::get('/sewaan', fn() => view('admin.sewaan', ['active' => 'sewaan']))->name('admin.sewaan');
    Route::get('/tagihan', fn() => view('admin.tagihan', ['active' => 'tagihan']))->name('admin.tagihan');
    Route::get('/pembayaran', fn() => view('admin.pembayaran', ['active' => 'pembayaran']))->name('admin.pembayaran');
    Route::get('/waiting-list', fn() => view('admin.waiting-list', ['active' => 'waiting-list']))->name('admin.waiting-list');
    Route::get('/notifikasi', fn() => view('admin.notifikasi', ['active' => 'notifikasi']))->name('admin.notifikasi');
    Route::get('/notifikasi/pengguna', fn() => view('admin.notifikasi-pengguna', ['active' => 'notifikasi']))->name('admin.notifikasi-pengguna');
    Route::get('/review', fn() => view('admin.review', ['active' => 'review']))->name('admin.review');
    Route::get('/laporan', fn() => view('admin.laporan', ['active' => 'laporan']))->name('admin.laporan');
    Route::get('/pengaturan', fn() => view('admin.pengaturan', ['active' => 'pengaturan']))->name('admin.pengaturan');
    Route::get('/galeri', [GaleriFotoController::class, 'index'])->name('admin.galeri');
    Route::get('/galeri/tambah', [GaleriFotoController::class, 'create'])->name('admin.galeri.tambah');
    Route::post('/galeri', [GaleriFotoController::class, 'store'])->name('admin.galeri.store');
    Route::get('/galeri/{foto}', [GaleriFotoController::class, 'show'])->name('admin.galeri.detail');
    Route::get('/galeri/{foto}/edit', [GaleriFotoController::class, 'edit'])->name('admin.galeri.edit');
    Route::put('/galeri/{foto}', [GaleriFotoController::class, 'update'])->name('admin.galeri.update');
    Route::get('/galeri/{foto}/hapus', [GaleriFotoController::class, 'confirmDelete'])->name('admin.galeri.hapus');
    Route::delete('/galeri/{foto}', [GaleriFotoController::class, 'destroy'])->name('admin.galeri.destroy');
});
