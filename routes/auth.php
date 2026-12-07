<?php

use App\Http\Controllers\Auth\AccountAccessController as Access;
use Illuminate\Support\Facades\Route;

Route::middleware(['guest', 'cache.headers:private;no_store'])->group(function (): void {
    Route::get('/login', [Access::class, 'form'])->defaults('mode', 'login')->name('login');
    Route::post('/login', [Access::class, 'requestCode'])->defaults('purpose', 'login')->middleware('throttle:contract-email')->block(30, 30)->name('login.send');
    Route::get('/register', [Access::class, 'form'])->defaults('mode', 'register')->name('register');
    Route::post('/register', [Access::class, 'register'])->middleware('throttle:contract-email')->block(30, 30)->name('register.send');
    Route::get('/forgot-password', [Access::class, 'form'])->defaults('mode', 'forgot')->name('password.request');
    Route::post('/forgot-password', [Access::class, 'requestCode'])->defaults('purpose', 'password')->middleware('throttle:contract-email')->block(30, 30)->name('password.email');
    Route::get('/reset-password', [Access::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [Access::class, 'reset'])->middleware('throttle:contract-confirm')->block(30, 30)->name('password.store');
    Route::prefix('confirm/{purpose}')->where(['purpose' => 'register|login|password'])->name('auth.')->group(function (): void {
        Route::get('/', [Access::class, 'challenge'])->name('challenge');
        Route::post('/', [Access::class, 'confirm'])->middleware('throttle:contract-confirm')->block(30, 30)->name('confirm');
        Route::post('/resend', [Access::class, 'resend'])->middleware('throttle:contract-email')->block(30, 30)->name('resend');
    });
});

Route::post('/logout', [Access::class, 'logout'])->middleware('auth')->block(30, 30)->name('logout');
