{{--
  Student Portal partial: shared identity + sub-navigation bar
  Include at the top of every student portal content page.
  Requires: $student, $activeYear (nullable)
--}}
@php
  $currentYear = $activeYear ?? $student->academicYear;
  $navItems = array_values(array_filter([
    ['route' => 'tenant.student.dashboard',  'patterns' => ['tenant.student.dashboard'],  'label' => 'Overview',     'icon' => 'tabler-layout-dashboard', 'module' => null],
    ['route' => 'tenant.student.attendance', 'patterns' => ['tenant.student.attendance'], 'label' => 'Attendance',   'icon' => 'tabler-calendar-check',    'module' => 'student_attendance'],
    ['route' => 'tenant.student.fees',       'patterns' => ['tenant.student.fees*'],       'label' => 'Fees & Dues',  'icon' => 'tabler-receipt-2',         'module' => 'fees'],
    ['route' => 'tenant.student.timetable',  'patterns' => ['tenant.student.timetable'],  'label' => 'Timetable',    'icon' => 'tabler-clock-hour-4',      'module' => 'timetable'],
    ['route' => 'tenant.student.results',    'patterns' => ['tenant.student.results'],    'label' => 'Exam Results', 'icon' => 'tabler-award',             'module' => 'exams_results'],
    ['route' => 'tenant.leave.index',        'patterns' => ['tenant.leave.*'],            'label' => 'Leave Portal', 'icon' => 'tabler-calendar-off',      'module' => 'leave'],
  ], fn (array $item): bool => $item['module'] === null || Helper::hasModule($item['module'])));
@endphp

{{-- Student Identity Banner --}}
<div class="card mb-4 border-0 shadow-sm" style="background: linear-gradient(135deg, #5b50f7 0%, #7d44ec 50%, #9e58f7 100%); border-radius: 1.15rem; overflow: hidden; position: relative;">
  <span style="position: absolute; width: 300px; height: 300px; border-radius: 50%; background: radial-gradient(circle, rgba(255,255,255,0.12) 0%, rgba(255,255,255,0) 70%); top: -100px; right: -60px; pointer-events: none;"></span>
  <span style="position: absolute; width: 180px; height: 180px; border-radius: 50%; background: radial-gradient(circle, rgba(255,255,255,0.08) 0%, rgba(255,255,255,0) 70%); bottom: -60px; left: 60px; pointer-events: none;"></span>
  
  <div class="card-body py-3 px-4" style="position: relative; z-index: 1;">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
      
      {{-- Student Profile Info --}}
      <div class="d-flex align-items-center gap-3">
        <div class="avatar avatar-xl flex-shrink-0" style="width: 58px; height: 58px;">
          @if($student->photo)
            <img src="{{ asset('storage/' . $student->photo) }}" alt="{{ $student->full_name }}" class="rounded-circle object-fit-cover shadow-sm border border-2 border-white" style="width:58px; height:58px;">
          @else
            <span class="avatar-initial rounded-circle fw-bold fs-3 text-white shadow-sm border border-2 border-white border-opacity-25"
                  style="background: rgba(255,255,255,0.22); backdrop-filter: blur(4px); display: flex; align-items: center; justify-content: center; width: 58px; height: 58px;">
              {{ strtoupper(substr($student->first_name, 0, 1)) }}{{ strtoupper(substr($student->last_name ?? '', 0, 1)) }}
            </span>
          @endif
        </div>

        <div>
          <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
            <h5 class="text-white fw-bold mb-0 lh-1 fs-5">
              {{ $student->full_name ?? ($student->first_name . ' ' . $student->last_name) }}
            </h5>
            @if($student->gender)
              <span class="badge rounded-pill" style="background: rgba(255,255,255,0.2); color: #fff; font-size: 0.7rem; font-weight: 500;">
                {{ ucfirst($student->gender) }}
              </span>
            @endif
          </div>

          @if($student->first_name_hi ?? false)
            <div class="text-white opacity-75 small mb-1" style="font-size: 0.82rem;">
              {{ $student->first_name_hi }} {{ $student->last_name_hi ?? '' }}
            </div>
          @endif

          <div class="d-flex align-items-center flex-wrap gap-2 text-white small opacity-90" style="font-size: 0.8rem;">
            <span class="d-inline-flex align-items-center">
              <i class="ti tabler-school me-1"></i>
              Class {{ $student->class?->name ?? '—' }}
              @if($student->section?->name) ({{ $student->section->name }}) @endif
            </span>
            <span>&bull;</span>
            <span class="d-inline-flex align-items-center">
              <i class="ti tabler-id me-1"></i> Adm: <strong>{{ $student->admission_number }}</strong>
            </span>
            @if($student->sr_number)
              <span>&bull;</span>
              <span>SR: <strong>{{ $student->sr_number }}</strong></span>
            @endif
          </div>
        </div>
      </div>

      {{-- Right Badges --}}
      <div class="d-flex align-items-center gap-2">
        <div class="text-end">
          <span class="badge bg-white text-primary fw-semibold px-3 py-2 shadow-sm" style="font-size: 0.82rem; border-radius: 0.6rem;">
            <i class="ti tabler-calendar-event me-1"></i>
            {{ $currentYear?->name ?? 'Academic Year' }}
          </span>
          @if($student->status)
            <div class="mt-1">
              <span class="badge rounded-pill {{ $student->status === 'active' ? 'bg-success' : 'bg-warning' }} text-white" style="font-size: 0.68rem; padding: 0.2rem 0.6rem;">
                {{ ucfirst($student->status) }}
              </span>
            </div>
          @endif
        </div>
      </div>

    </div>
  </div>
</div>

{{-- Sub Navigation Tabs --}}
<div class="card mb-4 border-0 shadow-none bg-transparent">
  <div class="d-flex flex-nowrap overflow-auto gap-2 pb-1 student-portal-nav">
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
         class="btn btn-sm flex-shrink-0 d-inline-flex align-items-center gap-2 fw-medium transition-all {{ $isActive ? 'btn-primary shadow' : 'btn-white bg-white text-body border shadow-xs hover-elevate' }}"
         style="border-radius: 0.75rem; padding: 0.5rem 1.05rem; font-size: 0.84rem; {{ $isActive ? 'font-weight: 600;' : '' }}">
        <i class="ti {{ $item['icon'] }}" style="font-size: 1.05rem;"></i>
        <span>{{ $item['label'] }}</span>
        @if($isActive)
          <span class="badge rounded-circle bg-white text-primary p-0" style="width:6px; height:6px;"></span>
        @endif
      </a>
    @endforeach
  </div>
</div>

<style>
.student-portal-nav {
  scrollbar-width: thin;
  scrollbar-color: rgba(105,108,255,0.2) transparent;
}
.student-portal-nav::-webkit-scrollbar { height: 4px; }
.student-portal-nav::-webkit-scrollbar-track { background: transparent; }
.student-portal-nav::-webkit-scrollbar-thumb { background: rgba(105,108,255,0.25); border-radius: 99px; }
.hover-elevate { transition: transform 0.15s ease, box-shadow 0.15s ease; }
.hover-elevate:hover { transform: translateY(-1px); box-shadow: 0 4px 10px rgba(0,0,0,0.06) !important; }
</style>
