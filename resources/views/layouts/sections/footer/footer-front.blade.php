<!-- Footer: Start -->
<footer class="landing-footer bg-body footer-text">
  <div class="footer-top position-relative overflow-hidden z-1">
    <img src="{{ asset('assets/img/front-pages/backgrounds/footer-bg.png') }}" alt="footer bg"
      class="footer-bg banner-bg-img z-n1" />
    <div class="container">
      <div class="row gx-0 gy-6 g-lg-10">
        <div class="col-lg-5">
          <a href="javascript:;" class="app-brand-link mb-6">
            <span class="app-brand-logo demo">@include('_partials.macros')</span>
            <span class="app-brand-text demo text-white fw-bold ms-2 ps-1">{{ config('variables.templateName') }}</span>
          </a>
          <p class="footer-text footer-logo-description mb-6">{{ config('variables.templateDescription') }}</p>
          <form class="footer-form">
            <label for="footer-email" class="small">Subscribe to updates</label>
            <div class="d-flex mt-1">
              <input type="email" class="form-control rounded-0 rounded-start-bottom rounded-start-top"
                id="footer-email" placeholder="Your email" />
              <button type="submit"
                class="btn btn-primary shadow-none rounded-0 rounded-end-bottom rounded-end-top">Subscribe</button>
            </div>
          </form>
        </div>
        <div class="col-lg-2 col-md-4 col-sm-6">
          <h6 class="footer-title mb-6">Platform</h6>
          <ul class="list-unstyled">
            <li class="mb-4">
              <a href="{{ url('/') }}" class="footer-link">Overview</a>
            </li>
            <li class="mb-4">
              <a href="{{ route('superadmin.login') }}" class="footer-link">Super Admin HQ</a>
            </li>
            <li class="mb-4">
              <a href="javascript:;" class="footer-link">Attendance &amp; Fees</a>
            </li>
            <li class="mb-4">
              <a href="javascript:;" class="footer-link">Exams &amp; Report Cards</a>
            </li>
            <li>
              <a href="javascript:;" class="footer-link">Parent &amp; Student Portal</a>
            </li>
          </ul>
        </div>
        <div class="col-lg-2 col-md-4 col-sm-6">
          <h6 class="footer-title mb-6">Resources</h6>
          <ul class="list-unstyled">
            <li class="mb-4">
              <a href="javascript:;" class="footer-link">Pricing</a>
            </li>
            <li class="mb-4">
              <a href="javascript:;" class="footer-link">School Onboarding</a>
            </li>
            <li class="mb-4">
              <a href="javascript:;" class="footer-link">Help Center</a>
            </li>
            <li>
              <a href="{{ route('superadmin.login') }}" class="footer-link">Sign In</a>
            </li>
          </ul>
        </div>
        <div class="col-lg-3 col-md-4">
          <h6 class="footer-title mb-6">Mobile Portals</h6>
          <a href="javascript:void(0);" class="d-block mb-4"><img
              src="{{ asset('assets/img/front-pages/landing-page/apple-icon.png') }}" alt="apple icon" /></a>
          <a href="javascript:void(0);" class="d-block"><img
              src="{{ asset('assets/img/front-pages/landing-page/google-play-icon.png') }}"
              alt="google play icon" /></a>
        </div>
      </div>
    </div>
  </div>
  <div class="footer-bottom py-3 py-md-5">
    <div class="container d-flex flex-wrap justify-content-between flex-md-row flex-column text-center text-md-start">
      <div class="mb-2 mb-md-0">
        <span class="footer-bottom-text">©
          <script>
            document.write(new Date().getFullYear());
          </script>
        </span>
        <a href="{{ config('variables.creatorUrl') }}"
          class="text-white">{{ config('variables.creatorName') }},</a>
        <span class="footer-bottom-text"> {{ config('variables.templateSuffix') }}.</span>
      </div>
      <div>
        @if(config('variables.githubFreeUrl'))
          <a href="{{ config('variables.githubFreeUrl') }}" class="me-4 text-white" target="_blank">
            <i class="icon-base ti tabler-brand-github"></i>
          </a>
        @endif
        @if(config('variables.facebookUrl'))
          <a href="{{ config('variables.facebookUrl') }}" class="me-4 text-white" target="_blank">
            <i class="icon-base ti tabler-brand-facebook"></i>
          </a>
        @endif
        @if(config('variables.twitterUrl'))
          <a href="{{ config('variables.twitterUrl') }}" class="me-4 text-white" target="_blank">
            <i class="icon-base ti tabler-brand-x"></i>
          </a>
        @endif
        @if(config('variables.instagramUrl'))
          <a href="{{ config('variables.instagramUrl') }}" class="text-white" target="_blank">
            <i class="icon-base ti tabler-brand-instagram"></i>
          </a>
        @endif
      </div>
    </div>
  </div>
</footer>
<!-- Footer: End -->
