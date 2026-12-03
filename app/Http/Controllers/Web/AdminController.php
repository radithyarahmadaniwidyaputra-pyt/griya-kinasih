<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;

class AdminController extends Controller
{
    public function dashboard()
    {
        return view('admin.dashboard', ['active' => 'dashboard']);
    }

    public function properti()
    {
        return view('admin.properti', ['active' => 'properti']);
    }

    public function sewaan()
    {
        return view('admin.sewaan', ['active' => 'sewaan']);
    }

    public function tagihan()
    {
        return view('admin.tagihan', ['active' => 'tagihan']);
    }

    public function pembayaran()
    {
        return view('admin.pembayaran', ['active' => 'pembayaran']);
    }

    public function waitingList()
    {
        return view('admin.waiting-list', ['active' => 'waiting-list']);
    }

    public function notifikasi()
    {
        return view('admin.notifikasi', ['active' => 'notifikasi']);
    }

    public function notifikasiPengguna()
    {
        return view('admin.notifikasi-pengguna', ['active' => 'notifikasi']);
    }

    public function review()
    {
        return view('admin.review', ['active' => 'review']);
    }

    public function laporan()
    {
        return view('admin.laporan', ['active' => 'laporan']);
    }

    public function pengaturan()
    {
        return view('admin.pengaturan', ['active' => 'pengaturan']);
    }
}
