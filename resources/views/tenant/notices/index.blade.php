@extends('layouts.tenant')

@section('title', 'Notices')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #f7971e 0%, #ffd200 60%, #ffea70 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 240px; height: 240px; border-radius: 50%; background: rgba(255,255,255,.1); top: -60px; right: -50px; pointer-events: none;"></span>
        <span style="position: absolute; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.07); bottom: -35px; left: 40px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                <div>
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(0,0,0,.12); border:1px solid rgba(0,0,0,.1); color:#5c4200; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                        <i class="ti tabler-bell" style="font-size:.85rem;"></i>
                        Announcements
                    </span>
                    <h4 class="mb-1" style="color:#3d2c00; font-weight:700;">Notices / सूचनाएं</h4>
                    <p class="mb-0" style="color:rgba(61,44,0,.75);">{{ $canPost ? 'Manage school announcements and notices for all stakeholders.' : 'View school announcements and circulars.' }}</p>
                </div>
                @if($canPost)
                <button type="button" class="btn fw-semibold px-4 flex-shrink-0"
                        style="background: rgba(0,0,0,.12); border: 1px solid rgba(0,0,0,.15); color: #3d2c00; border-radius: .75rem;"
                        data-bs-toggle="modal" data-bs-target="#addNoticeModal">
                    <i class="ti tabler-plus me-1"></i> Add Notice
                </button>
                @endif
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible mb-4">
            <i class="icon-base ti tabler-circle-check me-1"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Title / शीर्षक</th>
                        <th>Visible To</th>
                        <th>Published</th>
                        <th>Expires</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($notices as $notice)
                        <tr id="notice-{{ $notice->id }}">
                            <td>
                                <p class="fw-semibold mb-0">{{ $notice->title }}</p>
                                @if($notice->title_hi)
                                    <p class="text-muted small mb-0">
                                        <span class="badge bg-label-warning me-1">हिं</span>
                                        {{ $notice->title_hi }}
                                    </p>
                                @endif
                                @if($notice->content)
                                    <p class="text-muted small mb-0 mt-1">{{ \Illuminate\Support\Str::limit(strip_tags($notice->content), 85) }}</p>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-label-info">
                                    {{ \App\Models\Notice::visibleToLabels()[$notice->visible_to] ?? $notice->visible_to }}
                                </span>
                            </td>
                            <td class="small text-muted">
                                {{ $notice->published_at?->format('d M Y') ?? '—' }}
                            </td>
                            <td class="small text-muted">
                                {{ $notice->expires_at?->format('d M Y') ?? 'No expiry' }}
                            </td>
                            <td class="text-center">
                                <span class="badge bg-label-{{ $notice->is_published ? 'success' : 'secondary' }}">
                                    {{ $notice->is_published ? 'Published' : 'Draft' }}
                                </span>
                            </td>
                            <td class="text-center">
                                <div class="d-flex justify-content-center gap-1">
                                    <button type="button"
                                            class="btn btn-sm btn-icon btn-outline-info"
                                            title="View Notice"
                                            data-bs-toggle="modal"
                                            data-bs-target="#viewNoticeModal{{ $notice->id }}">
                                        <i class="icon-base ti tabler-eye"></i>
                                    </button>
                                    @if($canPost)
                                        <button type="button"
                                                class="btn btn-sm btn-icon btn-outline-warning"
                                                title="Edit Notice"
                                                data-bs-toggle="modal"
                                                data-bs-target="#editNoticeModal{{ $notice->id }}">
                                            <i class="icon-base ti tabler-edit"></i>
                                        </button>
                                        <form action="{{ route('tenant.notices.destroy', $notice) }}"
                                              method="POST"
                                              onsubmit="return confirm('Delete this notice?')">
                                            @csrf @method('DELETE')
                                            <button type="submit"
                                                    class="btn btn-sm btn-icon btn-outline-danger"
                                                    title="Delete Notice">
                                                <i class="icon-base ti tabler-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>

                        {{-- View Modal --}}
                        <div class="modal fade" id="viewNoticeModal{{ $notice->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-lg modal-dialog-centered">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <div>
                                            <h5 class="modal-title mb-1">{{ $notice->title }}</h5>
                                            @if($notice->title_hi)
                                                <p class="text-muted small mb-0">{{ $notice->title_hi }}</p>
                                            @endif
                                        </div>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="d-flex flex-wrap gap-2 mb-3">
                                            <span class="badge bg-label-info">
                                                {{ \App\Models\Notice::visibleToLabels()[$notice->visible_to] ?? $notice->visible_to }}
                                            </span>
                                            <span class="badge bg-label-{{ $notice->is_published ? 'success' : 'secondary' }}">
                                                {{ $notice->is_published ? 'Published' : 'Draft' }}
                                            </span>
                                            @if($notice->published_at)
                                                <span class="text-muted small">
                                                    <i class="icon-base ti tabler-calendar me-1"></i>Published {{ $notice->published_at->format('d M Y') }}
                                                </span>
                                            @endif
                                            @if($notice->expires_at)
                                                <span class="text-muted small">
                                                    <i class="icon-base ti tabler-clock me-1"></i>Expires {{ $notice->expires_at->format('d M Y') }}
                                                </span>
                                            @endif
                                        </div>
                                        <div class="border rounded p-3 bg-light bg-opacity-50" style="white-space: pre-line;">{{ $notice->content }}</div>
                                        @if($notice->content_hi)
                                            <div class="border rounded p-3 bg-light bg-opacity-50 mt-3" style="white-space: pre-line;">
                                                <span class="badge bg-label-warning mb-2">हिंदी</span>
                                                <div>{{ $notice->content_hi }}</div>
                                            </div>
                                        @endif
                                    </div>
                                    <div class="modal-footer justify-content-between">
                                        <small class="text-muted">
                                            @if($notice->publishedBy)
                                                Posted by {{ $notice->publishedBy->name }}
                                            @endif
                                        </small>
                                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        @if($canPost)
                        {{-- Edit Modal --}}
                        <div class="modal fade" id="editNoticeModal{{ $notice->id }}" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <form action="{{ route('tenant.notices.update', $notice) }}"
                                          method="POST">
                                        @csrf @method('PUT')
                                        <div class="modal-header">
                                            <h5 class="modal-title">Edit Notice</h5>
                                            <button type="button" class="btn-close"
                                                    data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            @include('tenant.notices._form', ['notice' => $notice])
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-outline-secondary"
                                                    data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-primary">Save</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        @endif
                    @empty
                        <tr>
                            <td colspan="6" class="p-0">
                                <x-empty-state
                                    icon="speakerphone"
                                    color="info"
                                    title="No Notices Published / कोई सूचना नहीं"
                                    :description="$canPost ? 'There are currently no active announcements or circulars. You can broadcast notices to parents, students, or staff members.' : 'There are currently no active announcements or circulars.'"
                                >
                                    @if($canPost)
                                        <x-slot:action>
                                            <x-button
                                                variant="primary"
                                                icon="plus"
                                                class="rounded-pill px-4"
                                                data-bs-toggle="modal"
                                                data-bs-target="#addNoticeModal"
                                            >
                                                Create Notice / सूचना बनाएं
                                            </x-button>
                                        </x-slot:action>
                                    @endif
                                </x-empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($notices->hasPages())
            <div class="card-footer">{{ $notices->links() }}</div>
        @endif
    </div>
