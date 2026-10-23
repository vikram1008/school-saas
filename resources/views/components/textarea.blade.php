@props([
    'name',
    'label' => null,
    'rows' => 3,
    'value' => null,
    'placeholder' => null,
    'required' => false,
    'disabled' => false,
    'readonly' => false,
    'helper' => null,
    'id' => null,
])

@php
    $errors = $errors ?? new \Illuminate\Support\ViewErrorBag();
    $textareaId = $id ?? $name;
    $hasError = $errors->has($name);
    $textValue = old($name, $value ?? $slot);

    $classes = 'form-control';
    if ($hasError) {
        $classes .= ' is-invalid';
    }
@endphp

<div class="mb-3">
    @if ($label)
        <label for="{{ $textareaId }}" class="form-label app-form-label">
            {{ $label }}
            @if ($required)
                <span class="required-mark">*</span>
            @endif
        </label>
    @endif

    <textarea id="{{ $textareaId }}"
              name="{{ $name }}"
              rows="{{ $rows }}"
              placeholder="{{ $placeholder }}"
              {{ $required ? 'required' : '' }}
              {{ $disabled ? 'disabled' : '' }}
              {{ $readonly ? 'readonly' : '' }}
              {{ $attributes->merge(['class' => $classes]) }}>{{ $textValue }}</textarea>

    @if ($hasError)
        <div class="invalid-feedback d-block">
            {{ $errors->first($name) }}
        </div>
    @elseif ($helper)
        <small class="form-text text-muted">{{ $helper }}</small>
    @endif
</div>
