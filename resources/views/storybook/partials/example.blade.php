@php
    $description = $description ?? null;
    $canvas = $canvas ?? false;
    $previewTabId = $id . '-preview';
    $codeTabId = $id . '-blade';
    $codeBlockId = 'code-' . $id;
@endphp

<div class="doc-section mb-5" id="{{ $id }}">
    <div class="d-flex flex-wrap align-items-baseline justify-content-between gap-2 mb-2">
        <h4 class="fw-bold mb-0 text-heading">{{ $title }}</h4>
        <a href="#{{ $id }}" class="text-muted small text-decoration-none doc-anchor-link" aria-label="Link to {{ $title }}">#</a>
    </div>

    @if ($description)
        <p class="text-muted mb-3">{!! $description !!}</p>
    @endif

    <div class="doc-example">
        <div class="doc-example-toolbar">
            <ul class="nav nav-tabs-example" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#{{ $previewTabId }}" type="button" role="tab" aria-selected="true">
                        <i class="ti tabler-eye"></i>
                        <span>Preview</span>
                    </button>
                </li>
                @if (isset($code))
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#{{ $codeTabId }}" type="button" role="tab" aria-selected="false">
                            <i class="ti tabler-code"></i>
                            <span>Blade</span>
                        </button>
                    </li>
                @endif
            </ul>

            <div class="pb-1 d-flex align-items-center gap-2">
                <button type="button"
                        class="btn btn-xs {{ $canvas ? 'btn-label-primary' : 'btn-label-secondary' }} rounded-pill d-inline-flex align-items-center gap-1 js-canvas-toggle"
                        data-target="#{{ $previewTabId }}"
                        title="Toggle dotted canvas background">
                    <i class="ti tabler-grid-dots"></i>
                    <span class="d-none d-sm-inline">Canvas</span>
                </button>
            </div>
        </div>

        <div class="tab-content doc-example-content p-0">
            <div class="tab-pane fade show active doc-example-pane {{ $canvas ? 'doc-example-canvas' : '' }}" id="{{ $previewTabId }}" role="tabpanel">
                {{ $slot }}
            </div>

            @if (isset($code))
                <div class="tab-pane fade doc-example-pane position-relative" id="{{ $codeTabId }}" role="tabpanel">
                    <div class="doc-clipboard">
                        <span class="doc-code-lang">Blade</span>
                        <button type="button" class="btn-clipboard" data-target="#{{ $codeBlockId }}">
                            <i class="ti tabler-copy"></i>
                            <span>Copy</span>
                        </button>
                    </div>
                    <pre class="docs-code" id="{{ $codeBlockId }}"><code>{{ trim($code) }}</code></pre>
                </div>
            @endif
        </div>
    </div>
</div>
