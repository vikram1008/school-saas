@php
  $configData = Helper::appClasses();
  $currentSection = request('section', 'buttons');
@endphp
@extends('layouts.commonMaster')

@section('title', 'Docs: ' . ucfirst($currentSection) . ' - UI Elements | School SaaS')

@section('layoutContent')
<div class="layout-wrapper layout-content-navbar layout-without-menu">
  <div class="layout-container">

    {{-- ── Vuexy Top Navbar ────────────────────────────────────────── --}}
    <nav class="layout-navbar container-xxl navbar navbar-expand-xl navbar-detached align-items-center bg-navbar-theme shadow-sm mt-3" id="layout-navbar">
      <div class="navbar-nav-right d-flex align-items-center justify-content-between w-100" id="navbar-collapse">
        <div class="d-flex align-items-center gap-2">
          <a href="{{ url('/') }}" class="app-brand-link d-flex align-items-center gap-2 text-decoration-none">
            <span class="avatar-initial rounded bg-label-primary p-2" style="width: 36px; height: 36px; display: inline-flex; align-items: center; justify-content: center;">
              <i class="ti tabler-components text-primary fs-4"></i>
            </span>
            <span class="app-brand-text demo menu-text fw-bold text-heading fs-5 ms-1">School SaaS</span>
          </a>
          <span class="badge bg-label-primary rounded-pill ms-2 text-uppercase fw-semibold" style="font-size: 0.68rem; letter-spacing: 0.05em;">UI Docs</span>
        </div>

        <div class="d-flex align-items-center gap-3">
          <div class="navbar-nav align-items-center d-none d-md-flex">
            <div class="nav-item d-flex align-items-center">
              <i class="ti tabler-search fs-5 text-muted me-2"></i>
              <input type="text" id="docSearchInput" class="form-control border-0 shadow-none ps-0" placeholder="Search documentation... (Cmd+K)" style="width: 250px;" />
            </div>
          </div>

          <a href="{{ route('superadmin.dashboard') }}" class="btn btn-sm btn-outline-primary rounded-pill d-none d-sm-inline-flex align-items-center gap-1">
            <i class="ti tabler-dashboard me-1"></i> Dashboard
          </a>
        </div>
      </div>
    </nav>

    {{-- ── Main Wrapper ────────────────────────────────────────────── --}}
    <div class="content-wrapper">
      <div class="container-xxl flex-grow-1 container-p-y">
        <div class="row flex-xl-nowrap">

          {{-- ── Left Sidebar Navigation (Vuexy Documentation Menu) ─── --}}
          <aside class="col-12 col-md-3 col-xl-2 border-end bg-white py-4 px-3 rounded-3 shadow-sm mb-4 mb-md-0" style="max-height: calc(100vh - 120px); position: sticky; top: 90px; overflow-y: auto;">
            <div class="text-uppercase text-muted fw-bold mb-3 ps-2" style="font-size: 0.7rem; letter-spacing: 0.06em;">
              UI Component Docs
            </div>

            <ul class="nav nav-pills flex-column gap-1" id="docSidebarNav">
              {{-- UI Elements --}}
              <li class="nav-header text-uppercase text-muted small fw-bold mt-2 mb-1 ps-2" style="font-size: 0.68rem;">UI Elements</li>
              <li class="nav-item">
                <a href="{{ route('components.showcase', ['section' => 'buttons']) }}" class="nav-link py-2 px-3 {{ $currentSection === 'buttons' ? 'active' : 'text-body' }} d-flex align-items-center justify-content-between">
                  <span><i class="ti tabler-click me-2 {{ $currentSection === 'buttons' ? 'text-white' : 'text-primary' }}"></i>Buttons</span>
                  <span class="badge {{ $currentSection === 'buttons' ? 'bg-white text-primary' : 'bg-label-primary' }} rounded-pill" style="font-size: 0.65rem;">&lt;x-btn&gt;</span>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('components.showcase', ['section' => 'cards']) }}" class="nav-link py-2 px-3 {{ $currentSection === 'cards' ? 'active' : 'text-body' }} d-flex align-items-center justify-content-between">
                  <span><i class="ti tabler-id me-2 {{ $currentSection === 'cards' ? 'text-white' : 'text-info' }}"></i>Cards</span>
                  <span class="badge {{ $currentSection === 'cards' ? 'bg-white text-info' : 'bg-label-info' }} rounded-pill" style="font-size: 0.65rem;">&lt;x-card&gt;</span>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('components.showcase', ['section' => 'stat-cards']) }}" class="nav-link py-2 px-3 {{ $currentSection === 'stat-cards' ? 'active' : 'text-body' }} d-flex align-items-center justify-content-between">
                  <span><i class="ti tabler-chart-bar me-2 {{ $currentSection === 'stat-cards' ? 'text-white' : 'text-warning' }}"></i>Stat Cards</span>
                  <span class="badge {{ $currentSection === 'stat-cards' ? 'bg-white text-warning' : 'bg-label-warning' }} rounded-pill" style="font-size: 0.65rem;">KPI</span>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('components.showcase', ['section' => 'hero-banners']) }}" class="nav-link py-2 px-3 {{ $currentSection === 'hero-banners' ? 'active' : 'text-body' }} d-flex align-items-center justify-content-between">
                  <span><i class="ti tabler-sparkles me-2 {{ $currentSection === 'hero-banners' ? 'text-white' : 'text-success' }}"></i>Hero Banners</span>
                  <span class="badge {{ $currentSection === 'hero-banners' ? 'bg-white text-success' : 'bg-label-success' }} rounded-pill" style="font-size: 0.65rem;">Banner</span>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('components.showcase', ['section' => 'badges']) }}" class="nav-link py-2 px-3 {{ $currentSection === 'badges' ? 'active' : 'text-body' }} d-flex align-items-center justify-content-between">
                  <span><i class="ti tabler-tag me-2 {{ $currentSection === 'badges' ? 'text-white' : 'text-secondary' }}"></i>Badges</span>
                  <span class="badge {{ $currentSection === 'badges' ? 'bg-white text-secondary' : 'bg-label-secondary' }} rounded-pill" style="font-size: 0.65rem;">Pills</span>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('components.showcase', ['section' => 'alerts']) }}" class="nav-link py-2 px-3 {{ $currentSection === 'alerts' ? 'active' : 'text-body' }} d-flex align-items-center justify-content-between">
                  <span><i class="ti tabler-alert-circle me-2 {{ $currentSection === 'alerts' ? 'text-white' : 'text-danger' }}"></i>Alerts</span>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('components.showcase', ['section' => 'avatars']) }}" class="nav-link py-2 px-3 {{ $currentSection === 'avatars' ? 'active' : 'text-body' }} d-flex align-items-center justify-content-between">
                  <span><i class="ti tabler-user me-2 {{ $currentSection === 'avatars' ? 'text-white' : 'text-primary' }}"></i>Avatars</span>
                </a>
              </li>

              {{-- Forms & Inputs --}}
              <li class="nav-header text-uppercase text-muted small fw-bold mt-3 mb-1 ps-2" style="font-size: 0.68rem;">Forms &amp; Inputs</li>
              <li class="nav-item">
                <a href="{{ route('components.showcase', ['section' => 'inputs']) }}" class="nav-link py-2 px-3 {{ $currentSection === 'inputs' ? 'active' : 'text-body' }} d-flex align-items-center justify-content-between">
                  <span><i class="ti tabler-forms me-2 {{ $currentSection === 'inputs' ? 'text-white' : 'text-danger' }}"></i>Inputs &amp; Fields</span>
                  <span class="badge {{ $currentSection === 'inputs' ? 'bg-white text-danger' : 'bg-label-danger' }} rounded-pill" style="font-size: 0.65rem;">Form</span>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('components.showcase', ['section' => 'selects']) }}" class="nav-link py-2 px-3 {{ $currentSection === 'selects' ? 'active' : 'text-body' }} d-flex align-items-center justify-content-between">
                  <span><i class="ti tabler-selector me-2 {{ $currentSection === 'selects' ? 'text-white' : 'text-warning' }}"></i>Select Dropdown</span>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('components.showcase', ['section' => 'checkboxes']) }}" class="nav-link py-2 px-3 {{ $currentSection === 'checkboxes' ? 'active' : 'text-body' }} d-flex align-items-center justify-content-between">
                  <span><i class="ti tabler-toggle-right me-2 {{ $currentSection === 'checkboxes' ? 'text-white' : 'text-success' }}"></i>Checkbox &amp; Switch</span>
                </a>
              </li>

              {{-- Data & Overlays --}}
              <li class="nav-header text-uppercase text-muted small fw-bold mt-3 mb-1 ps-2" style="font-size: 0.68rem;">Data &amp; Overlays</li>
              <li class="nav-item">
                <a href="{{ route('components.showcase', ['section' => 'tables']) }}" class="nav-link py-2 px-3 {{ $currentSection === 'tables' ? 'active' : 'text-body' }} d-flex align-items-center justify-content-between">
                  <span><i class="ti tabler-table me-2 {{ $currentSection === 'tables' ? 'text-white' : 'text-primary' }}"></i>Tables</span>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('components.showcase', ['section' => 'modals']) }}" class="nav-link py-2 px-3 {{ $currentSection === 'modals' ? 'active' : 'text-body' }} d-flex align-items-center justify-content-between">
                  <span><i class="ti tabler-window me-2 {{ $currentSection === 'modals' ? 'text-white' : 'text-secondary' }}"></i>Modals</span>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('components.showcase', ['section' => 'empty-states']) }}" class="nav-link py-2 px-3 {{ $currentSection === 'empty-states' ? 'active' : 'text-body' }} d-flex align-items-center justify-content-between">
                  <span><i class="ti tabler-folder-off me-2 {{ $currentSection === 'empty-states' ? 'text-white' : 'text-muted' }}"></i>Empty States</span>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('components.showcase', ['section' => 'dropdowns']) }}" class="nav-link py-2 px-3 {{ $currentSection === 'dropdowns' ? 'active' : 'text-body' }} d-flex align-items-center justify-content-between">
                  <span><i class="ti tabler-dots-vertical me-2 {{ $currentSection === 'dropdowns' ? 'text-white' : 'text-info' }}"></i>Dropdowns</span>
                </a>
              </li>
            </ul>
          </aside>

          {{-- ── Main Doc Content (Vuexy Doc Structure) ────────────────── --}}
          <main class="col-12 col-md-9 col-xl-8 px-md-4 py-2">
            
            {{-- ========================================================
                 SECTION: BUTTONS
                 ======================================================== --}}
            @if ($currentSection === 'buttons')
              <div class="doc-header mb-5">
                <h2 class="doc-page-title mb-2 text-heading">Buttons</h2>
                <p class="text-muted fs-6">
                  Use the centralized <code>&lt;x-button&gt;</code> Blade component for solid actions, soft label styles, outlines, icon adornments, sizes, and automatic link tags.
                  Refer to the <a href="{{ url('/docs/COMPONENT_LIBRARY.md') }}" target="_blank">Component Library Guidelines</a> for architecture rules.
                </p>
                <hr class="my-4" />
              </div>

              {{-- 1. Basic Buttons --}}
              <div class="doc-section mb-5" id="basic-buttons">
                <h4 class="fw-bold mb-2 text-heading">Basic Buttons</h4>
                <p class="text-muted mb-3">Bootstrap includes several button variants, each serving its semantic purpose (primary, secondary, success, danger, warning, info, dark).</p>

                <div class="doc-example">
                  <ul class="nav nav-tabs-example justify-content-end" role="tablist">
                    <li class="nav-item">
                      <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#btn-basic-preview" type="button" role="tab">Preview</button>
                    </li>
                    <li class="nav-item">
                      <button class="nav-link" data-bs-toggle="tab" data-bs-target="#btn-basic-html" type="button" role="tab">Blade</button>
                    </li>
                  </ul>
                  <div class="tab-content doc-example-content">
                    <div class="tab-pane fade show active" id="btn-basic-preview" role="tabpanel">
                      <div class="d-flex flex-wrap gap-2">
                        <x-button variant="primary">Primary</x-button>
                        <x-button variant="secondary">Secondary</x-button>
                        <x-button variant="success">Success</x-button>
                        <x-button variant="danger">Danger</x-button>
                        <x-button variant="warning">Warning</x-button>
                        <x-button variant="info">Info</x-button>
                        <x-button variant="dark">Dark</x-button>
                      </div>
                    </div>
                    <div class="tab-pane fade position-relative" id="btn-basic-html" role="tabpanel">
                      <div class="doc-clipboard">
                        <button type="button" class="btn-clipboard" data-target="#code-btn-basic">
                          <i class="ti tabler-copy me-1"></i>Copy
                        </button>
                      </div>
                      <pre class="docs-code" id="code-btn-basic"><code>&lt;x-button variant="primary"&gt;Primary&lt;/x-button&gt;
