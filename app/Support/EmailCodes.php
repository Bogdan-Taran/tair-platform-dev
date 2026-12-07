<?php

namespace App\Support;

use App\Mail\EmailCodeMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class EmailCodes
{
    public function begin(Request $request, string $purpose, string $email, array $data = [], bool $deliver = true): void
    {
        if ($deliver && config('mail.default') === 'smtp' && (! config('mail.from.address') || ! config('mail.mailers.smtp.username') || ! config('mail.mailers.smtp.password'))) {
            throw ValidationException::withMessages(['code' => 'Почтовый сервис временно недоступен. Попробуйте позже.']);
        }

        $key = 'contracts-mail:'.$purpose.':'.hash('sha256', $email);
        if (RateLimiter::tooManyAttempts($key, 3)) {
            throw ValidationException::withMessages(['code' => 'Слишком много запросов кода. Попробуйте через несколько минут.']);
        }

        RateLimiter::hit($key, 300);
        $previousId = $request->session()->get("contracts.codes.$purpose.id");
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $id = DB::table('email_codes')->insertGetId([
            'purpose_id' => DB::table('purposes')->where('purpose_name', $purpose)->value('id'),
            'user_id' => $data['user_id'] ?? null,
            'contract_id' => $data['contract_id'] ?? null,
            'recipient_email' => $email,
            'code_hash' => hash_hmac('sha256', "$purpose:$email:$code", config('app.key')),
            'created_at' => now(),
            'expires_at' => now()->addMinutes(10),
        ]);

        try {
            if ($deliver) {
                Mail::to($email)->send(new EmailCodeMessage($code, $purpose));
            }
        } catch (TransportExceptionInterface $exception) {
            DB::table('email_codes')->where('id', $id)->delete();
            report($exception);

            throw ValidationException::withMessages(['code' => 'Не удалось отправить письмо. Попробуйте ещё раз позже.']);
        }

        if ($previousId) {
            DB::table('email_codes')->where('id', $previousId)->whereNull('used_at')->update(['used_at' => now()]);
        }

        $request->session()->put("contracts.codes.$purpose", compact('id', 'email', 'data', 'deliver'));
    }

    public function flow(Request $request, string $purpose): ?array
    {
        return $request->session()->get("contracts.codes.$purpose");
    }

    public function resend(Request $request, string $purpose): void
    {
        $flow = $this->flow($request, $purpose);
        if (! $flow) {
            throw ValidationException::withMessages(['code' => 'Начните подтверждение заново.']);
        }
        $this->begin($request, $purpose, $flow['email'], $flow['data'], $flow['deliver']);
    }

    public function confirm(Request $request, string $purpose, callable $action): mixed
    {
        $input = ContractInput::validate($request, ['code' => ['bail', 'required', 'string', 'digits:6']]);
        $flow = $this->flow($request, $purpose);
        if (! $flow) {
            throw ValidationException::withMessages(['code' => 'Начните подтверждение заново.']);
        }

        [$error, $result] = DB::transaction(function () use ($flow, $input, $purpose, $action): array {
            $record = DB::table('email_codes')->where('id', $flow['id'])->lockForUpdate()->first();
            if (! $record || $record->used_at || Carbon::parse($record->expires_at)->lte(now())) {
                return ['Код больше не действует. Запросите новый код.', null];
            }
            if ($record->attempts >= 5) {
                return ['Слишком много попыток. Запросите новый код.', null];
            }

            $hash = hash_hmac('sha256', "$purpose:$record->recipient_email:".$input['code'], config('app.key'));
            if (! $flow['deliver'] || ! hash_equals($record->code_hash, $hash)) {
                DB::table('email_codes')->where('id', $record->id)->increment('attempts');

                return [$record->attempts === 4 ? 'Слишком много попыток. Запросите новый код.' : 'Неверный код. Проверьте письмо и попробуйте ещё раз.', null];
            }

            $result = $action($flow['data'], $flow['email']);
            DB::table('email_codes')->where('id', $record->id)->update(['used_at' => now()]);

            return [null, $result];
        }, 3);

        if ($error) {
            throw ValidationException::withMessages(['code' => $error]);
        }

        $request->session()->forget("contracts.codes.$purpose");

        return $result;
    }
}
