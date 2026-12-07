<?php

namespace App\Support;

use App\Models\Contract;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class ContractText
{
    public const VARIABLES = [
        'номер_договора' => 'Номер договора',
        'дата_подписания' => 'Дата подписания',
        'действует_до' => 'Действует до',
        'версия' => 'Версия договора',
        'фио_подписанта' => 'ФИО подписанта',
        'дата_рождения_подписанта' => 'Дата рождения подписанта',
        'почта_подписанта' => 'Почта подписанта',
        'телефон_подписанта' => 'Телефон подписанта',
        'серия_паспорта' => 'Серия паспорта',
        'номер_паспорта' => 'Номер паспорта',
        'кем_выдан_паспорт' => 'Кем выдан паспорт',
        'дата_выдачи_паспорта' => 'Дата выдачи паспорта',
        'адрес_подписанта' => 'Адрес подписанта',
        'фио_спортсмена' => 'ФИО спортсмена',
        'дата_рождения_спортсмена' => 'Дата рождения спортсмена',
        'фио_ребенка' => 'ФИО ребёнка',
        'дата_рождения_ребенка' => 'Дата рождения ребёнка',
    ];

    public const PRIVATE_FIELDS = [
        'signer_birthdate', 'signer_email', 'signer_phone', 'passport_series', 'passport_number', 'passport_issued_at',
        'passport_issued_by', 'address', 'child_birthdate', 'ip_address',
    ];

    public static function details(Contract $contract): array
    {
        $data = (array) DB::table('contract_details')->where('contract_id', $contract->id)->first();
        foreach (self::PRIVATE_FIELDS as $field) {
            if (isset($data[$field])) {
                $data[$field] = Crypt::decryptString($data[$field]);
            }
        }

        return $data;
    }

    public static function saveDetails(Contract $contract, array $data): void
    {
        $data['signer_search'] = mb_strtolower(self::fullName($data, 'signer_'));
        $data['athlete_search'] = mb_strtolower(self::fullName($data, 'child_') ?: self::fullName($data, 'signer_'));
        foreach (self::PRIVATE_FIELDS as $field) {
            if (isset($data[$field])) {
                $data[$field] = Crypt::encryptString($data[$field]);
            }
        }
        DB::table('contract_details')->insert(['contract_id' => $contract->id, ...$data]);
    }

    public static function fill(string $body, array $data = []): string
    {
        $values = [];
        foreach (self::VARIABLES as $field => $label) {
            $values['{{'.$field.'}}'] = $data[$field] ?? '['.$label.']';
        }

        return strtr($body, $values);
    }

    public static function fullName(array|object $data, string $prefix = ''): string
    {
        $data = (array) $data;
        $parts = array_map(fn (string $part) => $data[$prefix.$part] ?? '', ['lastname', 'firstname', 'patronymic']);

        return trim(implode(' ', $parts));
    }

    public static function date(?string $date): string
    {
        return $date ? date('d.m.Y', strtotime($date)) : '—';
    }

    public static function values(Contract $contract, array $data, object $version): array
    {
        $signer = self::fullName($data, 'signer_');
        $child = self::fullName($data, 'child_');
        $childBirth = self::date($data['child_birthdate']);
        $birth = self::date($data['signer_birthdate']);

        return [
            'номер_договора' => $contract->contract_no ?? 'Присваивается при подписании',
            'дата_подписания' => $contract->signed_at?->format('d.m.Y') ?? 'Проставляется при подписании',
            'действует_до' => $contract->expires_at?->format('d.m.Y') ?? 'Определяется при подписании',
            'версия' => $version->version_no,
            'фио_подписанта' => $signer,
            'дата_рождения_подписанта' => $birth,
            'почта_подписанта' => $data['signer_email'],
            'телефон_подписанта' => $data['signer_phone'],
            'серия_паспорта' => $data['passport_series'],
            'номер_паспорта' => $data['passport_number'],
            'кем_выдан_паспорт' => $data['passport_issued_by'],
            'дата_выдачи_паспорта' => self::date($data['passport_issued_at']),
            'адрес_подписанта' => $data['address'],
            'фио_спортсмена' => $child ?: $signer,
            'дата_рождения_спортсмена' => $child ? $childBirth : $birth,
            'фио_ребенка' => $child ?: '—',
            'дата_рождения_ребенка' => $childBirth,
        ];
    }
}