&lt;x-button variant="secondary"&gt;Secondary&lt;/x-button&gt;
&lt;x-button variant="success"&gt;Success&lt;/x-button&gt;
&lt;x-button variant="danger"&gt;Danger&lt;/x-button&gt;
&lt;x-button variant="warning"&gt;Warning&lt;/x-button&gt;
&lt;x-button variant="info"&gt;Info&lt;/x-button&gt;
&lt;x-button variant="dark"&gt;Dark&lt;/x-button&gt;</code></pre>
                    </div>
                  </div>
                </div>

                {{-- Props table --}}
                <div class="table-responsive">
                  <table class="table table-bordered doc-table">
                    <thead>
                      <tr>
                        <th>Prop</th>
                        <th>Type</th>
                        <th>Default</th>
                        <th>Description</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr>
                        <td><code>variant</code></td>
                        <td><code>string</code></td>
                        <td><code>'primary'</code></td>
                        <td><code>primary | secondary | success | danger | warning | info | dark</code></td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>

              <hr class="my-5" />

              {{-- 2. Label Buttons --}}
              <div class="doc-section mb-5" id="label-buttons">
                <h4 class="fw-bold mb-2 text-heading">Label Buttons (Soft Background)</h4>
                <p class="text-muted mb-3">Need buttons with soft, subtle backgrounds? Use <code>variant="label-*"</code> for modern, lighter aesthetics.</p>

                <div class="doc-example">
                  <ul class="nav nav-tabs-example justify-content-end" role="tablist">
                    <li class="nav-item">
                      <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#btn-label-preview" type="button" role="tab">Preview</button>
                    </li>
                    <li class="nav-item">
                      <button class="nav-link" data-bs-toggle="tab" data-bs-target="#btn-label-html" type="button" role="tab">Blade</button>
                    </li>
                  </ul>
                  <div class="tab-content doc-example-content">
                    <div class="tab-pane fade show active" id="btn-label-preview" role="tabpanel">
                      <div class="d-flex flex-wrap gap-2">
                        <x-button variant="label-primary">Primary</x-button>
                        <x-button variant="label-secondary">Secondary</x-button>
                        <x-button variant="label-success">Success</x-button>
                        <x-button variant="label-danger">Danger</x-button>
                        <x-button variant="label-warning">Warning</x-button>
                        <x-button variant="label-info">Info</x-button>
                      </div>
                    </div>
                    <div class="tab-pane fade position-relative" id="btn-label-html" role="tabpanel">
                      <div class="doc-clipboard">
                        <button type="button" class="btn-clipboard" data-target="#code-btn-label">
                          <i class="ti tabler-copy me-1"></i>Copy
                        </button>
                      </div>
                      <pre class="docs-code" id="code-btn-label"><code>&lt;x-button variant="label-primary"&gt;Primary&lt;/x-button&gt;
