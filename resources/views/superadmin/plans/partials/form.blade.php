@php
  $plan = $plan ?? null;
  $selectedModules = $selectedModules ?? [];
  $previewColor = old('badge_color', $plan?->badge_color ?? 'primary');
  $previewBadge = old('badge_label', $plan?->badge_label) ?: 'Tier Badge';
  $previewName = old('name', $plan?->name) ?: 'Plan Name';
  $previewRate = old('per_student_rate', $plan?->per_student_rate ?? 20);
@endphp

<div class="row g-4 align-items-start">
  {{-- Left Column: Identity, Appearance & Pricing --}}
  <div class="col-lg-5">
    <div style="position: sticky; top: 5.5rem;">

      {{-- Live Preview Card --}}
      <div class="card app-card mb-4 overflow-hidden">
        <div id="planPreviewAccent" style="height:4px; background:var(--bs-{{ $previewColor }});"></div>
        <div class="card-body py-3 px-4">
          <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
            <span class="text-muted text-uppercase fw-bold" style="font-size:.68rem; letter-spacing:.06em;">Live Tier Preview</span>
            <span class="badge bg-label-{{ $previewColor }} rounded-pill" id="planPreviewBadge">{{ $previewBadge }}</span>
          </div>
          <div class="d-flex align-items-baseline justify-content-between gap-2">
            <h5 class="mb-0 fw-bold text-truncate" id="planPreviewName">{{ $previewName }}</h5>
            <div class="flex-shrink-0">
              <span class="fw-bolder fs-5 text-primary" id="planPreviewRate">₹{{ number_format((int) $previewRate) }}</span>
              <span class="text-muted small">/student/mo</span>
            </div>
          </div>
        </div>
      </div>

      {{-- Card 1: Plan Identity & Badge --}}
      <div class="card app-card mb-4">
        <div class="card-header app-card-header-bordered d-flex align-items-center gap-2">
          <span class="avatar-initial rounded bg-label-primary" style="width:34px;height:34px;display:inline-flex;align-items:center;justify-content:center;border-radius:.6rem!important;flex-shrink:0;">
            <i class="ti tabler-tag text-primary"></i>
          </span>
          <div>
            <h5 class="mb-0 fw-bold">Plan Identity</h5>
            <small class="text-muted">Name, badge styling, and catalog order</small>
          </div>
        </div>
        <div class="card-body pt-4">
          <div class="row g-3">
            <div class="col-md-7">
              <label class="form-label fw-semibold" for="planName">Plan Name <span class="text-danger">*</span></label>
              <input type="text"
                     name="name"
                     id="planName"
                     class="form-control @error('name') is-invalid @enderror"
                     value="{{ old('name', $plan?->name) }}"
                     placeholder="e.g. Growth"
                     required>
              @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-5">
              <label class="form-label fw-semibold" for="planSlug">Slug</label>
              <input type="text"
                     name="slug"
                     id="planSlug"
                     class="form-control @error('slug') is-invalid @enderror"
                     value="{{ old('slug', $plan?->slug) }}"
                     placeholder="auto-generated"
                     {{ $plan ? '' : 'data-auto-slug=1' }}>
              @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-12">
              <label class="form-label fw-semibold" for="planDescription">Description</label>
              <textarea name="description"
                        id="planDescription"
                        rows="2"
                        class="form-control @error('description') is-invalid @enderror"
                        placeholder="Short summary of what this tier is designed for...">{{ old('description', $plan?->description) }}</textarea>
              @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6">
              <label class="form-label fw-semibold" for="badgeLabel">Badge Label</label>
              <input type="text"
                     name="badge_label"
                     id="badgeLabel"
                     class="form-control @error('badge_label') is-invalid @enderror"
                     value="{{ old('badge_label', $plan?->badge_label) }}"
                     placeholder="e.g. Best Value">
              @error('badge_label')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6">
              <label class="form-label fw-semibold" for="badgeColor">Badge Color <span class="text-danger">*</span></label>
              <select name="badge_color" id="badgeColor" class="form-select @error('badge_color') is-invalid @enderror" required>
                @foreach($badgeColors as $colorOption)
                  <option value="{{ $colorOption }}" {{ old('badge_color', $plan?->badge_color ?? 'primary') === $colorOption ? 'selected' : '' }}>
                    {{ ucfirst($colorOption) }}
                  </option>
                @endforeach
              </select>
              @error('badge_color')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-4">
              <label class="form-label fw-semibold" for="displayOrder">Order <span class="text-danger">*</span></label>
              <input type="number"
                     name="display_order"
                     id="displayOrder"
                     min="0"
                     class="form-control @error('display_order') is-invalid @enderror"
                     value="{{ old('display_order', $plan?->display_order ?? ($nextDisplayOrder ?? 1)) }}"
                     required>
              @error('display_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-4 d-flex align-items-end">
              <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="planActive"
                       {{ old('is_active', $plan?->is_active ?? true) ? 'checked' : '' }}>
                <label class="form-check-label fw-semibold" for="planActive">Active</label>
              </div>
            </div>

            <div class="col-md-4 d-flex align-items-end">
              <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" name="is_popular" value="1" id="planPopular"
                       {{ old('is_popular', $plan?->is_popular ?? false) ? 'checked' : '' }}>
                <label class="form-check-label fw-semibold" for="planPopular">Popular</label>
              </div>
            </div>
          </div>
        </div>
      </div>

      {{-- Card 2: Standard Reference Pricing --}}
      <div class="card app-card mb-4">
        <div class="card-header app-card-header-bordered d-flex align-items-center gap-2">
          <span class="avatar-initial rounded bg-label-success" style="width:34px;height:34px;display:inline-flex;align-items:center;justify-content:center;border-radius:.6rem!important;flex-shrink:0;">
            <i class="ti tabler-currency-rupee text-success"></i>
          </span>
          <div>
            <h5 class="mb-0 fw-bold">Reference Pricing</h5>
            <small class="text-muted">Default rates; schools can still set custom agreed pricing</small>
          </div>
        </div>
        <div class="card-body pt-4">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label fw-semibold" for="perStudentRate">Per-Student Rate <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text">₹</span>
                <input type="number"
                       name="per_student_rate"
                       id="perStudentRate"
                       min="0"
                       step="1"
                       class="form-control @error('per_student_rate') is-invalid @enderror"
                       value="{{ old('per_student_rate', $plan?->per_student_rate ?? 20) }}"
                       required>
                <span class="input-group-text">/ student / month</span>
                @error('per_student_rate')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
            </div>

            <div class="col-md-6">
              <label class="form-label fw-semibold" for="monthlyPrice">Monthly Base <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text">₹</span>
                <input type="number"
                       name="monthly_price"
                       id="monthlyPrice"
                       min="0"
                       step="0.01"
                       class="form-control @error('monthly_price') is-invalid @enderror"
                       value="{{ old('monthly_price', $plan?->monthly_price ?? 0) }}"
                       required>
                @error('monthly_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
            </div>

            <div class="col-md-6">
              <label class="form-label fw-semibold" for="annualPrice">Annual Base <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text">₹</span>
                <input type="number"
                       name="annual_price"
                       id="annualPrice"
                       min="0"
                       step="0.01"
                       class="form-control @error('annual_price') is-invalid @enderror"
                       value="{{ old('annual_price', $plan?->annual_price ?? 0) }}"
                       required>
                @error('annual_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
            </div>

            @if($plan && ($assignedSchoolsCount ?? 0) > 0)
              <div class="col-12">
                <div class="p-3 rounded-3" style="background:var(--app-surface-subtle); border:1px solid var(--app-border-subtle);">
                  <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" name="sync_existing_schools" value="1" id="syncExistingSchools"
                           {{ old('sync_existing_schools') ? 'checked' : '' }}>
                    <label class="form-check-label fw-semibold" for="syncExistingSchools">
                      Sync updated modules to {{ $assignedSchoolsCount }} assigned {{ Str::plural('school', $assignedSchoolsCount) }}
                    </label>
                  </div>
                  <div class="form-check ms-1 mb-0">
                    <input class="form-check-input" type="checkbox" name="preserve_addons" value="1" id="preserveAddons"
                           {{ old('preserve_addons', '1') ? 'checked' : '' }}>
                    <label class="form-check-label small text-muted" for="preserveAddons">
                      Keep existing per-school add-on modules intact during sync
                    </label>
                  </div>
                </div>
              </div>
            @endif
          </div>
        </div>
      </div>

    </div>
  </div>

  {{-- Right Column: Included Modules --}}
  <div class="col-lg-7">
    <div class="card app-card mb-4">
      <div class="card-header app-card-header-bordered d-flex align-items-center gap-2">
        <span class="avatar-initial rounded bg-label-info" style="width:34px;height:34px;display:inline-flex;align-items:center;justify-content:center;border-radius:.6rem!important;flex-shrink:0;">
          <i class="ti tabler-apps text-info"></i>
        </span>
        <div>
          <h5 class="mb-0 fw-bold">Predefined Plan Modules</h5>
          <small class="text-muted">Schools assigned this plan automatically get these modules enabled</small>
        </div>
      </div>
      <div class="card-body pt-4">
        @include('superadmin.schools.partials.module-toggles', [
            'groupedModules' => $groupedModules,
            'coreModules' => $coreModules,
            'resolvedModules' => $selectedModules,
        ])
      </div>
    </div>
  </div>
</div>

@once
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const nameInput  = document.getElementById('planName');
    const slugInput  = document.getElementById('planSlug');
    const badgeInput = document.getElementById('badgeLabel');
    const colorInput = document.getElementById('badgeColor');
    const rateInput  = document.getElementById('perStudentRate');

    const previewName   = document.getElementById('planPreviewName');
    const previewBadge  = document.getElementById('planPreviewBadge');
    const previewAccent = document.getElementById('planPreviewAccent');
    const previewRate   = document.getElementById('planPreviewRate');

    const slugify = (str) => str.toLowerCase().trim().replace(/[^a-z0-9\s\-]/g, '').replace(/\s+/g, '-').replace(/-+/g, '-');

    if (slugInput && slugInput.dataset.autoSlug === '1') {
        slugInput.addEventListener('input', () => {
            delete slugInput.dataset.autoSlug;
        });
    }

    const updatePreview = () => {
        if (previewName && nameInput) {
            previewName.textContent = nameInput.value.trim() || 'Plan Name';
        }
        if (slugInput && slugInput.dataset.autoSlug === '1' && nameInput) {
            slugInput.value = slugify(nameInput.value);
        }
        const color = colorInput?.value || 'primary';
        if (previewAccent) {
            previewAccent.style.background = `var(--bs-${color})`;
        }
        if (previewBadge) {
            previewBadge.className = `badge bg-label-${color} rounded-pill`;
            previewBadge.textContent = badgeInput?.value.trim() || 'Tier Badge';
        }
        if (previewRate && rateInput) {
            const val = parseInt(rateInput.value, 10) || 0;
            previewRate.textContent = '₹' + val.toLocaleString('en-IN');
        }
    };

    [nameInput, badgeInput, colorInput, rateInput].forEach(el => {
        el?.addEventListener('input', updatePreview);
        el?.addEventListener('change', updatePreview);
    });
});
</script>
@endpush
@endonce
