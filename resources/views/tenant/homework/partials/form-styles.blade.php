<style>
    .hw-type-card {
        cursor: pointer;
        border: 2px solid var(--bs-border-color);
        border-radius: 0.85rem;
        transition: all 0.18s ease;
        background: var(--bs-card-bg);
        position: relative;
    }

    .hw-type-card:hover {
        border-color: rgba(var(--bs-primary-rgb), 0.45);
        transform: translateY(-1px);
    }

    .hw-type-check {
        width: 22px;
        height: 22px;
        border-radius: 50%;
        border: 2px solid var(--bs-border-color);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 0.8rem;
        color: transparent;
        transition: all 0.18s ease;
    }

    .hw-type-radio:checked + .hw-type-card[data-type="homework"],
    .hw-type-card[data-type="homework"].is-selected {
        border-color: var(--bs-primary);
        background: rgba(var(--bs-primary-rgb), 0.08);
        box-shadow: 0 4px 14px rgba(var(--bs-primary-rgb), 0.16);
    }

    .hw-type-radio:checked + .hw-type-card[data-type="homework"] .hw-type-check,
    .hw-type-card[data-type="homework"].is-selected .hw-type-check {
        background-color: var(--bs-primary);
        border-color: var(--bs-primary);
        color: #fff;
    }

    .hw-type-radio:checked + .hw-type-card[data-type="classwork"],
    .hw-type-card[data-type="classwork"].is-selected {
        border-color: var(--bs-info);
        background: rgba(var(--bs-info-rgb), 0.1);
        box-shadow: 0 4px 14px rgba(var(--bs-info-rgb), 0.16);
    }

    .hw-type-radio:checked + .hw-type-card[data-type="classwork"] .hw-type-check,
    .hw-type-card[data-type="classwork"].is-selected .hw-type-check {
        background-color: var(--bs-info);
        border-color: var(--bs-info);
        color: #fff;
    }

    .hw-dropzone {
        border: 2px dashed rgba(var(--bs-primary-rgb), 0.35);
        border-radius: 0.9rem;
        background: rgba(var(--bs-primary-rgb), 0.025);
        transition: all 0.18s ease;
        cursor: pointer;
    }

    .hw-dropzone:hover,
    .hw-dropzone.is-dragover {
        border-color: var(--bs-primary);
        background: rgba(var(--bs-primary-rgb), 0.06);
    }
</style>
