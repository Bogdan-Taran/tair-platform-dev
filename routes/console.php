<?php

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Spatie\Permission\Models\Role;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('tair:notify-athlete-majority')->dailyAt('08:00')->timezone(config('documents.club_timezone'))->withoutOverlapping();

Schedule::command('tair:backup-database')->everyTwoHours()->withoutOverlapping();

Artisan::command('tair:grant-superadmin {user : ID of an active existing administrator}', function () {
    $user = User::find($this->argument('user'));
    if (! $user || $user->blocked_at || ! $user->hasRole('admin')) {
        $this->error('Укажите ID действующего администратора.');

        return 1;
    }

    DB::transaction(function () use ($user): void {
        $user->assignRole(Role::findOrCreate('superadmin', 'web'));
        AuditLog::record('access.superadmin_granted', 'user', $user->id);
    });

    $this->info('Роль суперадминистратора назначена.');

    return 0;
})->purpose('Grant the superadministrator role to an existing administrator');
