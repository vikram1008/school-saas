<script>
window.FeeFormHelpers = window.FeeFormHelpers || (function () {
    let extraRowCounter = 0;

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text == null ? '' : String(text);
        return div.innerHTML;
    }

    function formatInr(amount) {
        return '₹' + amount.toLocaleString('en-IN', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });
    }

    function createExtraItemRow(feeHeadsData, initial, onChanged) {
        const idx = extraRowCounter++;
        const tr = document.createElement('tr');
        tr.className = 'extra-item-row';

        const selectedHeadId = initial?.fee_head_id ? String(initial.fee_head_id) : '';
        const initialName = initial?.item_name || '';
        const initialPeriod = initial?.period_label || '';
        const initialAmount = initial?.amount || '';
        const isCustomMode = !selectedHeadId && initialName !== '';

        let optionsHtml = '<option value="">-- Select Fee Head --</option>';
        feeHeadsData.forEach(head => {
            const selected = selectedHeadId === String(head.id) ? 'selected' : '';
            optionsHtml += `<option value="${head.id}" ${selected}>${escapeHtml(head.name)}</option>`;
        });
        optionsHtml += `<option value="__custom__" ${isCustomMode ? 'selected' : ''}>Other / Custom Fee (e.g. Caution Money)</option>`;

        tr.innerHTML = `
            <td>
                <input type="hidden" name="extra_items[${idx}][fee_head_id]" class="extra-head-id-input" value="${escapeHtml(selectedHeadId)}">
                <select class="form-select form-select-sm extra-head-select">
                    ${optionsHtml}
                </select>
                <input type="text"
                       name="extra_items[${idx}][item_name]"
                       class="form-control form-control-sm mt-1 extra-name-input"
                       placeholder="Enter fee name (e.g. Caution Money)"
                       value="${escapeHtml(initialName)}"
                       style="${isCustomMode ? '' : 'display:none;'}">
            </td>
            <td>
                <input type="text"
                       name="extra_items[${idx}][period_label]"
                       class="form-control form-control-sm extra-period-input"
                       placeholder="One Time / Month"
                       value="${escapeHtml(initialPeriod)}">
            </td>
            <td>
                <input type="number"
                       name="extra_items[${idx}][amount]"
                       class="form-control form-control-sm text-end extra-amount-input"
                       min="0.01"
                       step="0.01"
                       placeholder="0.00"
                       value="${escapeHtml(String(initialAmount))}">
            </td>
            <td class="text-center">
                <button type="button"
                        class="btn btn-sm btn-icon btn-outline-danger remove-extra-row"
                        title="Remove row">
                    <i class="icon-base ti tabler-x"></i>
                </button>
            </td>
        `;

        const selectEl = tr.querySelector('.extra-head-select');
        const hiddenHeadId = tr.querySelector('.extra-head-id-input');
        const nameInput = tr.querySelector('.extra-name-input');
        const periodInput = tr.querySelector('.extra-period-input');
        const amountInput = tr.querySelector('.extra-amount-input');
        const removeBtn = tr.querySelector('.remove-extra-row');

        selectEl.addEventListener('change', function () {
            const val = this.value;
            if (val === '__custom__') {
                hiddenHeadId.value = '';
                nameInput.style.display = 'block';
                nameInput.focus();
            } else if (val === '') {
                hiddenHeadId.value = '';
                nameInput.style.display = 'none';
                nameInput.value = '';
            } else {
                hiddenHeadId.value = val;
                nameInput.style.display = 'none';
                nameInput.value = '';

                const head = feeHeadsData.find(h => String(h.id) === val);
                if (head) {
                    if ((!periodInput.value.trim() || periodInput.dataset.autoFilled === '1') && head.default_period) {
                        periodInput.value = head.default_period;
                        periodInput.dataset.autoFilled = '1';
                    }
                    if (!amountInput.value || amountInput.dataset.autoFilled === '1') {
                        if (head.default_amount !== null) {
                            amountInput.value = Number(head.default_amount).toFixed(2);
                            amountInput.dataset.autoFilled = '1';
                        } else if (amountInput.dataset.autoFilled === '1') {
                            amountInput.value = '';
                            delete amountInput.dataset.autoFilled;
                        }
                    }
                }
            }
            onChanged();
        });

        periodInput.addEventListener('input', function () {
            delete this.dataset.autoFilled;
        });

        amountInput.addEventListener('input', function () {
            delete this.dataset.autoFilled;
            onChanged();
        });

        nameInput.addEventListener('input', onChanged);

        removeBtn.addEventListener('click', function () {
            tr.remove();
            onChanged();
        });

        return tr;
    }

    function initDatePicker(selector) {
        const el = document.querySelector(selector);
        if (!el || typeof flatpickr === 'undefined') {
            return;
        }
        flatpickr(selector, {
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'd M Y',
            defaultDate: el.value || 'today',
            maxDate: 'today',
            allowInput: false,
        });
    }

    return {
        escapeHtml: escapeHtml,
        formatInr: formatInr,
        createExtraItemRow: createExtraItemRow,
        initDatePicker: initDatePicker,
    };
})();
</script>
