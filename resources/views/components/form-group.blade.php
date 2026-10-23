@props([
    'name' => null,
    'label' => null,
    'required' => false,
    'helper' => null,
    'id' => null,
])

@php
    $errors = $errors ?? new \Illuminate\Support\ViewErrorBag();
@endphp

<div {{ $attributes->merge(['class' => 'mb-3']) }}>
    @if ($label)
        <label @if($id || $name) for="{{ $id ?? $name }}" @endif class="form-label app-form-label">
            {{ $label }}
            @if ($required)
                <span class="required-mark">*</span>
            @endif
        </label>
    @endif

    {{ $slot }}

    @if ($name && $errors->has($name))
        <div class="invalid-feedback d-block">
            {{ $errors->first($name) }}
        </div>
    @elseif ($helper)
        <small class="form-text text-muted">{{ $helper }}</small>
    @endif
</div>