&lt;x-button variant="label-success"&gt;Success&lt;/x-button&gt;
&lt;x-button variant="label-danger"&gt;Danger&lt;/x-button&gt;
&lt;x-button variant="label-warning"&gt;Warning&lt;/x-button&gt;
&lt;x-button variant="label-info"&gt;Info&lt;/x-button&gt;</code></pre>
                    </div>
                  </div>
                </div>
              </div>

              <hr class="my-5" />

              {{-- 3. Outline Buttons --}}
              <div class="doc-section mb-5" id="outline-buttons">
                <h4 class="fw-bold mb-2 text-heading">Outline Buttons</h4>
                <p class="text-muted mb-3">In need of a button with border outlines? Use <code>variant="outline-*"</code>.</p>

                <div class="doc-example">
                  <ul class="nav nav-tabs-example justify-content-end" role="tablist">
                    <li class="nav-item">
                      <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#btn-outline-preview" type="button" role="tab">Preview</button>
                    </li>
                    <li class="nav-item">
                      <button class="nav-link" data-bs-toggle="tab" data-bs-target="#btn-outline-html" type="button" role="tab">Blade</button>
                    </li>
                  </ul>
                  <div class="tab-content doc-example-content">
                    <div class="tab-pane fade show active" id="btn-outline-preview" role="tabpanel">
                      <div class="d-flex flex-wrap gap-2">
                        <x-button variant="outline-primary">Primary</x-button>
                        <x-button variant="outline-secondary">Secondary</x-button>
                        <x-button variant="outline-success">Success</x-button>
                        <x-button variant="outline-danger">Danger</x-button>
                        <x-button variant="outline-warning">Warning</x-button>
                        <x-button variant="outline-info">Info</x-button>
                      </div>
                    </div>
                    <div class="tab-pane fade position-relative" id="btn-outline-html" role="tabpanel">
                      <div class="doc-clipboard">
                        <button type="button" class="btn-clipboard" data-target="#code-btn-outline">
                          <i class="ti tabler-copy me-1"></i>Copy
                        </button>
                      </div>
                      <pre class="docs-code" id="code-btn-outline"><code>&lt;x-button variant="outline-primary"&gt;Primary&lt;/x-button&gt;
