@php
    $existingImageUrl = (isset($banner) && $banner?->exists) ? $banner->imageUrl() : null;
@endphp
<script>
document.addEventListener('DOMContentLoaded', () => {
    const themes = @json($themes);
    const categories = @json($categories);
    const scopes = @json($scopes);
    const existingImageUrl = @json($existingImageUrl);

    let previewLang = 'en';

    const themeGroup = document.getElementById('bannerThemePresetGroup');
    const themeInput = document.getElementById('bannerThemePreset');
    const iconInput = document.getElementById('bannerIcon');
    const imageGroup = document.getElementById('bannerImageUploadGroup');
    const dropzone = document.getElementById('bannerDropzone');
    const dropzoneFilename = document.getElementById('bannerDropzoneFilename');
    const imageInput = document.getElementById('bannerImageInput');
    const removeImageEl = document.getElementById('bannerRemoveImage');

    const titleEl = document.getElementById('bannerTitle');
    const titleHiEl = document.getElementById('bannerTitleHi');
    const messageEl = document.getElementById('bannerMessage');
    const messageHiEl = document.getElementById('bannerMessageHi');
    const ctaLabelEl = document.getElementById('bannerCtaLabel');
    const ctaLabelHiEl = document.getElementById('bannerCtaLabelHi');

    const scopeEl = document.getElementById('bannerTargetScope');
    const permanentEl = document.getElementById('bannerIsPermanent');
    const priorityEl = document.getElementById('bannerPriority');
    const dismissibleEl = document.getElementById('bannerIsDismissible');
    const startDateEl = document.getElementById('bannerStartDate');
    const startTimeEl = document.getElementById('bannerStartTime');
    const endDateEl = document.getElementById('bannerEndDate');
    const endTimeEl = document.getElementById('bannerEndTime');

    const previewCard = document.getElementById('bannerLivePreview');
    const previewIconBox = document.getElementById('previewIconBox');
    const previewIconEl = document.getElementById('previewIconEl');
    const previewBadgeEl = document.getElementById('previewCategoryBadge');
    const previewTitleEl = document.getElementById('previewTitleEl');
    const previewMsgEl = document.getElementById('previewMessageEl');
    const previewCtaEl = document.getElementById('previewCtaEl');
    const previewCtaLabel = document.getElementById('previewCtaLabel');

    let uploadedPreviewDataUrl = null;

    const selectedCategory = () => document.querySelector('.js-category-radio:checked')?.value || 'occasion';
    const selectedDisplayMode = () => document.querySelector('.js-display-mode:checked')?.value || 'theme';

    if (window.jQuery && window.jQuery.fn && window.jQuery.fn.select2) {
        window.jQuery('.banner-select2').select2({
            width: '100%',
            placeholder: 'Search & select...',
            allowClear: true
        });
    }

    let startDateFp = null;
    let startTimeFp = null;
    let endDateFp = null;
    let endTimeFp = null;

    if (typeof flatpickr !== 'undefined') {
        startDateFp = flatpickr(startDateEl, {
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'D, d M Y',
            allowInput: false,
            onChange: (_dates, dateStr) => {
                if (endDateFp) endDateFp.set('minDate', dateStr || null);
                updateSummary();
            }
        });
        endDateFp = flatpickr(endDateEl, {
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'D, d M Y',
            allowInput: false,
            onChange: updateSummary
        });
        startTimeFp = flatpickr(startTimeEl, {
            enableTime: true,
            noCalendar: true,
            dateFormat: 'H:i',
            altInput: true,
            altFormat: 'h:i K',
            allowInput: false,
            time_24hr: false,
            minuteIncrement: 5,
            onChange: updateSummary
        });
        endTimeFp = flatpickr(endTimeEl, {
            enableTime: true,
            noCalendar: true,
            dateFormat: 'H:i',
            altInput: true,
            altFormat: 'h:i K',
            allowInput: false,
            time_24hr: false,
            minuteIncrement: 5,
            onChange: updateSummary
        });
    }

    function syncChoiceCardState(selector) {
        document.querySelectorAll(selector).forEach((input) => {
            const label = document.querySelector(`label[for="${input.id}"]`);
            if (label) {
                label.classList.toggle('is-selected', input.checked);
            }
        });
    }

    function syncScopeVisibility() {
        const currentScope = scopeEl?.value || 'all';
        document.querySelectorAll('.js-scope-group').forEach((group) => {
            group.classList.toggle('d-none', group.dataset.scope !== currentScope);
        });
        updateSummary();
    }

    function syncPermanentVisibility() {
        const isPerm = permanentEl?.checked || selectedCategory() === 'permanent';
        if (selectedCategory() === 'permanent' && permanentEl) {
            permanentEl.checked = true;
        }
        document.querySelectorAll('.js-expiry-field').forEach((el) => {
            el.classList.toggle('d-none', isPerm);
        });
        updateSummary();
    }

    function syncImageVisibility() {
        const isImg = selectedDisplayMode() === 'image';
        imageGroup?.classList.toggle('d-none', !isImg);
        themeGroup?.classList.toggle('d-none', isImg);
        updateLivePreview();
    }

    function setThemePreset(themeKey) {
        if (!themes[themeKey]) return;
        themeInput.value = themeKey;
        document.querySelectorAll('#bannerThemeGrid .bnr-swatch-tile').forEach((tile) => {
            tile.classList.toggle('is-selected', tile.dataset.theme === themeKey);
        });
        updateLivePreview();
    }

    function setIconChoice(iconKey) {
        iconInput.value = iconKey;
        document.querySelectorAll('#bannerIconGrid .bnr-icon-btn').forEach((btn) => {
            btn.classList.toggle('is-selected', btn.dataset.icon === iconKey);
        });
        updateLivePreview();
    }

    function applyPreviewVisualStyle(customBgUrl) {
        const theme = themes[themeInput?.value || 'saffron'] || themes.indigo;
        const cat = categories[selectedCategory()] || categories.occasion;
        const hasBg = Boolean(customBgUrl);

        const textColor = hasBg ? '#ffffff' : theme.text_color;
        const mutedColor = hasBg ? 'rgba(255, 255, 255, 0.92)' : theme.muted_color;
        const badgeBg = hasBg ? 'rgba(255, 255, 255, 0.2)' : theme.badge_bg;
        const badgeText = hasBg ? '#ffffff' : theme.badge_text;
        const borderCol = hasBg ? 'rgba(255, 255, 255, 0.24)' : theme.border;
        const ctaClass = hasBg ? 'btn-light' : (theme.cta_class || 'btn-light');

        if (previewCard) {
            previewCard.style.backgroundImage = hasBg
                ? `linear-gradient(90deg, rgba(15, 23, 42, 0.78) 0%, rgba(15, 23, 42, 0.52) 55%, rgba(15, 23, 42, 0.30) 100%), url("${customBgUrl}")`
                : theme.gradient;
            previewCard.style.backgroundSize = 'cover';
            previewCard.style.backgroundPosition = 'center';
            previewCard.style.color = textColor;
            previewCard.style.border = `1px solid ${borderCol}`;
        }
        if (previewIconBox) {
            previewIconBox.style.background = badgeBg;
            previewIconBox.style.border = `1px solid ${borderCol}`;
            previewIconBox.style.color = badgeText;
        }
        if (previewBadgeEl) {
            previewBadgeEl.textContent = cat.label;
            previewBadgeEl.style.background = badgeBg;
            previewBadgeEl.style.color = badgeText;
        }
        if (previewIconEl) previewIconEl.className = `ti ${iconInput?.value || cat.icon} fs-4`;
        if (previewTitleEl) previewTitleEl.style.color = textColor;
        if (previewMsgEl) previewMsgEl.style.color = mutedColor;

        const ctaVal = previewLang === 'hi'
            ? ((ctaLabelHiEl?.value || '').trim() || (ctaLabelEl?.value || '').trim())
            : (ctaLabelEl?.value || '').trim();

        if (previewCtaEl && previewCtaLabel) {
            previewCtaEl.className = `btn ${ctaClass} btn-xs fw-semibold rounded-pill px-3`;
            if (ctaVal) {
                previewCtaLabel.textContent = ctaVal;
                previewCtaEl.classList.remove('d-none');
            } else {
                previewCtaEl.classList.add('d-none');
            }
        }
    }

    function updateLivePreview() {
        const titleVal = previewLang === 'hi'
            ? ((titleHiEl?.value || '').trim() || (titleEl?.value || '').trim())
            : (titleEl?.value || '').trim();
        const msgVal = previewLang === 'hi'
            ? ((messageHiEl?.value || '').trim() || (messageEl?.value || '').trim())
            : (messageEl?.value || '').trim();

        if (previewTitleEl) {
            previewTitleEl.textContent = titleVal || (previewLang === 'hi' ? 'स्वतंत्रता दिवस की शुभकामनाएँ!' : 'Happy Independence Day!');
        }
        if (previewMsgEl) {
            previewMsgEl.textContent = msgVal || (previewLang === 'hi' ? 'यहाँ आपका हिन्दी संदेश दिखेगा।' : 'Your announcement or festive greeting will appear here.');
        }

        const isImgMode = selectedDisplayMode() === 'image';
        let activeBgUrl = null;
        if (isImgMode) {
            if (uploadedPreviewDataUrl) {
                activeBgUrl = uploadedPreviewDataUrl;
            } else if (existingImageUrl && !removeImageEl?.checked) {
                activeBgUrl = existingImageUrl;
            }
        }

        applyPreviewVisualStyle(activeBgUrl);
    }

    function updateSummary() {
        const portalLabels = Array.from(document.querySelectorAll('.js-portal-audience:checked'))
            .map((cb) => cb.dataset.label)
            .filter(Boolean);
        document.getElementById('summaryPortalsText').textContent = portalLabels.length ? portalLabels.join(', ') : 'None selected';
        document.getElementById('summaryScopeText').textContent = scopes[scopeEl?.value || 'all'] || 'All';

        const sd = startDateEl?.value;
        const st = startTimeEl?.value;
        document.getElementById('summaryStartText').textContent = sd
            ? `${sd}${st ? ' ' + st : ' (00:00)'}`
            : @json(__('banners.labels.immediate'));

        const isPerm = permanentEl?.checked || selectedCategory() === 'permanent';
        const ed = endDateEl?.value;
        const et = endTimeEl?.value;
        document.getElementById('summaryExpiryText').textContent = isPerm
            ? @json(__('banners.labels.permanent'))
            : (ed ? `${ed}${et ? ' ' + et : ' (23:59)'}` : @json(__('banners.labels.permanent')));
    }

    document.querySelectorAll('.js-category-radio').forEach((radio) => {
        radio.addEventListener('change', () => {
            syncChoiceCardState('.js-category-radio');
            if (radio.dataset.defaultTheme) setThemePreset(radio.dataset.defaultTheme);
            if (radio.dataset.defaultIcon) setIconChoice(radio.dataset.defaultIcon);
            if (radio.value === 'emergency') {
                if (dismissibleEl) dismissibleEl.checked = false;
                if (priorityEl) priorityEl.value = Math.max(Number(priorityEl.value || 10), 90);
            }
            syncPermanentVisibility();
            updateLivePreview();
        });
    });

    document.querySelectorAll('.js-display-mode').forEach((radio) => {
        radio.addEventListener('change', () => {
            syncChoiceCardState('.js-display-mode');
            syncImageVisibility();
        });
    });

    document.querySelectorAll('.js-portal-audience').forEach((cb) => {
        cb.addEventListener('change', () => {
            syncChoiceCardState('.js-portal-audience');
            updateSummary();
        });
    });

    document.querySelectorAll('#bannerThemeGrid .bnr-swatch-tile').forEach((tile) => {
        tile.addEventListener('click', () => setThemePreset(tile.dataset.theme));
    });

    document.querySelectorAll('#bannerIconGrid .bnr-icon-btn').forEach((btn) => {
        btn.addEventListener('click', () => setIconChoice(btn.dataset.icon));
    });

    const readSelectedFilePreview = (file) => {
        if (!file) {
            uploadedPreviewDataUrl = null;
            updateLivePreview();
            return;
        }
        dropzoneFilename.textContent = file.name;
        const reader = new FileReader();
        reader.onload = (e) => {
            uploadedPreviewDataUrl = e.target.result;
            updateLivePreview();
        };
        reader.readAsDataURL(file);
    };

    if (dropzone && imageInput) {
        dropzone.addEventListener('click', () => imageInput.click());
        dropzone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropzone.classList.add('is-dragover');
        });
        dropzone.addEventListener('dragleave', () => dropzone.classList.remove('is-dragover'));
        dropzone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropzone.classList.remove('is-dragover');
            if (e.dataTransfer?.files?.length) {
                imageInput.files = e.dataTransfer.files;
                readSelectedFilePreview(e.dataTransfer.files[0]);
            }
        });
        imageInput.addEventListener('change', () => {
            readSelectedFilePreview(imageInput.files?.[0] || null);
        });
    }
    removeImageEl?.addEventListener('change', () => {
        if (removeImageEl.checked) {
            uploadedPreviewDataUrl = null;
        }
        updateLivePreview();
    });

    document.querySelectorAll('.js-preview-lang').forEach((btn) => {
        btn.addEventListener('click', () => {
            previewLang = btn.dataset.lang || 'en';
            document.querySelectorAll('.js-preview-lang').forEach((b) => {
                b.classList.toggle('is-active', b === btn);
            });
            updateLivePreview();
        });
    });

    [titleEl, titleHiEl, messageEl, messageHiEl, ctaLabelEl, ctaLabelHiEl].forEach((el) => {
        el?.addEventListener('input', updateLivePreview);
    });
    scopeEl?.addEventListener('change', syncScopeVisibility);
    permanentEl?.addEventListener('change', syncPermanentVisibility);

    document.querySelectorAll('.js-expiry-preset').forEach((btn) => {
        btn.addEventListener('click', () => {
            const now = new Date();
            let target = new Date(now);
            const preset = btn.dataset.preset;
            if (preset === '3d') target.setDate(now.getDate() + 3);
            if (preset === '7d') target.setDate(now.getDate() + 7);
            if (preset === 'month') target = new Date(now.getFullYear(), now.getMonth() + 1, 0);

            const yyyy = target.getFullYear();
            const mm = String(target.getMonth() + 1).padStart(2, '0');
            const dd = String(target.getDate()).padStart(2, '0');

            if (endDateFp) endDateFp.setDate(`${yyyy}-${mm}-${dd}`, true);
            if (endTimeFp) endTimeFp.setDate('23:59', true);
            if (permanentEl) permanentEl.checked = false;
            syncPermanentVisibility();
        });
    });

    if (window.bootstrap && window.bootstrap.Popover) {
        document.querySelectorAll('[data-bs-toggle="popover"]').forEach((el) => {
            new window.bootstrap.Popover(el);
        });
    }

    syncScopeVisibility();
    syncPermanentVisibility();
    syncImageVisibility();
    updateLivePreview();
    updateSummary();
});
</script>
