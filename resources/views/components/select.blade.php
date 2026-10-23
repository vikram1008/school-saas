@props([
    'name',
    'label' => null,
    'options' => [],
    'selected' => null,
    'placeholder' => null,
    'required' => false,
    'disabled' => false,
    'helper' => null,
    'id' => null,
])

@php
    $errors = $errors ?? new \Illuminate\Support\ViewErrorBag();
    $selectId = $id ?? $name;
    $hasError = $errors->has($name);
    $currentValue = old($name, $selected);

    $selectClasses = 'form-select';
    if ($hasError) {
        $selectClasses .= ' is-invalid';
    }
@endphp

<div class="mb-3">
    @if ($label)
        <label for="{{ $selectId }}" class="form-label app-form-label">
            {{ $label }}
            @if ($required)
                <span class="required-mark">*</span>
            @endif
        </label>
    @endif

    <select id="{{ $selectId }}"
            name="{{ $name }}"
            {{ $required ? 'required' : '' }}
            {{ $disabled ? 'disabled' : '' }}
            {{ $attributes->merge(['class' => $selectClasses]) }}>
        @if ($placeholder)
            <option value="" {{ is_null($currentValue) || $currentValue === '' ? 'selected' : '' }}>
                {{ $placeholder }}
            </option>
        @endif

        @if (!empty($options))
            @foreach ($options as $optValue => $optLabel)
                <option value="{{ $optValue }}" {{ (string)$currentValue === (string)$optValue ? 'selected' : '' }}>
                    {{ $optLabel }}
                </option>
            @endforeach
        @endif

        {{ $slot }}
    </select>

    @if ($hasError)
        <div class="invalid-feedback d-block">
            {{ $errors->first($name) }}
        </div>
    @elseif ($helper)
        <small class="form-text text-muted">{{ $helper }}</small>
    @endif
</div>
