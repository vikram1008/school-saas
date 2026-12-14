@props([
    'name' => 'photo',
    'inputId' => null,
    'previewId' => 'photoPreview',
    'currentUrl' => null,
    'placeholderUrl' => null,
    'helperText' => 'Photo — Max 2MB (optional)',
    'uploadLabel' => 'Choose Photo',
    'changeLabel' => 'Change Photo',
    'previewSize' => 96,
    'outputSize' => 600,
])

@php
    $placeholder = $placeholderUrl ?: asset('assets/img/profile-placeholder.svg');
    $initialPreview = $currentUrl ?: $placeholder;
    $resolvedInputId = $inputId ?: ('photoInput_' . uniqid());
    $hasInitialPhoto = filled($currentUrl);
@endphp

<div class="photo-crop-uploader d-inline-flex flex-column align-items-center"
     data-photo-cropper
     data-placeholder-url="{{ $placeholder }}"
     data-initial-url="{{ $initialPreview }}"
     data-has-initial="{{ $hasInitialPhoto ? '1' : '0' }}"
     data-upload-label="{{ $uploadLabel }}"
     data-change-label="{{ $changeLabel }}"
     data-output-size="{{ (int) $outputSize }}">

    <div class="position-relative mb-2 photo-crop-avatar-trigger"
         role="button"
         tabindex="0"
         title="{{ $hasInitialPhoto ? $changeLabel : $uploadLabel }}"
         style="width: {{ (int) $previewSize }}px; height: {{ (int) $previewSize }}px; cursor: pointer;">
        <img id="{{ $previewId }}"
             src="{{ $initialPreview }}"
             alt="Profile photo preview"
             class="rounded-circle w-100 h-100 shadow-sm"
             style="object-fit: cover; border: 3px solid var(--bs-border-color, #e5e7eb); background-color: #f1f4f9;"
             data-photo-preview
             onerror="this.onerror=null; this.src='{{ $placeholder }}';">
        <span class="photo-crop-camera-badge position-absolute bottom-0 end-0 d-inline-flex align-items-center justify-content-center rounded-circle bg-primary text-white shadow-sm"
              style="width: 30px; height: 30px; border: 2px solid #fff;">
            <i class="icon-base ti tabler-camera" style="font-size: 0.95rem;"></i>
        </span>
    </div>

    <input type="file"
           id="{{ $resolvedInputId }}"
           name="{{ $name }}"
           class="d-none @error($name) is-invalid @enderror"
           accept="image/jpeg,image/png,image/webp,image/gif,image/*"
           data-photo-input>

    <div class="d-flex flex-wrap justify-content-center align-items-center gap-2 mt-1">
        <button type="button" class="btn btn-sm btn-outline-primary" data-photo-pick>
            <i class="icon-base ti tabler-upload me-1"></i>
            <span data-photo-pick-label>{{ $hasInitialPhoto ? $changeLabel : $uploadLabel }}</span>
        </button>

        <button type="button"
                class="btn btn-sm btn-outline-secondary {{ $hasInitialPhoto ? '' : 'd-none' }}"
                data-photo-recrop>
            <i class="icon-base ti tabler-crop me-1"></i>Crop
        </button>

        <button type="button"
                class="btn btn-sm btn-outline-danger d-none"
                data-photo-reset>
            <i class="icon-base ti tabler-rotate-2 me-1"></i>Reset
        </button>
    </div>

    <div class="form-text mt-1">{{ $helperText }}</div>

    @error($name)
        <div class="invalid-feedback d-block mt-1">{{ $message }}</div>
    @enderror
</div>

