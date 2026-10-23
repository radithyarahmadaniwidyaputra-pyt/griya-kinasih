<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::prefix('test')->group(function () {
    Route::view('/login', '00_TEST_GOOGLE_LOGIN')->name('login');
    Route::view('/profile', '00_TEST_GOOGLE_PROFILE')->name('profile');
});
