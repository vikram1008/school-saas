<script>
document.addEventListener('DOMContentLoaded', function () {
    'use strict';

    const calendarEl = document.getElementById('schoolCalendar');
    if (!calendarEl || typeof window.Calendar === 'undefined') {
        return;
    }

    const CAN_MANAGE = @json((bool) ($canManage ?? false));
    const EVENTS_URL = @json($eventsUrl);
    const PRINT_BASE_URL = @json($printUrl);
    const YEAR_VIEW_BASE_URL = @json($yearViewUrl ?? '');
    const PRINT_YEAR_BASE_URL = @json($printYearUrl ?? '');
    const STORE_URL = @json($storeUrl ?? '');
    const UPDATE_URL_TEMPLATE = @json($updateUrlTemplate ?? '');
    const MOVE_URL_TEMPLATE = @json($moveUrlTemplate ?? '');
    const DESTROY_URL_TEMPLATE = @json($destroyUrlTemplate ?? '');
    const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const LOCALE_CODE = @json(\App\Support\LocaleManager::htmlLang());

    const I18N = {
        today: @json(__('calendar.toolbar.today')),
        month: @json(__('calendar.toolbar.month')),
        week: @json(__('calendar.toolbar.week')),
        list: @json(__('calendar.toolbar.list')),
        filters: @json(__('calendar.toolbar.filters')),
        addTitle: @json(__('calendar.modal.add_title')),
        editTitle: @json(__('calendar.modal.edit_title')),
        saveBtn: @json(__('calendar.actions.save')),
        updateBtn: @json(__('calendar.actions.update')),
        to: @json(__('calendar.modal.to')),
        everyone: @json(__('calendar.modal.everyone')),
        confirmDeleteTitle: @json(__('calendar.modal.confirm_delete_title')),
        confirmDeleteText: @json(__('calendar.modal.confirm_delete_text')),
        confirmDeleteYes: @json(__('calendar.modal.confirm_delete_yes')),
        deleteFailed: @json(__('calendar.modal.delete_failed')),
        moveFailed: @json(__('calendar.modal.move_failed')),
        saveFailed: @json(__('calendar.modal.save_failed')),
    };

    const selectAllCategories = document.getElementById('calSelectAllCategories');
    const categoryCheckboxes = Array.from(document.querySelectorAll('.js-cal-category-filter'));
    const toggleExams = document.getElementById('calToggleExams');
    const toggleMilestones = document.getElementById('calToggleMilestones');
    const childFilter = document.getElementById('calChildFilter');
    const printBtn = document.getElementById('btnPrintWallCalendar');
    const yearViewBtn = document.getElementById('btnFullYearView');
    const printYearBtn = document.getElementById('btnPrintYearCalendar');
    const miniFlatpickrEl = document.getElementById('calMiniFlatpickr');
    const sidebarEl = document.getElementById('app-calendar-sidebar');
    const overlayEl = document.querySelector('.app-overlay');

    const detailModalEl = document.getElementById('calEventDetailModal');
    const detailModal = detailModalEl ? new bootstrap.Modal(detailModalEl) : null;

    const formModalEl = document.getElementById('calEventFormModal');
    const formModal = formModalEl ? new bootstrap.Modal(formModalEl) : null;
    const eventForm = document.getElementById('calEventForm');
    const formErrorsEl = document.getElementById('calFormErrors');
    const formModalTitle = document.getElementById('calFormModalTitle');
    const btnOpenAdd = document.getElementById('btnOpenAddEventModal');
    const btnDelete = document.getElementById('btnDeleteCalEvent');
    const btnSave = document.getElementById('btnSaveCalEvent');

    const inputTitle = document.getElementById('calInputTitle');
    const inputTitleHi = document.getElementById('calInputTitleHi');
    const inputCategory = document.getElementById('calInputCategory');
    const inputAudience = document.getElementById('calInputAudience');
    const classTargetWrap = document.getElementById('calClassTargetWrap');
    const classCheckboxes = Array.from(document.querySelectorAll('.js-cal-target-class'));
    const inputStartDate = document.getElementById('calInputStartDate');
    const inputEndDate = document.getElementById('calInputEndDate');
    const inputAllDay = document.getElementById('calInputAllDay');
    const timeRows = Array.from(document.querySelectorAll('.cal-time-row'));
    const inputStartTime = document.getElementById('calInputStartTime');
    const inputEndTime = document.getElementById('calInputEndTime');
    const inputLocation = document.getElementById('calInputLocation');
    const inputIsHoliday = document.getElementById('calInputIsHoliday');
    const inputIsPublished = document.getElementById('calInputIsPublished');
    const inputDescription = document.getElementById('calInputDescription');

    let editingEventId = null;
    let colorTouchedManually = false;

    function formatDateYmd(dateObj) {
        const y = dateObj.getFullYear();
        const m = String(dateObj.getMonth() + 1).padStart(2, '0');
        const d = String(dateObj.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    function subtractOneDay(dateObj) {
        const copy = new Date(dateObj.getTime());
        copy.setDate(copy.getDate() - 1);
        return copy;
    }

    function updateNavigationLinks(currentDate) {
        if (!currentDate) return;
        const m = String(currentDate.getMonth() + 1);
        const y = String(currentDate.getFullYear());
        const examsParam = toggleExams ? (toggleExams.checked ? '1' : '0') : '1';
        const milestonesParam = toggleMilestones ? (toggleMilestones.checked ? '1' : '0') : '1';

        if (printBtn) {
            const url = new URL(PRINT_BASE_URL, window.location.origin);
            url.searchParams.set('month', m);
            url.searchParams.set('year', y);
            url.searchParams.set('include_exams', examsParam);
            url.searchParams.set('include_milestones', milestonesParam);
            printBtn.href = url.toString();
        }

        if (yearViewBtn && YEAR_VIEW_BASE_URL) {
            const url = new URL(YEAR_VIEW_BASE_URL, window.location.origin);
            url.searchParams.set('year', y);
            yearViewBtn.href = url.toString();
        }

        if (printYearBtn && PRINT_YEAR_BASE_URL) {
            const url = new URL(PRINT_YEAR_BASE_URL, window.location.origin);
            url.searchParams.set('year', y);
            url.searchParams.set('include_exams', examsParam);
            url.searchParams.set('include_milestones', milestonesParam);
            printYearBtn.href = url.toString();
        }
    }

    function showToast(icon, title) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: icon,
                title: title,
                showConfirmButton: false,
                timer: 2600,
                timerProgressBar: true
            });
        }
    }

    let miniCal = null;
    if (miniFlatpickrEl && typeof flatpickr !== 'undefined') {
        miniCal = flatpickr(miniFlatpickrEl, {
            monthSelectorType: 'static',
            inline: true,
            onChange: function (selectedDates) {
                if (selectedDates[0]) {
                    calendar.gotoDate(selectedDates[0]);
                }
            }
        });
    }

    const urlParams = new URLSearchParams(window.location.search);
    const initialMonth = parseInt(urlParams.get('month') || '', 10);
    const initialYear = parseInt(urlParams.get('year') || '', 10);
    const initialDate = (!Number.isNaN(initialYear) && !Number.isNaN(initialMonth) && initialMonth >= 1 && initialMonth <= 12)
        ? `${initialYear}-${String(initialMonth).padStart(2, '0')}-01`
        : undefined;

    const calendar = new window.Calendar(calendarEl, {
        plugins: [
            window.dayGridPlugin,
            window.timegridPlugin,
            window.listPlugin,
            window.interactionPlugin
        ],
        initialView: 'dayGridMonth',
        initialDate: initialDate,
        locale: LOCALE_CODE === 'hi' ? 'hi' : 'en',
        height: 'auto',
        navLinks: true,
        dayMaxEvents: 3,
        nowIndicator: true,
        editable: CAN_MANAGE,
        selectable: CAN_MANAGE,
        selectMirror: CAN_MANAGE,
        headerToolbar: {
            left: 'sidebarToggle,prev,next,today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,listMonth'
        },
        buttonText: {
            today: I18N.today,
            month: I18N.month,
            week: I18N.week,
            list: I18N.list
        },
        customButtons: {
            sidebarToggle: {
                text: I18N.filters,
                click: function () {
                    sidebarEl?.classList.toggle('show');
                    overlayEl?.classList.toggle('show');
                }
            }
        },
        events: function (fetchInfo, successCallback, failureCallback) {
            const url = new URL(EVENTS_URL, window.location.origin);
            url.searchParams.set('start', fetchInfo.startStr.slice(0, 10));
            url.searchParams.set('end', fetchInfo.endStr.slice(0, 10));

            const selectedCategories = categoryCheckboxes.filter(c => c.checked).map(c => c.value);
            url.searchParams.set('categories', selectedCategories.join(','));
            url.searchParams.set('include_exams', toggleExams?.checked ? '1' : '0');
            url.searchParams.set('include_milestones', toggleMilestones?.checked ? '1' : '0');
            if (childFilter && childFilter.value) {
                url.searchParams.set('student_id', childFilter.value);
            }

            fetch(url.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            })
                .then(res => {
                    if (!res.ok) throw new Error('Failed to load events');
                    return res.json();
                })
                .then(data => successCallback(data))
                .catch(err => failureCallback(err));
        },
        datesSet: function (info) {
            const activeMidDate = new Date((info.start.getTime() + info.end.getTime()) / 2);
            const activeRef = info.view.type === 'dayGridMonth' ? info.view.currentStart : activeMidDate;
            updateNavigationLinks(activeRef);
            if (miniCal) {
                miniCal.jumpToDate(info.view.currentStart);
            }
            const toggleBtn = calendarEl.querySelector('.fc-sidebarToggle-button');
            if (toggleBtn) {
                toggleBtn.classList.add('d-lg-none');
            }
        },
        dateClick: function (info) {
            if (!CAN_MANAGE) return;
            openCreateModal(info.dateStr, info.dateStr);
        },
        select: function (info) {
            if (!CAN_MANAGE) return;
            const startStr = info.startStr.slice(0, 10);
            let endDateObj = info.end ? new Date(info.end.getTime()) : new Date(info.start.getTime());
            if (info.allDay && info.end) {
                endDateObj = subtractOneDay(endDateObj);
            }
            const endStr = formatDateYmd(endDateObj);
            openCreateModal(startStr, endStr < startStr ? startStr : endStr);
            calendar.unselect();
        },
        eventClick: function (info) {
            const props = info.event.extendedProps || {};
            if (!CAN_MANAGE || props.readonly || props.source !== 'school_event') {
                openDetailModal(info.event);
                return;
            }
            openEditModal(info.event);
        },
        eventDrop: function (info) {
            persistEventMove(info);
        },
        eventResize: function (info) {
            persistEventMove(info);
        }
    });

    calendar.render();

    if (overlayEl) {
        overlayEl.addEventListener('click', function () {
            sidebarEl?.classList.remove('show');
            overlayEl.classList.remove('show');
        });
    }

    if (selectAllCategories) {
        selectAllCategories.addEventListener('change', function () {
            categoryCheckboxes.forEach(cb => { cb.checked = selectAllCategories.checked; });
            calendar.refetchEvents();
        });
    }

    categoryCheckboxes.forEach(cb => {
        cb.addEventListener('change', function () {
            if (selectAllCategories) {
                selectAllCategories.checked = categoryCheckboxes.every(item => item.checked);
            }
            calendar.refetchEvents();
        });
    });

    toggleExams?.addEventListener('change', () => {
        updateNavigationLinks(calendar.getDate());
        calendar.refetchEvents();
    });
    toggleMilestones?.addEventListener('change', () => {
        updateNavigationLinks(calendar.getDate());
        calendar.refetchEvents();
    });
    childFilter?.addEventListener('change', () => calendar.refetchEvents());

    function openDetailModal(fcEvent) {
        if (!detailModal) return;
        const p = fcEvent.extendedProps || {};
        const color = p.color || 'primary';

        const catBadge = document.getElementById('detailCategoryBadge');
        catBadge.className = `badge rounded-pill bg-label-${color}`;
        catBadge.textContent = p.categoryLabel || 'Event';

        document.getElementById('detailReadonlyBadge').classList.toggle('d-none', p.source === 'school_event');
        document.getElementById('detailHolidayBadge').classList.toggle('d-none', !p.isHoliday);

        document.getElementById('detailTitle').textContent = fcEvent.title;
        const hiEl = document.getElementById('detailTitleHi');
        if (p.titleHi) {
            hiEl.textContent = p.titleHi;
            hiEl.classList.remove('d-none');
        } else {
            hiEl.classList.add('d-none');
        }

        const startDate = p.startDate || fcEvent.startStr.slice(0, 10);
        const endDate = p.endDate || startDate;
        document.getElementById('detailDateText').textContent = startDate === endDate
            ? startDate
            : `${startDate} ${I18N.to} ${endDate}`;

        const timeRow = document.getElementById('detailTimeRow');
        if (!p.allDay && (p.startTime || p.endTime)) {
            document.getElementById('detailTimeText').textContent = `${p.startTime || ''} – ${p.endTime || ''}`.trim();
            timeRow.classList.remove('d-none');
        } else {
            timeRow.classList.add('d-none');
        }

        const locRow = document.getElementById('detailLocationRow');
        if (p.location) {
            document.getElementById('detailLocationText').textContent = p.location;
            locRow.classList.remove('d-none');
        } else {
            locRow.classList.add('d-none');
        }

        document.getElementById('detailAudienceText').textContent = p.audienceLabel || I18N.everyone;

        const descBox = document.getElementById('detailDescriptionBox');
        if (p.description) {
            document.getElementById('detailDescriptionText').textContent = p.description;
            descBox.classList.remove('d-none');
        } else {
            descBox.classList.add('d-none');
        }

        detailModal.show();
    }

    if (!CAN_MANAGE || !eventForm || !formModal) {
        return;
    }

    let startDatePicker = null;
    let endDatePicker = null;
    let startTimePicker = null;
    let endTimePicker = null;

    if (typeof flatpickr !== 'undefined') {
        startDatePicker = flatpickr(inputStartDate, {
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'D, d M Y',
            allowInput: false,
            static: true,
            onChange: function (_selectedDates, dateStr) {
                if (endDatePicker) {
                    endDatePicker.set('minDate', dateStr || null);
                    const curEnd = inputEndDate.value;
                    if (!curEnd || (dateStr && curEnd < dateStr)) {
                        endDatePicker.setDate(dateStr, false);
                    }
                }
            }
        });

        endDatePicker = flatpickr(inputEndDate, {
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'D, d M Y',
            allowInput: false,
            static: true
        });

        startTimePicker = flatpickr(inputStartTime, {
            enableTime: true,
            noCalendar: true,
            dateFormat: 'H:i',
            altInput: true,
            altFormat: 'h:i K',
            allowInput: false,
            time_24hr: false,
            minuteIncrement: 5,
            static: true
        });

        endTimePicker = flatpickr(inputEndTime, {
            enableTime: true,
            noCalendar: true,
            dateFormat: 'H:i',
            altInput: true,
            altFormat: 'h:i K',
            allowInput: false,
            time_24hr: false,
            minuteIncrement: 5,
            static: true
        });

        formModalEl.addEventListener('hide.bs.modal', function () {
            startDatePicker?.close();
            endDatePicker?.close();
            startTimePicker?.close();
            endTimePicker?.close();
        });
    }

    function setPickerValue(picker, inputEl, val) {
        if (picker) {
            if (val) {
                picker.setDate(val, false);
            } else {
                picker.clear();
            }
        } else if (inputEl) {
            inputEl.value = val || '';
        }
    }

    function syncAudienceVisibility() {
        const isClasses = inputAudience.value === 'classes';
        classTargetWrap?.classList.toggle('d-none', !isClasses);
    }

    function syncTimeVisibility() {
        const showTime = !inputAllDay.checked;
        timeRows.forEach(row => row.classList.toggle('d-none', !showTime));
    }

    function setSelectedColor(color) {
        const radio = document.getElementById(`calColor_${color}`);
        if (radio) radio.checked = true;
    }

    function clearFormErrors() {
        formErrorsEl.classList.add('d-none');
        formErrorsEl.innerHTML = '';
    }

    function openCreateModal(startStr = null, endStr = null) {
        editingEventId = null;
        colorTouchedManually = false;
        clearFormErrors();
        eventForm.reset();

        const todayStr = formatDateYmd(new Date());
        const startVal = startStr || todayStr;
        const endVal = endStr || startVal;

        formModalTitle.textContent = I18N.addTitle;
        btnSave.innerHTML = `<i class="ti tabler-device-floppy me-1"></i> ${I18N.saveBtn}`;
        btnDelete.classList.add('d-none');

        inputCategory.value = 'school_event';
        inputAudience.value = 'all';
        setPickerValue(startDatePicker, inputStartDate, startVal);
        if (endDatePicker) {
            endDatePicker.set('minDate', startVal);
        }
        setPickerValue(endDatePicker, inputEndDate, endVal);
        inputAllDay.checked = true;
        setPickerValue(startTimePicker, inputStartTime, '09:00');
        setPickerValue(endTimePicker, inputEndTime, '11:00');
        inputIsHoliday.checked = false;
        inputIsPublished.checked = true;
        classCheckboxes.forEach(cb => { cb.checked = false; });
        setSelectedColor('primary');

        syncAudienceVisibility();
        syncTimeVisibility();
        formModal.show();
    }

    function openEditModal(fcEvent) {
        const p = fcEvent.extendedProps || {};
        editingEventId = p.eventId || fcEvent.id;
        colorTouchedManually = true;
        clearFormErrors();

        const startVal = p.startDate || fcEvent.startStr.slice(0, 10);
        const endVal = p.endDate || startVal;

        formModalTitle.textContent = I18N.editTitle;
        btnSave.innerHTML = `<i class="ti tabler-device-floppy me-1"></i> ${I18N.updateBtn}`;
        btnDelete.classList.remove('d-none');

        inputTitle.value = p.rawTitle || fcEvent.title;
        inputTitleHi.value = p.titleHi || '';
        inputCategory.value = p.category || 'school_event';
        inputAudience.value = p.audienceType || 'all';
        setPickerValue(startDatePicker, inputStartDate, startVal);
        if (endDatePicker) {
            endDatePicker.set('minDate', startVal);
        }
        setPickerValue(endDatePicker, inputEndDate, endVal);
        inputAllDay.checked = Boolean(p.allDay);
        setPickerValue(startTimePicker, inputStartTime, p.startTime || '09:00');
        setPickerValue(endTimePicker, inputEndTime, p.endTime || '11:00');
        inputLocation.value = p.location || '';
        inputIsHoliday.checked = Boolean(p.isHoliday);
        inputIsPublished.checked = p.isPublished !== false;
        inputDescription.value = p.description || '';

        const targetIds = new Set((p.targetClassIds || []).map(Number));
        classCheckboxes.forEach(cb => { cb.checked = targetIds.has(Number(cb.value)); });
        setSelectedColor(p.color || 'primary');

        syncAudienceVisibility();
        syncTimeVisibility();
        formModal.show();
    }

    btnOpenAdd?.addEventListener('click', () => openCreateModal());
    inputAudience?.addEventListener('change', syncAudienceVisibility);
    inputAllDay?.addEventListener('change', syncTimeVisibility);

    document.querySelectorAll('input[name="color"]').forEach(r => {
        r.addEventListener('change', () => { colorTouchedManually = true; });
    });

    inputCategory?.addEventListener('change', function () {
        const opt = inputCategory.selectedOptions[0];
        if (!opt) return;
        if (!editingEventId) {
            inputIsHoliday.checked = opt.dataset.holiday === '1';
        }
        if (!colorTouchedManually && opt.dataset.color) {
            setSelectedColor(opt.dataset.color);
        }
    });

    eventForm.addEventListener('submit', function (e) {
        e.preventDefault();
        clearFormErrors();

        const payload = {
            title: inputTitle.value.trim(),
            title_hi: inputTitleHi.value.trim() || null,
            category: inputCategory.value,
            audience_type: inputAudience.value,
            target_class_ids: classCheckboxes.filter(cb => cb.checked).map(cb => Number(cb.value)),
            start_date: inputStartDate.value,
            end_date: inputEndDate.value || inputStartDate.value,
            all_day: inputAllDay.checked,
            start_time: inputAllDay.checked ? null : inputStartTime.value,
            end_time: inputAllDay.checked ? null : inputEndTime.value,
            color: document.querySelector('input[name="color"]:checked')?.value || 'primary',
            location: inputLocation.value.trim() || null,
            is_holiday: inputIsHoliday.checked,
            is_published: inputIsPublished.checked,
            description: inputDescription.value.trim() || null
        };

        const isUpdate = Boolean(editingEventId);
        const url = isUpdate
            ? UPDATE_URL_TEMPLATE.replace('__ID__', String(editingEventId))
            : STORE_URL;

        btnSave.disabled = true;

        fetch(url, {
            method: isUpdate ? 'PUT' : 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(payload)
        })
            .then(async res => {
                const body = await res.json().catch(() => ({}));
                if (!res.ok) {
                    const messages = body.errors
                        ? Object.values(body.errors).flat()
                        : [body.message || I18N.saveFailed];
                    throw messages;
                }
                return body;
            })
            .then(data => {
                formModal.hide();
                calendar.refetchEvents();
                showToast('success', data.message || I18N.saveBtn);
            })
            .catch(messages => {
                const list = Array.isArray(messages) ? messages : [I18N.saveFailed];
                formErrorsEl.innerHTML = list.map(m => `<div>• ${m}</div>`).join('');
                formErrorsEl.classList.remove('d-none');
            })
            .finally(() => {
                btnSave.disabled = false;
            });
    });

    btnDelete?.addEventListener('click', function () {
        if (!editingEventId) return;

        const proceedDelete = () => {
            const url = DESTROY_URL_TEMPLATE.replace('__ID__', String(editingEventId));
            btnDelete.disabled = true;
            fetch(url, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
                .then(res => {
                    if (!res.ok) throw new Error('Delete failed');
                    return res.json();
                })
                .then(data => {
                    formModal.hide();
                    calendar.refetchEvents();
                    showToast('success', data.message || 'Deleted');
                })
                .catch(() => {
                    showToast('error', I18N.deleteFailed);
                })
                .finally(() => {
                    btnDelete.disabled = false;
                });
        };

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: I18N.confirmDeleteTitle,
                text: I18N.confirmDeleteText,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: I18N.confirmDeleteYes,
                cancelButtonText: @json(__('calendar.actions.cancel')),
                customClass: {
                    confirmButton: 'btn btn-danger me-2',
                    cancelButton: 'btn btn-label-secondary'
                },
                buttonsStyling: false
            }).then(result => {
                if (result.isConfirmed) proceedDelete();
            });
        } else if (confirm(I18N.confirmDeleteTitle)) {
            proceedDelete();
        }
    });

    function persistEventMove(info) {
        const fcEvent = info.event;
        const p = fcEvent.extendedProps || {};
        if (!CAN_MANAGE || p.source !== 'school_event' || !p.eventId) {
            info.revert();
            return;
        }

        const startObj = fcEvent.start;
        const startDateStr = formatDateYmd(startObj);
        let endDateStr = startDateStr;

        if (fcEvent.end) {
            const endObj = fcEvent.allDay ? subtractOneDay(fcEvent.end) : fcEvent.end;
            const formattedEnd = formatDateYmd(endObj);
            endDateStr = formattedEnd < startDateStr ? startDateStr : formattedEnd;
        }

        const padTime = d => `${String(d.getHours()).padStart(2, '0')}:${String(d.getMinutes()).padStart(2, '0')}`;
        const url = MOVE_URL_TEMPLATE.replace('__ID__', String(p.eventId));

        fetch(url, {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                start_date: startDateStr,
                end_date: endDateStr,
                all_day: fcEvent.allDay,
                start_time: fcEvent.allDay ? null : padTime(startObj),
                end_time: fcEvent.allDay || !fcEvent.end ? null : padTime(fcEvent.end)
            })
        })
            .then(res => {
                if (!res.ok) throw new Error('Move failed');
                return res.json();
            })
            .then(data => {
                calendar.refetchEvents();
                showToast('success', data.message || 'Rescheduled');
            })
            .catch(() => {
                info.revert();
                showToast('error', I18N.moveFailed);
            });
    }
});
</script>
