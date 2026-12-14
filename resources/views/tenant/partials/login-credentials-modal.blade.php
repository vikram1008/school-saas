@php
    $modalId = $modalId ?? 'loginCredentialsModal';
    $portalKey = $portalKey ?? null;
    $loginUrl = match ($portalKey) {
        \App\Models\TenantUser::PORTAL_STAFF => route('tenant.staff.login'),
        null => route('tenant.login'),
        default => route('tenant.login', ['portal' => $portalKey]),
    };
    $schoolName = $schoolName ?? (tenant('school_name') ?? config('app.name'));
    $loginMobile = $loginMobile ?? null;
    $defaultPasswordValue = $defaultPasswordValue ?? null;
    $canManage = $canManage ?? false;
    $resetRoute = $resetRoute ?? null;
    $resetDefaultInput = $resetDefaultInput ?? null;
    $displayLoginIdentifier = $user?->displayLoginId() ?? '';
    $loginIdentifierLabel = $loginIdentifierLabel ?? ($user?->login_id ? 'Login ID' : 'Username / Email');

    $copyLines = [
        'School: ' . $schoolName,
        'Portal: ' . $portalLabel,
        'Name: ' . $personName,
        'Login URL: ' . $loginUrl,
    ];
    if ($user) {
        $copyLines[] = $loginIdentifierLabel . ': ' . $displayLoginIdentifier;
    }
    if ($loginMobile) {
        $copyLines[] = 'Mobile Login: ' . $loginMobile;
    }
    $copyLines[] = 'Default Password: ' . ($defaultPasswordValue ?: $defaultPasswordNote);
    $copyPayload = implode("\n", $copyLines);

    $slipPayload = [
        'school' => $schoolName,
        'portal' => $portalLabel,
        'name' => $personName,
        'url' => $loginUrl,
        'usernameLabel' => $loginIdentifierLabel,
        'username' => $displayLoginIdentifier,
        'mobile' => $loginMobile,
        'defaultPassword' => $defaultPasswordValue ?: $defaultPasswordNote,
    ];
@endphp

<div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-bottom">
                <div class="d-flex align-items-center gap-2">
                    <span class="avatar-initial rounded bg-label-primary p-1.5 d-inline-flex align-items-center justify-content-center">
                        <i class="icon-base ti tabler-lock-square-rounded"></i>
                    </span>
                    <div>
                        <h5 class="modal-title mb-0">{{ $cardTitle ?? 'Portal Login Info' }}</h5>
                        <small class="text-muted">{{ $personName }} &bull; {{ $portalLabel }}</small>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    @if($user)
                        <span class="badge rounded-pill {{ $user->is_active ? 'bg-label-success' : 'bg-label-danger' }}">
                            {{ $user->is_active ? 'Active' : 'Disabled' }}
                        </span>
                    @else
                        <span class="badge bg-label-warning rounded-pill">Not Linked</span>
                    @endif
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>

            <div class="modal-body">
                @if($user)
                    <div class="p-3 rounded border bg-light-subtle">
                        <div class="mb-3">
                            <span class="text-uppercase text-muted fw-semibold d-block" style="font-size: 0.72rem; letter-spacing: 0.4px;">Login URL</span>
                            <div class="d-flex align-items-center justify-content-between gap-2 mt-1">
                                <a href="{{ $loginUrl }}" target="_blank" class="small text-primary text-truncate fw-medium">{{ $loginUrl }}</a>
                                <button type="button" class="btn btn-xs btn-icon btn-outline-secondary flex-shrink-0"
                                        data-copy-text="{{ $loginUrl }}"
                                        data-copy-label="Login URL"
                                        onclick="copyCredField(this)"
                                        title="Copy Login URL">
                                    <i class="icon-base ti tabler-copy"></i>
                                </button>
                            </div>
                        </div>

                        <div class="mb-3">
                            <span class="text-uppercase text-muted fw-semibold d-block" style="font-size: 0.72rem; letter-spacing: 0.4px;">{{ $loginIdentifierLabel }}</span>
                            <div class="d-flex align-items-center justify-content-between gap-2 mt-1">
                                <code class="text-primary fw-bold small text-break">{{ $displayLoginIdentifier }}</code>
                                <button type="button" class="btn btn-xs btn-icon btn-outline-secondary flex-shrink-0"
                                        data-copy-text="{{ $displayLoginIdentifier }}"
                                        data-copy-label="{{ $loginIdentifierLabel }}"
                                        onclick="copyCredField(this)"
                                        title="Copy {{ $loginIdentifierLabel }}">
                                    <i class="icon-base ti tabler-copy"></i>
                                </button>
                            </div>
                        </div>

                        @if($loginMobile)
                            <div class="mb-3">
                                <span class="text-uppercase text-muted fw-semibold d-block" style="font-size: 0.72rem; letter-spacing: 0.4px;">Mobile Login</span>
                                <div class="d-flex align-items-center justify-content-between gap-2 mt-1">
                                    <code class="text-dark fw-semibold small">{{ $loginMobile }}</code>
                                    <button type="button" class="btn btn-xs btn-icon btn-outline-secondary flex-shrink-0"
                                            data-copy-text="{{ $loginMobile }}"
                                            data-copy-label="Mobile number"
                                            onclick="copyCredField(this)"
                                            title="Copy Mobile">
                                        <i class="icon-base ti tabler-copy"></i>
                                    </button>
                                </div>
                            </div>
                        @endif

                        <div>
                            <span class="text-uppercase text-muted fw-semibold d-block" style="font-size: 0.72rem; letter-spacing: 0.4px;">Default Password</span>
                            <small class="text-muted d-block mt-1">
                                {{ $defaultPasswordNote }}
                                @if($defaultPasswordValue)
                                    <code class="text-dark ms-1">{{ $defaultPasswordValue }}</code>
                                @endif
                            </small>
                        </div>
                    </div>
                @else
                    <div class="alert alert-warning small mb-0">
                        <i class="icon-base ti tabler-alert-triangle me-1"></i>
                        No login account is currently linked to this record.
                    </div>
                @endif
            </div>

            <div class="modal-footer justify-content-between flex-wrap gap-2">
                @if($user)
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-primary btn-sm"
                                data-copy-text="{{ $copyPayload }}"
                                onclick="copyCredBundle(this)">
                            <i class="icon-base ti tabler-clipboard me-1"></i> Copy Details
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm"
                                data-slip="{{ json_encode($slipPayload) }}"
                                onclick="printLoginSlip(this)">
                            <i class="icon-base ti tabler-printer me-1"></i> Print Slip
                        </button>
                    </div>
                    @if($canManage)
                        <button type="button" class="btn btn-primary btn-sm"
                                data-bs-dismiss="modal"
                                data-bs-toggle="modal"
                                data-bs-target="#resetPasswordModal">
                            <i class="icon-base ti tabler-key me-1"></i> Reset Password
                        </button>
                    @endif
                @elseif($canManage && $resetRoute)
                    <form action="{{ $resetRoute }}" method="POST" class="w-100">
                        @csrf
                        @if($resetDefaultInput)
                            <input type="hidden" name="password" value="{{ $resetDefaultInput }}">
                        @endif
                        <button type="submit" class="btn btn-primary btn-sm w-100">
                            <i class="icon-base ti tabler-user-plus me-1"></i> Generate Login Account
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>

