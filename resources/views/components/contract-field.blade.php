@props(['name', 'label', 'type' => 'text', 'value' => '', 'hint' => null, 'wide' => false, 'id' => null, 'useOld' => true])
@php($id ??= $name)
<div @class(['ct-field', 'ct-wide' => $wide])>
    <label for="{{ $id }}">{{ $label }}</label>
    @if($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" {{ $attributes }} @if($errors->has($name)) aria-invalid="true" @endif
                  aria-describedby="{{ $id }}-message">{{ $useOld ? old($name, $value) : $value }}</textarea>
    @else
        <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" value="{{ $useOld ? old($name, $value) : $value }}"
               {{ $attributes }} @if($errors->has($name)) aria-invalid="true" @endif aria-describedby="{{ $id }}-message">
    @endif
    <div id="{{ $id }}-message">
        @error($name)<span class="ct-error">{{ $message }}</span>@enderror
        @if($hint)<small>{{ $hint }}</small>@endif
    </div>
</div>
