<?php

use App\Support\ConsentText;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('contracts:publish-consent {file}', function (): int {
    $file = $this->argument('file');
    $body = is_file($file) && is_readable($file) ? trim(file_get_contents($file)) : '';
    if ($body === '' || ! mb_check_encoding($body, 'UTF-8') || mb_strlen($body) > 50000) {
        $this->error('Укажите файл с текстом согласия в UTF-8 длиной до 50 000 символов.');

        return 1;
    }

    $this->info('Опубликована версия согласия '.ConsentText::publish($body).'.');

    return 0;
});

Schedule::call(function (): void {
    DB::table('email_codes')->where('expires_at', '<', now()->subDay())->delete();
    DB::table('contracts')->whereNull('signed_at')->where('created_at', '<', now()->subDay())->delete();
})->name('contracts:clear-expired-challenges')->daily()->withoutOverlapping();
