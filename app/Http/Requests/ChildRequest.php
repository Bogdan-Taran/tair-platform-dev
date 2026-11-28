<?php

namespace App\Http\Requests;

use App\Models\Child;
use Illuminate\Foundation\Http\FormRequest;

class ChildRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $rules = [
            'firstname' => ['required', 'string', 'max:255'], 'lastname' => ['required', 'string', 'max:255'],
            'patronymic' => ['nullable', 'string', 'max:255'], 'birthdate' => ['required', 'date_format:Y-m-d', 'before:today', 'after:'.Child::majorityCutoff()],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
        ];
        if ($this->isMethod('post')) {
            $rules['representation_confirmed'] = ['accepted'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return ['required' => 'Заполните поле :attribute.', 'branch_id.exists' => 'Выберите существующий филиал.', 'birthdate.before' => 'Дата рождения должна быть в прошлом.',
            'birthdate.after' => 'Для совершеннолетнего спортсмена нужен собственный аккаунт.',
            'representation_confirmed.accepted' => 'Подтвердите, что вы законный представитель ребёнка.'];
    }
}
