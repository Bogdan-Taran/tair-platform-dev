<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Child;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Throwable;

class EmailCodeController extends Controller
{
    public function create(Request $request): View
    {
        return view('auth.email-code', ['pending' => $request->session()->has('email_code_challenge')]);
    }

    public function send(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $email = Str::lower($data['email']);
        $key = 'auth-email-send:'.hash('sha256', $email);
        if (! RateLimiter::attempt($key, 3, fn () => true, 600)) {
            return back()->withErrors(['email' => 'Слишком много запросов. Попробуйте позже.']);
        }

        $previous = $request->session()->pull('email_code_challenge');
        if ($previous) {
            Cache::lock($previous.':lock', 10)->block(3, fn () => Cache::forget($previous));
        }
        $request->session()->forget('email_code_verified');

        $key = 'auth-email-code:'.Str::random(64);
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expires = now()->addMinutes(10);
        Cache::put($key, [
            'email' => $email, 'code_hash' => Hash::make($code), 'attempts' => 0, 'expires' => $expires->timestamp,
        ], $expires);
        $request->session()->put('email_code_challenge', $key);

        try {
            Mail::raw('Код для входа в личный кабинет ТАИР: '.$code.'. Код действует 10 минут.', function ($message) use ($email): void {
                $message->to($email)->subject('Код для входа в ТАИР');
            });
        } catch (Throwable $exception) {
            Cache::forget($key);
            $request->session()->forget('email_code_challenge');
            report($exception);

            return back()->withErrors(['email' => 'Почтовый сервис временно недоступен. Попробуйте позже.']);
        }

        return redirect()->route('email-code.create')->with('status', 'Код отправлен.');
    }

    public function verify(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $key = $request->session()->get('email_code_challenge');
        $email = $key ? Cache::lock($key.':lock', 10)->get(function () use ($key, $data): ?string {
            $challenge = Cache::get($key);
            if (! $challenge || $challenge['expires'] <= now()->timestamp) {
                return null;
            }
            if (Hash::check((string) $data['code'], $challenge['code_hash'])) {
                Cache::forget($key);

                return $challenge['email'];
            }

            $challenge['attempts']++;
            if ($challenge['attempts'] >= 5) {
                Cache::forget($key);
            } else {
                Cache::put($key, $challenge, $challenge['expires'] - now()->timestamp);
            }

            return null;
        }) : null;

        if (! is_string($email)) {
            return back()->withErrors(['code' => 'Код неверен или срок действия истёк. При необходимости запросите новый.']);
        }

        $request->session()->forget('email_code_challenge');
        $user = User::where('email', $email)->first();
        if (! $user) {
            $request->session()->regenerate();
            $request->session()->put('email_code_verified', ['email' => $email, 'expires' => now()->addMinutes(15)->timestamp]);

            return redirect()->route('email-code.profile');
        }

        if ($user->blocked_at || ! $user->hasVerifiedEmail()) {
            return redirect()->route('email-code.create')->withErrors(['email' => 'Вход по этому контакту недоступен. Используйте подтверждённый адрес или обратитесь в клуб.']);
        }

        return $this->login($request, $user);
    }

    public function profile(Request $request): View
    {
        $verification = $request->session()->get('email_code_verified');
        abort_unless($verification && $verification['expires'] > now()->timestamp, 403);

        return view('auth.email-code-profile', ['email' => $verification['email']]);
    }

    public function register(Request $request): RedirectResponse
    {
        $verification = $request->session()->get('email_code_verified');
        abort_unless($verification && $verification['expires'] > now()->timestamp, 403);

        $data = $request->validate([
            'firstname' => ['required', 'string', 'max:255'],
            'lastname' => ['required', 'string', 'max:255'],
            'patronymic' => ['nullable', 'string', 'max:255'],
            'birthdate' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.Child::majorityCutoff()],
            'personal_data_agreement' => ['accepted'],
        ], ['personal_data_agreement.accepted' => 'Подтвердите согласие на обработку персональных данных.']);
        $user = DB::transaction(function () use ($verification, $data): User {
            if (User::where('email', $verification['email'])->exists()) {
                throw ValidationException::withMessages(['email' => 'Аккаунт уже существует. Войдите по новому коду.']);
            }

            $role = Role::firstOrCreate(['name' => 'user', 'guard_name' => 'web']);
            foreach (['add child', 'store child', 'show my children'] as $permission) {
                $role->givePermissionTo(Permission::findOrCreate($permission, 'web'));
            }

            $user = User::create([
                'firstname' => $data['firstname'], 'lastname' => $data['lastname'], 'patronymic' => $data['patronymic'] ?? null,
                'birthdate' => $data['birthdate'], 'email' => $verification['email'], 'password' => Str::random(64),
            ]);
            $user->forceFill([
                'email_verified_at' => now(),
                'terms_accepted_at' => now(),
                'terms_version' => 'registration-2026-11-12',
            ])->save();
            $user->assignRole($role);
            AuditLog::record('registration.personal_data_accepted', 'user', $user->id, [
                'version' => $user->terms_version, 'channel' => 'verified_email',
            ]);

            return $user;
        });

        $request->session()->forget('email_code_verified');

        return $this->login($request, $user);
    }

    private function login(Request $request, User $user): RedirectResponse
    {
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('account_session_version', $user->session_version);

        return redirect()->intended(route('dashboard'));
    }
}
