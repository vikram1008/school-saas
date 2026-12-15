<style>
    .school-cal-layout {
        display: flex;
        align-items: flex-start;
        gap: 1.25rem;
        position: relative;
    }

    .school-cal-sidebar-card {
        width: 295px;
        flex: 0 0 295px;
        border: 1px solid var(--bs-border-color);
        border-radius: 1rem;
        background: var(--bs-card-bg);
        box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }

    .school-cal-main-card {
        flex: 1 1 auto;
        min-width: 0;
        border: 1px solid var(--bs-border-color);
        border-radius: 1rem;
        background: var(--bs-card-bg);
        box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
        padding: 1.25rem 1.35rem;
    }

    @media (max-width: 991.98px) {
        .school-cal-layout {
            display: block;
        }

        .school-cal-sidebar-card {
            position: fixed;
            top: 0;
            left: -320px;
            bottom: 0;
            width: 300px;
            z-index: 1085;
            border-radius: 0;
            overflow-y: auto;
            transition: left 0.22s ease;
        }

        .school-cal-sidebar-card.show {
            left: 0;
        }
    }

    /* Override Vuexy app-calendar negative margins so the calendar grid sits cleanly inside its card */
    .school-cal-layout .fc .fc-view-harness,
    .school-cal-layout .fc .fc-view-container {
        margin-inline: 0 !important;
    }

    .school-cal-layout .fc .fc-scrollgrid {
        border: 1px solid var(--bs-border-color) !important;
        border-radius: 0.75rem;
        overflow: hidden;
    }

    .school-cal-layout .fc .fc-scrollgrid th,
    .school-cal-layout .fc .fc-scrollgrid td {
        border-color: var(--bs-border-color);
    }

    .school-cal-layout .fc .fc-header-toolbar {
        margin-bottom: 1rem !important;
        gap: 0.5rem;
    }

    .school-cal-filter-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.34rem 0.5rem;
        border-radius: 0.5rem;
        transition: background-color 0.15s ease;
        cursor: pointer;
    }

    .school-cal-filter-item:hover {
        background-color: rgba(105, 108, 255, 0.06);
    }

    .school-cal-dot {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        display: inline-block;
        flex-shrink: 0;
    }

    .fc .fc-event-school,
    .fc .fc-event-linked {
        border-radius: 0.42rem !important;
        padding: 0.16rem 0.45rem !important;
        font-size: 0.78rem !important;
        font-weight: 500;
        cursor: pointer;
        border-left-width: 3px !important;
        border-left-style: solid !important;
    }

    .fc .fc-event-linked {
        border-style: dashed !important;
        border-left-style: solid !important;
    }

    .fc .bg-label-primary { border-left-color: #696cff !important; }
    .fc .bg-label-danger { border-left-color: #ea5455 !important; }
    .fc .bg-label-warning { border-left-color: #ff9f43 !important; }
    .fc .bg-label-success { border-left-color: #28c76f !important; }
    .fc .bg-label-info { border-left-color: #00cfe8 !important; }
    .fc .bg-label-secondary { border-left-color: #64748b !important; }

    .fc .fc-daygrid-day.fc-day-sun {
        background-color: rgba(234, 84, 85, 0.03);
    }

    .fc .fc-daygrid-day.fc-day-sun .fc-daygrid-day-number {
        color: #ea5455;
        font-weight: 600;
    }

    .color-pill-radio {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.35rem 0.65rem;
        border-radius: 50rem;
        border: 1px solid var(--bs-border-color);
        cursor: pointer;
        font-size: 0.78rem;
        font-weight: 600;
        transition: all 0.15s ease;
    }

    .btn-check:checked + .color-pill-radio {
        border-color: currentColor;
        box-shadow: 0 0 0 2px rgba(105, 108, 255, 0.18);
        background-color: rgba(105, 108, 255, 0.08);
    }

    .cal-stat-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.42rem 0.85rem;
        border-radius: 0.65rem;
        border: 1px solid var(--bs-border-color);
        background: var(--bs-card-bg);
        font-size: 0.8rem;
    }

    .upcoming-event-row {
        border-left: 3px solid transparent;
        padding: 0.45rem 0.65rem;
        border-radius: 0.5rem;
        background: var(--bs-body-bg);
    }

    #calEventFormModal .flatpickr-wrapper {
        display: block;
        width: 100%;
    }

    #calEventFormModal .flatpickr-calendar.open {
        z-index: 1096;
    }

    #calEventFormModal .flatpickr-input[readonly] {
        background-color: var(--bs-body-bg);
        cursor: pointer;
    }
</style>
