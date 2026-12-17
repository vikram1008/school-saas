<style>
    .bnr-choice-card {
        cursor: pointer;
        border: 1.5px solid var(--bs-border-color);
        border-radius: 0.875rem;
        background: var(--bs-card-bg);
        transition: border-color 0.18s ease, box-shadow 0.18s ease, transform 0.15s ease, background-color 0.18s ease;
    }

    .bnr-choice-card:hover {
        border-color: rgba(var(--bs-primary-rgb), 0.55);
        transform: translateY(-1px);
    }

    .bnr-choice-card.is-selected {
        border-color: var(--bs-primary);
        background-color: rgba(var(--bs-primary-rgb), 0.045);
        box-shadow: 0 4px 14px rgba(var(--bs-primary-rgb), 0.12);
    }

    .bnr-check-dot {
        width: 20px;
        height: 20px;
        border-radius: 50%;
        border: 1.5px solid var(--bs-border-color);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.72rem;
        color: transparent;
        flex-shrink: 0;
        transition: all 0.18s ease;
    }

    .bnr-choice-card.is-selected .bnr-check-dot {
        background-color: var(--bs-primary);
        border-color: var(--bs-primary);
        color: #fff;
    }

    /* Refined Color Theme Swatch Grid */
    .bnr-swatch-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(122px, 1fr));
        gap: 0.65rem;
    }

    .bnr-swatch-tile {
        cursor: pointer;
        border: 1.5px solid var(--bs-border-color);
        border-radius: 0.85rem;
        padding: 0.6rem 0.7rem;
        background: var(--bs-card-bg);
        display: flex;
        align-items: center;
        gap: 0.6rem;
        text-align: start;
        transition: border-color 0.18s ease, box-shadow 0.18s ease, transform 0.15s ease;
    }

    .bnr-swatch-tile:hover {
        border-color: rgba(var(--bs-primary-rgb), 0.5);
        transform: translateY(-1px);
    }

    .bnr-swatch-tile.is-selected {
        border-color: var(--bs-primary);
        background-color: rgba(var(--bs-primary-rgb), 0.045);
        box-shadow: 0 0 0 2px rgba(var(--bs-primary-rgb), 0.15);
    }

    .bnr-swatch-dot {
        width: 28px;
        height: 28px;
        border-radius: 0.55rem;
        flex-shrink: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: transparent;
        border: 1px solid rgba(15, 23, 42, 0.14);
        transition: color 0.15s ease;
    }

    .bnr-swatch-tile.is-selected .bnr-swatch-dot {
        color: #fff;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.45);
    }

    /* Sleek Segmented Language Switcher */
    .bnr-segmented {
        display: inline-flex;
        align-items: center;
        padding: 3px;
        border-radius: 999px;
        background-color: rgba(var(--bs-primary-rgb), 0.08);
        border: 1px solid rgba(var(--bs-primary-rgb), 0.14);
        gap: 2px;
    }

    .bnr-segmented-btn {
        border: 0;
        background: transparent;
        color: var(--bs-secondary-color);
        font-size: 0.74rem;
        font-weight: 600;
        padding: 0.25rem 0.7rem;
        border-radius: 999px;
        cursor: pointer;
        transition: all 0.18s ease;
    }

    .bnr-segmented-btn.is-active {
        background-color: var(--bs-card-bg);
        color: var(--bs-primary);
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.12);
    }

    /* Clean Summary List (no gray box) */
    .bnr-summary-box {
        border: 1px solid var(--bs-border-color);
        border-radius: 0.875rem;
        background: var(--bs-card-bg);
        padding: 0.85rem 1rem;
    }

    .bnr-swatch-label {
        font-size: 0.78rem;
        font-weight: 600;
        color: var(--bs-heading-color);
        line-height: 1.2;
    }

    /* Icon Picker Grid */
    .bnr-icon-grid {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
    }

    .bnr-icon-btn {
        cursor: pointer;
        border: 1.5px solid var(--bs-border-color);
        border-radius: 0.75rem;
        padding: 0.45rem 0.7rem;
        background: var(--bs-card-bg);
        color: var(--bs-body-color);
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        font-size: 0.8rem;
        font-weight: 500;
        transition: all 0.15s ease;
    }

    .bnr-icon-btn:hover {
        border-color: rgba(var(--bs-primary-rgb), 0.5);
    }

    .bnr-icon-btn.is-selected {
        border-color: var(--bs-primary);
        background: rgba(var(--bs-primary-rgb), 0.08);
        color: var(--bs-primary);
        font-weight: 600;
    }

    /* Image Dropzone */
    .bnr-dropzone {
        border: 2px dashed var(--bs-border-color);
        border-radius: 0.9rem;
        background: rgba(var(--bs-primary-rgb), 0.02);
        cursor: pointer;
        transition: border-color 0.2s ease, background-color 0.2s ease;
    }

    .bnr-dropzone:hover,
    .bnr-dropzone.is-dragover {
        border-color: var(--bs-primary);
        background: rgba(var(--bs-primary-rgb), 0.05);
    }

    /* Sticky Preview Column */
    .bnr-sticky-sidebar {
        position: sticky;
        top: 1.25rem;
    }

    .bnr-preview-frame {
        border: 1px solid var(--bs-border-color);
        border-radius: 1rem;
        background: var(--bs-body-bg);
        padding: 0.85rem;
    }

    .flatpickr-wrapper {
        width: 100%;
    }

    .flatpickr-input[readonly] {
        background-color: var(--bs-body-bg);
        cursor: pointer;
    }
</style>
