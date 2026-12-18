<script>
window.initTransportDataTable = window.initTransportDataTable || function (tableEl, options = {}) {
    if (!tableEl || typeof window.DataTable === 'undefined') {
        return null;
    }

    const pageLength = Number(options.pageLength || 15);
    const baseMenu = Array.isArray(options.lengthMenu) ? [...options.lengthMenu] : [10, 15, 25, 50, 100];
    if (!baseMenu.includes(pageLength)) {
        baseMenu.push(pageLength);
        baseMenu.sort((a, b) => a - b);
    }

    const lengthChange = options.lengthChange !== false;
    const inlineCard = Boolean(options.inlineCard);

    const layout = options.layout || {
        topStart: lengthChange ? {
            rowClass: inlineCard
                ? 'row mx-0 my-0 pb-3 justify-content-between align-items-center border-bottom'
                : 'row mx-0 px-3 pt-3 pb-2 my-0 justify-content-between align-items-center border-bottom',
            features: [{
                pageLength: {
                    menu: baseMenu,
                    text: 'Show _MENU_ entries'
                }
            }]
        } : {
            rowClass: inlineCard
                ? 'row mx-0 my-0 pb-3 justify-content-between align-items-center border-bottom'
                : 'row mx-0 px-3 pt-3 pb-2 my-0 justify-content-between align-items-center border-bottom',
            features: []
        },
        topEnd: {
            search: {
                placeholder: (options.language && options.language.searchPlaceholder) ? options.language.searchPlaceholder : 'Search...'
            }
        },
        bottomStart: {
            rowClass: inlineCard
                ? 'row mx-0 pt-3 justify-content-between align-items-center'
                : 'row mx-0 px-3 pt-2 pb-3 justify-content-between align-items-center',
            features: ['info']
        },
        bottomEnd: 'paging'
    };

    const userInit = options.initComplete;
    const config = Object.assign({}, options, {
        pageLength,
        lengthMenu: baseMenu,
        layout,
        language: Object.assign({}, options.language || {}, {
            paginate: Object.assign({
                next: '<i class="icon-base ti tabler-chevron-right scaleX-n1-rtl icon-18px"></i>',
                previous: '<i class="icon-base ti tabler-chevron-left scaleX-n1-rtl icon-18px"></i>',
                first: '<i class="icon-base ti tabler-chevrons-left scaleX-n1-rtl icon-18px"></i>',
                last: '<i class="icon-base ti tabler-chevrons-right scaleX-n1-rtl icon-18px"></i>'
            }, options.language?.paginate || {})
        }),
        initComplete: function (...args) {
            const container = tableEl.closest('.dt-container');
            if (container) {
                [
                    { selector: '.dt-search .form-control', classToRemove: 'form-control-sm', classToAdd: 'ms-sm-2' },
                    { selector: '.dt-length .form-select', classToRemove: 'form-select-sm' },
                    { selector: '.dt-layout-table', classToRemove: 'row mt-2' },
                    { selector: '.dt-layout-end', classToAdd: 'mt-0' },
                    { selector: '.dt-layout-start', classToAdd: 'mt-0' },
                    { selector: '.dt-layout-full', classToRemove: 'col-md col-12' }
                ].forEach(({ selector, classToRemove, classToAdd }) => {
                    container.querySelectorAll(selector).forEach((el) => {
                        if (classToRemove) {
                            classToRemove.split(' ').forEach((c) => c && el.classList.remove(c));
                        }
                        if (classToAdd) {
                            classToAdd.split(' ').forEach((c) => c && el.classList.add(c));
                        }
                    });
                });

                const lengthSelect = container.querySelector('.dt-length select.form-select');
                if (lengthSelect) {
                    lengthSelect.value = String(pageLength);
                }
            }

            if (typeof userInit === 'function') {
                userInit.apply(this, args);
            }
        }
    });

    delete config.inlineCard;

    return new window.DataTable(tableEl, config);
};

window.attachTransportModalValidation = window.attachTransportModalValidation || function (formEl, customCheck) {
    if (!formEl || formEl.dataset.trValidationBound === '1') {
        return;
    }
    formEl.dataset.trValidationBound = '1';
    formEl.setAttribute('novalidate', 'novalidate');

    formEl.addEventListener('submit', (e) => {
        let valid = formEl.checkValidity();
        let customMsg = null;

        if (typeof customCheck === 'function') {
            const res = customCheck(formEl);
            if (res === false) {
                valid = false;
            } else if (typeof res === 'string' && res.trim() !== '') {
                valid = false;
                customMsg = res;
            }
        }

        if (!valid) {
            e.preventDefault();
            e.stopPropagation();
            formEl.classList.add('was-validated');

            const errorBox = formEl.querySelector('.js-modal-validation-error');
            if (errorBox) {
                errorBox.textContent = customMsg || 'Please fill in all required fields highlighted below before saving.';
                errorBox.classList.remove('d-none');
            }

            const firstInvalid = formEl.querySelector('.is-invalid, :invalid');
            if (firstInvalid && typeof firstInvalid.focus === 'function') {
                firstInvalid.focus();
            }
            return false;
        }

        const errorBox = formEl.querySelector('.js-modal-validation-error');
        if (errorBox) {
            errorBox.classList.add('d-none');
        }
        return true;
    });
};
</script>
