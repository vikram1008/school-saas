<style>
    /* Attendance Module Shared Workspace Styles (.att-* with .sa-* compatibility) */
    .att-date-stepper,
    .sa-date-stepper {
        display: inline-flex;
        align-items: stretch;
        border: 1px solid var(--bs-border-color);
        border-radius: 0.625rem;
        overflow: hidden;
        background: var(--bs-body-bg);
    }

    .att-date-stepper .att-step-btn,
    .sa-date-stepper .sa-step-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 38px;
        border: none;
        background: transparent;
        color: var(--bs-body-color);
        text-decoration: none;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .att-date-stepper .att-step-btn:hover,
    .sa-date-stepper .sa-step-btn:hover {
        background: rgba(105, 108, 255, 0.1);
        color: #696cff;
    }

    .att-date-stepper .att-date-input-wrap,
    .sa-date-stepper .sa-date-input-wrap {
        position: relative;
        flex: 1;
        min-width: 155px;
        border-left: 1px solid var(--bs-border-color);
        border-right: 1px solid var(--bs-border-color);
    }

    .att-date-stepper .att-date-input-wrap .form-control,
    .sa-date-stepper .sa-date-input-wrap .form-control {
        border: none;
        border-radius: 0;
        box-shadow: none !important;
        padding-left: 2.15rem;
        font-weight: 600;
        font-size: 0.875rem;
        background: transparent;
        cursor: pointer;
    }

    .att-date-stepper .att-date-icon,
    .sa-date-stepper .sa-date-icon {
        position: absolute;
        left: 0.7rem;
        top: 50%;
        transform: translateY(-50%);
        color: #696cff;
        pointer-events: none;
        font-size: 1rem;
    }

    /* Interactive Summary Strip */
    .att-stat-pill,
    .sa-stat-pill {
        border: 1px solid var(--bs-border-color);
        border-radius: 0.85rem;
        background: var(--bs-card-bg);
        padding: 0.75rem 0.9rem;
        transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease, background-color 0.16s ease;
        user-select: none;
        height: 100%;
    }

    .att-stat-pill[role="button"],
    .sa-stat-pill {
        cursor: pointer;
    }

    .att-stat-pill[role="button"]:hover,
    .sa-stat-pill:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(67, 89, 113, 0.08);
    }

    .att-stat-pill.is-active,
    .sa-stat-pill.is-active {
        border-color: var(--att-accent, var(--sa-accent, #696cff));
        box-shadow: 0 0 0 2px color-mix(in srgb, var(--att-accent, var(--sa-accent, #696cff)) 22%, transparent);
        background: color-mix(in srgb, var(--att-accent, var(--sa-accent, #696cff)) 5%, var(--bs-card-bg));
    }

    .att-stat-icon,
    .sa-stat-icon {
        width: 34px;
        height: 34px;
        border-radius: 0.6rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.05rem;
        flex-shrink: 0;
    }

    /* Main Workspace Card */
    .att-mark-card,
    .sa-mark-card {
        border-radius: 1rem;
        border: 1px solid var(--bs-border-color);
        box-shadow: 0 4px 18px rgba(67, 89, 113, 0.06);
        overflow: visible;
    }

    .att-mark-header,
    .sa-mark-header {
        padding: 1.15rem 1.35rem;
        border-bottom: 1px solid var(--bs-border-color);
    }

    .att-distribution-bar,
    .sa-distribution-bar {
        height: 6px;
        background: rgba(133, 146, 163, 0.14);
        display: flex;
        overflow: hidden;
    }

    .att-dist-seg,
    .sa-dist-seg {
        height: 100%;
        transition: width 0.28s cubic-bezier(0.16, 1, 0.3, 1);
    }

    .att-toolbar,
    .sa-toolbar {
        padding: 0.85rem 1.35rem;
        background: rgba(67, 89, 113, 0.025);
        border-bottom: 1px solid var(--bs-border-color);
    }

    [data-bs-theme="dark"] .att-toolbar,
    [data-bs-theme="dark"] .sa-toolbar {
        background: rgba(255, 255, 255, 0.02);
    }

    .att-search-wrap,
    .sa-search-wrap {
        position: relative;
        min-width: 240px;
    }

    .att-search-wrap .att-search-icon,
    .sa-search-wrap .sa-search-icon {
        position: absolute;
        left: 0.78rem;
        top: 50%;
        transform: translateY(-50%);
        color: var(--bs-secondary-color);
        pointer-events: none;
        z-index: 3;
        font-size: 0.95rem;
        line-height: 1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .att-search-wrap input,
    .att-search-wrap .form-control,
    .att-search-wrap .form-control.form-control-sm,
    .att-search-wrap .form-control:focus,
    .att-search-wrap .form-control.form-control-sm:focus,
    .sa-search-wrap input,
    .sa-search-wrap .form-control,
    .sa-search-wrap .form-control.form-control-sm,
    .sa-search-wrap .form-control:focus,
    .sa-search-wrap .form-control.form-control-sm:focus {
        padding-inline-start: 2.35rem;
        padding-inline-end: 2.2rem;
        padding-left: 2.35rem;
        padding-right: 2.2rem;
        border-radius: 0.6rem;
    }

    .att-search-clear,
    .sa-search-clear {
        position: absolute;
        right: 0.45rem;
        top: 50%;
        transform: translateY(-50%);
        border: none;
        background: transparent;
        color: var(--bs-secondary-color);
        padding: 0.2rem;
        line-height: 1;
        border-radius: 50%;
        display: none;
    }

    .att-search-clear.show,
    .sa-search-clear.show {
        display: inline-flex;
    }

    .att-filter-chip,
    .sa-filter-chip {
        border: 1px solid var(--bs-border-color);
        background: var(--bs-card-bg);
        color: var(--bs-body-color);
        border-radius: 50rem;
        padding: 0.32rem 0.78rem;
        font-size: 0.78rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .att-filter-chip:hover,
    .sa-filter-chip:hover {
        border-color: #696cff;
        color: #696cff;
    }

    .att-filter-chip.active,
    .sa-filter-chip.active {
        background: #696cff;
        border-color: #696cff;
        color: #fff;
    }

    /* Table & Rows */
    .att-table,
    .sa-table {
        margin-bottom: 0;
    }

    .att-table thead th,
    .sa-table thead th {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--bs-secondary-color);
        background: rgba(67, 89, 113, 0.03);
        border-bottom: 1px solid var(--bs-border-color);
        padding: 0.75rem 1rem;
        white-space: nowrap;
    }

    [data-bs-theme="dark"] .att-table thead th,
    [data-bs-theme="dark"] .sa-table thead th {
        background: rgba(255, 255, 255, 0.025);
    }

    .att-row,
    .sa-row {
        --att-row-accent: #28c76f;
        --sa-row-accent: var(--att-row-accent);
        transition: background-color 0.16s ease;
        border-bottom: 1px solid var(--bs-border-color);
    }

    .att-row td,
    .sa-row td {
        padding: 0.85rem 1rem;
        vertical-align: middle;
        border-bottom: none;
    }

    .att-row td:first-child,
    .sa-row td:first-child {
        box-shadow: inset 4px 0 0 var(--att-row-accent, var(--sa-row-accent));
    }

    .att-row[data-current-status="present"],
    .sa-row[data-current-status="present"] { --att-row-accent: #28c76f; }
    .att-row[data-current-status="absent"],
    .sa-row[data-current-status="absent"] { --att-row-accent: #ea5455; background-color: rgba(234, 84, 85, 0.045); }
    .att-row[data-current-status="late"],
    .sa-row[data-current-status="late"] { --att-row-accent: #ff9f43; background-color: rgba(255, 159, 67, 0.055); }
    .att-row[data-current-status="half_day"],
    .sa-row[data-current-status="half_day"] { --att-row-accent: #00cfe8; background-color: rgba(0, 207, 232, 0.045); }
    .att-row[data-current-status="leave"],
    .sa-row[data-current-status="leave"] { --att-row-accent: #82868e; background-color: rgba(130, 134, 142, 0.055); }
    .att-row[data-current-status="holiday"],
    .sa-row[data-current-status="holiday"] { --att-row-accent: #696cff; background-color: rgba(105, 108, 255, 0.045); }

    .att-row:hover,
    .sa-row:hover {
        background-color: rgba(105, 108, 255, 0.035) !important;
    }

    /* Avatar + Status Dot */
    .att-avatar-wrap,
    .sa-avatar-wrap {
        position: relative;
        width: 40px;
        height: 40px;
        flex-shrink: 0;
    }

    .att-avatar-wrap img,
    .att-avatar-wrap .att-avatar-fallback,
    .sa-avatar-wrap img,
    .sa-avatar-wrap .sa-avatar-fallback {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        object-fit: cover;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 0.85rem;
    }

    .att-avatar-wrap img {
        border: 1.5px solid var(--bs-border-color);
        background: var(--bs-body-bg);
    }

    .att-avatar-dot,
    .sa-avatar-dot {
        position: absolute;
        right: 0;
        bottom: 0;
        width: 11px;
        height: 11px;
        border-radius: 50%;
        border: 2px solid var(--bs-card-bg);
        background: var(--att-row-accent, var(--sa-row-accent));
        transition: background-color 0.16s ease;
    }

    /* Segmented Pill Status Selector */
    .att-status-group,
    .sa-status-group {
        display: inline-flex;
        flex-wrap: wrap;
        gap: 0.3rem;
        padding: 0.28rem;
        border-radius: 0.72rem;
        background: rgba(67, 89, 113, 0.055);
        border: 1px solid rgba(67, 89, 113, 0.08);
    }

    [data-bs-theme="dark"] .att-status-group,
    [data-bs-theme="dark"] .sa-status-group {
        background: rgba(255, 255, 255, 0.05);
        border-color: rgba(255, 255, 255, 0.08);
    }

    .att-status-pill,
    .sa-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.28rem;
        padding: 0.34rem 0.62rem;
        border-radius: 0.52rem;
        font-size: 0.76rem;
        font-weight: 600;
        color: var(--bs-secondary-color);
        cursor: pointer;
        user-select: none;
        transition: all 0.15s ease;
        border: 1px solid transparent;
        white-space: nowrap;
        margin: 0;
    }

    .att-status-pill:hover,
    .sa-status-pill:hover {
        color: var(--bs-body-color);
        background: rgba(255, 255, 255, 0.65);
    }

    [data-bs-theme="dark"] .att-status-pill:hover,
    [data-bs-theme="dark"] .sa-status-pill:hover {
        background: rgba(255, 255, 255, 0.08);
    }

    .att-radio:focus-visible + .att-status-pill,
    .staff-radio:focus-visible + .sa-status-pill {
        outline: 2px solid #696cff;
        outline-offset: 1px;
    }

    .att-radio:checked + .att-status-pill[data-status="present"],
    .staff-radio:checked + .sa-status-pill[data-status="present"] {
        background: #28c76f;
        color: #fff;
        box-shadow: 0 3px 10px rgba(40, 199, 111, 0.3);
    }

    .att-radio:checked + .att-status-pill[data-status="absent"],
    .staff-radio:checked + .sa-status-pill[data-status="absent"] {
        background: #ea5455;
        color: #fff;
        box-shadow: 0 3px 10px rgba(234, 84, 85, 0.3);
    }

    .att-radio:checked + .att-status-pill[data-status="late"],
    .staff-radio:checked + .sa-status-pill[data-status="late"] {
        background: #ff9f43;
        color: #fff;
        box-shadow: 0 3px 10px rgba(255, 159, 67, 0.3);
    }

    .att-radio:checked + .att-status-pill[data-status="half_day"],
    .staff-radio:checked + .sa-status-pill[data-status="half_day"] {
        background: #00cfe8;
        color: #fff;
        box-shadow: 0 3px 10px rgba(0, 207, 232, 0.3);
    }

    .att-radio:checked + .att-status-pill[data-status="leave"],
    .staff-radio:checked + .sa-status-pill[data-status="leave"] {
        background: #6c757d;
        color: #fff;
        box-shadow: 0 3px 10px rgba(108, 117, 125, 0.28);
    }

    .att-radio:checked + .att-status-pill[data-status="holiday"],
    .staff-radio:checked + .sa-status-pill[data-status="holiday"] {
        background: #696cff;
        color: #fff;
        box-shadow: 0 3px 10px rgba(105, 108, 255, 0.3);
    }

    /* Remarks Input */
    .att-remark-group,
    .sa-remark-group {
        min-width: 165px;
    }

    .att-remark-group .form-control,
    .sa-remark-group .form-control {
        font-size: 0.8rem;
        border-radius: 0.5rem 0 0 0.5rem;
        height: 32px;
    }

    .att-remark-group .btn,
    .sa-remark-group .btn {
        border-radius: 0 0.5rem 0.5rem 0;
        height: 32px;
        padding: 0 0.45rem;
    }

    /* Sticky Save Bar */
    .att-save-bar,
    .sa-save-bar {
        position: sticky;
        bottom: 0.75rem;
        z-index: 20;
        background: color-mix(in srgb, var(--bs-card-bg) 92%, transparent);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border-top: 1px solid var(--bs-border-color);
        border-radius: 0 0 1rem 1rem;
        padding: 0.9rem 1.35rem;
        box-shadow: 0 -6px 20px rgba(67, 89, 113, 0.08);
    }

    .att-dirty-pill,
    .sa-dirty-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        font-size: 0.76rem;
        font-weight: 600;
        padding: 0.28rem 0.7rem;
        border-radius: 50rem;
    }

    .att-dirty-pill.is-dirty,
    .sa-dirty-pill.is-dirty {
        background: rgba(255, 159, 67, 0.14);
        color: #e07c15;
    }

    .att-dirty-pill.is-clean,
    .sa-dirty-pill.is-clean {
        background: rgba(40, 199, 111, 0.12);
        color: #28c76f;
    }

    .att-dirty-pill.is-locked,
    .sa-dirty-pill.is-locked {
        background: rgba(234, 84, 85, 0.12);
        color: #ea5455;
    }

    /* Locked Attendance Read-Only ERP State */
    .att-form-locked,
    .sa-form-locked {
        border-color: rgba(133, 146, 163, 0.35);
        background-color: color-mix(in srgb, var(--bs-secondary-bg, #f5f5f9) 38%, var(--bs-card-bg));
    }

    .att-form-locked .att-mark-header,
    .sa-form-locked .sa-mark-header {
        background: rgba(133, 146, 163, 0.06);
    }

    .att-locked-strip,
    .sa-locked-strip {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.5rem;
        padding: 0.65rem 1.35rem;
        background: rgba(255, 159, 67, 0.12);
        border-bottom: 1px solid rgba(255, 159, 67, 0.25);
        color: #b45309;
        font-size: 0.82rem;
        font-weight: 600;
    }

    [data-bs-theme="dark"] .att-locked-strip,
    [data-bs-theme="dark"] .sa-locked-strip {
        background: rgba(255, 159, 67, 0.14);
        color: #ffbe7b;
    }

    .att-form-locked .att-table tbody,
    .sa-form-locked .sa-table tbody {
        background: rgba(133, 146, 163, 0.03);
    }

    .att-form-locked .att-row,
    .sa-form-locked .sa-row {
        opacity: 0.82;
    }

    .att-form-locked .att-row:hover,
    .sa-form-locked .sa-row:hover {
        background-color: transparent !important;
    }

    .att-form-locked .att-status-group,
    .sa-form-locked .sa-status-group {
        background: rgba(133, 146, 163, 0.1);
        border-color: rgba(133, 146, 163, 0.2);
        cursor: not-allowed;
        filter: grayscale(40%);
        opacity: 0.72;
    }

    .att-form-locked .att-status-pill,
    .sa-form-locked .sa-status-pill {
        pointer-events: none;
        cursor: not-allowed;
        opacity: 0.48;
    }

    .att-form-locked .att-radio:checked + .att-status-pill,
    .sa-form-locked .staff-radio:checked + .sa-status-pill {
        opacity: 0.92;
        box-shadow: none;
    }

    .att-form-locked .att-remark-group .form-control,
    .att-form-locked .att-remark-group .btn,
    .sa-form-locked .sa-remark-group .form-control,
    .sa-form-locked .sa-remark-group .btn,
    .sa-form-locked .sa-time-field .form-control {
        background-color: var(--bs-secondary-bg, #eceef1);
        color: var(--bs-secondary-color);
        cursor: not-allowed;
        opacity: 0.75;
    }

    .sa-form-locked .sa-time-clear,
    .att-form-locked .att-bulk-controls,
    .sa-form-locked .sa-bulk-controls {
        pointer-events: none;
        opacity: 0.5;
        cursor: not-allowed;
    }

    .sa-form-locked .sa-time-clear {
        display: none !important;
    }

    /* Flatpickr Sunday Visual Indicator */
    .flatpickr-day.att-sunday-day {
        color: #ea5455;
        background: rgba(234, 84, 85, 0.08);
        border-color: transparent;
        font-weight: 600;
    }

    .flatpickr-day.att-sunday-day.selected {
        background: #ea5455;
        color: #fff;
    }

    /* Compact, balanced SweetAlert2 modal overrides */
    .att-swal-popup {
        padding: 1.5rem 1.5rem 1.35rem !important;
    }

    .att-swal-popup .att-swal-title {
        margin: 0.75rem auto 0.4rem !important;
        padding: 0 !important;
        max-inline-size: 100% !important;
        font-size: 1.2rem !important;
        line-height: 1.35 !important;
    }

    .att-swal-popup .att-swal-text {
        margin: 0.25rem 0 0 !important;
        padding: 0 !important;
        font-size: 0.92rem !important;
    }

    .att-swal-popup .att-swal-actions {
        margin-top: 1.15rem !important;
    }

    @media (max-width: 1199.98px) {
        .att-status-pill .att-pill-label,
        .sa-status-pill .sa-pill-label {
            display: none;
        }
        .att-status-pill .att-pill-short,
        .sa-status-pill .sa-pill-short {
            display: inline !important;
        }
    }

    @media (max-width: 767.98px) {
        .att-save-bar,
        .sa-save-bar {
            position: static;
        }
        .att-search-wrap,
        .sa-search-wrap {
            min-width: 100%;
        }
    }

    @media print {
        .att-no-print,
        .att-toolbar,
        .att-save-bar,
        .sa-toolbar,
        .sa-save-bar,
        .layout-navbar,
        .layout-menu,
        .content-footer {
            display: none !important;
        }
        .att-hide-print {
            display: none !important;
        }
        .layout-wrapper,
        .layout-container,
        .layout-page,
        .content-wrapper {
            display: block !important;
            padding: 0 !important;
            margin: 0 !important;
        }
        .att-mark-card,
        .card {
            box-shadow: none !important;
            border: 1px solid #dee2e6 !important;
        }
        .container-xxl {
            max-width: 100% !important;
            padding: 0 !important;
        }
    }
</style>
