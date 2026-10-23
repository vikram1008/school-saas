@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => null,
    'placeholder' => null,
    'icon' => null,
    'iconPosition' => 'start',
    'required' => false,
    'disabled' => false,
    'readonly' => false,
    'helper' => null,
    'id' => null,
])

@php
    $errors = $errors ?? new \Illuminate\Support\ViewErrorBag();
    $inputId = $id ?? $name;
    $hasError = $errors->has($name);
    $inputValue = old($name, $value);

    $inputClasses = 'form-control';
    if ($hasError) {
        $inputClasses .= ' is-invalid';
    }
    if ($icon) {
        $inputClasses .= $iconPosition === 'start' ? ' app-has-icon-start' : ' app-has-icon-end';
    }
@endphp

<div class="mb-3">
    @if ($label)
        <label for="{{ $inputId }}" class="form-label app-form-label">
            {{ $label }}
            @if ($required)
                <span class="required-mark">*</span>
            @endif
        </label>
    @endif

    <div class="{{ $icon ? 'app-input-icon-wrap' : '' }}">
        @if ($icon && $iconPosition === 'start')
            <span class="app-input-icon app-input-icon-start">
                <i class="ti tabler-{{ $icon }}"></i>
            </span>
        @endif

        <input type="{{ $type }}"
               id="{{ $inputId }}"
               name="{{ $name }}"
               value="{{ $inputValue }}"
               placeholder="{{ $placeholder }}"
               {{ $required ? 'required' : '' }}
               {{ $disabled ? 'disabled' : '' }}
               {{ $readonly ? 'readonly' : '' }}
               {{ $attributes->merge(['class' => $inputClasses]) }} />

        @if ($icon && $iconPosition === 'end')
            <span class="app-input-icon app-input-icon-end">
                <i class="ti tabler-{{ $icon }}"></i>
            </span>
        @endif
    </div>

    @if ($hasError)
        <div class="invalid-feedback d-block">
            {{ $errors->first($name) }}
        </div>
    @elseif ($helper)
        <small class="form-text text-muted">{{ $helper }}</small>
    @endif
</div>
