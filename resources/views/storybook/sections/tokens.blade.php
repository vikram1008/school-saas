{{-- Semantic Colors --}}
<div class="doc-section mb-5" id="token-colors">
  <h4 class="fw-bold mb-2 text-heading">Semantic Colors &amp; Label Tints</h4>
  <p class="text-muted mb-3">
    Every semantic token automatically adapts between Light and Dark mode using School SaaS Bootstrap CSS variables and label tint helpers (<code>bg-label-*</code>).
  </p>

  <div class="row g-3">
    @foreach ([
      ['name' => 'Primary', 'color' => 'primary', 'hex' => '#696CFF'],
      ['name' => 'Secondary', 'color' => 'secondary', 'hex' => '#8592A3'],
      ['name' => 'Success', 'color' => 'success', 'hex' => '#28C76F'],
      ['name' => 'Info', 'color' => 'info', 'hex' => '#00CFE8'],
      ['name' => 'Warning', 'color' => 'warning', 'hex' => '#FF9F43'],
      ['name' => 'Danger', 'color' => 'danger', 'hex' => '#FF4C51'],
    ] as $swatch)
      <div class="col-6 col-sm-4 col-lg-2">
        <div class="doc-swatch-card">
          <div class="doc-swatch-preview bg-{{ $swatch['color'] }} d-flex align-items-end p-2">
            <span class="badge bg-white text-dark bg-opacity-75 font-monospace" style="font-size: 0.65rem;">{{ $swatch['hex'] }}</span>
          </div>
          <div class="p-2">
            <div class="fw-semibold small text-heading">{{ $swatch['name'] }}</div>
            <span class="badge bg-label-{{ $swatch['color'] }} mt-1" style="font-size: 0.68rem;">bg-label-{{ $swatch['color'] }}</span>
          </div>
        </div>
      </div>
    @endforeach
  </div>
</div>

{{-- Brand Gradients --}}
<div class="doc-section mb-5" id="token-gradients">
  <h4 class="fw-bold mb-2 text-heading">Brand Gradients</h4>
  <p class="text-muted mb-3">Centralized gradient variables used by <code>&lt;x-hero-banner&gt;</code> and active navigation highlights.</p>

  <div class="row g-3">
    @foreach ([
      ['label' => 'Primary Gradient', 'var' => '--app-gradient-primary', 'class' => 'app-hero-gradient-primary'],
      ['label' => 'Success Gradient', 'var' => '--app-gradient-success', 'class' => 'app-hero-gradient-success'],
      ['label' => 'Warning Gradient', 'var' => '--app-gradient-warning', 'class' => 'app-hero-gradient-warning'],
      ['label' => 'Info Gradient', 'var' => '--app-gradient-info', 'class' => 'app-hero-gradient-info'],
      ['label' => 'Dark Gradient', 'var' => '--app-gradient-dark', 'class' => 'app-hero-gradient-dark'],
    ] as $grad)
      <div class="col-sm-6 col-lg-4">
        <div class="doc-swatch-card">
          <div class="doc-swatch-preview {{ $grad['class'] }} d-flex align-items-center justify-content-between px-3 text-white">
            <span class="fw-semibold">{{ $grad['label'] }}</span>
            <i class="ti tabler-sparkles fs-5"></i>
          </div>
          <div class="p-2">
            <code class="small">var({{ $grad['var'] }})</code>
          </div>
        </div>
      </div>
    @endforeach
  </div>
</div>

{{-- Surfaces & Shadows --}}
<div class="doc-section mb-5" id="token-surfaces">
  <h4 class="fw-bold mb-2 text-heading">Adaptive Surfaces &amp; Elevation Shadows</h4>
  <p class="text-muted mb-3">
    Switch between Light and Dark mode in the top navbar to inspect how surface tokens (<code>--app-surface-bg</code>, <code>--app-border-subtle</code>) and elevation shadows adapt cleanly.
  </p>

  <div class="p-4 rounded-4 doc-example-canvas border" style="border-color: var(--app-border-subtle) !important;">
    <div class="row g-3">
      <div class="col-md-4">
        <div class="p-3 rounded-3 h-100" style="background: var(--app-surface-bg); border: 1px solid var(--app-border-subtle); box-shadow: var(--app-shadow-subtle);">
          <div class="fw-semibold text-heading mb-1">Subtle Surface</div>
          <code class="small d-block mb-2">--app-shadow-subtle</code>
          <p class="small text-muted mb-0">Baseline cards, tables, and sidebar panels.</p>
        </div>
      </div>
      <div class="col-md-4">
        <div class="p-3 rounded-3 h-100" style="background: var(--app-surface-bg); border: 1px solid var(--app-border-subtle); box-shadow: var(--app-shadow-card);">
          <div class="fw-semibold text-heading mb-1">Card Elevation</div>
          <code class="small d-block mb-2">--app-shadow-card</code>
          <p class="small text-muted mb-0">Sticky navigation bars and hero containers.</p>
        </div>
      </div>
      <div class="col-md-4">
        <div class="p-3 rounded-3 h-100" style="background: var(--app-surface-bg); border: 1px solid var(--app-border-subtle); box-shadow: var(--app-shadow-hover);">
          <div class="fw-semibold text-heading mb-1">Hover Glow</div>
          <code class="small d-block mb-2">--app-shadow-hover</code>
          <p class="small text-muted mb-0">Interactive card lift and KPI hover states.</p>
        </div>
      </div>
    </div>
  </div>
</div>

{{-- Border Radii --}}
<div class="doc-section mb-5" id="token-radii">
  <h4 class="fw-bold mb-2 text-heading">Border Radii Scale</h4>
  <p class="text-muted mb-3">Consistent corner rounding across small controls, cards, and pill badges.</p>

  <div class="row g-3">
    @foreach ([
      ['token' => '--app-radius-sm', 'value' => '0.375rem', 'use' => 'Small buttons & inputs'],
      ['token' => '--app-radius-md', 'value' => '0.5rem', 'use' => 'Buttons & badges'],
      ['token' => '--app-radius-lg', 'value' => '0.75rem', 'use' => 'Tables & icon wraps'],
      ['token' => '--app-radius-xl', 'value' => '1rem', 'use' => 'Cards & hero banners'],
      ['token' => '--app-radius-pill', 'value' => '50rem', 'use' => 'Pills & chips'],
    ] as $radius)
      <div class="col-6 col-md-4 col-lg">
        <div class="card app-card h-100">
          <div class="card-body text-center p-3">
            <div class="doc-radius-box mx-auto mb-3" style="border-radius: var({{ $radius['token'] }});"></div>
            <div class="fw-semibold small text-heading">{{ $radius['value'] }}</div>
            <code class="d-block my-1" style="font-size: 0.7rem;">{{ $radius['token'] }}</code>
            <div class="text-muted" style="font-size: 0.72rem;">{{ $radius['use'] }}</div>
          </div>
        </div>
      </div>
    @endforeach
  </div>
</div>
