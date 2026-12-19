@once
<style>
/* ============================================================================
 * Student Portal Unified Design System (Light & Dark Adaptive)
 * ============================================================================ */
.stu-portal {
    --stu-radius-xl: 1rem;
    --stu-radius-lg: 0.75rem;
    --stu-radius-pill: 50rem;
    --stu-border: var(--bs-border-color, rgba(67, 89, 113, 0.14));
    --stu-surface: var(--bs-card-bg, #ffffff);
    --stu-subtle: var(--bs-tertiary-bg, rgba(67, 89, 113, 0.04));
    --stu-shadow: 0 4px 16px rgba(67, 89, 113, 0.06);
    --stu-shadow-hover: 0 10px 24px rgba(67, 89, 113, 0.1);
}

[data-bs-theme="dark"] .stu-portal {
    --stu-shadow: 0 4px 18px rgba(0, 0, 0, 0.25);
    --stu-shadow-hover: 0 10px 26px rgba(0, 0, 0, 0.36);
}

/* Identity Hero Banner */
.stu-hero-banner {
    background: linear-gradient(135deg, #4f46e5 0%, #696cff 52%, #8b5cf6 100%);
    background: linear-gradient(
        135deg,
        color-mix(in srgb, var(--bs-primary, #696cff) 85%, #1e1b4b) 0%,
        var(--bs-primary, #696cff) 52%,
        color-mix(in srgb, var(--bs-primary, #696cff) 65%, #a855f7) 100%
    );
    border: none;
    border-radius: var(--stu-radius-xl);
    overflow: hidden;
    position: relative;
    color: #ffffff;
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.18), 0 8px 24px rgba(67, 89, 113, 0.14);
}

.stu-hero-circle-1 {
    position: absolute;
    width: 280px;
    height: 280px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(255, 255, 255, 0.15) 0%, rgba(255, 255, 255, 0) 72%);
    top: -110px;
    right: -60px;
    pointer-events: none;
}

.stu-hero-circle-2 {
    position: absolute;
    width: 180px;
    height: 180px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, rgba(255, 255, 255, 0) 72%);
    bottom: -65px;
    left: 48px;
    pointer-events: none;
}

.stu-hero-watermark {
    position: absolute;
    right: 1.5rem;
    top: 50%;
    transform: translateY(-50%);
    opacity: 0.1;
    pointer-events: none;
    font-size: 8.5rem;
    line-height: 1;
    color: #ffffff;
}

.stu-avatar-ring {
    width: 64px;
    height: 64px;
    border-radius: 50%;
    border: 2.5px solid rgba(255, 255, 255, 0.65);
    background: rgba(255, 255, 255, 0.2);
    backdrop-filter: blur(8px);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    flex-shrink: 0;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.stu-avatar-ring img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.stu-hero-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    background: rgba(255, 255, 255, 0.17);
    border: 1px solid rgba(255, 255, 255, 0.26);
    backdrop-filter: blur(8px);
    color: #ffffff;
    font-size: 0.76rem;
    font-weight: 500;
    padding: 0.26rem 0.68rem;
    border-radius: var(--stu-radius-pill);
}

.stu-hero-session-box {
    background: rgba(255, 255, 255, 0.16);
    border: 1px solid rgba(255, 255, 255, 0.28);
    backdrop-filter: blur(8px);
    border-radius: 0.85rem;
    padding: 0.55rem 0.95rem;
    color: #ffffff;
}

/* Sub-navigation Pill Strip */
.stu-subnav-card {
    background: var(--stu-surface);
    border: 1px solid var(--stu-border);
    border-radius: var(--stu-radius-xl);
    padding: 0.45rem;
    box-shadow: var(--stu-shadow);
}

.stu-subnav {
    display: flex;
    flex-wrap: nowrap;
    overflow-x: auto;
    gap: 0.35rem;
    scrollbar-width: thin;
    scrollbar-color: rgba(105, 108, 255, 0.25) transparent;
}

.stu-subnav::-webkit-scrollbar {
    height: 4px;
}

.stu-subnav::-webkit-scrollbar-track {
    background: transparent;
}

.stu-subnav::-webkit-scrollbar-thumb {
    background: rgba(105, 108, 255, 0.25);
    border-radius: 99px;
}

.stu-subnav-link {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    padding: 0.5rem 0.95rem;
    border-radius: var(--stu-radius-lg);
    font-size: 0.84rem;
    font-weight: 600;
    color: var(--bs-secondary-color);
    background: transparent;
    text-decoration: none;
    white-space: nowrap;
    flex-shrink: 0;
    border: 1px solid transparent;
    transition: all 0.16s ease;
}

.stu-subnav-link:hover {
    color: var(--bs-primary);
    background: var(--stu-subtle);
}

.stu-subnav-link.active {
    background: var(--bs-primary);
    color: #ffffff !important;
    box-shadow: 0 3px 10px rgba(var(--bs-primary-rgb, 105, 108, 255), 0.28);
}

.stu-subnav-link.active i {
    color: #ffffff !important;
}

/* Unified Cards & KPI Cards */
.stu-card {
    background: var(--stu-surface);
    border: 1px solid var(--stu-border);
    border-radius: var(--stu-radius-xl);
    box-shadow: var(--stu-shadow);
}

.stu-kpi-card {
    background: var(--stu-surface);
    border: 1px solid var(--stu-border);
    border-radius: var(--stu-radius-xl);
    box-shadow: var(--stu-shadow);
    transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
}

.stu-kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--stu-shadow-hover);
    border-color: rgba(var(--bs-primary-rgb, 105, 108, 255), 0.35);
}

.stu-kpi-icon {
    width: 44px;
    height: 44px;
    border-radius: 0.8rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    font-size: 1.3rem;
}

/* Quick Action Tiles */
.stu-quick-tile {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    gap: 0.45rem;
    padding: 0.9rem 0.65rem;
    border-radius: 0.9rem;
    border: 1px solid var(--stu-border);
    background: var(--stu-surface);
    text-decoration: none;
    color: var(--bs-heading-color);
    transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
    height: 100%;
}

.stu-quick-tile:hover {
    transform: translateY(-2px);
    box-shadow: var(--stu-shadow-hover);
    border-color: rgba(var(--bs-primary-rgb, 105, 108, 255), 0.45);
    color: var(--bs-primary);
}

.stu-quick-tile-icon {
    width: 40px;
    height: 40px;
    border-radius: 0.75rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
}

/* Segmented Mode Switcher */
.stu-segmented-switch {
    background: var(--stu-subtle);
    border: 1px solid var(--stu-border);
    padding: 0.22rem;
    border-radius: var(--stu-radius-pill);
    display: inline-flex;
    align-items: center;
    gap: 0.15rem;
}

.stu-segmented-btn,
.nav-pills .stu-segmented-btn {
    border: none;
    background: transparent;
    color: var(--bs-secondary-color);
    font-size: 0.8125rem;
    font-weight: 600;
    padding: 0.42rem 0.95rem;
    border-radius: var(--stu-radius-pill);
    cursor: pointer;
    transition: all 0.15s ease;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    white-space: nowrap;
}

.stu-segmented-btn:hover,
.nav-pills .stu-segmented-btn:hover {
    color: var(--bs-heading-color);
}

.stu-segmented-btn.active,
.nav-pills .stu-segmented-btn.active {
    background: var(--bs-primary);
    color: #ffffff;
    box-shadow: 0 2px 8px rgba(var(--bs-primary-rgb, 105, 108, 255), 0.28);
}

/* Day Selector Pills */
.nav-pills .stu-day-tab {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    padding: 0.45rem 0.9rem;
    border-radius: var(--stu-radius-pill);
    font-size: 0.84rem;
    font-weight: 600;
    color: var(--bs-body-color);
    background: var(--stu-subtle);
    border: 1px solid var(--stu-border);
    transition: all 0.15s ease;
}

.nav-pills .stu-day-tab:hover {
    border-color: var(--bs-primary);
    color: var(--bs-primary);
}

.nav-pills .stu-day-tab.active {
    background: var(--bs-primary);
    border-color: var(--bs-primary);
    color: #ffffff;
    box-shadow: 0 3px 10px rgba(var(--bs-primary-rgb, 105, 108, 255), 0.25);
}

.stu-today-pill {
    font-size: 0.68rem;
    font-weight: 700;
    padding: 0.1rem 0.45rem;
    border-radius: var(--stu-radius-pill);
    background: rgba(var(--bs-primary-rgb, 105, 108, 255), 0.14);
    color: var(--bs-primary);
}

.nav-pills .stu-day-tab.active .stu-today-pill {
    background: rgba(255, 255, 255, 0.24);
    color: #ffffff;
}

.stu-count-pill {
    font-size: 0.7rem;
    font-weight: 700;
    padding: 0.1rem 0.45rem;
    border-radius: var(--stu-radius-pill);
    background: rgba(67, 89, 113, 0.12);
    color: var(--bs-secondary-color);
}

.nav-pills .stu-day-tab.active .stu-count-pill {
    background: rgba(255, 255, 255, 0.24);
    color: #ffffff;
}

/* Agenda / Timeline Rows (Dashboard Today & Timetable Daily View) */
.stu-agenda-list {
    display: flex;
    flex-direction: column;
}

.stu-agenda-row {
    display: flex;
    align-items: stretch;
    border-bottom: 1px solid var(--stu-border);
    transition: background-color 0.15s ease;
}

.stu-agenda-row:last-child {
    border-bottom: none;
}

.stu-agenda-row:hover {
    background-color: var(--stu-subtle);
}

.stu-agenda-time {
    width: 175px;
    flex-shrink: 0;
    padding: 0.95rem 1.2rem;
    border-right: 1px solid var(--stu-border);
    display: flex;
    flex-direction: column;
    justify-content: center;
    background: rgba(67, 89, 113, 0.02);
}

.stu-period-label {
    font-size: 0.875rem;
    line-height: 1.3;
}

.stu-time-text {
    font-size: 0.75rem;
    color: var(--bs-secondary-color);
    font-variant-numeric: tabular-nums;
    margin-top: 2px;
}

.stu-agenda-main {
    flex: 1;
    min-width: 0;
    padding: 0.95rem 1.2rem;
    display: flex;
    flex-direction: column;
    justify-content: center;
    border-left: 3px solid transparent;
}

.stu-agenda-break {
    background: rgba(255, 159, 67, 0.06);
}

.stu-agenda-break:hover {
    background: rgba(255, 159, 67, 0.1);
}

.stu-agenda-break .stu-agenda-main {
    border-left-color: #ff9f43;
}

.stu-accent-primary { border-left-color: #696cff; }
.stu-accent-info { border-left-color: #00cfe8; }
.stu-accent-success { border-left-color: #28c76f; }
.stu-accent-warning { border-left-color: #ff9f43; }
.stu-accent-danger { border-left-color: #ea5455; }
.stu-accent-secondary { border-left-color: #8592a3; }

.stu-subject-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    flex-shrink: 0;
}

.stu-meta-row {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.5rem;
    font-size: 0.8125rem;
    color: var(--bs-secondary-color);
}

.stu-meta-item {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
}

/* Weekly Matrix Table */
.stu-week-table {
    border-top: 0;
}

.stu-week-table thead th {
    background: var(--stu-subtle);
    font-size: 0.78rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    padding: 0.75rem 0.65rem;
    color: var(--bs-secondary-color);
}

.stu-week-table .stu-col-period {
    width: 145px;
    min-width: 135px;
}

.stu-week-table .stu-col-period-cell {
    background: var(--stu-subtle);
    padding: 0.65rem 0.75rem;
    white-space: nowrap;
}

.stu-week-table .stu-today-header {
    background: rgba(var(--bs-primary-rgb, 105, 108, 255), 0.12);
    color: var(--bs-primary);
    border-top: 2px solid var(--bs-primary);
}

.stu-week-table .stu-today-cell {
    background: rgba(var(--bs-primary-rgb, 105, 108, 255), 0.04);
}

.stu-week-break-cell {
    background: rgba(255, 159, 67, 0.07);
    padding: 0.55rem 0.75rem;
}

.stu-grid-tile {
    border-radius: 0.6rem;
    padding: 0.55rem 0.65rem;
    border-left: 3px solid transparent;
    text-align: left;
    min-width: 135px;
}

.stu-tile-primary { background: rgba(105, 108, 255, 0.1); border-left-color: #696cff; }
.stu-tile-info { background: rgba(0, 207, 232, 0.1); border-left-color: #00cfe8; }
.stu-tile-success { background: rgba(40, 199, 111, 0.1); border-left-color: #28c76f; }
.stu-tile-warning { background: rgba(255, 159, 67, 0.12); border-left-color: #ff9f43; }
.stu-tile-danger { background: rgba(234, 84, 85, 0.1); border-left-color: #ea5455; }
.stu-tile-secondary { background: rgba(133, 146, 163, 0.1); border-left-color: #8592a3; }

.stu-tile-subject {
    font-size: 0.82rem;
    line-height: 1.25;
}

.stu-tile-hi {
    font-size: 0.7rem;
    line-height: 1.2;
}

.stu-tile-teacher {
    font-size: 0.72rem;
    color: var(--bs-secondary-color);
    margin-top: 4px;
    display: flex;
    align-items: center;
    gap: 3px;
}

.stu-tile-room {
    font-size: 0.68rem;
    color: var(--bs-secondary-color);
    opacity: 0.85;
    margin-top: 1px;
}

/* Attendance Calendar Grid */
.stu-cal-grid {
    display: grid;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    gap: 8px;
}

.stu-cal-header-cell {
    text-align: center;
    padding: 8px 4px;
    font-size: 0.78rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--bs-secondary-color);
    background: var(--stu-subtle);
    border-radius: 8px;
}

.stu-cal-header-cell.is-sunday {
    color: #ea5455;
    background: rgba(234, 84, 85, 0.1);
}

.stu-cal-box {
    min-height: 82px;
    padding: 8px;
    border-radius: 10px;
    border: 1px solid var(--stu-border);
    background: var(--stu-surface);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}

.stu-cal-box:hover:not(.is-empty) {
    transform: translateY(-2px);
    box-shadow: var(--stu-shadow-hover);
}

.stu-cal-box.is-today {
    border: 2px solid var(--bs-primary) !important;
    box-shadow: 0 0 0 3px rgba(var(--bs-primary-rgb, 105, 108, 255), 0.16);
}

.stu-cal-box.is-empty {
    background: transparent;
    border: 1px dashed var(--stu-border);
    opacity: 0.35;
}

.stu-cal-box.status-present {
    background: rgba(40, 199, 111, 0.1);
    border-color: rgba(40, 199, 111, 0.35);
}

.stu-cal-box.status-absent {
    background: rgba(234, 84, 85, 0.1);
    border-color: rgba(234, 84, 85, 0.35);
}

.stu-cal-box.status-late {
    background: rgba(255, 159, 67, 0.12);
    border-color: rgba(255, 159, 67, 0.4);
}

.stu-cal-box.status-half_day {
    background: rgba(0, 207, 232, 0.1);
    border-color: rgba(0, 207, 232, 0.35);
}

.stu-cal-box.status-leave {
    background: rgba(133, 146, 163, 0.12);
    border-color: rgba(133, 146, 163, 0.35);
}

.stu-cal-box.status-sunday {
    background: var(--stu-subtle);
    border-style: dashed;
    opacity: 0.8;
}

/* Notice Cards */
.stu-notice-card {
    transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
    cursor: pointer;
}

.stu-notice-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--stu-shadow-hover) !important;
    border-color: var(--bs-warning) !important;
}

.stu-notice-item-card {
    border-left: 4px solid var(--bs-warning) !important;
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}

.stu-notice-item-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--stu-shadow-hover) !important;
}

.stu-notice-item-card:target {
    box-shadow: 0 0 0 2px var(--bs-warning), var(--stu-shadow-hover) !important;
}

/* Receipt Card */
.stu-receipt-card {
    border: 1px solid var(--stu-border);
    border-radius: 0.85rem;
    transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
}

.stu-receipt-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--stu-shadow-hover);
    border-color: rgba(var(--bs-primary-rgb, 105, 108, 255), 0.35);
}

/* Student Profile Page */
.stu-profile-sticky {
    position: sticky;
    top: 5.25rem;
}

.stu-field-label {
    font-size: 0.72rem;
    font-weight: 600;
    letter-spacing: 0.03em;
    text-transform: uppercase;
    color: var(--bs-secondary-color);
    margin-bottom: 0.18rem;
}

.stu-field-value {
    font-size: 0.9rem;
    font-weight: 600;
    color: var(--bs-heading-color);
    line-height: 1.4;
    word-break: break-word;
}

.stu-kv-list {
    display: flex;
    flex-direction: column;
}

.stu-kv-row {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    gap: 0.75rem;
    padding: 0.55rem 0;
    border-bottom: 1px solid var(--stu-border);
}

.stu-kv-row:first-child {
    padding-top: 0;
}

.stu-kv-row:last-child {
    padding-bottom: 0;
    border-bottom: none;
}

.stu-kv-key {
    font-size: 0.8rem;
    color: var(--bs-secondary-color);
    flex-shrink: 0;
}

.stu-kv-val {
    font-size: 0.85rem;
    font-weight: 600;
    color: var(--bs-heading-color);
    text-align: right;
    word-break: break-word;
}

.stu-family-block + .stu-family-block {
    margin-top: 1.25rem;
    padding-top: 1.25rem;
    border-top: 1px solid var(--stu-border);
}

.stu-doc-row {
    padding: 0.85rem 1rem;
    border-radius: 0.75rem;
    border: 1px solid var(--stu-border);
    background: var(--stu-surface);
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
    height: 100%;
}

.stu-doc-row:hover {
    border-color: rgba(var(--bs-primary-rgb, 105, 108, 255), 0.35);
    box-shadow: var(--stu-shadow);
}

/* Exam Results */
.stu-results-heading {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    margin-bottom: 1.25rem;
}

.stu-results-exam-tabs {
    flex: 1 1 16rem;
    min-width: 0;
}

.stu-results-summary-strip {
    background-color: rgba(var(--bs-primary-rgb, 105, 108, 255), 0.045);
}

.stu-result-metric {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 0.25rem;
    height: 100%;
    min-height: 6rem;
    padding: 0.85rem;
    border: 1px solid var(--stu-border);
    border-radius: var(--stu-radius-lg);
    background-color: var(--stu-surface);
}

.stu-results-table {
    min-width: 760px;
}

.stu-results-table-wrap {
    border-top: 1px solid var(--stu-border);
}

@media (max-width: 991.98px) {
    .stu-profile-sticky {
        position: static;
    }
}

@media (max-width: 767.98px) {
    .stu-agenda-row {
        flex-direction: column;
    }

    .stu-agenda-time {
        width: 100%;
        border-right: none;
        border-bottom: 1px dashed var(--stu-border);
        padding: 0.65rem 1rem;
        flex-direction: row;
        justify-content: space-between;
        align-items: center;
    }

    .stu-agenda-main {
        padding: 0.85rem 1rem;
    }

    .stu-cal-grid {
        gap: 4px;
    }

    .stu-cal-box {
        min-height: 60px;
        padding: 5px;
    }

    .stu-cal-box .stu-cal-status-text {
        display: none;
    }

    .stu-results-table-wrap {
        overflow: visible;
    }

    .stu-results-table {
        width: 100%;
        min-width: 0;
        border-collapse: separate;
        border-spacing: 0;
    }

    .stu-results-table thead {
        position: absolute;
        width: 1px;
        height: 1px;
        padding: 0;
        margin: -1px;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
        white-space: nowrap;
        border: 0;
    }

    .stu-results-table tbody {
        display: grid;
        gap: 0.75rem;
        padding: 0.75rem;
    }

    .stu-results-table tbody tr {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.8rem 1rem;
        padding: 0.9rem;
        border: 1px solid var(--stu-border);
        border-radius: var(--stu-radius-lg);
        background-color: var(--stu-surface);
    }

    .stu-results-table tbody tr.table-warning {
        border-left: 3px solid var(--bs-warning);
    }

    .stu-results-table tbody tr.table-danger {
        border-left: 3px solid var(--bs-danger);
    }

    .stu-results-table tbody td {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        min-width: 0;
        padding: 0;
        border: 0;
        background: transparent;
        box-shadow: none;
        text-align: right !important;
        white-space: normal;
    }

    .stu-results-table tbody td::before {
        content: attr(data-label);
        flex: 0 0 auto;
        color: var(--bs-secondary-color);
        font-size: 0.72rem;
        text-align: left;
    }

    .stu-results-table tbody td:first-child {
        display: block;
        grid-column: 1 / -1;
        padding-bottom: 0.7rem;
        border-bottom: 1px solid var(--stu-border);
        text-align: left !important;
    }

    .stu-results-table tbody td:first-child::before {
        content: none;
    }

    .stu-results-table tbody td:nth-child(5),
    .stu-results-table tbody td:last-child {
        grid-column: 1 / -1;
    }

    .stu-results-table tbody td:nth-child(5) > .d-flex {
        flex: 1;
        min-width: 0;
    }
}
</style>
@endonce
