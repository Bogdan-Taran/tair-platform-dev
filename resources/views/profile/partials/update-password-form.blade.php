<section><h2>Изменение пароля</h2><form method="post" action="{{ route('password.update') }}">@csrf @method('put')
<p>Пароль должен содержать не менее 8 символов, хотя бы одну букву и одну цифру.</p>
@foreach(['current_password'=>'Текущий пароль','password'=>'Новый пароль','password_confirmation'=>'Повторите новый пароль'] as $field=>$label)<label for="password-{{ $field }}">{{ $label }}</label><input id="password-{{ $field }}" type="password" name="{{ $field }}" autocomplete="{{ $field==='current_password'?'current-password':'new-password' }}" required><x-input-error :messages="$errors->updatePassword->get($field)" />@endforeach
<button>Изменить пароль</button>@if(session('status')==='password-updated')<p>Пароль изменён.</p>@endif</form></section>
