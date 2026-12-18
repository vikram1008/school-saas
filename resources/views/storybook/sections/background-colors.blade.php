{{-- Semantic Backgrounds --}}
<div class="doc-section mb-5" id="bg-semantic">
  <h4 class="fw-bold mb-2 text-heading">Semantic Backgrounds</h4>
  <p class="text-muted mb-3">
    Solid <code>bg-*</code> utilities for emphasis blocks and status surfaces. Reserve them for deliberate emphasis rather than page backgrounds, and always verify text contrast.
  </p>

  <div class="row g-3">
    @foreach ([
      ['name' => 'Primary', 'color' => 'primary', 'hex' => '#696CFF'],
      ['name' => 'Secondary', 'color' => 'secondary', 'hex' => '#8592A3'],
      ['name' => 'Success', 'color' => 'success', 'hex' => '#28C76F'],
      ['name' => 'Info', 'color' => 'info', 'hex' => '#00CFE8'],
      ['name' => 'Warning', 'color' => 'warning', 'hex' => '#FF9F43'],
      ['name' => 'Danger', 'color' => 'danger', 'hex' => '#FF4C51'],
    ] as $bg)
      <div class="col-6 col-sm-4 col-lg-2">
        <div class="doc-swatch-card">
          <div class="doc-swatch-preview bg-{{ $bg['color'] }} d-flex flex-column justify-content-between p-3">
            <span class="badge bg-dark text-white bg-opacity-75" style="font-size: 0.65rem;">{{ $bg['name'] }}</span>
            <span class="badge bg-white text-dark bg-opacity-75 font-monospace" style="font-size: 0.65rem;">{{ $bg['hex'] }}</span>
          </div>
          <div class="p-2">
            <div class="fw-semibold small text-heading">{{ $bg['name'] }}</div>
            <code class="small text-muted">bg-{{ $bg['color'] }}</code>
          </div>
        </div>
      </div>
    @endforeach
  </div>
</div>

{{-- Adaptive App Surfaces --}}
<div class="doc-section mb-5" id="bg-surfaces">
  <h4 class="fw-bold mb-2 text-heading">Adaptive App Surfaces</h4>
  <p class="text-muted mb-3">
    App-level surface tokens adapt automatically between Light and Dark mode. Use them for page canvas, cards, panels, and grouped content instead of hard-coded colors.
  </p>

  <div class="row g-3">
    @foreach ([
      ['token' => '--app-surface-bg', 'value' => 'Card & panel base', 'use' => 'Cards, tables, modals, and sticky panels.'],
      ['token' => '--app-surface-canvas', 'value' => 'Page canvas', 'use' => 'The default page background behind content.'],
      ['token' => '--app-surface-subtle', 'value' => 'Subtle fill', 'use' => 'Toolbar headers, dividers, and quiet separators.'],
      ['token' => '--app-surface-muted', 'value' => 'Muted fill', 'use' => 'Grouped content and inset areas without extra elevation.'],
    ] as $surface)
      <div class="col-6 col-lg-3">
        <div class="doc-swatch-card">
          <div class="doc-swatch-preview d-flex flex-column justify-content-between p-3"
               style="background: var({{ $surface['token'] }}); border: 1px solid var(--app-border-subtle);">
            <span class="badge bg-white text-dark bg-opacity-75 font-monospace" style="font-size: 0.62rem;">{{ $surface['token'] }}</span>
            <span class="small fw-semibold" style="color: var(--bs-body-color);">{{ $surface['value'] }}</span>
          </div>
          <div class="p-2">
            <div class="fw-semibold small text-heading">{{ $surface['value'] }}</div>
            <div class="text-muted" style="font-size: 0.72rem;">{{ $surface['use'] }}</div>
          </div>
        </div>
      </div>
    @endforeach
  </div>
</div>

