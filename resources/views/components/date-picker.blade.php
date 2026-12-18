@props([
    'name',
    'label' => null,
    'value' => null,
    'placeholder' => 'Select date',
    'required' => false,
    'disabled' => false,
    'clearable' => true,
    'defaultToday' => false,
    'altFormat' => 'd M Y',
    'dateFormat' => 'Y-m-d',
    'maxDate' => null,
    'minDate' => null,
    'helper' => null,
    'id' => null,
    'wrapperClass' => 'mb-0',
])

@php
    $errors = $errors ?? new \Illuminate\Support\ViewErrorBag();
    $inputId = $id ?? preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $name);
    $hasError = $errors->has($name);
    $inputValue = old($name, $value);
    if (($inputValue === null || $inputValue === '') && $defaultToday) {
        $inputValue = today()->toDateString();
    }

    $inputClasses = 'form-control js-date-picker flatpickr-input app-has-icon-start';
    if ($clearable && ! $disabled) {
        $inputClasses .= ' app-has-icon-end';
    }
    if ($hasError) {
        $inputClasses .= ' is-invalid';
    }
@endphp

<div class="{{ $wrapperClass }}">
    @if ($label)
        <label for="{{ $inputId }}" class="form-label app-form-label">
            {{ $label }}
            @if ($required)
                <span class="required-mark">*</span>
            @endif
        </label>
    @endif

    <div class="app-input-icon-wrap">
        <span class="app-input-icon app-input-icon-start">
            <i class="ti tabler-calendar"></i>
        </span>

        <input type="text"
               id="{{ $inputId }}"
               name="{{ $name }}"
               value="{{ $inputValue }}"
               placeholder="{{ $placeholder }}"
               data-date-format="{{ $dateFormat }}"
               data-alt-format="{{ $altFormat }}"
               @if($maxDate) data-max-date="{{ $maxDate }}" @endif
               @if($minDate) data-min-date="{{ $minDate }}" @endif
               autocomplete="off"
               {{ $required ? 'required' : '' }}
               {{ $disabled ? 'disabled' : '' }}
               {{ $attributes->merge(['class' => $inputClasses]) }} />

        @if ($clearable && ! $disabled)
            <button type="button"
                    class="app-input-icon app-input-icon-end js-date-clear {{ filled($inputValue) ? '' : 'd-none' }}"
                    data-target="{{ $inputId }}"
                    aria-label="Clear date"
                    title="Clear date"
                    style="pointer-events: auto; border: 0; background: transparent; padding: 0; line-height: 1; cursor: pointer; z-index: 5;">
                <i class="ti tabler-x" style="font-size: 0.95rem;"></i>
            </button>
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

@pushOnce('scripts')
<script>
(function () {
    const initDatePickers = function () {
        if (typeof flatpickr !== 'function') {
            return;
        }

        document.querySelectorAll('.js-date-picker').forEach(function (el) {
            if (el._flatpickr) {
                return;
            }

            const clearBtn = document.querySelector('.js-date-clear[data-target="' + el.id + '"]');
            const syncClearVisibility = function (val) {
                if (!clearBtn) {
                    return;
                }
                if (val && String(val).trim() !== '') {
                    clearBtn.classList.remove('d-none');
                } else {
                    clearBtn.classList.add('d-none');
                }
            };

            const altClasses = el.className
                .split(/\s+/)
                .filter(function (c) {
                    return c && c !== 'js-date-picker';
                })
                .join(' ');

            const inModal = Boolean(el.closest('.modal'));

            const fp = flatpickr(el, {
                dateFormat: el.dataset.dateFormat || 'Y-m-d',
                altInput: true,
                altFormat: el.dataset.altFormat || 'd M Y',
                altInputClass: altClasses,
                defaultDate: el.value || null,
                maxDate: el.dataset.maxDate || null,
                minDate: el.dataset.minDate || null,
                allowInput: true,
                static: inModal,
                onChange: function (_selectedDates, dateStr) {
                    syncClearVisibility(dateStr);
                },
                onValueUpdate: function (_selectedDates, dateStr) {
                    syncClearVisibility(dateStr);
                },
            });

            if (fp.altInput) {
                fp.altInput.placeholder = el.placeholder || 'Select date';
                fp.altInput.autocomplete = 'off';
            }

            if (clearBtn) {
                clearBtn.addEventListener('click', function () {
                    fp.clear();
                    syncClearVisibility('');
                });
            }
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDatePickers);
    } else {
        initDatePickers();
    }

    window.addEventListener('load', initDatePickers);
    document.addEventListener('shown.bs.modal', initDatePickers);
})();
</script>
@endPushOnce
