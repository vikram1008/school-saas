@props([
    'name',
    'label',
    'value' => '1',
    'checked' => false,
    'isSwitch' => false,
    'disabled' => false,
    'helper' => null,
    'id' => null,
])

@php
    $errors = $errors ?? new \Illuminate\Support\ViewErrorBag();
    $checkId = $id ?? $name;
    $isChecked = old($name, $checked);
    $wrapperClass = $isSwitch ? 'form-check form-switch' : 'form-check';
@endphp

<div class="{{ $wrapperClass }} mb-3">
    <input type="checkbox"
           class="form-check-input @error($name) is-invalid @enderror"
           id="{{ $checkId }}"
           name="{{ $name }}"
           value="{{ $value }}"
           {{ $isChecked ? 'checked' : '' }}
           {{ $disabled ? 'disabled' : '' }}
           {{ $attributes }} />

    <label class="form-check-label" for="{{ $checkId }}">
        {{ $label }}
    </label>

    @error($name)
        <div class="invalid-feedback d-block">
            {{ $message }}
        </div>
    @enderror

    @if ($helper && !$errors->has($name))
        <small class="form-text text-muted d-block">{{ $helper }}</small>
    @endif
</div>