@once
    @push('head')
        <style>
            .photo-crop-avatar-trigger:hover .photo-crop-camera-badge,
            .photo-crop-avatar-trigger:focus-visible .photo-crop-camera-badge {
                transform: scale(1.08);
            }
            .photo-crop-camera-badge {
                transition: transform 0.15s ease;
            }
            .photo-crop-stage-wrap {
                position: relative;
                width: 320px;
                max-width: 100%;
                aspect-ratio: 1 / 1;
                margin: 0 auto;
                border-radius: 0.75rem;
                overflow: hidden;
                background: #0f172a;
                user-select: none;
                -webkit-user-select: none;
                touch-action: none;
                cursor: grab;
            }
            .photo-crop-stage-wrap.is-dragging {
                cursor: grabbing;
            }
            .photo-crop-stage-canvas {
                display: block;
                width: 100%;
                height: 100%;
            }
            .photo-crop-live-preview {
                width: 64px;
                height: 64px;
                border-radius: 50%;
                border: 2px solid var(--bs-border-color, #dee2e6);
                background: #f1f4f9;
                flex-shrink: 0;
            }
        </style>
    @endpush

    @push('scripts')
        <div class="modal fade" id="sharedPhotoCropperModal" tabindex="-1" aria-labelledby="sharedPhotoCropperModalLabel" aria-hidden="true" data-bs-backdrop="static">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title d-flex align-items-center gap-2" id="sharedPhotoCropperModalLabel">
                            <i class="icon-base ti tabler-crop text-primary"></i>
                            Crop Profile Photo
                        </h5>
                        <button type="button" class="btn-close" data-crop-cancel aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="photo-crop-stage-wrap mb-3" id="photoCropStageWrap">
                            <canvas id="photoCropStageCanvas" class="photo-crop-stage-canvas"></canvas>
                        </div>

                        <div class="d-flex align-items-center gap-3 mb-3">
                            <canvas id="photoCropLivePreview" class="photo-crop-live-preview" width="64" height="64"></canvas>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label for="photoCropZoomRange" class="form-label mb-0 small fw-semibold">Zoom</label>
                                    <span class="small text-muted" id="photoCropZoomValue">100%</span>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <button type="button" class="btn btn-sm btn-icon btn-outline-secondary" id="photoCropZoomOut" title="Zoom out">
                                        <i class="icon-base ti tabler-minus"></i>
                                    </button>
                                    <input type="range" class="form-range flex-grow-1" id="photoCropZoomRange" min="1" max="4" step="0.01" value="1">
                                    <button type="button" class="btn btn-sm btn-icon btn-outline-secondary" id="photoCropZoomIn" title="Zoom in">
                                        <i class="icon-base ti tabler-plus"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div class="btn-group btn-group-sm" role="group" aria-label="Rotate photo">
                                <button type="button" class="btn btn-outline-secondary" id="photoCropRotateLeft" title="Rotate 90° left">
                                    <i class="icon-base ti tabler-rotate-2 me-1"></i>Rotate Left
                                </button>
                                <button type="button" class="btn btn-outline-secondary" id="photoCropRotateRight" title="Rotate 90° right">
                                    <i class="icon-base ti tabler-rotate-clockwise-2 me-1"></i>Rotate Right
                                </button>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="photoCropResetView">
                                <i class="icon-base ti tabler-refresh me-1"></i>Center
                            </button>
                        </div>
                        <div class="form-text text-center mt-2">
                            Drag to reposition · Scroll or slide to zoom
                        </div>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-label-secondary" data-crop-cancel>Cancel</button>
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="btn btn-outline-secondary d-none" id="photoCropUseOriginal">
                                Use Original
                            </button>
                            <button type="button" class="btn btn-primary" id="photoCropApplyBtn">
                                <i class="icon-base ti tabler-check me-1"></i>Crop &amp; Apply
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script>
        (function () {
            if (window.__photoCropperInitialized) {
                return;
            }
            window.__photoCropperInitialized = true;

            const STAGE_SIZE = 320;
            const MAX_INPUT_BYTES = 15 * 1024 * 1024;
            const MAX_ORIGINAL_BYTES = 2 * 1024 * 1024;

            const instanceState = new WeakMap();
            let activeContext = null;

            function getModalElements() {
                const modalEl = document.getElementById('sharedPhotoCropperModal');
                if (modalEl && modalEl.parentElement !== document.body) {
                    document.body.appendChild(modalEl);
                }
                return {
                    modalEl,
                    stageWrap: document.getElementById('photoCropStageWrap'),
                    stageCanvas: document.getElementById('photoCropStageCanvas'),
                    liveCanvas: document.getElementById('photoCropLivePreview'),
                    zoomRange: document.getElementById('photoCropZoomRange'),
                    zoomValue: document.getElementById('photoCropZoomValue'),
                    zoomInBtn: document.getElementById('photoCropZoomIn'),
                    zoomOutBtn: document.getElementById('photoCropZoomOut'),
                    rotateLeftBtn: document.getElementById('photoCropRotateLeft'),
                    rotateRightBtn: document.getElementById('photoCropRotateRight'),
                    resetViewBtn: document.getElementById('photoCropResetView'),
                    useOriginalBtn: document.getElementById('photoCropUseOriginal'),
                    applyBtn: document.getElementById('photoCropApplyBtn'),
                };
            }

            function notifyWarning(message) {
                if (window.Swal) {
                    window.Swal.mixin({
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 3500,
                        timerProgressBar: true,
                    }).fire({
                        icon: 'warning',
                        title: message,
                    });
                } else {
                    alert(message);
                }
            }

            function assignFileToInput(input, file) {
                const dt = new DataTransfer();
                if (file) {
                    dt.items.add(file);
                }
                input.files = dt.files;
            }

            function updateWrapperUi(wrapper, previewSrc, isModified) {
                const state = instanceState.get(wrapper);
                const previewImg = wrapper.querySelector('[data-photo-preview]');
                const pickLabel = wrapper.querySelector('[data-photo-pick-label]');
                const recropBtn = wrapper.querySelector('[data-photo-recrop]');
                const resetBtn = wrapper.querySelector('[data-photo-reset]');

                if (previewImg && previewSrc) {
                    previewImg.src = previewSrc;
                }

                const hasPhoto = isModified || wrapper.dataset.hasInitial === '1';
                if (pickLabel) {
                    pickLabel.textContent = hasPhoto
                        ? (wrapper.dataset.changeLabel || 'Change Photo')
                        : (wrapper.dataset.uploadLabel || 'Choose Photo');
                }
                if (recropBtn) {
                    recropBtn.classList.toggle('d-none', !hasPhoto);
                }
                if (resetBtn) {
                    resetBtn.classList.toggle('d-none', !isModified);
                }
                if (state) {
                    state.isModified = isModified;
                }
            }

            function getRotatedDimensions(img, rotation) {
                const swap = Math.abs(rotation % 180) === 90;
                return {
                    rw: swap ? img.naturalHeight : img.naturalWidth,
                    rh: swap ? img.naturalWidth : img.naturalHeight,
                };
            }

            function getMinScale(img, rotation) {
                const { rw, rh } = getRotatedDimensions(img, rotation);
                return Math.max(STAGE_SIZE / rw, STAGE_SIZE / rh);
            }

            function clampOffsets() {
                if (!activeContext || !activeContext.img) {
                    return;
                }
                const { img, rotation, zoom } = activeContext;
                const { rw, rh } = getRotatedDimensions(img, rotation);
                const scale = getMinScale(img, rotation) * zoom;
                const sw = rw * scale;
                const sh = rh * scale;
                const maxX = Math.max(0, (sw - STAGE_SIZE) / 2);
                const maxY = Math.max(0, (sh - STAGE_SIZE) / 2);
                activeContext.offsetX = Math.min(maxX, Math.max(-maxX, activeContext.offsetX));
                activeContext.offsetY = Math.min(maxY, Math.max(-maxY, activeContext.offsetY));
            }

            function drawImageTransformed(ctx, targetSize, img, rotation, zoom, offsetX, offsetY) {
                const scale = getMinScale(img, rotation) * zoom;
                const ratio = targetSize / STAGE_SIZE;
                ctx.clearRect(0, 0, targetSize, targetSize);
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, targetSize, targetSize);

                ctx.save();
                ctx.translate(targetSize / 2 + offsetX * ratio, targetSize / 2 + offsetY * ratio);
                ctx.rotate((rotation * Math.PI) / 180);
                ctx.scale(scale * ratio, scale * ratio);
                ctx.drawImage(img, -img.naturalWidth / 2, -img.naturalHeight / 2, img.naturalWidth, img.naturalHeight);
                ctx.restore();
            }

            function renderStage() {
                if (!activeContext || !activeContext.img) {
                    return;
                }
                const els = getModalElements();
                const dpr = Math.min(window.devicePixelRatio || 1, 2);
                const canvasSize = STAGE_SIZE * dpr;

                if (els.stageCanvas.width !== canvasSize || els.stageCanvas.height !== canvasSize) {
                    els.stageCanvas.width = canvasSize;
                    els.stageCanvas.height = canvasSize;
                }

                clampOffsets();

                const ctx = els.stageCanvas.getContext('2d');
                drawImageTransformed(
                    ctx,
                    canvasSize,
                    activeContext.img,
                    activeContext.rotation,
                    activeContext.zoom,
                    activeContext.offsetX,
                    activeContext.offsetY
                );

                // Dark circular mask outside the avatar crop circle
                const center = canvasSize / 2;
                const radius = canvasSize / 2 - 4 * dpr;

                ctx.save();
                ctx.fillStyle = 'rgba(15, 23, 42, 0.56)';
                ctx.beginPath();
                ctx.rect(0, 0, canvasSize, canvasSize);
                ctx.arc(center, center, radius, 0, Math.PI * 2, true);
                ctx.fill('evenodd');

                // Subtle grid lines inside circle
                ctx.beginPath();
                ctx.arc(center, center, radius, 0, Math.PI * 2);
                ctx.clip();
                ctx.strokeStyle = 'rgba(255, 255, 255, 0.22)';
                ctx.lineWidth = 1 * dpr;
                for (const frac of [1 / 3, 2 / 3]) {
                    const pos = canvasSize * frac;
                    ctx.beginPath();
                    ctx.moveTo(pos, 0);
                    ctx.lineTo(pos, canvasSize);
                    ctx.stroke();
                    ctx.beginPath();
                    ctx.moveTo(0, pos);
                    ctx.lineTo(canvasSize, pos);
                    ctx.stroke();
                }
                ctx.restore();

                // Crisp white circular ring
                ctx.save();
                ctx.strokeStyle = 'rgba(255, 255, 255, 0.92)';
                ctx.lineWidth = 2 * dpr;
                ctx.beginPath();
                ctx.arc(center, center, radius, 0, Math.PI * 2);
                ctx.stroke();
                ctx.restore();

                // Live thumbnail preview
                const liveCtx = els.liveCanvas.getContext('2d');
                drawImageTransformed(
                    liveCtx,
                    els.liveCanvas.width,
                    activeContext.img,
                    activeContext.rotation,
                    activeContext.zoom,
                    activeContext.offsetX,
                    activeContext.offsetY
                );

                els.zoomRange.value = activeContext.zoom.toFixed(2);
                els.zoomValue.textContent = Math.round(activeContext.zoom * 100) + '%';
            }

            function cleanupActiveObjectUrl() {
                if (activeContext && activeContext.objectUrl) {
                    URL.revokeObjectURL(activeContext.objectUrl);
                    activeContext.objectUrl = null;
                }
            }

            function openCropperModal(wrapper, source, pendingFile) {
                const els = getModalElements();
                if (!els.modalEl || !window.bootstrap) {
                    return;
                }

                const img = new Image();
                let objectUrl = null;

                if (source instanceof File) {
                    objectUrl = URL.createObjectURL(source);
                }

                img.onload = function () {
                    activeContext = {
                        wrapper,
                        img,
                        objectUrl,
                        pendingFile: pendingFile || null,
                        rotation: 0,
                        zoom: 1,
                        offsetX: 0,
                        offsetY: 0,
                        dragging: false,
                        dragStartX: 0,
                        dragStartY: 0,
                        startOffsetX: 0,
                        startOffsetY: 0,
                    };

                    const canUseOriginal = Boolean(
                        pendingFile && pendingFile.size <= MAX_ORIGINAL_BYTES
                    );
                    els.useOriginalBtn.classList.toggle('d-none', !canUseOriginal);

                    renderStage();
                    const modal = window.bootstrap.Modal.getOrCreateInstance(els.modalEl);
                    modal.show();
                };

                img.onerror = function () {
                    if (objectUrl) {
                        URL.revokeObjectURL(objectUrl);
                    }
                    const input = wrapper.querySelector('[data-photo-input]');
                    const state = instanceState.get(wrapper);
                    if (input && state) {
                        assignFileToInput(input, state.appliedFile || null);
                    }
                    notifyWarning('Unable to load the selected image.');
                };

                img.src = objectUrl || source;
            }

            function cancelCropper() {
                const els = getModalElements();
                if (activeContext) {
                    const { wrapper, pendingFile } = activeContext;
                    if (pendingFile) {
                        const input = wrapper.querySelector('[data-photo-input]');
                        const state = instanceState.get(wrapper);
                        if (input && state) {
                            assignFileToInput(input, state.appliedFile || null);
                        }
                    }
                    cleanupActiveObjectUrl();
                    activeContext = null;
                }
                if (els.modalEl && window.bootstrap) {
                    window.bootstrap.Modal.getOrCreateInstance(els.modalEl).hide();
                }
            }

            function canvasToBlob(canvas, quality) {
                return new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', quality));
            }

            async function applyCrop() {
                if (!activeContext || !activeContext.img) {
                    return;
                }

                const els = getModalElements();
                const { wrapper, img, rotation, zoom, offsetX, offsetY, pendingFile } = activeContext;
                const state = instanceState.get(wrapper);
                const input = wrapper.querySelector('[data-photo-input]');
                const outputSize = parseInt(wrapper.dataset.outputSize || '600', 10) || 600;

                const outCanvas = document.createElement('canvas');
                outCanvas.width = outputSize;
                outCanvas.height = outputSize;
                const outCtx = outCanvas.getContext('2d');
                drawImageTransformed(outCtx, outputSize, img, rotation, zoom, offsetX, offsetY);

                let blob = await canvasToBlob(outCanvas, 0.92);
                if (blob && blob.size > 1.8 * 1024 * 1024) {
                    blob = await canvasToBlob(outCanvas, 0.8);
                }

                if (!blob) {
                    notifyWarning('Could not process cropped image.');
                    return;
                }

                const rawName = (pendingFile?.name || 'profile-photo').replace(/\.[^.]+$/, '');
                const croppedFile = new File([blob], rawName + '.jpg', {
                    type: 'image/jpeg',
                    lastModified: Date.now(),
                });

                if (state) {
                    if (state.previewObjectUrl) {
                        URL.revokeObjectURL(state.previewObjectUrl);
                    }
                    state.appliedFile = croppedFile;
                    state.sourceFile = pendingFile || state.sourceFile;
                    state.previewObjectUrl = URL.createObjectURL(croppedFile);
                    assignFileToInput(input, croppedFile);
                    updateWrapperUi(wrapper, state.previewObjectUrl, true);
                }

                cleanupActiveObjectUrl();
                activeContext = null;

                if (els.modalEl && window.bootstrap) {
                    window.bootstrap.Modal.getOrCreateInstance(els.modalEl).hide();
                }
            }

            function useOriginalFile() {
                if (!activeContext || !activeContext.pendingFile) {
                    return;
                }
                const els = getModalElements();
                const { wrapper, pendingFile } = activeContext;
                const state = instanceState.get(wrapper);
                const input = wrapper.querySelector('[data-photo-input]');

                if (pendingFile.size > MAX_ORIGINAL_BYTES) {
                    notifyWarning('Original file exceeds 2MB. Please crop it to reduce size.');
                    return;
                }

                if (state) {
                    if (state.previewObjectUrl) {
                        URL.revokeObjectURL(state.previewObjectUrl);
                    }
                    state.appliedFile = pendingFile;
                    state.sourceFile = pendingFile;
                    state.previewObjectUrl = URL.createObjectURL(pendingFile);
                    assignFileToInput(input, pendingFile);
                    updateWrapperUi(wrapper, state.previewObjectUrl, true);
                }

                cleanupActiveObjectUrl();
                activeContext = null;

                if (els.modalEl && window.bootstrap) {
                    window.bootstrap.Modal.getOrCreateInstance(els.modalEl).hide();
                }
            }

            function initModalEvents() {
                const els = getModalElements();
                if (!els.modalEl || els.modalEl.dataset.bound === '1') {
                    return;
                }
                els.modalEl.dataset.bound = '1';

                els.modalEl.querySelectorAll('[data-crop-cancel]').forEach(btn => {
                    btn.addEventListener('click', cancelCropper);
                });

                els.applyBtn.addEventListener('click', applyCrop);
                els.useOriginalBtn.addEventListener('click', useOriginalFile);

                els.zoomRange.addEventListener('input', function () {
                    if (!activeContext) return;
                    activeContext.zoom = Math.min(4, Math.max(1, parseFloat(this.value) || 1));
                    renderStage();
                });

                els.zoomInBtn.addEventListener('click', function () {
                    if (!activeContext) return;
                    activeContext.zoom = Math.min(4, activeContext.zoom + 0.15);
                    renderStage();
                });

                els.zoomOutBtn.addEventListener('click', function () {
                    if (!activeContext) return;
                    activeContext.zoom = Math.max(1, activeContext.zoom - 0.15);
                    renderStage();
                });

                els.rotateLeftBtn.addEventListener('click', function () {
                    if (!activeContext) return;
                    activeContext.rotation = (activeContext.rotation - 90 + 360) % 360;
                    activeContext.offsetX = 0;
                    activeContext.offsetY = 0;
                    renderStage();
                });

                els.rotateRightBtn.addEventListener('click', function () {
                    if (!activeContext) return;
                    activeContext.rotation = (activeContext.rotation + 90) % 360;
                    activeContext.offsetX = 0;
                    activeContext.offsetY = 0;
                    renderStage();
                });

                els.resetViewBtn.addEventListener('click', function () {
                    if (!activeContext) return;
                    activeContext.rotation = 0;
                    activeContext.zoom = 1;
                    activeContext.offsetX = 0;
                    activeContext.offsetY = 0;
                    renderStage();
                });

                els.stageWrap.addEventListener('wheel', function (e) {
                    if (!activeContext) return;
                    e.preventDefault();
                    const delta = e.deltaY < 0 ? 0.1 : -0.1;
                    activeContext.zoom = Math.min(4, Math.max(1, activeContext.zoom + delta));
                    renderStage();
                }, { passive: false });

                els.stageWrap.addEventListener('pointerdown', function (e) {
                    if (!activeContext) return;
                    activeContext.dragging = true;
                    activeContext.dragStartX = e.clientX;
                    activeContext.dragStartY = e.clientY;
                    activeContext.startOffsetX = activeContext.offsetX;
                    activeContext.startOffsetY = activeContext.offsetY;
                    els.stageWrap.classList.add('is-dragging');
                    els.stageWrap.setPointerCapture(e.pointerId);
                });

                els.stageWrap.addEventListener('pointermove', function (e) {
                    if (!activeContext || !activeContext.dragging) return;
                    const rect = els.stageWrap.getBoundingClientRect();
                    const scaleFactor = STAGE_SIZE / (rect.width || STAGE_SIZE);
                    activeContext.offsetX = activeContext.startOffsetX + (e.clientX - activeContext.dragStartX) * scaleFactor;
                    activeContext.offsetY = activeContext.startOffsetY + (e.clientY - activeContext.dragStartY) * scaleFactor;
                    renderStage();
                });

                const stopDrag = function (e) {
                    if (!activeContext || !activeContext.dragging) return;
                    activeContext.dragging = false;
                    els.stageWrap.classList.remove('is-dragging');
                    try {
                        els.stageWrap.releasePointerCapture(e.pointerId);
                    } catch (_) {}
                };

                els.stageWrap.addEventListener('pointerup', stopDrag);
                els.stageWrap.addEventListener('pointercancel', stopDrag);
            }

            function initUploaders() {
                initModalEvents();

                document.querySelectorAll('[data-photo-cropper]').forEach(wrapper => {
                    if (instanceState.has(wrapper)) {
                        return;
                    }

                    const input = wrapper.querySelector('[data-photo-input]');
                    const pickBtn = wrapper.querySelector('[data-photo-pick]');
                    const avatarTrigger = wrapper.querySelector('.photo-crop-avatar-trigger');
                    const recropBtn = wrapper.querySelector('[data-photo-recrop]');
                    const resetBtn = wrapper.querySelector('[data-photo-reset]');

                    instanceState.set(wrapper, {
                        appliedFile: null,
                        sourceFile: null,
                        previewObjectUrl: null,
                        isModified: false,
                    });

                    const triggerFilePicker = function () {
                        input?.click();
                    };

                    pickBtn?.addEventListener('click', triggerFilePicker);
                    avatarTrigger?.addEventListener('click', triggerFilePicker);
                    avatarTrigger?.addEventListener('keydown', function (e) {
                        if (e.key === 'Enter' || e.key === ' ') {
                            e.preventDefault();
                            triggerFilePicker();
                        }
                    });

                    input?.addEventListener('change', function () {
                        const file = this.files && this.files[0];
                        if (!file) {
                            return;
                        }

                        if (!file.type.startsWith('image/')) {
                            const state = instanceState.get(wrapper);
                            assignFileToInput(input, state?.appliedFile || null);
                            notifyWarning('Please select a valid image file (JPG, PNG, or WebP).');
                            return;
                        }

                        if (file.size > MAX_INPUT_BYTES) {
                            const state = instanceState.get(wrapper);
                            assignFileToInput(input, state?.appliedFile || null);
                            notifyWarning('Image is too large (max 15MB before cropping).');
                            return;
                        }

                        openCropperModal(wrapper, file, file);
                    });

                    recropBtn?.addEventListener('click', function () {
                        const state = instanceState.get(wrapper);
                        if (state?.sourceFile) {
                            openCropperModal(wrapper, state.sourceFile, state.sourceFile);
                            return;
                        }
                        if (wrapper.dataset.hasInitial === '1' && wrapper.dataset.initialUrl) {
                            openCropperModal(wrapper, wrapper.dataset.initialUrl, null);
                        }
                    });

                    resetBtn?.addEventListener('click', function () {
                        const state = instanceState.get(wrapper);
                        if (state) {
                            if (state.previewObjectUrl) {
                                URL.revokeObjectURL(state.previewObjectUrl);
                                state.previewObjectUrl = null;
                            }
                            state.appliedFile = null;
                            state.sourceFile = null;
                        }
                        assignFileToInput(input, null);
                        updateWrapperUi(wrapper, wrapper.dataset.initialUrl, false);
                    });
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initUploaders);
            } else {
                initUploaders();
            }
        })();
        </script>
    @endpush
@endonce
