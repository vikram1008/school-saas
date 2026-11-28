<div class="d-flex align-items-center justify-content-between px-2 mb-3">
    <span class="text-uppercase text-muted fw-bold" style="font-size: 0.7rem; letter-spacing: 0.08em;">
        UI Component Docs
    </span>
    <span class="badge bg-label-primary rounded-pill" style="font-size: 0.68rem;">
        {{ $totalSections }} Guides
    </span>
</div>

<ul class="nav flex-column gap-1 doc-sidebar-nav" id="{{ $navId ?? 'docSidebarNav' }}">
    @foreach ($groupedSections as $category => $items)
        <li class="doc-sidebar-header {{ $loop->first ? 'mt-0' : 'mt-3' }}" data-doc-category>
            {{ $category }}
        </li>

        @foreach ($items as $slug => $item)
            @php
                $isActive = $currentSection === $slug;
            @endphp
            <li class="nav-item" data-doc-item data-search="{{ strtolower($item['label'] . ' ' . $item['title'] . ' ' . ($item['tag'] ?? '') . ' ' . $category) }}">
                <a href="{{ route('components.showcase', ['section' => $slug]) }}"
                   class="nav-link {{ $isActive ? 'active' : '' }}">
                    <span class="doc-sidebar-link-main">
                        <i class="ti tabler-{{ $item['icon'] }} {{ $isActive ? 'text-white' : 'text-' . $item['color'] }}"></i>
                        <span class="doc-sidebar-link-label">{{ $item['label'] }}</span>
                    </span>
                    @if (!empty($item['tag']))
                        <span class="doc-nav-chip">{{ $item['tag'] }}</span>
                    @endif
                </a>
            </li>
        @endforeach
    @endforeach
</ul>

<div class="text-center py-4 px-2 d-none js-sidebar-empty">
    <i class="ti tabler-search-off fs-3 text-muted d-block mb-2"></i>
    <div class="small fw-semibold text-heading">No matching docs</div>
    <div class="small text-muted">Try another keyword</div>
</div>
