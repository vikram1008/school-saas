@php
$containerFooter =
isset($configData['contentLayout']) && $configData['contentLayout'] === 'compact'
? 'container-xxl'
: 'container-fluid';
@endphp

<!-- Footer-->
<footer class="content-footer footer bg-footer-theme">
  <div class="{{ $containerFooter }}">
    <div class="footer-container d-flex align-items-center justify-content-between py-4 flex-md-row flex-column">
      <div class="text-body">
        &#169;
        <script>
          document.write(new Date().getFullYear());
        </script>
        <a href="{{ route('superadmin.dashboard') }}" class="footer-link fw-semibold">{{ config('variables.templateName', 'School SaaS') }}</a>
        &mdash; {{ config('variables.templateSuffix', 'Smart School Management Platform') }}
      </div>
      <div class="d-none d-lg-inline-block text-muted small">
        Multi-Tenant School Management SaaS
      </div>
    </div>
  </div>
</footer>
<!-- / Footer -->