&lt;x-button variant="outline-success"&gt;Success&lt;/x-button&gt;
&lt;x-button variant="outline-danger"&gt;Danger&lt;/x-button&gt;</code></pre>
                    </div>
                  </div>
                </div>
              </div>

              <hr class="my-5" />

              {{-- 4. Buttons with Icons --}}
              <div class="doc-section mb-5" id="buttons-icons">
                <h4 class="fw-bold mb-2 text-heading">Buttons with Icons</h4>
                <p class="text-muted mb-3">Add icons via the <code>icon</code> prop. Control icon positioning using <code>iconPosition="start"</code> or <code>iconPosition="end"</code>.</p>

                <div class="doc-example">
                  <ul class="nav nav-tabs-example justify-content-end" role="tablist">
                    <li class="nav-item">
                      <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#btn-icons-preview" type="button" role="tab">Preview</button>
                    </li>
                    <li class="nav-item">
                      <button class="nav-link" data-bs-toggle="tab" data-bs-target="#btn-icons-html" type="button" role="tab">Blade</button>
                    </li>
                  </ul>
                  <div class="tab-content doc-example-content">
                    <div class="tab-pane fade show active" id="btn-icons-preview" role="tabpanel">
                      <div class="d-flex flex-wrap gap-2 align-items-center">
                        <x-button variant="primary" icon="plus">Add School</x-button>
                        <x-button variant="label-success" icon="check">Approve Leave</x-button>
                        <x-button variant="outline-primary" icon="arrow-right" iconPosition="end">Next Step</x-button>
                        <x-button variant="danger" icon="trash">Delete</x-button>
                        <x-button variant="label-info" icon="download" />
                      </div>
                    </div>
                    <div class="tab-pane fade position-relative" id="btn-icons-html" role="tabpanel">
                      <div class="doc-clipboard">
                        <button type="button" class="btn-clipboard" data-target="#code-btn-icons">
                          <i class="ti tabler-copy me-1"></i>Copy
                        </button>
                      </div>
                      <pre class="docs-code" id="code-btn-icons"><code>&lt;x-button variant="primary" icon="plus"&gt;Add School&lt;/x-button&gt;
