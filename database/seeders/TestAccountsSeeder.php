<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TestAccountsSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        DB::transaction(function (): void {
            User::query()->firstOrCreate(['email' => 'admin@tair.test'], [
                'phone' => '+12025550101',
                'firstname' => 'Алексей',
                'lastname' => 'Волков',
                'patronymic' => 'Игоревич',
                'role_id' => User::ADMIN,
                'email_verified_at' => now(),
            ]);

            User::query()->firstOrCreate(['email' => 'athlete@tair.test'], [
                'phone' => '+12025550102',
                'firstname' => 'Иван',
                'lastname' => 'Орлов',
                'patronymic' => 'Андреевич',
                'birth_date' => '1998-06-14',
                'role_id' => User::CLIENT,
                'email_verified_at' => now(),
            ]);

            $parent = User::query()->firstOrCreate(['email' => 'parent@tair.test'], [
                'phone' => '+12025550103',
                'firstname' => 'Мария',
                'lastname' => 'Лебедева',
                'patronymic' => 'Сергеевна',
                'birth_date' => '1990-04-20',
                'role_id' => User::CLIENT,
                'email_verified_at' => now(),
            ]);

            $parent->children()->firstOrCreate([
                'firstname' => 'Анна',
                'lastname' => 'Лебедева',
                'patronymic' => 'Ивановна',
            ], ['birth_date' => now()->subYears(9)->toDateString()]);
        }, 3);
    }
}
