<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\User;
use App\Support\ConsentText;
use App\Support\ContractInput;
use App\Support\ContractText;
use App\Support\EmailCodes;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SigningController extends Controller
{
    public function __construct(private EmailCodes $codes) {}

    public function show(Request $request, string $key): View
    {
        $version = $this->version($key);
        $user = $request->user();
        $passport = $user ? (array) DB::table('users_passports')->where('passport_id', $user->id)->first() : [];
        unset($passport['passport_id']);
        foreach ($passport as &$value) {
            $value = Crypt::decryptString($value);
        }

        $flow = $this->currentFlow($request, $key);
        $pending = $flow ? Contract::query()->whereKey($flow['data']['contract_id'])->whereNull('signed_at')->first() : null;
        $draft = $pending ? ContractText::details($pending) : [];
        if ($draft) {
            $passport = [
                'series' => $draft['passport_series'], 'number' => $draft['passport_number'],
                'issue_date' => $draft['passport_issued_at'], 'issued_by' => $draft['passport_issued_by'], 'address' => $draft['address'],
            ];
        }

        return view('contracts.sign', [
            'version' => $version, 'consent' => ConsentText::active()->first(), 'passport' => $passport,
            'draft' => $draft, 'draftFor' => $pending?->signs_for,
            'children' => $user?->children()->where('birth_date', '>', now()->subYears(18)->toDateString())->get() ?? collect(),
        ]);
    }

    public function start(Request $request, string $key): RedirectResponse
    {
        $version = $this->version($key);
        $user = $request->user();
        if ($user?->isAdmin()) {
            throw ValidationException::withMessages(['code' => 'Для подписания используйте учётную запись клиента.']);
        }

        ContractInput::normalize($request);
        $adultBefore = now()->subYears(18)->toDateString();
        $data = ContractInput::validate($request, [
            ...($user ? [] : ['email' => 'required|string|email:rfc|max:254', 'phone' => ['required', 'string', ContractInput::PHONE]]),
            'signs_for' => 'required|in:self,child', 'full_name' => ContractInput::nameRules(),
            'birth_date' => ['bail', 'required', 'date_format:Y-m-d', 'before_or_equal:'.$adultBefore, 'after_or_equal:1900-01-01'],
            'passport_series' => ['required', 'string', 'regex:/^[0-9]{4}$/D'],
            'passport_number' => ['required', 'string', 'regex:/^[0-9]{6}$/D'],
            'passport_issued_at' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:birth_date', 'before_or_equal:today'],
            'passport_issued_by' => 'required|string|max:255', 'address' => 'required|string|max:500',
            'child_name' => ['exclude_unless:signs_for,child', ...ContractInput::nameRules()],
            'child_birth_date' => ['exclude_unless:signs_for,child', 'bail', 'required', 'date_format:Y-m-d', 'after:'.$adultBefore, 'before_or_equal:today'],
            'correct' => 'accepted', 'terms' => 'accepted', 'consent' => 'accepted', 'consent_version_id' => 'required|integer',
        ]);
        ConsentText::requireVersion((int) $data['consent_version_id']);
        $email = $user?->email ?? $data['email'];
        $phone = $user?->phone ?? $data['phone'];
        $identity = $this->identity($email, $phone);
        if ($identity?->isAdmin()) {
            throw ValidationException::withMessages(['email' => 'Для подписания укажите контакты клиента.']);
        }

        $name = ContractInput::name($data['full_name']);
        $child = isset($data['child_name']) ? ContractInput::name($data['child_name']) : [];
        $previousId = $this->codes->flow($request, 'sign')['data']['contract_id'] ?? null;

        $contract = DB::transaction(function () use ($version, $user, $data, $name, $child, $email, $phone, $request): Contract {
            $this->version($version->public_link_key, true);
            $contract = Contract::create([
                'template_version_id' => $version->id, 'signer_id' => $user?->id, 'signs_for' => $data['signs_for'],
            ]);
            ContractText::saveDetails($contract, [
                'signer_firstname' => $name['firstname'], 'signer_lastname' => $name['lastname'], 'signer_patronymic' => $name['patronymic'],
                'signer_birthdate' => $data['birth_date'], 'signer_email' => $email, 'signer_phone' => $phone,
                ...array_intersect_key($data, array_flip(['passport_series', 'passport_number', 'passport_issued_at', 'passport_issued_by', 'address'])),
                'child_firstname' => $child['firstname'] ?? null, 'child_lastname' => $child['lastname'] ?? null,
                'child_patronymic' => $child['patronymic'] ?? null, 'child_birthdate' => $data['child_birth_date'] ?? null,
                'ip_address' => $request->ip(),
            ]);

            return $contract;
        }, 3);

        try {
            $this->codes->begin($request, 'sign', $email, [
                'user_id' => $user?->id, 'contract_id' => $contract->id, 'key' => $key,
                'consent_version_id' => (int) $data['consent_version_id'],
            ]);
        } catch (ValidationException $exception) {
            $contract->delete();

            throw $exception;
        }

        if ($previousId) {
            Contract::query()->whereKey($previousId)->whereNull('signed_at')->delete();
        }

        return to_route('contracts.sign.challenge', ['key' => $key]);
    }

    public function challenge(Request $request, string $key): View|RedirectResponse
    {
        $flow = $this->currentFlow($request, $key);
        if (! $flow) {
            return to_route('contracts.sign', ['key' => $key]);
        }

        $version = $this->version($key);
        $contract = Contract::query()->whereKey($flow['data']['contract_id'])->whereNull('signed_at')->first();
        if (! $contract) {
            return to_route('contracts.sign', ['key' => $key])->withErrors(['code' => 'Подтверждение истекло. Заполните форму снова.']);
        }

        return view('contracts.sign-code', [
            'version' => $version, 'text' => ContractText::fill($version->body, ContractText::values($contract, ContractText::details($contract), $version)),
        ]);
    }

    public function resend(Request $request, string $key): RedirectResponse
    {
        abort_unless($this->currentFlow($request, $key), 404);
        $this->version($key);
        $this->codes->resend($request, 'sign');

        return to_route('contracts.sign.challenge', ['key' => $key])->with('status', 'Мы отправили новый код на электронную почту.');
    }

    public function confirm(Request $request, string $key): RedirectResponse
    {
        if (! $this->currentFlow($request, $key)) {
            return to_route('contracts.sign', ['key' => $key]);
        }

        try {
            $contract = $this->codes->confirm($request, 'sign', function (array $flow, string $email) use ($key): Contract {
                $version = $this->version($key, true);
                $contract = Contract::query()->whereKey($flow['contract_id'])->whereNull('signed_at')->lockForUpdate()->firstOrFail();
                ConsentText::requireVersion($flow['consent_version_id']);
                $details = ContractText::details($contract);
                $user = $this->identity($email, $details['signer_phone'], true);
                if (($flow['user_id'] && $user?->id !== $flow['user_id']) || $user?->isAdmin()) {
                    throw ValidationException::withMessages(['code' => 'Аккаунт изменился. Откройте договор и заполните форму заново.']);
                }
                $name = [
                    'firstname' => $details['signer_firstname'], 'lastname' => $details['signer_lastname'], 'patronymic' => $details['signer_patronymic'],
                ];
                $user ??= User::create([...$name, 'email' => $email, 'phone' => $details['signer_phone'], 'email_verified_at' => now()]);
                $child = $contract->signs_for === 'child' ? $user->children()->firstOrCreate([
                    'firstname' => $details['child_firstname'], 'lastname' => $details['child_lastname'], 'patronymic' => $details['child_patronymic'],
                    'birth_date' => $details['child_birthdate'],
                ]) : null;

                $alreadySigned = Contract::query()->where('signer_id', $user->id)->where('child_id', $child?->id)
                    ->whereIn('template_version_id', DB::table('contract_template_versions')->where('template_id', $version->template_id)->select('id'))
                    ->whereNotNull('signed_at')->where('expires_at', '>', now())->exists();
                if ($alreadySigned) {
                    throw ValidationException::withMessages(['code' => 'У спортсмена уже есть действующий договор этого вида. Он доступен в личном кабинете.']);
                }

                $user->update([
                    'birth_date' => $user->birth_date ?? $details['signer_birthdate'],
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ]);
                $passport = [
                    'series' => $details['passport_series'], 'number' => $details['passport_number'],
                    'issue_date' => $details['passport_issued_at'], 'issued_by' => $details['passport_issued_by'], 'address' => $details['address'],
                ];
                DB::table('users_passports')->updateOrInsert(['passport_id' => $user->id], array_map(fn (string $value) => Crypt::encryptString($value), $passport));

                $signedAt = now();
                $contract->fill([
                    'signer_id' => $user->id, 'child_id' => $child?->id, 'signed_at' => $signedAt,
                    'expires_at' => $signedAt->copy()->addDays($version->validity_days),
                    'contract_no' => $this->nextNumber($version->numbering_rule, $signedAt->year),
                ]);
                $contract->signed_text = ContractText::fill($version->body, ContractText::values($contract, $details, $version));
                $contract->save();
                ConsentText::record($flow['consent_version_id'], $user, $details['ip_address'], $contract->id, $name);

                return $contract;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['code' => 'Контакты или карточка были только что обновлены. Попробуйте подтвердить договор ещё раз.']);
        }

        if (! $request->user()) {
            $request->session()->regenerate(true);
            $request->session()->put('contracts.guest_document', ['id' => $contract->id, 'expires' => now()->addMinutes(30)->timestamp]);
        }

        return to_route('contracts.signed', ['contract' => $contract]);
    }

    public function version(string $key, bool $lock = false): object
    {
        $version = DB::table('contract_template_versions')->where('public_link_key', $key)->when($lock, fn ($query) => $query->lockForUpdate())->first();
        abort_unless($version && ! $version->retired_at, 410, 'Договор по этой ссылке недоступен для подписания.');

        return $version;
    }

    private function currentFlow(Request $request, string $key): ?array
    {
        $flow = $this->codes->flow($request, 'sign');

        return ($flow['data']['key'] ?? null) === $key && ($flow['data']['user_id'] ?? null) === $request->user()?->id ? $flow : null;
    }

    private function identity(string $email, string $phone, bool $lock = false): ?User
    {
        $query = User::query()->where('email', $email)->orWhere('phone', $phone)->orderBy('id');
        $matches = $query->when($lock, fn ($query) => $query->lockForUpdate())->get();
        $user = $matches->firstWhere('email', $email);
        if ($matches->contains(fn (User $match) => $match->email !== $email) || ($user && $user->phone !== $phone)) {
            $message = 'Телефон и почта не совпадают с данными аккаунта. Уточните контакты или войдите в личный кабинет.';

            throw ValidationException::withMessages(['email' => $message, 'phone' => $message, 'code' => $message]);
        }

        return $user;
    }

    private function nextNumber(string $rule, int $year): string
    {
        $sequence = DB::table('contract_number_sequence')->where('id', 1);
        $counter = (int) $sequence->lockForUpdate()->value('last_number');
        do {
            $counter++;
            $number = strtr($rule, ['{год}' => (string) $year, '{номер}' => str_pad((string) $counter, 4, '0', STR_PAD_LEFT)]);
        } while (Contract::query()->where('contract_no', $number)->exists());
        $sequence->update(['last_number' => $counter]);

        return $number;
    }
}