&lt;x-button variant="label-success" icon="check"&gt;Approve Leave&lt;/x-button&gt;
&lt;x-button variant="outline-primary" icon="arrow-right" iconPosition="end"&gt;Next Step&lt;/x-button&gt;
&lt;x-button variant="label-info" icon="download" /&gt;</code></pre>
                    </div>
                  </div>
                </div>
              </div>

              <hr class="my-5" />

              {{-- 5. Button Sizes & States --}}
              <div class="doc-section mb-5" id="buttons-sizes">
                <h4 class="fw-bold mb-2 text-heading">Sizes &amp; Loading States</h4>
                <p class="text-muted mb-3">Adjust sizes with <code>size="sm"</code> or <code>size="lg"</code>, and display a spinner with <code>loading</code>.</p>

                <div class="doc-example">
                  <ul class="nav nav-tabs-example justify-content-end" role="tablist">
                    <li class="nav-item">
                      <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#btn-sizes-preview" type="button" role="tab">Preview</button>
                    </li>
                    <li class="nav-item">
                      <button class="nav-link" data-bs-toggle="tab" data-bs-target="#btn-sizes-html" type="button" role="tab">Blade</button>
                    </li>
                  </ul>
                  <div class="tab-content doc-example-content">
                    <div class="tab-pane fade show active" id="btn-sizes-preview" role="tabpanel">
                      <div class="d-flex flex-wrap gap-2 align-items-center">
                        <x-button variant="primary" size="sm">Small Button</x-button>
                        <x-button variant="primary">Regular Button</x-button>
                        <x-button variant="primary" size="lg">Large Button</x-button>
                        <x-button variant="primary" loading>Saving...</x-button>
                        <x-button href="https://laravel.com" variant="outline-primary" icon="external-link" iconPosition="end">Link Anchor</x-button>
                      </div>
                    </div>
                    <div class="tab-pane fade position-relative" id="btn-sizes-html" role="tabpanel">
                      <div class="doc-clipboard">
                        <button type="button" class="btn-clipboard" data-target="#code-btn-sizes">
                          <i class="ti tabler-copy me-1"></i>Copy
                        </button>
                      </div>
                      <pre class="docs-code" id="code-btn-sizes"><code>&lt;x-button variant="primary" size="sm"&gt;Small&lt;/x-button&gt;
&lt;x-button variant="primary" size="lg"&gt;Large&lt;/x-button&gt;
&lt;x-button variant="primary" loading&gt;Saving...&lt;/x-button&gt;
&lt;x-button href="/schools" variant="outline-primary" icon="external-link"&gt;Anchor Tag&lt;/x-button&gt;</code></pre>
                    </div>
                  </div>
                </div>
              </div>

            {{-- ========================================================
                 SECTION: CARDS
                 ======================================================== --}}
            @elseif ($currentSection === 'cards')
              <div class="doc-header mb-5">
                <h2 class="doc-page-title mb-2 text-heading">Cards</h2>
                <p class="text-muted fs-6">
                  Standardized panel container <code>&lt;x-card&gt;</code> supporting titles, subtitles, icons, lift hover effects, and header action slots.
                </p>
                <hr class="my-4" />
              </div>

              <div class="doc-section mb-5" id="card-basic">
                <h4 class="fw-bold mb-2 text-heading">Basic Card &amp; Header Actions</h4>
                <div class="doc-example">
                  <ul class="nav nav-tabs-example justify-content-end" role="tablist">
                    <li class="nav-item">
                      <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#card-basic-preview" type="button" role="tab">Preview</button>
                    </li>
                    <li class="nav-item">
                      <button class="nav-link" data-bs-toggle="tab" data-bs-target="#card-basic-html" type="button" role="tab">Blade</button>
                    </li>
                  </ul>
                  <div class="tab-content doc-example-content">
                    <div class="tab-pane fade show active" id="card-basic-preview" role="tabpanel">
                      <x-card title="Student Enrollment Statistics" subtitle="Session 2026-2027" icon="school" hoverable bordered>
                        <x-slot:actions>
                          <x-badge color="success" dot pulse variant="label" pill>Live</x-badge>
                          <x-button variant="outline-primary" size="sm" icon="filter">Filter</x-button>
                        </x-slot:actions>
                        <p class="text-muted mb-0">The card container encapsulates body content with clean padding and consistent borders matching the design system.</p>
                        <x-slot:footer>
                          <small class="text-muted">Updated 5 minutes ago</small>
                        </x-slot:footer>
                      </x-card>
                    </div>
                    <div class="tab-pane fade position-relative" id="card-basic-html" role="tabpanel">
                      <div class="doc-clipboard">
                        <button type="button" class="btn-clipboard" data-target="#code-card-basic">
                          <i class="ti tabler-copy me-1"></i>Copy
                        </button>
                      </div>
                      <pre class="docs-code" id="code-card-basic"><code>&lt;x-card title="Student Enrollment Statistics" subtitle="Session 2026-2027" icon="school" hoverable bordered&gt;
    &lt;x-slot:actions&gt;
        &lt;x-badge color="success" dot pulse variant="label" pill&gt;Live&lt;/x-badge&gt;
        &lt;x-button variant="outline-primary" size="sm" icon="filter"&gt;Filter&lt;/x-button&gt;
    &lt;/x-slot:actions&gt;

    &lt;p class="text-muted mb-0"&gt;Main card body content goes here.&lt;/p&gt;

    &lt;x-slot:footer&gt;
        &lt;small class="text-muted"&gt;Updated 5 minutes ago&lt;/small&gt;
    &lt;/x-slot:footer&gt;