@once
@push('head')
<style>
    .swal2-container.swal2-top-end {
        z-index: 1090;
        padding: 1rem;
    }
    .swal2-container .swal2-popup.swal2-toast {
        width: auto !important;
        max-width: min(380px, calc(100vw - 2rem));
        padding: 0.65rem 1rem !important;
        overflow: hidden;
        border-radius: 0.75rem !important;
        background-color: var(--app-surface-bg, var(--bs-paper-bg, #ffffff)) !important;
        border: 1px solid var(--app-border-subtle, rgba(67, 89, 113, 0.14)) !important;
        box-shadow: var(--app-shadow-elevated, 0 10px 28px rgba(67, 89, 113, 0.16)) !important;
        align-items: center;
    }
    .swal2-container .swal2-popup.swal2-toast.colored-toast.swal2-icon-success {
        border-left: 3px solid var(--bs-success, #28c76f) !important;
    }
    .swal2-container .swal2-popup.swal2-toast .swal2-title {
        font-size: 0.875rem !important;
        font-weight: 600 !important;
        line-height: 1.4 !important;
        margin: 0 !important;
        padding: 0 !important;
        color: var(--bs-heading-color, var(--bs-body-color)) !important;
    }
    .swal2-container .swal2-popup.swal2-toast .swal2-icon {
        font-size: 0.72rem !important;
        margin: 0 0.65rem 0 0 !important;
    }
    .swal2-container .swal2-popup.swal2-toast .swal2-timer-progress-bar {
        height: 3px;
        background: rgba(var(--bs-success-rgb, 40, 199, 111), 0.65);
    }
    #loginSlipPrintArea {
        display: none;
    }
    @media print {
        body.printing-login-slip > *:not(#loginSlipPrintArea) {
            display: none !important;
        }
        body.printing-login-slip #loginSlipPrintArea {
            display: block !important;
            padding: 24px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            color: #222;
        }
    }
</style>
@endpush

@push('scripts')
<script>
    function showCopyToast(message) {
        if (typeof Swal !== 'undefined') {
            Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 2500,
                timerProgressBar: true,
                customClass: {
                    popup: 'colored-toast',
                },
            }).fire({
                icon: 'success',
                title: message,
            });
            return;
        }

        const toastWrap = document.createElement('div');
        toastWrap.className = 'toast align-items-center text-bg-success border-0 show position-fixed top-0 end-0 m-3';
        toastWrap.style.zIndex = '2000';
        toastWrap.setAttribute('role', 'alert');

        const inner = document.createElement('div');
        inner.className = 'd-flex';
        const body = document.createElement('div');
        body.className = 'toast-body';
        body.textContent = message;
        inner.appendChild(body);
        toastWrap.appendChild(inner);
        document.body.appendChild(toastWrap);

        setTimeout(function () {
            toastWrap.remove();
        }, 2500);
    }

    function copyTextToClipboard(text, container, onSuccess) {
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(onSuccess).catch(function () {
                fallbackCopyText(text, container, onSuccess);
            });
            return;
        }
        fallbackCopyText(text, container, onSuccess);
    }

    function fallbackCopyText(text, container, onSuccess) {
        const host = container || document.body;
        const textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.setAttribute('readonly', '');
        textarea.style.position = 'fixed';
        textarea.style.top = '0';
        textarea.style.left = '0';
        textarea.style.opacity = '0';
        textarea.style.pointerEvents = 'none';
        host.appendChild(textarea);
        textarea.focus();
        textarea.select();
        textarea.setSelectionRange(0, textarea.value.length);
        let ok = false;
        try {
            ok = document.execCommand('copy');
        } catch (e) {
            ok = false;
        }
        host.removeChild(textarea);
        if (ok && typeof onSuccess === 'function') {
            onSuccess();
        }
    }

    function copyCredField(btn) {
        const text = btn.getAttribute('data-copy-text') || '';
        const label = btn.getAttribute('data-copy-label') || 'Value';
        const container = btn.closest('.modal-content') || document.body;
        copyTextToClipboard(text, container, function () {
            const orig = btn.innerHTML;
            btn.innerHTML = '<i class="icon-base ti tabler-check text-success"></i>';
            showCopyToast(label + ' copied to clipboard!');
            setTimeout(function () { btn.innerHTML = orig; }, 1500);
        });
    }

    function copyCredBundle(btn) {
        const text = btn.getAttribute('data-copy-text') || '';
        const container = btn.closest('.modal-content') || document.body;
        copyTextToClipboard(text, container, function () {
            const orig = btn.innerHTML;
            btn.innerHTML = '<i class="icon-base ti tabler-check me-1"></i> Copied!';
            setTimeout(function () { btn.innerHTML = orig; }, 1800);
        });
    }

    function printLoginSlip(btn) {
        let data = {};
        try {
            data = JSON.parse(btn.getAttribute('data-slip') || '{}');
        } catch (e) {
            return;
        }

        const existing = document.getElementById('loginSlipPrintArea');
        if (existing) {
            existing.remove();
        }

        const printArea = document.createElement('div');
        printArea.id = 'loginSlipPrintArea';

        const slip = document.createElement('div');
        slip.style.cssText = 'border:2px dashed #444;border-radius:10px;padding:24px;max-width:480px;margin:0 auto;background:#fff;color:#222;';

        const h2 = document.createElement('h2');
        h2.style.cssText = 'margin:0 0 4px;font-size:18px;text-align:center;font-weight:700;';
        h2.textContent = data.school || '';
        slip.appendChild(h2);

        const sub = document.createElement('div');
        sub.style.cssText = 'text-align:center;color:#666;font-size:13px;margin-bottom:16px;';
        sub.textContent = (data.portal || '') + ' — Login Slip';
        slip.appendChild(sub);

        const table = document.createElement('table');
        table.style.cssText = 'width:100%;border-collapse:collapse;font-size:14px;';
        const rows = [
            ['Name', data.name || '', false],
            ['Login URL', data.url || '', true],
            [data.usernameLabel || 'Login ID', data.username || '', true],
        ];
        if (data.mobile) {
            rows.push(['Mobile Login', data.mobile, true]);
        }
        rows.push(['Default Password', data.defaultPassword || '', true]);

        rows.forEach(function (item) {
            const tr = document.createElement('tr');
            const th = document.createElement('th');
            th.style.cssText = 'text-align:left;padding:8px 6px;border-bottom:1px solid #eee;vertical-align:top;width:38%;color:#555;font-weight:600;';
            th.textContent = item[0];
            const td = document.createElement('td');
            td.style.cssText = 'text-align:left;padding:8px 6px;border-bottom:1px solid #eee;vertical-align:top;';
            if (item[2]) {
                const code = document.createElement('code');
                code.style.cssText = 'background:#f3f4f6;padding:2px 6px;border-radius:4px;font-size:13px;word-break:break-all;color:#111;';
                code.textContent = item[1];
                td.appendChild(code);
            } else {
                const strong = document.createElement('strong');
                strong.textContent = item[1];
                td.appendChild(strong);
            }
            tr.appendChild(th);
            tr.appendChild(td);
            table.appendChild(tr);
        });
        slip.appendChild(table);

        const note = document.createElement('div');
        note.style.cssText = 'margin-top:14px;font-size:12px;color:#666;text-align:center;';
        note.textContent = 'Please change your password after your first login.';
        slip.appendChild(note);

        printArea.appendChild(slip);
        document.body.appendChild(printArea);
        document.body.classList.add('printing-login-slip');

        const cleanup = function () {
            document.body.classList.remove('printing-login-slip');
            if (printArea.parentNode) {
                printArea.parentNode.removeChild(printArea);
            }
            window.removeEventListener('afterprint', cleanup);
        };

        window.addEventListener('afterprint', cleanup);
        setTimeout(function () {
            window.print();
            setTimeout(cleanup, 1500);
        }, 50);
    }
</script>
@endpush
@endonce
