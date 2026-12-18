@php
  $configData = Helper::appClasses();
@endphp
@extends('layouts.commonMaster')

@section('title', $activeSection['title'] . ' - UI Component Docs | School SaaS')

@section('vendor-style')
  @if ($currentSection === 'tables')
    @vite([
      'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
      'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
    ])
  @endif
@endsection

@section('vendor-script')
  @if ($currentSection === 'tables')
    @vite(['resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js'])
  @endif
@endsection

@section('layoutContent')
<div class="doc-shell d-flex flex-column min-vh-100">

  {{-- ── Sticky Frosted Top Navbar ───────────────────────────────────── --}}
  <header class="doc-header-bar">
    <div class="container-xxl">
      <nav class="doc-navbar d-flex align-items-center justify-content-between gap-3" id="layout-navbar">
        <div class="d-flex align-items-center gap-2 flex-shrink-0">
          <button class="btn btn-icon btn-label-secondary d-md-none"
                  type="button"
                  data-bs-toggle="offcanvas"
                  data-bs-target="#docMobileSidebar"
                  aria-controls="docMobileSidebar"
                  aria-label="Open component navigation">
            <i class="ti tabler-menu-2 fs-5"></i>
          </button>

          <a href="{{ url('/') }}" class="doc-brand">
            <span class="avatar-initial rounded-3 bg-label-primary d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 38px; height: 38px;">
              <i class="ti tabler-components text-primary fs-4"></i>
            </span>
            <span class="d-flex flex-column lh-sm">
              <span class="fw-bold text-heading fs-6">School SaaS</span>
              <span class="text-muted" style="font-size: 0.7rem;">Design System</span>
            </span>
          </a>

          <span class="badge bg-label-primary rounded-pill ms-1 text-uppercase fw-semibold d-none d-sm-inline-flex flex-shrink-0" style="font-size: 0.66rem; letter-spacing: 0.06em;">
            UI Docs
          </span>
        </div>

        <div class="d-flex align-items-center gap-2 gap-sm-3 flex-shrink-0">
          {{-- Search Input --}}
          <div class="doc-search-wrap d-none d-lg-flex">
            <i class="ti tabler-search text-muted fs-5 flex-shrink-0"></i>
            <input type="text"
                   id="docSearchInput"
                   placeholder="Search components..."
                   aria-label="Search components" />
            <kbd class="doc-kbd">⌘K</kbd>
          </div>

          {{-- Light / Dark / System Switcher --}}
          <div class="doc-theme-switcher" role="group" aria-label="Color mode switcher">
            <button type="button" class="doc-theme-btn" data-bs-theme-value="light" title="Light Mode">
              <i class="ti tabler-sun"></i>
              <span class="d-none d-sm-inline">Light</span>
            </button>
            <button type="button" class="doc-theme-btn" data-bs-theme-value="dark" title="Dark Mode">
              <i class="ti tabler-moon-stars"></i>
              <span class="d-none d-sm-inline">Dark</span>
            </button>
            <button type="button" class="doc-theme-btn" data-bs-theme-value="system" title="System Preference">
              <i class="ti tabler-device-desktop"></i>
              <span class="d-none d-xl-inline">Auto</span>
            </button>
          </div>

          <a href="{{ route('components.showcase', ['section' => 'tokens']) }}"
             class="btn btn-sm btn-label-secondary rounded-pill d-none d-xl-inline-flex align-items-center gap-1 flex-shrink-0">
            <i class="ti tabler-palette"></i> Tokens
          </a>

          <a href="{{ route('superadmin.dashboard') }}"
             class="btn btn-sm btn-outline-primary rounded-pill d-none d-sm-inline-flex align-items-center gap-1 flex-shrink-0">
            <i class="ti tabler-dashboard"></i> Dashboard
          </a>
        </div>
      </nav>
    </div>
  </header>

  {{-- ── Mobile Offcanvas Sidebar ────────────────────────────────────── --}}
  <div class="offcanvas offcanvas-start" tabindex="-1" id="docMobileSidebar" aria-labelledby="docMobileSidebarLabel">
    <div class="offcanvas-header border-bottom">
      <h5 class="offcanvas-title fw-bold d-flex align-items-center gap-2" id="docMobileSidebarLabel">
        <i class="ti tabler-components text-primary"></i>
        <span>UI Component Docs</span>
      </h5>
      <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body">
      <div class="doc-search-wrap w-100 mb-3 d-flex">
        <i class="ti tabler-search text-muted fs-5 flex-shrink-0"></i>
        <input type="text"
               class="js-mobile-search"
               placeholder="Filter components..."
               aria-label="Filter components" />
      </div>
      @include('storybook.partials.sidebar-nav', ['navId' => 'docMobileSidebarNav'])
    </div>
  </div>

  {{-- ── Main 3-Column Documentation Layout ──────────────────────────── --}}
  <div class="container-xxl flex-grow-1 py-4">
    <div class="doc-layout-grid">

      {{-- Left Sticky Sidebar (Desktop/Tablet) --}}
      <aside class="d-none d-md-block">
        <div class="doc-sidebar">
          @include('storybook.partials.sidebar-nav', ['navId' => 'docSidebarNav'])
        </div>
      </aside>

      {{-- Main Component Content --}}
      <main class="doc-main-col">
        <div class="doc-header mb-4 pb-3 border-bottom">
          <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <span class="doc-category-eyebrow">
              <i class="ti tabler-{{ $activeSection['icon'] }}"></i>
              <span>{{ $activeSection['category'] }}</span>
            </span>
            <div class="d-flex align-items-center gap-2">
              @if (!empty($activeSection['tag']))
                <span class="badge bg-label-primary font-monospace">{{ $activeSection['tag'] }}</span>
              @endif
              <span class="badge bg-label-success rounded-pill d-inline-flex align-items-center gap-1">
                <span class="app-badge-dot bg-success"></span>
                Light &amp; Dark
              </span>
            </div>
          </div>

          <h1 class="doc-page-title mb-2 text-heading">{{ $activeSection['title'] }}</h1>
          <p class="text-muted fs-6 mb-0">
            {{ $activeSection['description'] }}
          </p>
        </div>

        {{-- Active Section Content --}}
        @include($activeSection['view'])

        {{-- Prev / Next Page Footer Navigation --}}
        <div class="row g-3 mt-4 pt-4 border-top">
          <div class="col-sm-6">
            @if ($prevSection)
              <a href="{{ route('components.showcase', ['section' => $prevSection['slug']]) }}"
                 class="card app-card app-card-hover text-decoration-none h-100">
                <div class="card-body py-3 px-3 d-flex align-items-center gap-3">
                  <span class="avatar-initial rounded bg-label-secondary p-2">
                    <i class="ti tabler-arrow-left"></i>
                  </span>
                  <div class="overflow-hidden">
                    <div class="small text-muted">Previous</div>
                    <div class="fw-semibold text-heading text-truncate">{{ $prevSection['label'] }}</div>
                  </div>
                </div>
              </a>
            @endif
          </div>
          <div class="col-sm-6">
            @if ($nextSection)
              <a href="{{ route('components.showcase', ['section' => $nextSection['slug']]) }}"
                 class="card app-card app-card-hover text-decoration-none h-100">
                <div class="card-body py-3 px-3 d-flex align-items-center justify-content-end gap-3 text-end">
                  <div class="overflow-hidden">
                    <div class="small text-muted">Next</div>
                    <div class="fw-semibold text-heading text-truncate">{{ $nextSection['label'] }}</div>
                  </div>
                  <span class="avatar-initial rounded bg-label-primary p-2">
                    <i class="ti tabler-arrow-right text-primary"></i>
                  </span>
                </div>
              </a>
            @endif
          </div>
        </div>
      </main>

      {{-- Right Sticky Table of Contents --}}
      <aside class="d-none d-xl-block">
        <div class="doc-toc-wrapper">
          <div class="doc-toc-title">On this page</div>
          <nav class="doc-toc-nav nav flex-column gap-1" id="docPageToc">
            @foreach ($activeSection['toc'] as $tocItem)
              <a href="#{{ $tocItem['id'] }}" class="nav-link {{ $loop->first ? 'active' : '' }}">
                {{ $tocItem['label'] }}
              </a>
            @endforeach
          </nav>

          <hr class="my-4" />

          <div class="card app-card">
            <div class="card-body p-3">
              <div class="d-flex align-items-center gap-2 mb-2">
                <i class="ti tabler-bulb text-warning fs-5"></i>
                <span class="fw-semibold small text-heading">Quick Tips</span>
              </div>
              <p class="text-muted mb-2" style="font-size: 0.78rem; line-height: 1.5;">
                Toggle <strong>Light / Dark</strong> above to preview every component across themes, or use <strong>Canvas</strong> to inspect card shadows.
              </p>
              <div class="d-flex align-items-center justify-content-between small text-muted pt-2 border-top" style="font-size: 0.75rem;">
                <span>Quick Search</span>
                <kbd class="doc-kbd">⌘K</kbd>
              </div>
            </div>
          </div>
        </div>
      </aside>

    </div>
  </div>