&lt;/x-card&gt;</code></pre>
                    </div>
                  </div>
                </div>
              </div>

            {{-- ========================================================
                 SECTION: STAT CARDS
                 ======================================================== --}}
            @elseif ($currentSection === 'stat-cards')
              <div class="doc-header mb-5">
                <h2 class="doc-page-title mb-2 text-heading">Stat Cards (KPI)</h2>
                <p class="text-muted fs-6">
                  Key performance indicator metric cards <code>&lt;x-stat-card&gt;</code> with icon blocks, badges, trend arrows, and hover elevation.
                </p>
                <hr class="my-4" />
              </div>

              <div class="doc-section mb-5" id="stat-cards-grid">
                <h4 class="fw-bold mb-2 text-heading">Metric KPI Grid</h4>
                <div class="doc-example">
                  <ul class="nav nav-tabs-example justify-content-end" role="tablist">
                    <li class="nav-item">
                      <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#stat-grid-preview" type="button" role="tab">Preview</button>
                    </li>
                    <li class="nav-item">
                      <button class="nav-link" data-bs-toggle="tab" data-bs-target="#stat-grid-html" type="button" role="tab">Blade</button>
                    </li>
                  </ul>
                  <div class="tab-content doc-example-content">
                    <div class="tab-pane fade show active" id="stat-grid-preview" role="tabpanel">
                      <div class="row g-3">
                        <div class="col-sm-6">
                          <x-stat-card title="Total Schools" value="12" icon="building" color="primary" badge="Tenants" trend="up" trendValue="+2 new" subtitle="vs last month" />
                        </div>
                        <div class="col-sm-6">
                          <x-stat-card title="Monthly Revenue" value="₹1,85,000" icon="currency-rupee" color="warning" badge="Oct" trend="up" trendValue="+12.4%" />
                        </div>
                      </div>
                    </div>
                    <div class="tab-pane fade position-relative" id="stat-grid-html" role="tabpanel">
                      <div class="doc-clipboard">
                        <button type="button" class="btn-clipboard" data-target="#code-stat-grid">
                          <i class="ti tabler-copy me-1"></i>Copy
                        </button>
                      </div>
                      <pre class="docs-code" id="code-stat-grid"><code>&lt;x-stat-card
    title="Total Schools"
    value="12"
    icon="building"
    color="primary"
    badge="Tenants"
    trend="up"
    trendValue="+2 new"
    subtitle="vs last month"
/&gt;</code></pre>
                    </div>
                  </div>
                </div>
              </div>

            {{-- ========================================================
                 SECTION: HERO BANNERS
                 ======================================================== --}}
            @elseif ($currentSection === 'hero-banners')
              <div class="doc-header mb-5">
                <h2 class="doc-page-title mb-2 text-heading">Hero Banners</h2>
                <p class="text-muted fs-6">
                  Ambient gradient header banner <code>&lt;x-hero-banner&gt;</code> for welcoming users and showcasing summary metrics without page-specific custom CSS.
                </p>
                <hr class="my-4" />
              </div>

              <div class="doc-section mb-5" id="hero-banner-demo">
                <h4 class="fw-bold mb-2 text-heading">Gradient Hero with Stat Boxes</h4>
                <div class="doc-example">
                  <ul class="nav nav-tabs-example justify-content-end" role="tablist">
                    <li class="nav-item">
                      <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#hero-preview" type="button" role="tab">Preview</button>
                    </li>
                    <li class="nav-item">
                      <button class="nav-link" data-bs-toggle="tab" data-bs-target="#hero-html" type="button" role="tab">Blade</button>
                    </li>
                  </ul>
                  <div class="tab-content doc-example-content">
                    <div class="tab-pane fade show active" id="hero-preview" role="tabpanel">
                      <x-hero-banner
                        badge="Super Admin"
                        badgeIcon="shield-check"
                        title="Welcome back, Administrator!"
                        subtitle="Here's a live overview of schools, billing, and system health."
                      >
                        <x-slot:stats>
                          <div class="app-hero-stat-box">
                            <div class="text-white-50 small">Schools</div>
                            <div class="text-white fw-bold fs-5">12</div>
                            <div class="text-white-50 small">Total</div>
                          </div>
                        </x-slot:stats>
                      </x-hero-banner>
                    </div>
                    <div class="tab-pane fade position-relative" id="hero-html" role="tabpanel">
                      <div class="doc-clipboard">
                        <button type="button" class="btn-clipboard" data-target="#code-hero">
                          <i class="ti tabler-copy me-1"></i>Copy
                        </button>
                      </div>
                      <pre class="docs-code" id="code-hero"><code>&lt;x-hero-banner
    badge="Super Admin"
    badgeIcon="shield-check"
    title="Welcome back, Administrator!"
    subtitle="Here's a live overview of schools, billing, and system health."
&gt;
    &lt;x-slot:stats&gt;
        &lt;div class="app-hero-stat-box"&gt;
            &lt;div class="text-white-50 small"&gt;Schools&lt;/div&gt;
            &lt;div class="text-white fw-bold fs-5"&gt;12&lt;/div&gt;
            &lt;div class="text-white-50 small"&gt;Total&lt;/div&gt;
        &lt;/div&gt;
    &lt;/x-slot:stats&gt;