{{-- Tint & Label Backgrounds --}}
<div class="doc-section mb-5" id="bg-tints">
  <h4 class="fw-bold mb-2 text-heading">Tint &amp; Label Backgrounds</h4>
  <p class="text-muted mb-3">
    Soft <code>bg-label-*</code> tints for callouts, table rows, and large areas where a solid status color would be too heavy. They keep the semantic color while staying calm.
  </p>

  <div class="row g-3">
    @foreach ([
      ['name' => 'Primary', 'color' => 'primary', 'use' => 'Links, focus, and brand callouts.'],
      ['name' => 'Secondary', 'color' => 'secondary', 'use' => 'Neutral information and metadata.'],
      ['name' => 'Success', 'color' => 'success', 'use' => 'Positive states and completed actions.'],
      ['name' => 'Info', 'color' => 'info', 'use' => 'Helpful context and notes.'],
      ['name' => 'Warning', 'color' => 'warning', 'use' => 'Caution and pending states.'],
      ['name' => 'Danger', 'color' => 'danger', 'use' => 'Errors and destructive actions.'],
    ] as $tint)
      <div class="col-6 col-sm-4 col-lg-2">
        <div class="doc-swatch-card">
          <div class="doc-swatch-preview bg-label-{{ $tint['color'] }} d-flex flex-column justify-content-between p-3">
            <span class="d-flex align-items-center gap-2">
              <span class="app-badge-dot bg-{{ $tint['color'] }}"></span>
              <span class="fw-semibold small text-heading">{{ $tint['name'] }}</span>
            </span>
            <span class="badge bg-white text-dark bg-opacity-75 font-monospace" style="font-size: 0.65rem;">bg-label-{{ $tint['color'] }}</span>
          </div>
          <div class="p-2">
            <div class="fw-semibold small text-heading">{{ $tint['name'] }}</div>
            <div class="text-muted" style="font-size: 0.72rem;">{{ $tint['use'] }}</div>
          </div>
        </div>
      </div>
    @endforeach
  </div>
</div>

{{-- Usage Examples --}}
<div class="doc-section mb-5" id="bg-examples">
  <h4 class="fw-bold mb-2 text-heading">Usage Examples</h4>
  <p class="text-muted mb-3">
    Practical combinations for page canvas, cards, table headers, and feedback alerts.
  </p>

  <div class="row g-3 mb-4">
    <div class="col-lg-6">
      <div class="doc-example-canvas border rounded-4 p-4 h-100 d-flex flex-column">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <span class="text-uppercase small fw-bold text-muted">Canvas</span>
          <span class="badge bg-label-secondary">--app-surface-canvas</span>
        </div>
        <div class="card app-card flex-grow-1">
          <div class="card-body d-flex flex-column">
            <div class="fw-semibold text-heading mb-1">Card on canvas</div>
            <p class="small text-muted mb-0">The default page background with a raised card surface.</p>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="border rounded-4 p-4 h-100 d-flex flex-column" style="background: var(--app-surface-bg);">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <span class="text-uppercase small fw-bold text-muted">Surface</span>
          <span class="badge bg-label-secondary">--app-surface-bg</span>
        </div>
        <div class="rounded-3 p-3 flex-grow-1" style="background: var(--app-surface-muted);">
          <div class="fw-semibold text-heading mb-1">Surface inside surface</div>
          <p class="small text-muted mb-0">Use muted fills for grouped content without adding another shadow.</p>
        </div>
      </div>
    </div>
  </div>

  <div class="card app-card mb-4">
    <div class="card-header bg-label-primary border-bottom border-primary-subtle py-3">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <div class="fw-semibold text-heading">Enrollments</div>
          <div class="small text-muted">Tinted header and label surfaces</div>
        </div>
        <span class="badge bg-primary">128</span>
      </div>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th>Student</th>
            <th>Class</th>
            <th class="text-end">Status</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td>Aarav Sharma</td>
            <td>Grade 10-A</td>
            <td class="text-end"><span class="badge bg-label-success">Active</span></td>
          </tr>
          <tr>
            <td>Meera Iyer</td>
            <td>Grade 10-A</td>
            <td class="text-end"><span class="badge bg-label-warning">Pending</span></td>
          </tr>
          <tr>
            <td>Rahul Verma</td>
            <td>Grade 10-B</td>
            <td class="text-end"><span class="badge bg-label-danger">Left</span></td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-lg-6">
      <div class="d-flex gap-2 p-3 rounded-3 border border-danger-subtle bg-label-danger">
        <i class="ti tabler-alert-circle text-danger fs-5 flex-shrink-0"></i>
        <div>
          <div class="fw-semibold text-danger-emphasis">Payment failed</div>
          <div class="small">The card could not be charged. Update your payment method and try again.</div>
        </div>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="d-flex gap-2 p-3 rounded-3 border border-warning-subtle bg-label-warning">
        <i class="ti tabler-alert-triangle text-warning fs-5 flex-shrink-0"></i>
        <div>
          <div class="fw-semibold text-warning-emphasis">Attendance pending</div>
          <div class="small">Today's attendance has not been marked for 3 classes yet.</div>
        </div>
      </div>
    </div>
  </div>
</div>

