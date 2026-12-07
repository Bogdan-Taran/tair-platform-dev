<div class="auth-field code-field">
    <label for="{{ $id }}">Код из письма</label>
    <div class="code-box" data-code-box>
        <input id="{{ $id }}" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6"
               aria-describedby="{{ $id }}-error" @if($errors->has('code')) aria-invalid="true" @endif>
        <div class="code-digits" aria-hidden="true">@for($position = 0; $position < 6; $position++)<span>—</span>@endfor</div>
    </div>
    @error('code')<span class="auth-field-error" id="{{ $id }}-error">{{ $message }}</span>@enderror
</div>
