@props(['name'])
<div class="ct-check">
    <label><input type="checkbox" name="{{ $name }}" value="1" @checked(old($name)) @if($errors->has($name)) aria-invalid="true" @endif>
        <span>{{ $slot }}</span>
    </label>
    @error($name)<span class="ct-error">{{ $message }}</span>@enderror
</div>
