<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConsentText
{
    public static function active(): Builder
    {
        return DB::table('consent_versions')->whereNull('retired_at')->orderByDesc('version_no');
    }

    public static function requireVersion(int $id): object
    {
        return self::active()->where('id', $id)->first()
            ?? throw ValidationException::withMessages(['consent' => 'Текст согласия изменился или недоступен. Откройте форму заново.']);
    }

    public static function publish(string $body): int
    {
        return DB::transaction(function () use ($body): int {
            DB::table('roles')->where('role_id', User::ADMIN)->lockForUpdate()->first();
            $version = (int) DB::table('consent_versions')->max('version_no') + 1;
            self::active()->update(['retired_at' => now()]);
            DB::table('consent_versions')->insert(['version_no' => $version, 'body' => $body, 'published_at' => now()]);

            return $version;
        });
    }

    public static function record(int $version, User $user, string $ip, ?int $contract = null, ?array $name = null): void
    {
        $name ??= $user->only(['firstname', 'lastname', 'patronymic']);
        DB::table('consents')->insert([
            'consent_version_id' => $version, 'user_id' => $user->id, 'contract_id' => $contract,
            'accepted_at' => now(), 'ip_address' => $ip,
            'name_search' => mb_strtolower(ContractText::fullName($name)),
            ...$name,
        ]);
    }
}
