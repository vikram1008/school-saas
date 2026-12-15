@php
  $resolvedModules = $resolvedModules ?? \App\Support\ModuleRegistry::defaults();
  $groupedModules = $groupedModules ?? \App\Support\ModuleRegistry::grouped();
  $coreModules = $coreModules ?? \App\Support\ModuleRegistry::core();
  $planIncludedModules = $planIncludedModules ?? null;
  $oldSubmitted = old('modules_configured') ? old('modules', []) : null;

  $effectiveState = [];
  foreach ($resolvedModules as $key => $enabled) {
      $effectiveState[$key] = $oldSubmitted !== null
          ? array_key_exists($key, $oldSubmitted)
          : (bool) $enabled;
  }

  $totalConfigurable = count($effectiveState);
  $enabledConfigurable = count(array_filter($effectiveState));
@endphp

<input type="hidden" name="modules_configured" value="1">

<div class="module-toggle-root" data-module-picker data-plan-modules='@json(is_array($planIncludedModules) ? array_values($planIncludedModules) : null)'>
  {{-- Toolbar + Core summary --}}
  <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 p-3 rounded-3 mb-4"
       style="background:var(--app-surface-subtle); border:1px solid var(--app-border-subtle);">
    <div class="d-flex align-items-center gap-3">
      <span class="avatar-initial rounded bg-label-primary" style="width:40px;height:40px;display:inline-flex;align-items:center;justify-content:center;border-radius:.65rem!important;flex-shrink:0;">
        <i class="ti tabler-apps text-primary fs-5"></i>
      </span>
      <div>
        <div class="fw-semibold d-flex align-items-center gap-2 flex-wrap">
          <span>Active School Modules</span>
          <span class="badge bg-label-primary rounded-pill" data-module-counter>
            {{ $enabledConfigurable }} / {{ $totalConfigurable }} Enabled
          </span>
        </div>
        <div class="text-muted small">
          Disabled modules are blocked at the route, sidebar, dashboard, and staff-permission levels without deleting data.
        </div>
      </div>
    </div>

    <div class="d-flex gap-2 flex-shrink-0 flex-wrap">
      <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3" data-module-action="enable-all">
        <i class="ti tabler-checks me-1"></i> Enable All
      </button>
      <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-module-action="disable-all">
        <i class="ti tabler-circle-off me-1"></i> Disable All
      </button>
    </div>
  </div>

  {{-- Core Always-On Banner --}}
  @foreach($coreModules as $core)
    <div class="d-flex align-items-center justify-content-between gap-3 p-3 rounded-3 mb-4"
         style="background:rgba(105,108,255,.05); border:1px dashed rgba(105,108,255,.35);">
      <div class="d-flex align-items-center gap-3">
        <span class="avatar-initial rounded bg-label-primary" style="width:38px;height:38px;display:inline-flex;align-items:center;justify-content:center;border-radius:.6rem!important;flex-shrink:0;">
          <i class="ti {{ $core['icon'] }} text-primary"></i>
        </span>
        <div>
          <div class="fw-semibold small d-flex align-items-center gap-2">
            <span>{{ $core['label'] }}</span>
            <span class="badge bg-label-primary" style="font-size:.65rem;">Always On · Core</span>
          </div>
          <div class="text-muted" style="font-size:.75rem;">{{ $core['description'] }}</div>
        </div>
      </div>
      <div class="form-check form-switch mb-0 flex-shrink-0">
        <input class="form-check-input" type="checkbox" role="switch" checked disabled style="width:2.5rem;height:1.25rem;">
      </div>
    </div>
  @endforeach

  {{-- Configurable Module Groups --}}
  <div class="row g-4">
    @foreach($groupedModules as $category => $items)
      <div class="col-12">
        <div class="d-flex align-items-center justify-content-between mb-2">
          <span class="text-muted small fw-bold text-uppercase" style="font-size:.7rem; letter-spacing:.07em;">
            {{ $category }}
          </span>
          <span class="text-muted" style="font-size:.72rem;">{{ count($items) }} {{ Str::plural('module', count($items)) }}</span>
        </div>
        <div class="row g-3">
          @foreach($items as $key => $meta)
            @php $isEnabled = $effectiveState[$key] ?? true; @endphp
            <div class="col-md-6">
              <label for="module_switch_{{ $key }}"
                     class="d-flex align-items-start justify-content-between gap-3 p-3 rounded-3 h-100 module-item-card {{ $isEnabled ? 'is-enabled' : 'is-disabled' }}"
                     style="border:1.5px solid {{ $isEnabled ? 'rgba(105,108,255,.45)' : 'var(--app-border-subtle)' }}; background:{{ $isEnabled ? 'rgba(105,108,255,.035)' : 'var(--app-surface-bg)' }}; box-shadow:{{ $isEnabled ? '0 4px 12px rgba(105,108,255,.08)' : 'none' }}; cursor:pointer; transition:all .15s ease;">
                <div class="d-flex align-items-start gap-3">
                  <span class="avatar-initial rounded bg-label-{{ $meta['color'] ?? 'primary' }}"
                        style="width:38px;height:38px;display:inline-flex;align-items:center;justify-content:center;border-radius:.6rem!important;font-size:1.05rem;flex-shrink:0;">
                    <i class="ti {{ $meta['icon'] }} text-{{ $meta['color'] ?? 'primary' }}"></i>
                  </span>
                  <div>
                    <div class="fw-semibold d-flex align-items-center gap-2 flex-wrap" style="font-size:.875rem;">
                      <span>{{ $meta['label'] }}</span>
                      <span class="badge {{ $isEnabled ? 'bg-label-success' : 'bg-label-secondary' }} module-status-pill" style="font-size:.65rem;">
                        {{ $isEnabled ? 'Enabled' : 'Disabled' }}
                      </span>
                      @if(is_array($planIncludedModules))
                        @php
                          $inPlan = in_array($key, $planIncludedModules, true);
                          $isAddon = ! $inPlan && $isEnabled;
                          $isRemovedOverride = $inPlan && ! $isEnabled;
                        @endphp
                        <span class="badge bg-label-warning module-override-pill {{ $isAddon ? '' : 'd-none' }}" data-override-type="addon" style="font-size:.63rem;">
                          + Add-on
                        </span>
                        <span class="badge bg-label-danger module-override-pill {{ $isRemovedOverride ? '' : 'd-none' }}" data-override-type="removed" style="font-size:.63rem;">
                          Excluded
                        </span>
                        <span class="badge bg-label-info module-plan-pill {{ $inPlan ? '' : 'd-none' }}" style="font-size:.63rem;">
                          In Plan
                        </span>
                      @endif
                    </div>
                    <div class="text-muted mt-1" style="font-size:.75rem; line-height:1.4;">
                      {{ $meta['description'] }}
                    </div>
                  </div>
                </div>
                <div class="form-check form-switch ms-2 mb-0 flex-shrink-0 pt-1">
                  <input class="form-check-input module-switch-input"
                         type="checkbox"
                         role="switch"
                         name="modules[{{ $key }}]"
                         value="1"
                         id="module_switch_{{ $key }}"
                         style="width:2.5rem;height:1.25rem;cursor:pointer;"
                         {{ $isEnabled ? 'checked' : '' }}>
                </div>
              </label>
            </div>
          @endforeach
        </div>
      </div>
    @endforeach
  </div>
