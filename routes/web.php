<?php

use App\Http\Controllers\ContractAccountController as Account;
use App\Http\Controllers\ContractAdminController as Admin;
use App\Http\Controllers\MainController;
use App\Http\Controllers\SigningController as Signing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    try {
        DB::select('SELECT 1');

        return response()->json(['status' => 'ok'])->header('Cache-Control', 'no-store');
    } catch (Throwable $exception) {
        report($exception);

        return response()->json(['status' => 'error'], 503)->header('Cache-Control', 'no-store');
    }
});

Route::get('/', [MainController::class, 'index'])->name('index');
Route::redirect('/index.html', '/');
Route::get('/our-team', [MainController::class, 'ourTeam'])->name('our-team');
Route::get('/our-branches', [MainController::class, 'ourBranches'])->name('our-branches');
Route::get('/about-club', [MainController::class, 'aboutClub'])->name('about-club');
Route::get('/summer-camp-2026', [MainController::class, 'summerCamp2026'])->name('summer-camp-2026');
Route::view('/summer-camp-beret', 'summer-camp-beret');

Route::get('/personal-data-consent/{version?}', [Account::class, 'policy'])->whereNumber('version')->name('contracts.consent');
Route::prefix('sign/{key}')->where(['key' => '[a-zA-Z0-9]{48}'])->name('contracts.sign')->middleware('cache.headers:private;no_store')->group(function (): void {
    Route::get('/', [Signing::class, 'show']);
    Route::post('/', [Signing::class, 'start'])->middleware('throttle:contract-email')->block(30, 30)->name('.start');
    Route::get('/code', [Signing::class, 'challenge'])->name('.challenge');
    Route::post('/code', [Signing::class, 'confirm'])->middleware('throttle:contract-confirm')->block(30, 30)->name('.confirm');
    Route::post('/resend', [Signing::class, 'resend'])->middleware('throttle:contract-email')->block(30, 30)->name('.resend');
});
Route::get('/signed/{contract}', [Account::class, 'signed'])->whereNumber('contract')->middleware('cache.headers:private;no_store')->name('contracts.signed');
Route::get('/documents/{contract}/pdf', [Account::class, 'pdf'])->whereNumber('contract')->middleware('throttle:20,1')->name('documents.pdf');
Route::get('/documents/{contract}', [Account::class, 'document'])->whereNumber('contract')->middleware('cache.headers:private;no_store')->name('documents.show');

Route::middleware(['auth', 'cache.headers:private;no_store'])->group(function (): void {
    Route::get('/dashboard', [Account::class, 'dashboard'])->name('dashboard');
    Route::get('/profile', [Account::class, 'profile'])->name('profile.edit');
    Route::patch('/profile', [Account::class, 'updateProfile'])->middleware('throttle:contract-email')->block(30, 30)->name('profile.update');
    Route::post('/profile/email', [Account::class, 'confirmEmail'])->middleware('throttle:contract-confirm')->block(30, 30)->name('profile.email.confirm');
    Route::post('/profile/email/resend', [Account::class, 'resendEmail'])->middleware('throttle:contract-email')->block(30, 30)->name('profile.email.resend');
    Route::delete('/profile/email', [Account::class, 'cancelEmail'])->block(30, 30)->name('profile.email.cancel');

    Route::get('/children', [Account::class, 'children'])->name('children.index');
    Route::get('/children/{child}/edit', [Account::class, 'children'])->whereNumber('child')->name('children.edit');
    Route::post('/children', [Account::class, 'saveChild'])->name('children.store');
    Route::patch('/children/{child}', [Account::class, 'saveChild'])->whereNumber('child')->name('children.update');
    Route::get('/documents', [Account::class, 'documents'])->name('documents');
    Route::get('/consents/{consent}', [Account::class, 'consent'])->whereNumber('consent')->name('consents.show');
    Route::get('/consents/{consent}/pdf', [Account::class, 'consentPdf'])->whereNumber('consent')->middleware('throttle:20,1')->name('consents.pdf');

    Route::middleware('can:manage-contracts')->prefix('admin')->name('admin.')->group(function (): void {
        Route::redirect('/', '/admin/documents');
        Route::get('/documents', [Admin::class, 'registry'])->name('documents');
        Route::get('/templates', [Admin::class, 'templates'])->name('templates.index');
        Route::get('/templates/create', [Admin::class, 'editor'])->name('templates.create');
        Route::post('/templates', [Admin::class, 'publish'])->name('templates.store');
        Route::post('/templates/consent', [Admin::class, 'publishConsent'])->name('templates.consent');
        Route::get('/templates/{version}', [Admin::class, 'version'])->whereNumber('version')->name('templates.show');
        Route::get('/templates/{version}/edit', [Admin::class, 'editor'])->whereNumber('version')->name('templates.edit');
        Route::patch('/templates/{version}', [Admin::class, 'publish'])->whereNumber('version')->name('templates.update');
        Route::patch('/templates/{version}/retire', [Admin::class, 'retire'])->whereNumber('version')->name('templates.retire');
        Route::delete('/templates/{version}', [Admin::class, 'delete'])->whereNumber('version')->name('templates.delete');
    });
});

require __DIR__.'/auth.php';
