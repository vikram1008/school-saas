{{--
  Student Portal partial: shared identity + sub-navigation bar
  Include at the top of every student portal content page.
  Requires: $student, $activeYear (nullable)
--}}
@php
  use Illuminate\Support\Facades\Storage;

  $currentYear = $activeYear ?? $student->academicYear;
  $fullName = $student->localized_full_name;
  $initials = strtoupper(
      mb_substr($student->localized('first_name', 'S'), 0, 1) .
      mb_substr($student->localized('last_name'), 0, 1)
  );

  $navItems = array_values(array_filter([
    ['route' => 'tenant.student.dashboard',  'patterns' => ['tenant.student.dashboard'],                                     'label' => __('student.nav.overview'), 'icon' => 'tabler-layout-dashboard', 'module' => null],
    ['route' => 'tenant.student.profile',    'patterns' => ['tenant.student.profile'],                                       'label' => __('student.nav.profile'), 'icon' => 'tabler-user-circle',      'module' => null],
    ['route' => 'tenant.student.attendance', 'patterns' => ['tenant.student.attendance'],                                    'label' => __('student.nav.attendance'), 'icon' => 'tabler-calendar-check',    'module' => 'student_attendance'],
    ['route' => 'tenant.student.fees',       'patterns' => ['tenant.student.fees*'],                                         'label' => __('student.nav.fees'), 'icon' => 'tabler-receipt-2',         'module' => 'fees'],
    ['route' => 'tenant.student.timetable',  'patterns' => ['tenant.student.timetable', 'tenant.student.print-timetable'],   'label' => __('student.nav.timetable'), 'icon' => 'tabler-clock-hour-4',      'module' => 'timetable'],
    ['route' => 'tenant.student.homework',   'patterns' => ['tenant.student.homework*'],                                      'label' => __('homework.menu.short'), 'icon' => 'tabler-notebook', 'module' => 'homework'],
    ['route' => 'tenant.student.results',    'patterns' => ['tenant.student.results', 'tenant.student.print-report-card'],   'label' => __('student.nav.results'), 'icon' => 'tabler-award',             'module' => 'exams_results'],
    ['route' => 'tenant.student.library',    'patterns' => ['tenant.student.library'],                                       'label' => __('student.nav.library'), 'icon' => 'tabler-books',             'module' => 'library'],
    ['route' => 'tenant.student.transport',  'patterns' => ['tenant.student.transport'],                                     'label' => __('transport.menu.short'), 'icon' => 'tabler-bus',   'module' => 'transport'],
    ['route' => 'tenant.student.notices',    'patterns' => ['tenant.student.notices'],                                       'label' => __('student.nav.notices'), 'icon' => 'tabler-speakerphone',      'module' => 'notices'],
    ['route' => 'tenant.leave.index',        'patterns' => ['tenant.leave.*'],                                               'label' => __('student.nav.leave'), 'icon' => 'tabler-calendar-off',      'module' => 'leave'],
  ], fn (array $item): bool => $item['module'] === null || Helper::hasModule($item['module'])));
@endphp

@include('tenant.students.partials.portal-styles')

{{-- Student Identity Hero Banner --}}
<div class="card mb-3 stu-hero-banner">
  <span class="stu-hero-circle-1"></span>
  <span class="stu-hero-circle-2"></span>
  <div class="stu-hero-watermark d-none d-lg-block">
    <i class="icon-base ti tabler-school"></i>
  </div>

  <div class="card-body py-3 px-4 position-relative" style="z-index: 1;">
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">

      {{-- Student Profile Info --}}
      <div class="d-flex align-items-center gap-3 min-w-0">
        <div class="stu-avatar-ring">
          @if($student->photo)
            <img src="{{ Storage::url($student->photo) }}"
                 alt="{{ $fullName }}"
                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
            <span class="fw-bold fs-4 text-white align-items-center justify-content-center w-100 h-100" style="display: none;">
              {{ $initials }}
            </span>
          @else
            <span class="fw-bold fs-4 text-white">
              {{ $initials }}
            </span>
          @endif
        </div>

        <div class="min-w-0">
          <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
            <h4 class="text-white fw-bold mb-0 lh-sm text-truncate">
              {{ $fullName }}
            </h4>
            @if($student->status)
              <span class="badge rounded-pill {{ $student->status === 'active' ? 'bg-success' : 'bg-warning text-dark' }}" style="font-size: 0.68rem;">
                {{ __('student.statuses.' . $student->status) }}
              </span>
            @endif
          </div>

          <div class="d-flex align-items-center flex-wrap gap-2">
            <span class="stu-hero-chip">
              <i class="icon-base ti tabler-school"></i>
              <span>{{ $student->class_section }}</span>
            </span>
            <span class="stu-hero-chip">
              <i class="icon-base ti tabler-id"></i>
              <span>{{ __('student.common.admission_short') }} <strong>{{ $student->admission_number }}</strong></span>
            </span>
            @if($student->sr_number)
              <span class="stu-hero-chip">
                <span>{{ __('student.common.sr_short') }} <strong>{{ $student->sr_number }}</strong></span>
              </span>
            @endif
            @if($student->gender)
              <span class="stu-hero-chip d-none d-sm-inline-flex">
                <span>{{ __('student.admin.' . strtolower($student->gender)) }}</span>
              </span>
            @endif
          </div>
        </div>
      </div>

      {{-- Right Context: Session & Today --}}
      <div class="d-flex align-items-center gap-2 flex-wrap flex-shrink-0">
        <div class="stu-hero-session-box text-start text-md-end">
          <div class="text-white opacity-75" style="font-size: 0.7rem; line-height: 1.1;">
            {{ now()->format('D, d M Y') }}
          </div>
          <div class="fw-bold small d-flex align-items-center gap-1 mt-1">
            <i class="icon-base ti tabler-calendar-event"></i>
            <span>{{ $currentYear?->name ?? 'Current Session' }}</span>
          </div>
        </div>
      </div>

    </div>
  </div>
</div>

{{-- Sub Navigation Pill Bar --}}
<div class="stu-subnav-card mb-4">
  <nav class="stu-subnav" aria-label="Student Portal Navigation">
    @foreach($navItems as $item)
      @php
        $isActive = false;
        foreach($item['patterns'] as $pattern) {
          if (request()->routeIs($pattern)) {
            $isActive = true;
            break;
          }
        }
      @endphp
      <a href="{{ route($item['route']) }}"
         class="stu-subnav-link {{ $isActive ? 'active' : '' }}"
         @if($isActive) aria-current="page" @endif>
        <i class="icon-base ti {{ $item['icon'] }} fs-5"></i>
        <span>{{ $item['label'] }}</span>
      </a>
    @endforeach
  </nav>
</div>