</div>

{{-- ── Toast Feedback for Copying ─────────────────────────────────── --}}
<div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1080;">
  <div id="copyToast" class="toast align-items-center text-white bg-dark border-0 shadow-lg" role="alert" aria-live="assertive" aria-atomic="true">
    <div class="d-flex">
      <div class="toast-body d-flex align-items-center gap-2">
        <i class="ti tabler-circle-check text-success fs-5"></i>
        <span>Blade snippet copied to clipboard!</span>
      </div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
    </div>
  </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  // ── Theme Switcher Sync (Light / Dark / System) ─────────────────
  const themeButtons = document.querySelectorAll('.doc-theme-btn[data-bs-theme-value]');

  function resolveStoredTheme() {
    const urlTheme = new URLSearchParams(window.location.search).get('theme');
    if (urlTheme && ['light', 'dark', 'system'].includes(urlTheme)) {
      return urlTheme;
    }
    if (window.Helpers && typeof window.Helpers.getStoredTheme === 'function') {
      return window.Helpers.getStoredTheme() || 'light';
    }
    return localStorage.getItem('doc-theme-preference') || document.documentElement.getAttribute('data-bs-theme') || 'light';
  }

  function applyTheme(theme) {
    const resolved = theme === 'system'
      ? (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')
      : theme;

    if (window.Helpers && typeof window.Helpers.setTheme === 'function') {
      const templateName = window.templateName || document.documentElement.getAttribute('data-template') || 'vertical-menu-template';
      if (typeof window.Helpers.setStoredTheme === 'function') {
        window.Helpers.setStoredTheme(templateName, theme);
      }
      window.Helpers.setTheme(theme);
      if (typeof window.Helpers.showActiveTheme === 'function') {
        window.Helpers.showActiveTheme(theme, true);
      }
    } else {
      document.documentElement.setAttribute('data-bs-theme', resolved);
      localStorage.setItem('doc-theme-preference', theme);
    }

    themeButtons.forEach(btn => {
      const isMatch = btn.getAttribute('data-bs-theme-value') === theme;
      btn.classList.toggle('active', isMatch);
      btn.setAttribute('aria-pressed', isMatch ? 'true' : 'false');
    });
  }

  applyTheme(resolveStoredTheme());

  themeButtons.forEach(btn => {
    btn.addEventListener('click', function () {
      applyTheme(this.getAttribute('data-bs-theme-value'));
    });
  });

  // ── Clipboard Copy Handler ──────────────────────────────────────
  const copyButtons = document.querySelectorAll('.btn-clipboard');
  const toastEl = document.getElementById('copyToast');
  const toast = (toastEl && window.bootstrap) ? new bootstrap.Toast(toastEl, { delay: 2000 }) : null;

  function fallbackCopy(text) {
    const textarea = document.createElement('textarea');
    textarea.value = text;
    textarea.style.position = 'fixed';
    textarea.style.opacity = '0';
    document.body.appendChild(textarea);
    textarea.select();
    document.execCommand('copy');
    document.body.removeChild(textarea);
  }

  copyButtons.forEach(btn => {
    btn.addEventListener('click', async function () {
      const codeEl = document.querySelector(this.getAttribute('data-target'));
      if (!codeEl) return;

      const codeText = codeEl.innerText;
      try {
        if (navigator.clipboard && window.isSecureContext) {
          await navigator.clipboard.writeText(codeText);
        } else {
          fallbackCopy(codeText);
        }

        const originalHtml = this.innerHTML;
        this.innerHTML = '<i class="ti tabler-check"></i><span>Copied!</span>';
        this.classList.add('copied');
        if (toast) toast.show();

        setTimeout(() => {
          this.innerHTML = originalHtml;
          this.classList.remove('copied');
        }, 2000);
      } catch (err) {
        console.error('Clipboard copy error:', err);
      }
    });
  });

  // ── Preview Canvas Toggle ───────────────────────────────────────
  document.querySelectorAll('.js-canvas-toggle').forEach(btn => {
    btn.addEventListener('click', function () {
      const previewPane = document.querySelector(this.getAttribute('data-target'));
      if (!previewPane) return;

      const enabled = previewPane.classList.toggle('doc-example-canvas');
      this.classList.toggle('btn-label-primary', enabled);
      this.classList.toggle('btn-label-secondary', !enabled);
    });
  });

  // ── Sidebar Search Filter (Desktop + Mobile) ────────────────────
  function filterNav(navId, rawQuery) {
    const nav = document.getElementById(navId);
    if (!nav) return;

    const query = rawQuery.toLowerCase().trim();
    const items = nav.querySelectorAll('[data-doc-item]');
    let visibleCount = 0;

    items.forEach(item => {
      const haystack = item.getAttribute('data-search') || item.innerText.toLowerCase();
      const visible = query === '' || haystack.includes(query);
      item.style.display = visible ? '' : 'none';
      if (visible) visibleCount++;
    });

    // Hide category headers that have no visible items beneath them
    const children = Array.from(nav.children);
    for (let i = 0; i < children.length; i++) {
      if (children[i].hasAttribute('data-doc-category')) {
        let hasVisibleItem = false;
        for (let j = i + 1; j < children.length && !children[j].hasAttribute('data-doc-category'); j++) {
          if (children[j].style.display !== 'none') {
            hasVisibleItem = true;
            break;
          }
        }
        children[i].style.display = hasVisibleItem ? '' : 'none';
      }
    }

    const emptyBanner = nav.parentElement ? nav.parentElement.querySelector('.js-sidebar-empty') : null;
    if (emptyBanner) {
      emptyBanner.classList.toggle('d-none', visibleCount > 0);
    }
  }

  const desktopSearch = document.getElementById('docSearchInput');
  if (desktopSearch) {
    desktopSearch.addEventListener('input', function () {
      filterNav('docSidebarNav', this.value);
    });

    document.addEventListener('keydown', function (e) {
      if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        desktopSearch.focus();
      }
    });
  }

  const mobileSearch = document.querySelector('.js-mobile-search');
  if (mobileSearch) {
    mobileSearch.addEventListener('input', function () {
      filterNav('docMobileSidebarNav', this.value);
    });
  }

  // ── Right TOC Scroll-Spy ────────────────────────────────────────
  const tocLinks = document.querySelectorAll('#docPageToc .nav-link');
  const docSections = Array.from(document.querySelectorAll('.doc-section[id]'));

  if (tocLinks.length > 0 && docSections.length > 0 && 'IntersectionObserver' in window) {
    const observer = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          const activeId = entry.target.getAttribute('id');
          tocLinks.forEach(link => {
            link.classList.toggle('active', link.getAttribute('href') === `#${activeId}`);
          });
        }
      });
    }, { rootMargin: '-20% 0px -65% 0px', threshold: 0 });

    docSections.forEach(sec => observer.observe(sec));
  }
});
</script>
@endpush
@endsection
