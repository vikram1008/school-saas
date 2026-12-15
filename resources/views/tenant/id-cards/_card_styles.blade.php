<style>
    :root {
        --id-accent: {{ $cardSettings['accent_color'] ?? ($brandColor ?? '#4f46e5') }};
        --id-accent-dark: color-mix(in srgb, var(--id-accent) 76%, #0f172a);
        --id-accent-soft: color-mix(in srgb, var(--id-accent) 10%, #ffffff);
        --id-accent-border: color-mix(in srgb, var(--id-accent) 28%, #ffffff);
    }

    .id-field-hidden {
        display: none !important;
    }

    .id-card-cell {
        position: relative;
        padding: 2.2mm;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        break-inside: avoid;
        page-break-inside: avoid;
    }

    /* Corner crop / cut marks around each CR80 card or pair */
    .id-crop-tl,
    .id-crop-tr,
    .id-crop-bl,
    .id-crop-br {
        position: absolute;
        width: 2.2mm;
        height: 2.2mm;
        pointer-events: none;
    }

    .id-crop-tl { top: 0; left: 0; border-right: 0.25mm solid #94a3b8; border-bottom: 0.25mm solid #94a3b8; }
    .id-crop-tr { top: 0; right: 0; border-left: 0.25mm solid #94a3b8; border-bottom: 0.25mm solid #94a3b8; }
    .id-crop-bl { bottom: 0; left: 0; border-right: 0.25mm solid #94a3b8; border-top: 0.25mm solid #94a3b8; }
    .id-crop-br { bottom: 0; right: 0; border-left: 0.25mm solid #94a3b8; border-top: 0.25mm solid #94a3b8; }

    .id-card-pair {
        display: flex;
        align-items: stretch;
        gap: 2.5mm;
    }

    .id-card-face {
        position: relative;
        background: #ffffff;
        border: 0.25mm solid #cbd5e1;
        border-radius: 2.4mm;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        color: #0f172a;
        font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, Arial, sans-serif;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.08);
    }

    /* Exact CR80 Physical Card Proportions */
    .id-card-face.is-portrait {
        width: 53.98mm;
        height: 85.6mm;
    }

    .id-card-face.is-landscape {
        width: 85.6mm;
        height: 53.98mm;
    }

    /* Subtle security watermark background */
    .id-card-watermark {
        position: absolute;
        inset: 0;
        background-image: radial-gradient(color-mix(in srgb, var(--id-accent) 7%, transparent) 0.55px, transparent 0.55px);
        background-size: 3mm 3mm;
        pointer-events: none;
        z-index: 0;
    }

    .id-card-content {
        position: relative;
        z-index: 1;
        display: flex;
        flex-direction: column;
        height: 100%;
    }

    /* ── PORTRAIT FRONT ─────────────────────────────── */
    .id-portrait-header {
        background: linear-gradient(135deg, var(--id-accent) 0%, var(--id-accent-dark) 100%);
        color: #ffffff;
        padding: 2.4mm 2.6mm 2.2mm;
        display: flex;
        align-items: center;
        gap: 2mm;
        flex-shrink: 0;
    }

    .id-logo-badge {
        width: 8.5mm;
        height: 8.5mm;
        border-radius: 1.6mm;
        background: #ffffff;
        padding: 0.7mm;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.18);
    }

    .id-logo-badge img {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
        display: block;
    }

    .id-school-meta {
        flex: 1;
        min-width: 0;
    }

    .id-school-title {
        font-size: 7.4pt;
        font-weight: 800;
        line-height: 1.12;
        letter-spacing: 0.02em;
        text-transform: uppercase;
        color: #ffffff;
        margin: 0;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .id-school-sub {
        font-size: 5.2pt;
        line-height: 1.15;
        color: rgba(255, 255, 255, 0.9);
        margin: 0.5mm 0 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .id-ribbon {
        background: var(--id-accent-soft);
        border-top: 0.35mm solid var(--id-accent);
        border-bottom: 0.25mm solid var(--id-accent-border);
        padding: 0.9mm 2.6mm;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1.5mm;
        flex-shrink: 0;
    }

    .id-ribbon-title {
        font-size: 5.7pt;
        font-weight: 800;
        letter-spacing: 0.07em;
        text-transform: uppercase;
        color: var(--id-accent-dark);
    }

    .id-ribbon-year {
        font-size: 5.4pt;
        font-weight: 700;
        color: #ffffff;
        background: var(--id-accent);
        padding: 0.25mm 1.5mm;
        border-radius: 999px;
        white-space: nowrap;
    }

    .id-portrait-hero {
        padding: 2.2mm 2.8mm 1.2mm;
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        flex-shrink: 0;
    }

    .id-photo-wrap {
        position: relative;
        width: 19.5mm;
        height: 22.5mm;
        border-radius: 1.8mm;
        border: 0.45mm solid var(--id-accent);
        background: #f8fafc;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 1.4mm;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.1);
    }

    .id-photo-wrap img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .id-photo-initials {
        font-size: 13pt;
        font-weight: 800;
        color: var(--id-accent-dark);
        letter-spacing: 0.04em;
    }

    .id-blood-pill {
        position: absolute;
        top: 1.8mm;
        right: 2.6mm;
        background: #fee2e2;
        color: #b91c1c;
        border: 0.25mm solid #fca5a5;
        border-radius: 1.2mm;
        padding: 0.35mm 1.3mm;
        font-size: 5.5pt;
        font-weight: 800;
        line-height: 1.1;
    }

    .id-holder-name {
        font-size: 8.4pt;
        font-weight: 800;
        line-height: 1.15;
        color: #0f172a;
        text-transform: uppercase;
        margin: 0;
        max-width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .id-holder-name-hi {
        font-size: 5.8pt;
        font-weight: 600;
        color: #475569;
        margin-top: 0.25mm;
    }

    .id-holder-role {
        display: inline-block;
        margin-top: 0.8mm;
        padding: 0.35mm 2.2mm;
        border-radius: 999px;
        background: var(--id-accent-soft);
        border: 0.2mm solid var(--id-accent-border);
        color: var(--id-accent-dark);
        font-size: 5.8pt;
        font-weight: 700;
        line-height: 1.2;
        max-width: 100%;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .id-details-box {
        padding: 0.8mm 2.8mm 0;
        flex: 1;
        min-height: 0;
    }

    .id-kv-table {
        width: 100%;
        border-collapse: collapse;
    }

    .id-kv-table td {
        padding: 0.42mm 0;
        font-size: 5.8pt;
        line-height: 1.22;
        vertical-align: top;
    }

    .id-kv-key {
        color: #64748b;
        font-weight: 600;
        width: 16.5mm;
        white-space: nowrap;
    }

    .id-kv-sep {
        color: #94a3b8;
        width: 2mm;
        text-align: center;
    }

    .id-kv-val {
        color: #0f172a;
        font-weight: 700;
        word-break: break-word;
    }

    .id-portrait-footer {
        margin-top: auto;
        padding: 1.1mm 2.6mm 1.8mm;
        border-top: 0.2mm dashed #cbd5e1;
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 2mm;
        background: #ffffff;
        flex-shrink: 0;
    }

    .id-barcode-block {
        flex: 1;
        min-width: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
    }

    .id-barcode-svg-wrap {
        width: 100%;
        height: 6.4mm;
        background: #ffffff;
        padding: 0.3mm 0.5mm;
        overflow: hidden;
    }

    .id-barcode-text {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 5pt;
        font-weight: 700;
        letter-spacing: 0.06em;
        color: #0f172a;
        margin-top: 0.35mm;
        line-height: 1;
        max-width: 100%;
        overflow-wrap: anywhere;
        text-align: center;
    }

    .id-sig-block {
        width: 15.5mm;
        flex-shrink: 0;
        text-align: center;
    }

    .id-sig-img-wrap {
        height: 5.5mm;
        display: flex;
        align-items: flex-end;
        justify-content: center;
    }

    .id-sig-img-wrap img {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
        display: block;
    }

    .id-sig-label {
        border-top: 0.2mm solid #475569;
        padding-top: 0.35mm;
        font-size: 4.8pt;
        font-weight: 700;
        color: #334155;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }

    /* ── LANDSCAPE FRONT ────────────────────────────── */
    .id-landscape-header {
        background: linear-gradient(135deg, var(--id-accent) 0%, var(--id-accent-dark) 100%);
        color: #ffffff;
        padding: 1.5mm 2.6mm;
        display: flex;
        align-items: center;
        gap: 2mm;
        flex-shrink: 0;
    }

    .id-landscape-header .id-logo-badge {
        width: 7.4mm;
        height: 7.4mm;
    }

    .id-landscape-header .id-school-title {
        font-size: 7pt;
        -webkit-line-clamp: 1;
        white-space: nowrap;
        display: block;
        text-overflow: ellipsis;
    }

    .id-landscape-badge {
        flex-shrink: 0;
        text-align: right;
    }

    .id-landscape-card-tag {
        display: inline-block;
        background: rgba(255, 255, 255, 0.2);
        border: 0.2mm solid rgba(255, 255, 255, 0.4);
        color: #ffffff;
        font-size: 4.9pt;
        font-weight: 800;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        padding: 0.3mm 1.5mm;
        border-radius: 999px;
    }

    .id-landscape-session {
        display: block;
        font-size: 4.9pt;
        font-weight: 700;
        color: rgba(255, 255, 255, 0.92);
        margin-top: 0.35mm;
    }

    .id-landscape-body {
        flex: 1;
        min-height: 0;
        padding: 1.4mm 2.6mm 0.6mm;
        display: flex;
        gap: 2.4mm;
        align-items: flex-start;
    }

    .id-landscape-photo-col {
        width: 17mm;
        flex-shrink: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
    }

    .id-landscape-photo-col .id-photo-wrap {
        width: 17mm;
        height: 20.5mm;
        margin-bottom: 0;
    }

    .id-landscape-info-col {
        flex: 1;
        min-width: 0;
    }

    .id-landscape-top-row {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 1.5mm;
        margin-bottom: 0.6mm;
    }

    .id-landscape-info-col .id-holder-name {
        font-size: 8pt;
    }

    .id-landscape-info-col .id-holder-role {
        margin-top: 0.4mm;
        font-size: 5.5pt;
        padding: 0.25mm 1.8mm;
    }

    .id-landscape-info-col .id-kv-table td {
        padding: 0.24mm 0;
        font-size: 5.4pt;
        line-height: 1.18;
    }

    .id-landscape-info-col .id-kv-key {
        width: 15.5mm;
    }

    .id-landscape-blood {
        flex-shrink: 0;
        background: #fee2e2;
        color: #b91c1c;
        border: 0.2mm solid #fca5a5;
        border-radius: 1mm;
        padding: 0.25mm 1.2mm;
        font-size: 5.3pt;
        font-weight: 800;
    }

    .id-landscape-footer {
        margin-top: auto;
        padding: 0.7mm 2.6mm 1.1mm;
        border-top: 0.2mm dashed #cbd5e1;
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 3mm;
        background: #ffffff;
        flex-shrink: 0;
    }

    .id-landscape-footer .id-barcode-svg-wrap {
        height: 4.8mm;
    }

    .id-landscape-footer .id-sig-img-wrap {
        height: 4.8mm;
    }

    /* ── BACK SIDE ──────────────────────────────────── */
    .id-back-header {
        background: var(--id-accent);
        color: #ffffff;
        padding: 1.7mm 2.6mm;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1.5mm;
        flex-shrink: 0;
    }

    .id-back-header-title {
        font-size: 5.8pt;
        font-weight: 800;
        letter-spacing: 0.06em;
        text-transform: uppercase;
    }

    .id-back-valid {
        font-size: 5.1pt;
        font-weight: 700;
        background: rgba(255, 255, 255, 0.2);
        padding: 0.25mm 1.4mm;
        border-radius: 999px;
    }

    .id-back-body {
        padding: 1.8mm 2.6mm;
        flex: 1;
        min-height: 0;
        display: flex;
        flex-direction: column;
        gap: 1.2mm;
    }

    .id-back-panel {
        background: #f8fafc;
        border: 0.2mm solid #e2e8f0;
        border-radius: 1.3mm;
        padding: 1.1mm 1.6mm;
    }

    .id-back-label {
        font-size: 4.8pt;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--id-accent-dark);
        margin-bottom: 0.35mm;
    }

    .id-back-text {
        font-size: 5.4pt;
        line-height: 1.25;
        color: #1e293b;
        word-break: break-word;
    }

    .id-back-instructions {
        font-size: 5pt;
        line-height: 1.26;
        color: #475569;
        white-space: pre-line;
    }

    .id-back-school-box {
        margin-top: auto;
        border-top: 0.2mm solid #e2e8f0;
        padding-top: 1mm;
        text-align: center;
    }

    .id-back-school-name {
        font-size: 5.8pt;
        font-weight: 800;
        color: #0f172a;
        text-transform: uppercase;
    }

    .id-back-school-contact {
        font-size: 4.9pt;
        color: #475569;
        line-height: 1.24;
        margin-top: 0.3mm;
    }

    .id-back-footer {
        padding: 0.9mm 2.6mm 1.3mm;
        border-top: 0.2mm dashed #cbd5e1;
        background: #ffffff;
        flex-shrink: 0;
    }

    .id-back-footer .id-barcode-svg-wrap {
        height: 4.8mm;
    }
</style>
