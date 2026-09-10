<!DOCTYPE html>
<html lang="en" class="light-style layout-wide customizer-hide" dir="ltr">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Reset Password — {{ $loginSettings->school_name }}</title>
  <link rel="stylesheet" href="/assets/vendor/fonts/iconify-icons.css" />
  <link rel="stylesheet" href="/assets/vendor/libs/node-waves/node-waves.css" />
  <link rel="stylesheet" href="/assets/vendor/css/core.css" />
  <link rel="stylesheet" href="/assets/vendor/css/theme-default.css" />
  <link rel="stylesheet" href="/assets/css/demo.css" />
  <link rel="stylesheet" href="/assets/vendor/css/pages/page-auth.css" />
</head>
<body>
  <div class="container-xxl">
    <div class="authentication-wrapper authentication-basic container-p-y">
      <div class="authentication-inner py-6">
        <div class="card border-0 shadow-lg">
          <div class="card-body">

            {{-- Brand --}}
            <div class="app-brand justify-content-center mb-6">
              <div class="text-center mb-4">
                <img src="{{ $loginSettings->logo_url }}"
                     alt="{{ $loginSettings->school_name }}"
                     style="max-height:80px; max-width:200px; object-fit:contain;"
                     onerror="this.style.display='none'">
                <h5 class="fw-bold mt-2 mb-0">{{ $loginSettings->school_name }}</h5>
                @if($loginSettings->school_name_hi)
                    <p class="text-muted small mb-0">{{ $loginSettings->school_name_hi }}</p>
                @endif
              </div>
            </div>

            <h4 class="mb-1">Reset Password 🔒</h4>
            <p class="mb-6 text-muted">Create a new secure password for your account.</p>

            @if($errors->any())
              <div class="alert alert-danger p-2 mb-4">
                <ul class="mb-0 list-unstyled">
                  @foreach($errors->all() as $error)
                    <li><i class="icon-base ti tabler-exclamation-circle me-1"></i>{{ $error }}</li>
                  @endforeach
                </ul>
              </div>
            @endif

            <form action="{{ route('tenant.password.update') }}" method="POST" class="mb-4">
              @csrf
              <input type="hidden" name="token" value="{{ $token }}">

              <div class="mb-4">
                <label for="email" class="form-label">Email Address</label>
                <input type="email"
                       class="form-control @error('email') is-invalid @enderror"
                       id="email"
                       name="email"
                       value="{{ old('email', $email) }}"
                       required />
                @error('email')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>

              <div class="mb-4 form-password-toggle">
                <label class="form-label" for="password">New Password</label>
                <input type="password"
                       id="password"
                       class="form-control @error('password') is-invalid @enderror"
                       name="password"
                       placeholder="At least 8 characters"
                       required />
                @error('password')
                  <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
              </div>

              <div class="mb-6 form-password-toggle">
                <label class="form-label" for="password_confirmation">Confirm Password</label>
                <input type="password"
                       id="password_confirmation"
                       class="form-control"
                       name="password_confirmation"
                       placeholder="Repeat new password"
                       required />
              </div>

              <button class="btn btn-primary d-grid w-100" type="submit">
                Reset Password
              </button>
            </form>

            <div class="text-center">
              <a href="{{ route('tenant.login') }}" class="d-flex align-items-center justify-content-center text-decoration-none">
                <i class="icon-base ti tabler-chevron-left me-1"></i>
                Back to Sign In
              </a>
            </div>

          </div>
        </div>
      </div>
    </div>
  </div>
  <script src="/assets/vendor/libs/jquery/jquery.js"></script>
  <script src="/assets/vendor/libs/bootstrap/bootstrap.js"></script>
</body>
</html>
