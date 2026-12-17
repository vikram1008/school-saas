<script>
document.addEventListener('DOMContentLoaded', () => {
    const schoolName = @json(tenant('school_name') ?? config('app.name'));
    const themes = @json($themes);

    // ── DataTable with Expandable Control ────────────────────────────────
    const tableEl = document.getElementById('bannersTable');
    if (tableEl && typeof window.DataTable !== 'undefined') {
        const escapeHtml = (value) => {
            if (value === null || value === undefined) return '';
            return String(value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        };

        const tableTitle = document.createElement('h5');
        tableTitle.classList.add('card-title', 'mb-0', 'text-md-start', 'text-center', 'pb-md-0', 'pb-2');
        tableTitle.innerHTML = @json(__('banners.table.title')) + ' <span class="badge bg-label-primary ms-1">' + @json($banners->count()) + '</span>';

        const emptyStateHtml = `
            <div class="text-center py-5">
                <span class="avatar avatar-lg bg-label-primary rounded-circle mb-3 d-inline-flex align-items-center justify-content-center">
                    <i class="ti tabler-sparkles fs-2"></i>
                </span>
                <h6 class="fw-bold mb-1">${escapeHtml(@json(__('banners.table.empty_title')))}</h6>
                <p class="text-muted small mb-0">${escapeHtml(@json(__('banners.table.empty_desc')))}</p>
            </div>
        `;

        new window.DataTable(tableEl, {
            order: [[8, 'desc']],
            pageLength: 15,
            lengthMenu: [10, 15, 25, 50],
            columnDefs: [
                { targets: 0, className: 'control', orderable: false, searchable: false, responsivePriority: 1 },
                { targets: 1, responsivePriority: 1 },
                { targets: 2, responsivePriority: 3 },
                { targets: 3, responsivePriority: 4 },
                { targets: 4, responsivePriority: 5 },
                { targets: 5, responsivePriority: 2 },
                { targets: 6, visible: false },
                { targets: 7, visible: false },
                { targets: 8, visible: false },
                { targets: 9, visible: false },
                { targets: 10, orderable: false, searchable: false, responsivePriority: 2 }
            ],
            layout: {
                top2Start: {
                    rowClass: 'row card-header flex-column flex-md-row border-bottom mx-0 px-3 py-3',
                    features: [tableTitle]
                },
                topStart: {
                    rowClass: 'row mx-0 px-3 my-0 justify-content-between border-bottom',
                    features: [
                        {
                            pageLength: {
                                menu: [10, 15, 25, 50],
                                text: @json(__('banners.table.show_entries'))
                            }
                        }
                    ]
                },
                topEnd: {
                    search: {
                        placeholder: @json(__('banners.table.quick_search'))
                    }
                },
                bottomStart: {
                    rowClass: 'row mx-3 justify-content-between',
                    features: ['info']
                },
                bottomEnd: 'paging'
            },
            language: {
                emptyTable: emptyStateHtml,
                zeroRecords: emptyStateHtml,
                paginate: {
                    next: '<i class="icon-base ti tabler-chevron-right scaleX-n1-rtl icon-18px"></i>',
                    previous: '<i class="icon-base ti tabler-chevron-left scaleX-n1-rtl icon-18px"></i>',
                    first: '<i class="icon-base ti tabler-chevrons-left scaleX-n1-rtl icon-18px"></i>',
                    last: '<i class="icon-base ti tabler-chevrons-right scaleX-n1-rtl icon-18px"></i>'
                }
            },
            responsive: {
                details: {
                    type: 'column',
                    target: 0,
                    renderer: function (_api, _rowIdx, columns) {
                        const hiddenCols = columns.filter(col => col.hidden && col.title !== '');
                        if (!hiddenCols.length) return false;

                        const rowsHtml = hiddenCols.map(col => `
                            <tr data-dt-row="${col.rowIndex}" data-dt-column="${col.columnIndex}">
                                <td class="banners-dtr-label">${escapeHtml(col.title)}</td>
                                <td>${col.data}</td>
                            </tr>
                        `).join('');

                        const wrapper = document.createElement('div');
                        const table = document.createElement('table');
                        table.className = 'table table-sm table-borderless banners-dtr-table mb-0';
                        const tbody = document.createElement('tbody');
                        tbody.innerHTML = rowsHtml;
                        table.appendChild(tbody);
                        wrapper.appendChild(table);
                        return wrapper;
                    }
                }
            },
            initComplete: function () {
                const container = tableEl.closest('.dt-container');
                if (!container) return;
                [
                    { selector: '.dt-search .form-control', classToRemove: 'form-control-sm', classToAdd: 'ms-sm-3' },
                    { selector: '.dt-length .form-select', classToRemove: 'form-select-sm' },
                    { selector: '.dt-layout-table', classToRemove: 'row mt-2' },
                    { selector: '.dt-layout-end', classToAdd: 'mt-0' },
                    { selector: '.dt-layout-end .dt-search', classToAdd: 'mt-0 mt-md-6 mb-4 mb-md-6' },
                    { selector: '.dt-layout-start', classToAdd: 'mt-0' },
                    { selector: '.dt-layout-full', classToRemove: 'col-md col-12' }
                ].forEach(({ selector, classToRemove, classToAdd }) => {
                    container.querySelectorAll(selector).forEach((element) => {
                        if (classToRemove) classToRemove.split(' ').forEach(c => element.classList.remove(c));
                        if (classToAdd) classToAdd.split(' ').forEach(c => element.classList.add(c));
                    });
                });
            }
        });
    }

    // ── Quick Banner Preview Modal ───────────────────────────────────────
    const qpModalEl = document.getElementById('quickBannerPreviewModal');
    const qpModal = qpModalEl ? new bootstrap.Modal(qpModalEl) : null;
    let qpData = null;
    let qpLang = 'en';

    const renderQuickPreview = () => {
        if (!qpData) return;
        const theme = qpData.theme || themes.indigo;
        const hasBg = qpData.display_mode === 'image' && Boolean(qpData.image_url);

        const textColor = hasBg ? '#ffffff' : theme.text_color;
        const mutedColor = hasBg ? 'rgba(255, 255, 255, 0.92)' : theme.muted_color;
        const badgeBg = hasBg ? 'rgba(255, 255, 255, 0.2)' : theme.badge_bg;
        const badgeText = hasBg ? '#ffffff' : theme.badge_text;
        const borderCol = hasBg ? 'rgba(255, 255, 255, 0.24)' : theme.border;
        const ctaClass = hasBg ? 'btn-light' : (theme.cta_class || 'btn-light');

        const card = document.getElementById('qpBannerCard');
        const iconBox = document.getElementById('qpIconBox');
        const icon = document.getElementById('qpIcon');
        const badge = document.getElementById('qpBadge');
        const title = document.getElementById('qpTitle');
        const msg = document.getElementById('qpMessage');
        const cta = document.getElementById('qpCta');
        const ctaLabel = document.getElementById('qpCtaLabel');

        card.style.backgroundImage = hasBg
            ? `linear-gradient(90deg, rgba(15, 23, 42, 0.78) 0%, rgba(15, 23, 42, 0.52) 55%, rgba(15, 23, 42, 0.30) 100%), url("${qpData.image_url}")`
            : theme.gradient;
        card.style.backgroundSize = 'cover';
        card.style.backgroundPosition = 'center';
        card.style.color = textColor;
        card.style.border = `1px solid ${borderCol}`;
        iconBox.style.background = badgeBg;
        iconBox.style.border = `1px solid ${borderCol}`;
        iconBox.style.color = badgeText;
        icon.className = `ti ${qpData.icon} fs-3`;
        badge.textContent = qpData.category_label;
        badge.style.background = badgeBg;
        badge.style.color = badgeText;
        title.style.color = textColor;
        msg.style.color = mutedColor;

        const t = qpLang === 'hi' ? (qpData.title_hi || qpData.title) : qpData.title;
        const m = qpLang === 'hi' ? (qpData.message_hi || qpData.message) : qpData.message;
        const c = qpLang === 'hi' ? (qpData.cta_label_hi || qpData.cta_label) : qpData.cta_label;

        title.textContent = t || '';
        msg.textContent = m || '';

        cta.className = `btn ${ctaClass} btn-sm fw-semibold rounded-pill px-3 mt-3`;
        if (c) {
            ctaLabel.textContent = c;
            cta.classList.remove('d-none');
        } else {
            cta.classList.add('d-none');
        }
    };

    document.addEventListener('click', (event) => {
        const btn = event.target.closest('.js-quick-preview');
        if (!btn) return;
        qpData = JSON.parse(btn.dataset.preview || '{}');
        qpLang = 'en';
        document.querySelectorAll('.js-qp-lang').forEach((b) => {
            b.classList.toggle('is-active', b.dataset.lang === 'en');
        });
        renderQuickPreview();
        qpModal?.show();
    });

    document.querySelectorAll('.js-qp-lang').forEach((btn) => {
        btn.addEventListener('click', () => {
            qpLang = btn.dataset.lang || 'en';
            document.querySelectorAll('.js-qp-lang').forEach((b) => {
                b.classList.toggle('is-active', b === btn);
            });
            renderQuickPreview();
        });
    });

    // ── Birthday Preview & Swatches ──────────────────────────────────────
    let bdayPortal = 'student';
    let bdayLang = 'en';
    const bdayModalEl = document.getElementById('birthdaySettingsModal');
    const bdayThemeInput = document.getElementById('bdayThemeInput');
    const bdayPreviewCard = document.getElementById('birthdayLivePreview');
    const bdayPreviewIconBox = document.getElementById('bdayPreviewIconBox');
    const bdayPreviewBadge1 = document.getElementById('bdayPreviewBadge1');
    const bdayPreviewBadge2 = document.getElementById('bdayPreviewBadge2');
    const bdayPreviewTitle = document.getElementById('bdayPreviewTitle');
    const bdayPreviewMessage = document.getElementById('bdayPreviewMessage');
    const bdayDisabledPill = document.getElementById('bdayPreviewDisabledPill');

    const bdayDefaults = {
        en: {
            student: {
                name: 'Aarav',
                title: @json(__('banners.birthday.student_title', ['name' => ':name'])),
                message: @json(__('banners.birthday.student_message', ['name' => ':name', 'school' => ':school']))
            },
            parent: {
                name: 'Aarav Sharma',
                title: @json(__('banners.birthday.parent_title', ['name' => ':name'])),
                message: @json(__('banners.birthday.parent_message', ['name' => ':name', 'school' => ':school']))
            },
            staff: {
                name: 'Meena',
                title: @json(__('banners.birthday.staff_title', ['name' => ':name'])),
                message: @json(__('banners.birthday.staff_message', ['name' => ':name', 'school' => ':school']))
            }
        },
        hi: {
            student: {
                name: 'आरव',
                title: 'जन्मदिन मुबारक, :name!',
                message: ':school परिवार की ओर से आपको जन्मदिन की ढेरों शुभकामनाएँ और उज्ज्वल भविष्य की कामना!'
            },
            parent: {
                name: 'आरव शर्मा',
                title: ':name को जन्मदिन की शुभकामनाएँ!',
                message: ':school परिवार की ओर से आपके बच्चे :name को जन्मदिन की बहुत-बहुत बधाई!'
            },
            staff: {
                name: 'मीना',
                title: 'जन्मदिन की हार्दिक शुभकामनाएँ, :name!',
                message: 'आपके बेहतरीन योगदान के लिए धन्यवाद! :school की ओर से जन्मदिन की ढेर सारी शुभकामनाएँ।'
            }
        }
    };

    const renderBirthdayPreview = () => {
        if (!bdayPreviewCard) return;
        const theme = themes[bdayThemeInput?.value || 'gold'] || themes.gold;
        bdayPreviewCard.style.background = theme.gradient;
        bdayPreviewCard.style.color = theme.text_color;
        bdayPreviewCard.style.border = `1px solid ${theme.border}`;

        if (bdayPreviewIconBox) {
            bdayPreviewIconBox.style.background = theme.badge_bg;
            bdayPreviewIconBox.style.border = `1px solid ${theme.border}`;
            bdayPreviewIconBox.style.color = theme.badge_text;
        }
        [bdayPreviewBadge1, bdayPreviewBadge2].forEach((badge) => {
            if (badge) {
                badge.style.background = theme.badge_bg;
                badge.style.color = theme.badge_text;
            }
        });
        bdayPreviewTitle.style.color = theme.text_color;
        bdayPreviewMessage.style.color = theme.muted_color;

        const isEnabled = bdayPortal === 'student'
            ? document.getElementById('bdayStudentEnabled')?.checked
            : (bdayPortal === 'parent'
                ? document.getElementById('bdayParentEnabled')?.checked
                : document.getElementById('bdayStaffEnabled')?.checked);

        bdayDisabledPill?.classList.toggle('d-none', Boolean(isEnabled));
        bdayPreviewCard.style.opacity = isEnabled ? '1' : '0.6';

        const def = bdayDefaults[bdayLang][bdayPortal];
        let rawTitle = def.title;
        let rawMessage = def.message;

        if (bdayPortal === 'student') {
            const customT = bdayLang === 'hi'
                ? (document.getElementById('bdayStuTitleHi')?.value.trim() || document.getElementById('bdayStuTitle')?.value.trim())
                : document.getElementById('bdayStuTitle')?.value.trim();
            const customM = bdayLang === 'hi'
                ? (document.getElementById('bdayStuMsgHi')?.value.trim() || document.getElementById('bdayStuMsg')?.value.trim())
                : document.getElementById('bdayStuMsg')?.value.trim();
            if (customT) rawTitle = customT;
            if (customM) rawMessage = customM;
        } else if (bdayPortal === 'staff') {
            const customT = bdayLang === 'hi'
                ? (document.getElementById('bdayStaffTitleHi')?.value.trim() || document.getElementById('bdayStaffTitle')?.value.trim())
                : document.getElementById('bdayStaffTitle')?.value.trim();
            const customM = bdayLang === 'hi'
                ? (document.getElementById('bdayStaffMsgHi')?.value.trim() || document.getElementById('bdayStaffMsg')?.value.trim())
                : document.getElementById('bdayStaffMsg')?.value.trim();
            if (customT) rawTitle = customT;
            if (customM) rawMessage = customM;
        }

        bdayPreviewTitle.textContent = rawTitle.replaceAll(':name', def.name).replaceAll(':school', schoolName);
        bdayPreviewMessage.textContent = rawMessage.replaceAll(':name', def.name).replaceAll(':school', schoolName);
    };

    document.querySelectorAll('#bdayThemeGrid .bnr-swatch-tile').forEach((tile) => {
        tile.addEventListener('click', () => {
            bdayThemeInput.value = tile.dataset.theme;
            document.querySelectorAll('#bdayThemeGrid .bnr-swatch-tile').forEach((t) => {
                t.classList.toggle('is-selected', t === tile);
            });
            renderBirthdayPreview();
        });
    });

    document.querySelectorAll('.js-bday-preview-portal').forEach((btn) => {
        btn.addEventListener('click', () => {
            bdayPortal = btn.dataset.portal || 'student';
            document.querySelectorAll('.js-bday-preview-portal').forEach((b) => {
                b.classList.toggle('is-active', b === btn);
            });
            renderBirthdayPreview();
        });
    });

    document.querySelectorAll('.js-bday-preview-lang').forEach((btn) => {
        btn.addEventListener('click', () => {
            bdayLang = btn.dataset.lang || 'en';
            document.querySelectorAll('.js-bday-preview-lang').forEach((b) => {
                b.classList.toggle('is-active', b === btn);
            });
            renderBirthdayPreview();
        });
    });

    document.querySelectorAll('.js-bday-toggle, #bdayStuTitle, #bdayStuTitleHi, #bdayStuMsg, #bdayStuMsgHi, #bdayStaffTitle, #bdayStaffTitleHi, #bdayStaffMsg, #bdayStaffMsgHi')
        .forEach((el) => {
            el?.addEventListener('input', renderBirthdayPreview);
            el?.addEventListener('change', renderBirthdayPreview);
        });

    bdayModalEl?.addEventListener('shown.bs.modal', renderBirthdayPreview);

    renderBirthdayPreview();
});
</script>
