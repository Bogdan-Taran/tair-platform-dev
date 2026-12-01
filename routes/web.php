<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AthleteInvitationController;
use App\Http\Controllers\AthleteMeasurementController;
use App\Http\Controllers\AvatarController;
use App\Http\Controllers\ChildController;
use App\Http\Controllers\ClubStructureController;
use App\Http\Controllers\CoachController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DocumentTemplateController;
use App\Http\Controllers\EmailChangeController;
use App\Http\Controllers\GroupScheduleController;
use App\Http\Controllers\MainController;
use App\Http\Controllers\ParticipantRegistryController;
use App\Http\Controllers\PassportController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\StaffAccessController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    try {
        DB::select('SELECT 1');

        return response()
            ->json(['status' => 'ok'], 200)
            ->header('Cache-Control', 'no-store');
    } catch (Throwable $e) {
        report($e);

        return response()
            ->json(['status' => 'error'], 503)
            ->header('Cache-Control', 'no-store');
    }
});

Route::get('/', [MainController::class, 'index'])->name('index');
Route::redirect('/index.html', '/');
Route::get('/dos-test', function () {
    return 'OK';
})->middleware('custom.throttle');

Route::get('/our-team', [MainController::class, 'ourTeam'])->name('our-team');
Route::get('/our-branches', [MainController::class, 'ourBranches'])->name('our-branches');
Route::get('/about-club', [MainController::class, 'aboutClub'])->name('about-club');
Route::get('/summer-camp-2026', [MainController::class, 'summerCamp2026'])->name('summer-camp-2026');

Route::get('/summer-camp-beret', function () {
    return view('summer-camp-beret');
});

Route::get('/athlete-invitation/{token}', [AthleteInvitationController::class, 'show'])
    ->where('token', '[a-zA-Z0-9]{64}')->middleware('throttle:20,1')->name('athlete-invitation.show');