</div>

@once
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-module-picker]').forEach(root => {
        const switches = root.querySelectorAll('.module-switch-input');
        const counter  = root.querySelector('[data-module-counter]');
        let planModules = null;
        try {
            const rawPlan = root.dataset.planModules;
            planModules = rawPlan && rawPlan !== 'null' ? JSON.parse(rawPlan) : null;
        } catch (e) {
            planModules = null;
        }

        const syncUI = () => {
            let enabled = 0;
            switches.forEach(sw => {
                const card = sw.closest('.module-item-card');
                const pill = card?.querySelector('.module-status-pill');
                const addonPill = card?.querySelector('.module-override-pill[data-override-type="addon"]');
                const removedPill = card?.querySelector('.module-override-pill[data-override-type="removed"]');
                const planPill = card?.querySelector('.module-plan-pill');
                const modKey = sw.id.replace('module_switch_', '');
                const inPlan = Array.isArray(planModules) ? planModules.includes(modKey) : null;

                if (sw.checked) {
                    enabled++;
                    if (card) {
                        card.style.borderColor = 'rgba(105,108,255,.45)';
                        card.style.background  = 'rgba(105,108,255,.035)';
                        card.style.boxShadow   = '0 4px 12px rgba(105,108,255,.08)';
                    }
                    if (pill) {
                        pill.className = 'badge bg-label-success module-status-pill';
                        pill.textContent = 'Enabled';
                    }
                } else {
                    if (card) {
                        card.style.borderColor = 'var(--app-border-subtle)';
                        card.style.background  = 'var(--app-surface-bg)';
                        card.style.boxShadow   = 'none';
                    }
                    if (pill) {
                        pill.className = 'badge bg-label-secondary module-status-pill';
                        pill.textContent = 'Disabled';
                    }
                }

                if (inPlan !== null) {
                    if (planPill) planPill.classList.toggle('d-none', !inPlan);
                    if (addonPill) addonPill.classList.toggle('d-none', !(!inPlan && sw.checked));
                    if (removedPill) removedPill.classList.toggle('d-none', !(inPlan && !sw.checked));
                }
            });
            if (counter) {
                counter.textContent = `${enabled} / ${switches.length} Enabled`;
            }
        };

        root.setPlanModules = (keys) => {
            planModules = Array.isArray(keys) ? keys : null;
            if (Array.isArray(keys)) {
                switches.forEach(sw => {
                    const modKey = sw.id.replace('module_switch_', '');
                    sw.checked = keys.includes(modKey);
                });
            }
            syncUI();
        };

        switches.forEach(sw => sw.addEventListener('change', syncUI));

        root.querySelector('[data-module-action="enable-all"]')?.addEventListener('click', () => {
            switches.forEach(sw => { sw.checked = true; });
            syncUI();
        });

        root.querySelector('[data-module-action="disable-all"]')?.addEventListener('click', () => {
            switches.forEach(sw => { sw.checked = false; });
            syncUI();
        });
    });
});
</script>
@endpush
@endonce
