<?php

namespace App\Console\Commands;

use App\Models\Child;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class NotifyAthleteMajority extends Command
{
    protected $signature = 'tair:notify-athlete-majority';

    protected $description = 'Notify representatives about adult athlete cards';

    public function handle(): int
    {
        $failed = false;
        $athletes = Child::with('user')->whereNull('athlete_user_id')->whereNotNull('user_id')->whereNull('archived_at')
            ->whereNull('majority_notified_at')->where('birthdate', '<=', Child::majorityCutoff());

        foreach ($athletes->lazyById() as $athlete) {
            $representative = $athlete->user;
            if (! $representative->hasVerifiedEmail() || $representative->blocked_at) {
                continue;
            }

            try {
                Mail::raw(
                    'В кабинете ТАИР есть карточка совершеннолетнего спортсмена. Откройте карточку, чтобы отправить приглашение и передать доступ.',
                    fn ($message) => $message->to($representative->email)->subject('Передача доступа спортсмену'),
                );
                $athlete->forceFill(['majority_notified_at' => now()])->save();
            } catch (Throwable $exception) {
                report($exception);
                $failed = true;
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