&lt;/x-hero-banner&gt;</code></pre>
                    </div>
                  </div>
                </div>
              </div>

            {{-- ========================================================
                 SECTION: FORMS & INPUTS
                 ======================================================== --}}
            @elseif ($currentSection === 'inputs' || $currentSection === 'selects' || $currentSection === 'checkboxes')
              <div class="doc-header mb-5">
                <h2 class="doc-page-title mb-2 text-heading">Forms &amp; Inputs</h2>
                <p class="text-muted fs-6">
                  Standard form controls (<code>&lt;x-input&gt;</code>, <code>&lt;x-select&gt;</code>, <code>&lt;x-textarea&gt;</code>, <code>&lt;x-checkbox&gt;</code>) with automatic validation error messages and old value preservation.
                </p>
                <hr class="my-4" />
              </div>

              <div class="doc-section mb-5" id="form-controls">
                <h4 class="fw-bold mb-2 text-heading">Input Fields &amp; Validation</h4>
                <div class="doc-example">
                  <ul class="nav nav-tabs-example justify-content-end" role="tablist">
                    <li class="nav-item">
                      <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#form-preview" type="button" role="tab">Preview</button>
                    </li>
                    <li class="nav-item">
                      <button class="nav-link" data-bs-toggle="tab" data-bs-target="#form-html" type="button" role="tab">Blade</button>
                    </li>
                  </ul>
                  <div class="tab-content doc-example-content">
                    <div class="tab-pane fade show active" id="form-preview" role="tabpanel">
                      <div class="row">
                        <div class="col-md-6">
                          <x-input name="doc_school_name" label="School Name" placeholder="e.g. Springfield International" icon="building" required />
                        </div>
                        <div class="col-md-6">
                          <x-input name="doc_email" label="Contact Email" type="email" placeholder="principal@school.com" icon="mail" helper="Notices will be sent to this email." required />
                        </div>
                        <div class="col-md-6">
                          <x-select name="doc_academic_year" label="Academic Year" placeholder="-- Select Year --" :options="['2025' => '2025-2026', '2026' => '2026-2027']" selected="2026" required />
                        </div>
                        <div class="col-md-6">
                          <x-checkbox name="doc_active" label="Active School Status" isSwitch checked helper="Schools can log in when active." />
                        </div>
                      </div>
                    </div>
                    <div class="tab-pane fade position-relative" id="form-html" role="tabpanel">
                      <div class="doc-clipboard">
                        <button type="button" class="btn-clipboard" data-target="#code-form">
                          <i class="ti tabler-copy me-1"></i>Copy
                        </button>
                      </div>
                      <pre class="docs-code" id="code-form"><code>&lt;x-input
    name="school_name"
    label="School Name"
    placeholder="e.g. Springfield International"
    icon="building"
    required
/&gt;

&lt;x-select
    name="academic_year"
    label="Academic Year"
    placeholder="-- Select Year --"
    :options="['2025' => '2025-2026', '2026' => '2026-2027']"
    selected="2026"
    required
/&gt;

&lt;x-checkbox name="is_active" label="Active Status" isSwitch checked /&gt;</code></pre>
                    </div>
                  </div>
                </div>
              </div>

            {{-- ========================================================
                 DEFAULT / OTHER SECTIONS
                 ======================================================== --}}
            @else
              <div class="doc-header mb-5">
                <h2 class="doc-page-title mb-2 text-heading">{{ ucfirst($currentSection) }}</h2>
                <p class="text-muted fs-6">
                  Standardized UI element for the School SaaS application.
                </p>
                <hr class="my-4" />
              </div>

              <div class="doc-section mb-5" id="component-preview">
                <h4 class="fw-bold mb-2 text-heading">Overview</h4>
                <div class="doc-example">
                  <ul class="nav nav-tabs-example justify-content-end" role="tablist">
                    <li class="nav-item">
                      <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#other-preview" type="button" role="tab">Preview</button>
                    </li>
                    <li class="nav-item">
                      <button class="nav-link" data-bs-toggle="tab" data-bs-target="#other-html" type="button" role="tab">Blade</button>
                    </li>
                  </ul>
                  <div class="tab-content doc-example-content">
                    <div class="tab-pane fade show active" id="other-preview" role="tabpanel">
                      @if ($currentSection === 'badges')
                        <div class="d-flex flex-wrap gap-2">
                          <x-badge color="primary" variant="label">Primary</x-badge>
                          <x-badge color="success" dot pulse variant="label" pill>Live Active</x-badge>
                          <x-badge color="danger" dot variant="label" pill>Suspended</x-badge>
                          <x-badge color="warning" variant="outline" icon="alert-triangle">Overdue</x-badge>
                        </div>
                      @elseif ($currentSection === 'alerts')
                        <x-alert color="success" title="Operation Succeeded">
                          School tenant updated cleanly with no validation conflicts.
                        </x-alert>
                      @elseif ($currentSection === 'avatars')
                        <div class="d-flex align-items-center gap-3">
                          <x-avatar name="Vikram Kumar" size="sm" color="primary" />
                          <x-avatar name="Sarah Jenkins" size="md" color="success" status="online" />
                          <x-avatar name="Admin User" size="lg" color="warning" />
                        </div>
                      @elseif ($currentSection === 'modals')
                        <x-modal id="vuexyDocModal" title="Sample Modal" size="md">
                          <x-slot:trigger>
                            <x-button variant="primary" icon="window">Open Modal</x-button>
                          </x-slot:trigger>
                          <p>This is a live rendered modal dialog using the <code>&lt;x-modal&gt;</code> Blade component.</p>
                          <x-slot:footer>
                            <x-button variant="secondary" data-bs-dismiss="modal">Close</x-button>
                          </x-slot:footer>
                        </x-modal>
                      @elseif ($currentSection === 'tables')
                        <x-table hover>
                          <x-slot:header>
                            <tr>
                              <th>School Name</th>
                              <th>Domain</th>
                              <th class="text-center">Status</th>
                            </tr>
                          </x-slot:header>
                          <tr>
                            <td class="fw-semibold">Delhi Public School</td>
                            <td><code>dps.schoolsaas.test</code></td>
                            <td class="text-center"><x-badge color="success" dot pulse variant="label" pill>Active</x-badge></td>
                          </tr>
                        </x-table>
                      @elseif ($currentSection === 'empty-states')
                        <x-empty-state icon="building-off" title="No Records Available" description="Provision a school to see live data here.">
                          <x-slot:action><x-button variant="primary" icon="plus">Add Record</x-button></x-slot:action>
                        </x-empty-state>
                      @else
                        <div class="d-flex gap-2">
                          <x-dropdown triggerText="Action Menu" variant="primary">
                            <a class="dropdown-item" href="#">Edit</a>
                            <a class="dropdown-item text-danger" href="#">Delete</a>
                          </x-dropdown>
                        </div>
                      @endif
                    </div>
                    <div class="tab-pane fade position-relative" id="other-html" role="tabpanel">
                      <div class="doc-clipboard">
                        <button type="button" class="btn-clipboard" data-target="#code-other">
                          <i class="ti tabler-copy me-1"></i>Copy
                        </button>
                      </div>
                      <pre class="docs-code" id="code-other"><code>&lt;x-badge color="success" dot pulse variant="label" pill&gt;Live Active&lt;/x-badge&gt;