Route::middleware('auth')->group(function () {
    Route::post('/athlete-card/{child}/invitation', [AthleteInvitationController::class, 'store'])->middleware('throttle:4,10')->name('athlete-invitation.store');
    Route::post('/athlete-invitation/{token}', [AthleteInvitationController::class, 'accept'])
        ->where('token', '[a-zA-Z0-9]{64}')->middleware('throttle:10,1')->name('athlete-invitation.accept');
    Route::post('/athlete-card', [ChildController::class, 'createOwn'])->name('athlete-card.store');
    Route::post('/athlete-card/{child}/measurements', [AthleteMeasurementController::class, 'store'])->name('athlete-card.measurements');
    Route::get('/children/{child}/edit', [ChildController::class, 'edit'])->name('children.edit');
    Route::patch('/children/{child}', [ChildController::class, 'update'])->name('children.update');
    Route::patch('/children/{child}/archive', [ChildController::class, 'archive'])->name('children.archive');
    Route::get('/profile/avatar', [AvatarController::class, 'show'])->name('avatar.show');
    Route::post('/profile/avatar', [AvatarController::class, 'store'])->name('avatar.store');
    Route::delete('/profile/avatar', [AvatarController::class, 'destroy'])->name('avatar.destroy');

    Route::middleware('can:manage club')->prefix('admin')->name('admin.')->group(function () {
        Route::get('participants', [ParticipantRegistryController::class, 'index'])->name('participants');
        Route::get('participants/new', [ParticipantRegistryController::class, 'create'])->name('participants.create');
        Route::post('participants', [ParticipantRegistryController::class, 'store'])->name('participants.store');
        Route::get('participants/{child}', [ParticipantRegistryController::class, 'edit'])->name('participants.edit');
        Route::patch('participants/{child}', [ParticipantRegistryController::class, 'update'])->name('participants.update');
        Route::get('club', [ClubStructureController::class, 'index'])->name('club');
        Route::post('club/branches/{branch?}', [ClubStructureController::class, 'branch'])->name('club.branches');
        Route::post('club/sections/{sportSection?}', [ClubStructureController::class, 'section'])->name('club.sections');
        Route::post('club/groups/{trainingGroup?}', [ClubStructureController::class, 'group'])->name('club.groups');
        Route::post('club/enrollments', [ClubStructureController::class, 'enroll'])->name('club.enroll');
        Route::get('club/groups/{trainingGroup}/schedule', [GroupScheduleController::class, 'edit'])->name('club.schedule');
        Route::post('club/groups/{trainingGroup}/schedule', [GroupScheduleController::class, 'store'])->name('club.schedule.store');
        Route::delete('club/groups/{trainingGroup}/schedule/{lesson}', [GroupScheduleController::class, 'destroy'])->name('club.schedule.destroy');
        Route::get('documents', [DocumentController::class, 'registry'])->name('documents');
        Route::get('documents/export', [DocumentController::class, 'export'])->middleware('throttle:6,1')->name('documents.export');
        Route::get('export', [AdminDashboardController::class, 'export'])->name('export');
        Route::get('templates', [DocumentTemplateController::class, 'index'])->name('templates.index');
        Route::post('templates', [DocumentTemplateController::class, 'store'])->name('templates.store');
        Route::get('templates/{template}/edit', [DocumentTemplateController::class, 'edit'])->name('templates.edit');
        Route::patch('templates/{template}', [DocumentTemplateController::class, 'update'])->name('templates.update');
        Route::post('templates/{template}/publish', [DocumentTemplateController::class, 'publish'])->name('templates.publish');
        Route::get('users/{user}/passport', [PassportController::class, 'showForStaff'])->name('users.passport');
        Route::resource('users', AdminUserController::class)->except(['show', 'destroy']);
        Route::patch('users/{user}/block', [AdminUserController::class, 'block'])->name('users.block');
        Route::post('users/{user}/invite', [AdminUserController::class, 'invite'])->middleware('throttle:6,1')->name('users.invite');
        Route::get('audit', [AdminUserController::class, 'audit'])->middleware('can:manage roles')->name('audit');
    });
    Route::middleware('can:manage roles')->prefix('admin/access')->name('admin.access.')->group(function () {
        Route::get('/', [StaffAccessController::class, 'index'])->name('index');
        Route::patch('{user}', [StaffAccessController::class, 'role'])->name('role');
        Route::post('{user}/scopes', [StaffAccessController::class, 'grant'])->name('grant');
        Route::delete('{user}/scopes/{assignment}', [StaffAccessController::class, 'revoke'])->name('revoke');
    });
    Route::middleware('can:view coaching roster')->prefix('coach')->name('coach.')->group(function () {
        Route::get('athletes', [CoachController::class, 'index'])->name('athletes');
        Route::get('athletes/{child}', [CoachController::class, 'show'])->name('show');
    });
    Route::get('/admin/dashboard', [AdminDashboardController::class, 'index'])
        ->middleware('verified')->name('admin.dashboard');

    Route::get('/documents/templates/{template}', [DocumentController::class, 'preview'])->name('documents.preview');
    Route::post('/documents/templates/{template}', [DocumentController::class, 'store'])->middleware('throttle:6,1')->name('documents.sign');
    Route::get('/documents/{document}/pdf', [DocumentController::class, 'pdf'])->middleware('throttle:10,1')->name('documents.pdf');
    Route::get('/documents/{document}', [DocumentController::class, 'show'])->name('documents.show');
    Route::patch('/documents/{document}/revoke', [DocumentController::class, 'revoke'])->name('documents.revoke');
    Route::get('/profile/email/{hash}', [EmailChangeController::class, 'confirm'])->middleware('signed')->name('profile.email.confirm');
    Route::post('/profile/email/resend', [EmailChangeController::class, 'resend'])->middleware('throttle:3,1')->name('profile.email.resend');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/dashboard', [AccountController::class, 'dashboard'])->middleware(['auth', 'verified'])->name('dashboard');
    Route::get('/documents', [DocumentController::class, 'index'])->middleware(['auth', 'verified'])->name('documents');
    Route::get('/sign-contract', [AccountController::class, 'signContract'])->middleware(['auth', 'verified'])->name('sign-contract');
    Route::post('/sign-contract', [ContractController::class, 'signContract'])->middleware('verified')->name('sign-contract.store');

    Route::get('/passport', [PassportController::class, 'edit'])->middleware(['auth', 'verified'])->name('passport.edit');
    Route::post('/passport', [PassportController::class, 'update'])->middleware(['auth', 'verified'])->name('passport.update');

    Route::get('add-child', [ChildController::class, 'create'])->name('add-child')->middleware('can:add child');
    Route::post('store-child', [ChildController::class, 'store'])->name('store-child')->middleware('can:store child');
    Route::resource('roles', RoleController::class)->only(['index', 'create', 'store'])->middleware('can:manage roles');
});

require __DIR__.'/auth.php';