</div>

@if($canPost)
{{-- Add Notice Modal --}}
<div class="modal fade" id="addNoticeModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="{{ route('tenant.notices.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="icon-base ti tabler-speakerphone me-2"></i>Add Notice
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    @include('tenant.notices._form')
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary"
                            data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="icon-base ti tabler-plus me-1"></i> Create Notice
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@if($canPost)
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {

    // Add flatpickr + vendor assets if not already loaded
    document.querySelectorAll('.modal').forEach(function (modal) {
        modal.addEventListener('shown.bs.modal', function () {

            // ── Flatpickr for expiry date ────────────────────────────
            this.querySelectorAll('.notice-expiry').forEach(function (el) {
                // Destroy existing instance first — ensures edit modal
                // always shows the correct pre-filled date
                if (el._flatpickr) {
                    el._flatpickr.destroy();
                }

                var defaultVal = el.dataset.default || el.value || null;

                flatpickr(el, {
                    dateFormat:  'Y-m-d',
                    altInput:    true,
                    altFormat:   'd M Y',
                    minDate:     'today',
                    allowInput:  false,
                    defaultDate: defaultVal || null,
                    appendTo: modal, // Ensures calendar appears within modal
                });
            });

            // ── Hindi autofill re-init for modal fields ──────────────
            if (window.initHindiAutofill) {
                // Reset init flags so fields get re-bound
                this.querySelectorAll('[data-hindi-init]').forEach(function (el) {
                    delete el.dataset.hindiInit;
                });
                window.initHindiAutofill();
            }
        });
    });

    // ── Clear Add Notice modal on open ───────────────────────────────
    var addModal = document.getElementById('addNoticeModal');
    if (addModal) {
        addModal.addEventListener('show.bs.modal', function () {
            // Clear all text inputs and textareas
            this.querySelectorAll('input[type=text], textarea').forEach(function (el) {
                el.value = '';
            });
            // Reset select to default
            var visibleTo = this.querySelector('[name="visible_to"]');
            if (visibleTo) visibleTo.value = 'all';
            // Uncheck publish
            var isPublished = this.querySelector('[name="is_published"]');
            if (isPublished) isPublished.checked = false;
            // Clear flatpickr if already initialized
            var expiryInput = this.querySelector('.notice-expiry');
            if (expiryInput?._flatpickr) {
                expiryInput._flatpickr.clear();
            }
            // Clear data-default so flatpickr opens empty
            if (expiryInput) expiryInput.dataset.default = '';
        });
    }

});
</script>
@endpush
@endif

@endsection