&lt;x-badge color="warning" variant="outline" icon="alert-triangle"&gt;Overdue&lt;/x-badge&gt;</code></pre>
                    </div>
                  </div>
                </div>
              </div>
            @endif

          </main>

          {{-- ── Right Sticky Table of Contents (Vuexy "On this page") ─── --}}
          <aside class="col-xl-2 d-none d-xl-block">
            <div class="doc-toc-wrapper p-3 border-start">
              <div class="doc-toc-title">On this page</div>
              <nav class="doc-toc-nav nav flex-column gap-1" id="docPageToc">
                @if ($currentSection === 'buttons')
                  <a href="#basic-buttons" class="nav-link active">Basic Buttons</a>
                  <a href="#label-buttons" class="nav-link">Label Buttons</a>
                  <a href="#outline-buttons" class="nav-link">Outline Buttons</a>
                  <a href="#buttons-icons" class="nav-link">With Icons</a>
                  <a href="#buttons-sizes" class="nav-link">Sizes &amp; States</a>
                @elseif ($currentSection === 'cards')
                  <a href="#card-basic" class="nav-link active">Basic Card</a>
                @elseif ($currentSection === 'stat-cards')
                  <a href="#stat-cards-grid" class="nav-link active">KPI Grid</a>
                @elseif ($currentSection === 'hero-banners')
                  <a href="#hero-banner-demo" class="nav-link active">Gradient Hero</a>
                @elseif ($currentSection === 'inputs' || $currentSection === 'selects' || $currentSection === 'checkboxes')
                  <a href="#form-controls" class="nav-link active">Form Controls</a>
                @else
                  <a href="#component-preview" class="nav-link active">Overview</a>
                @endif
              </nav>

              <hr class="my-4" />

              <div class="text-muted small">
                <i class="ti tabler-info-circle me-1"></i>
                Components use Vuexy tokens &amp; Bootstrap 5.
              </div>
            </div>
          </aside>

        </div>
      </div>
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
  // ── Clipboard Copy Handler ─────────────────────────
  const copyButtons = document.querySelectorAll('.btn-clipboard');
  const toastEl = document.getElementById('copyToast');
  const toast = toastEl ? new bootstrap.Toast(toastEl, { delay: 2000 }) : null;

  copyButtons.forEach(btn => {
    btn.addEventListener('click', function () {
      const targetSelector = this.getAttribute('data-target');
      const codeEl = document.querySelector(targetSelector);
      if (!codeEl) return;

      const codeText = codeEl.innerText;
      navigator.clipboard.writeText(codeText).then(() => {
        const originalHtml = this.innerHTML;
        this.innerHTML = '<i class="ti tabler-check me-1"></i>Copied!';
        this.classList.add('copied');

        if (toast) toast.show();

        setTimeout(() => {
          this.innerHTML = originalHtml;
          this.classList.remove('copied');
        }, 2000);
      }).catch(err => {
        console.error('Clipboard copy error: ', err);
      });
    });
  });

  // ── Search Filter ──────────────────────────────────
  const searchInput = document.getElementById('docSearchInput');
  const sidebarLinks = document.querySelectorAll('#docSidebarNav .nav-item');

  if (searchInput) {
    searchInput.addEventListener('input', function () {
      const query = this.value.toLowerCase().trim();
      sidebarLinks.forEach(item => {
        const text = item.innerText.toLowerCase();
        item.style.display = (query === '' || text.includes(query)) ? 'block' : 'none';
      });
    });

    document.addEventListener('keydown', function (e) {
      if ((e.metaKey || e.ctrlKey) && e.key === 'k') {
        e.preventDefault();
        searchInput.focus();
      }
    });
  }
});
</script>
@endpush
@endsection
