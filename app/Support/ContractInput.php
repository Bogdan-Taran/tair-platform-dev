<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ContractInput
{
    public const PHONE = 'regex:/^\+[1-9][0-9]{9,14}$/D';

    public static function nameRules(): array
    {
        return ['required', 'string', 'max:182', 'regex:/^\p{L}+(?:[-’\x27]\p{L}+)*(?: \p{L}+(?:[-’\x27]\p{L}+)*){1,2}$/uD', function (string $attribute, string $value, \Closure $fail): void {
            foreach (explode(' ', $value) as $part) {
                if (mb_strlen($part) > 60) {
                    $fail('Каждая часть ФИО должна содержать не более 60 символов.');

                    return;
                }
            }
        }];
    }

    public static function name(string $fullName): array
    {
        [$lastname, $firstname, $patronymic] = array_pad(explode(' ', $fullName, 3), 3, '');

        return compact('lastname', 'firstname', 'patronymic');
    }

    public static function normalize(Request $request): void
    {
        foreach (['full_name', 'child_name'] as $field) {
            if (is_string($request->input($field))) {
                $request->merge([$field => preg_replace('/\s+/u', ' ', trim($request->input($field)))]);
            }
        }
        foreach (['birth_date', 'child_birth_date', 'passport_issued_at'] as $field) {
            $value = $request->input($field);
            if (is_string($value) && preg_match('/^(\d{2})\.(\d{2})\.(\d{4})$/D', $value, $date)) {
                $request->merge([$field => "$date[3]-$date[2]-$date[1]"]);
            }
        }
        if (is_string($request->input('email'))) {
            $request->merge(['email' => mb_strtolower($request->input('email'))]);
        }
        $phone = $request->input('phone');
        if (is_string($phone) && preg_match('/^\+?[\d\s()-]+$/D', $phone)) {
            $request->merge(['phone' => PhoneNumber::normalize($phone)]);
        }
        if (is_string($request->input('passport_series'))) {
            $request->merge(['passport_series' => str_replace(' ', '', $request->input('passport_series'))]);
        }
    }

    public static function contactRules(?User $user = null): array
    {
        return [
            'email' => ['bail', 'required', 'string', 'email:rfc', 'max:254', Rule::unique('users')->ignore($user?->id)],
            'phone' => ['bail', 'required', 'string', self::PHONE, Rule::unique('users')->ignore($user?->id)],
        ];
    }

    public static function passwordRules(): array
    {
        return ['bail', 'required', 'string', 'max:64', 'confirmed', Password::min(8)->letters()->numbers(),
            function (string $attribute, string $value, \Closure $fail): void {
                if (strlen($value) > 72 || str_contains($value, chr(0))) {
                    $fail('Введите более короткий пароль или используйте однобайтовые символы.');
                }
            },
        ];
    }

    public static function validate(Request $request, array $rules): array
    {
        return Validator::make($request->all(), $rules, [
            'required' => 'Заполните поле «:attribute».',
            'email' => 'Введите корректный адрес электронной почты.',
            'email.unique' => 'Этот адрес уже используется.',
            'phone.unique' => 'Этот номер телефона уже используется.',
            'phone.regex' => 'Введите номер телефона с кодом страны.',
            'full_name.regex' => 'Введите фамилию, имя и отчество при наличии. Используйте буквы.',
            'child_name.regex' => 'Введите фамилию, имя и отчество ребёнка при наличии.',
            'date_format' => 'Укажите дату в формате ДД.ММ.ГГГГ.',
            'date' => 'Укажите корректную дату.',
            'before_or_equal' => 'Проверьте указанную дату.',
            'birth_date.before_or_equal' => 'Подписант должен быть совершеннолетним.',
            'after_or_equal' => 'Проверьте указанную дату.',
            'child_birth_date.after' => 'Укажите дату рождения несовершеннолетнего ребёнка.',
            'required_if' => 'Заполните поле «:attribute».',
            'accepted' => 'Поставьте отметку, чтобы продолжить.',
            'confirmed' => 'Пароли не совпадают.',
            'password.min' => 'Пароль должен содержать не менее 8 символов.',
            'password.letters' => 'Добавьте в пароль хотя бы одну букву.',
            'password.numbers' => 'Добавьте в пароль хотя бы одну цифру.',
            'max.string' => 'Допустимо не более :max символов.',
            'min.numeric' => 'Укажите число не меньше :min.',
            'max.numeric' => 'Укажите число не больше :max.',
            'integer' => 'Укажите целое число.',
            'digits' => 'Введите ровно :digits цифр.',
            'passport_series.regex' => 'Введите четыре цифры серии паспорта.',
            'passport_number.regex' => 'Введите шесть цифр номера паспорта.',
            'in' => 'Выберите один из предложенных вариантов.',
        ], [
            'identifier' => 'Телефон или электронная почта', 'email' => 'Электронная почта', 'phone' => 'Телефон',
            'full_name' => 'ФИО', 'birth_date' => 'Дата рождения', 'password' => 'Пароль',
            'child_name' => 'ФИО ребёнка', 'child_birth_date' => 'Дата рождения ребёнка', 'signs_for' => 'За кого вы подписываете',
            'passport_series' => 'Серия паспорта', 'passport_number' => 'Номер паспорта', 'passport_issued_at' => 'Дата выдачи',
            'passport_issued_by' => 'Кем выдан паспорт', 'address' => 'Адрес', 'code' => 'Код из письма',
            'body' => 'Текст документа', 'name' => 'Название договора', 'numbering_rule' => 'Правило нумерации',
            'version_no' => 'Версия', 'validity_days' => 'Срок действия',
        ])->validate();
    }
}