{{-- Utilities & Notes --}}
<div class="doc-section" id="bg-utilities">
  <h4 class="fw-bold mb-2 text-heading">Utilities &amp; Notes</h4>
  <p class="text-muted mb-3">
    Background utilities are theme-aware when they map to Bootstrap body or app surface tokens. Solid palette colors are static, so use them with care across themes.
  </p>

  <div class="mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
      <div class="fw-semibold small text-heading">Bootstrap Body Backgrounds</div>
      <span class="text-muted" style="font-size: 0.75rem;">Body levels adapt with the theme; white/light/dark are static.</span>
    </div>
    <div class="row g-2">
      @foreach ([
        ['name' => 'bg-body', 'class' => 'bg-body', 'text' => 'body', 'note' => 'Primary canvas'],
        ['name' => 'bg-body-secondary', 'class' => 'bg-body-secondary', 'text' => 'body', 'note' => 'Secondary canvas'],
        ['name' => 'bg-body-tertiary', 'class' => 'bg-body-tertiary', 'text' => 'body', 'note' => 'Tertiary canvas'],
        ['name' => 'bg-white', 'class' => 'bg-white', 'text' => 'dark', 'note' => 'Pure surface'],
        ['name' => 'bg-light', 'class' => 'bg-light', 'text' => 'dark', 'note' => 'Neutral light'],
        ['name' => 'bg-dark', 'class' => 'bg-dark', 'text' => 'white', 'note' => 'Neutral dark'],
      ] as $bg)
        <div class="col-6 col-sm-4 col-lg-2">
          <div class="p-3 rounded-3 border {{ $bg['class'] }} text-{{ $bg['text'] }}">
            <div class="fw-semibold small">{{ $bg['name'] }}</div>
            <div class="small opacity-75">{{ $bg['note'] }}</div>
          </div>
        </div>
      @endforeach
    </div>
  </div>

  <div class="doc-table-wrap mb-4">
    <table class="table doc-table align-middle mb-0">
      <thead>
        <tr>
          <th style="width: 22%;">Utility / Token</th>
          <th style="width: 24%;">Use for</th>
          <th>Notes</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td><code>bg-body</code></td>
          <td>Primary canvas</td>
          <td>Matches the app canvas and adapts with the theme.</td>
        </tr>
        <tr>
          <td><code>bg-body-secondary</code></td>
          <td>Secondary canvas</td>
          <td>One step removed from the main canvas for grouped content.</td>
        </tr>
        <tr>
          <td><code>bg-body-tertiary</code></td>
          <td>Tertiary canvas</td>
          <td>Slightly distinct from the main canvas for inset sections.</td>
        </tr>
        <tr>
          <td><code>bg-white</code></td>
          <td>Overlays and print</td>
          <td>Pure surface; pair with a border or shadow in dark mode.</td>
        </tr>
        <tr>
          <td><code>bg-transparent</code></td>
          <td>Overlays and sticky strips</td>
          <td>Inherits the parent background instead of painting a new one.</td>
        </tr>
        <tr>
          <td><code>bg-light</code></td>
          <td>Neutral light blocks</td>
          <td>Static palette color; prefer app surfaces for theme-aware UI.</td>
        </tr>
        <tr>
          <td><code>bg-dark</code></td>
          <td>Neutral dark blocks</td>
          <td>Static palette color; pair with <code>text-white</code>.</td>
        </tr>
        <tr>
          <td><code>bg-label-*</code></td>
          <td>Tints and callouts</td>
          <td>Soft semantic backgrounds for large areas and rows.</td>
        </tr>
        <tr>
          <td><code>--app-surface-*</code></td>
          <td>Custom surfaces</td>
          <td>Design tokens that adapt automatically between Light and Dark.</td>
        </tr>
      </tbody>
    </table>
  </div>

  <div class="row g-3">
    <div class="col-lg-6">
      <div class="card app-card h-100">
        <div class="card-body">
          <div class="d-flex align-items-center gap-2 mb-2">
            <i class="ti tabler-contrast text-primary fs-5"></i>
            <div class="fw-semibold text-heading">Contrast first</div>
          </div>
          <p class="small text-muted mb-0">
            Use <code>text-*</code> colors that meet contrast requirements for body text. Solid saturated backgrounds often need dark text, while tints usually work with the default heading color.
          </p>
        </div>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="card app-card h-100">
        <div class="card-body">
          <div class="d-flex align-items-center gap-2 mb-2">
            <i class="ti tabler-device-mobile-stats text-primary fs-5"></i>
            <div class="fw-semibold text-heading">Theme-aware by default</div>
          </div>
          <p class="small text-muted mb-0">
            Toggle Light / Dark above to inspect how app surfaces and tints adapt. Avoid hard-coded <code>#fff</code> or <code>#000</code> backgrounds in shared components.
          </p>
        </div>
      </div>
    </div>
  </div>

  <div class="alert alert-info bg-label-info border-info-subtle d-flex gap-2 mt-4 mb-0" role="note">
    <i class="ti tabler-palette fs-5 flex-shrink-0"></i>
    <div class="small">
      Brand gradients are documented in the <a href="{{ route('components.showcase', ['section' => 'tokens']) }}" class="alert-link">Design Tokens</a> section.
    </div>
  </div>
</div>