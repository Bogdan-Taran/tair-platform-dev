<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ConsentText;
use App\Support\ContractInput;
use App\Support\EmailCodes;
use App\Support\PhoneNumber;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AccountAccessController extends Controller
{
    public function __construct(private EmailCodes $codes) {}

    public function form(string $mode): View
    {
        return view('index', ['authMode' => $mode, 'authConsent' => $mode === 'register' ? ConsentText::active()->first() : null]);
    }

    public function register(Request $request): JsonResponse|RedirectResponse
    {
        ContractInput::normalize($request);
        $data = ContractInput::validate($request, [
            ...ContractInput::contactRules(),
            'full_name' => ContractInput::nameRules(),
            'password' => ContractInput::passwordRules(),
            'consent' => 'accepted',
            'consent_version_id' => 'required|integer',
        ]);
        ConsentText::requireVersion((int) $data['consent_version_id']);
        $this->codes->begin($request, 'register', $data['email'], [
            ...ContractInput::name($data['full_name']),
            'phone' => $data['phone'],
            'password_hash' => Hash::make($data['password']),
            'consent_version_id' => (int) $data['consent_version_id'],
            'consent_ip' => $request->ip(),
        ]);

        return $this->go($request, 'auth.challenge', ['purpose' => 'register']);
    }

    public function requestCode(Request $request, string $purpose): JsonResponse|RedirectResponse
    {
        $data = ContractInput::validate($request, ['identifier' => 'required|string|max:254']);
        $identifier = $data['identifier'];
        $email = filter_var($identifier, FILTER_VALIDATE_EMAIL);
        $phone = ! $email && preg_match('/^\+?[\d\s()-]+$/D', $identifier) ? PhoneNumber::normalize($identifier) : null;

        if (! $email && (! $phone || ! preg_match('/^\+[1-9][0-9]{9,14}$/D', $phone))) {
            throw ValidationException::withMessages(['identifier' => 'Введите корректный телефон или электронную почту.']);
        }

        $user = User::query()->whereNotNull('email_verified_at')->where($email ? 'email' : 'phone', $email ? mb_strtolower($identifier) : $phone)->first();
        $this->codes->begin($request, $purpose, $user?->email ?? ($email ? mb_strtolower($identifier) : $phone), [
            'user_id' => $user?->id, 'by_phone' => ! $email,
        ], (bool) $user);

        return $this->go($request, 'auth.challenge', compact('purpose'));
    }

    public function challenge(Request $request, string $purpose): View|RedirectResponse
    {
        $flow = $this->codes->flow($request, $purpose);
        if (! $flow) {
            return to_route($this->startRoute($purpose));
        }

        return view('index', ['authMode' => 'challenge', 'authPurpose' => $purpose, 'authFlow' => $flow]);
    }

    public function resend(Request $request, string $purpose): RedirectResponse
    {
        $this->codes->resend($request, $purpose);

        return to_route('auth.challenge', compact('purpose'))->with('status', 'Мы отправили новый код на электронную почту.');
    }

    public function confirm(Request $request, string $purpose): RedirectResponse
    {
        try {
            $user = $this->codes->confirm($request, $purpose, function (array $data, string $email) use ($purpose): User {
                if ($purpose === 'register') {
                    ConsentText::requireVersion($data['consent_version_id']);
                    if (User::query()->where('email', $email)->orWhere('phone', $data['phone'])->exists()) {
                        throw ValidationException::withMessages(['code' => 'Эти контакты уже используются. Войдите в личный кабинет.']);
                    }
                    $user = User::create([...$data, 'email' => $email, 'email_verified_at' => now()]);
                    ConsentText::record($data['consent_version_id'], $user, $data['consent_ip']);

                    return $user;
                }

                $user = User::query()->whereKey($data['user_id'])->where('email', $email)->whereNotNull('email_verified_at')->lockForUpdate()->first();

                return $user ?? throw ValidationException::withMessages(['code' => 'Контакты аккаунта изменились. Запросите новый код.']);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['code' => 'Эти контакты уже используются. Войдите в личный кабинет.']);
        }

        $request->session()->regenerate(true);
        if ($purpose === 'password') {
            $request->session()->put('contracts.password', ['user' => $user->id, 'email' => $user->email, 'expires' => now()->addMinutes(10)->timestamp]);

            return to_route('password.reset');
        }

        Auth::login($user);

        return redirect()->intended(route('dashboard'));
    }

    public function resetForm(Request $request): View|RedirectResponse
    {
        return $this->passwordGrant($request) ? $this->form('reset') : to_route('password.request');
    }

    public function reset(Request $request): RedirectResponse
    {
        $grant = $this->passwordGrant($request);
        if (! $grant) {
            return to_route('password.request')->withErrors(['identifier' => 'Подтверждение истекло. Запросите новый код.']);
        }

        $data = ContractInput::validate($request, ['password' => ContractInput::passwordRules()]);
        $updated = User::query()->whereKey($grant['user'])->where('email', $grant['email'])->update(['password_hash' => Hash::make($data['password'])]);
        $request->session()->forget('contracts.password');
        if (! $updated) {
            return to_route('password.request')->withErrors(['identifier' => 'Контакты аккаунта изменились. Запросите новый код.']);
        }

        DB::table('sessions')->where('user_id', $grant['user'])->delete();
        $request->session()->regenerate(true);

        return to_route('login')->with('status', 'Пароль обновлён. Теперь вы можете войти по коду из письма.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('index');
    }

    private function passwordGrant(Request $request): ?array
    {
        $grant = $request->session()->get('contracts.password');

        return $grant && $grant['expires'] >= now()->timestamp ? $grant : null;
    }

    private function go(Request $request, string $route, array $parameters): JsonResponse|RedirectResponse
    {
        return $request->expectsJson() ? response()->json(['redirect' => route($route, $parameters)]) : to_route($route, $parameters);
    }

    private function startRoute(string $purpose): string
    {
        return match ($purpose) {
            'register' => 'register',
            'password' => 'password.request',
            default => 'login',
        };
    }
}
