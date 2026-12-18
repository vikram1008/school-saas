@extends('layouts.tenant')
@section('title', 'Dashboard')
@section('content')

{{-- Hero Banner --}}
<x-hero-banner
  badge="School Admin"
  badgeIcon="school"
  title="Welcome back, {{ $user->name }}! 👋"
  subtitle="{{ $school->school_name }} — {{ now()->format('l, d F Y') }}"
>
  <x-slot:stats>
    <div class="app-hero-stat-box">
      <div style="color:rgba(255,255,255,.75);font-size:.7rem;margin-bottom:.2rem;">Academic Year</div>
      <div style="color:#fff;font-weight:700;font-size:.9rem;">{{ $activeAcademicYear?->name ?? '—' }}</div>
    </div>
    <div class="app-hero-stat-box">
      <div style="color:rgba(255,255,255,.75);font-size:.7rem;margin-bottom:.2rem;">Role</div>
      <div style="color:#fff;font-weight:700;font-size:.9rem;">{{ ucfirst(str_replace('_',' ',$user->role)) }}</div>
    </div>
  </x-slot:stats>
</x-hero-banner>

{{-- Stat Cards Row 1 --}}
<div class="row g-3 mb-4">
  @php
  $cards = [
    ['label'=>'Total Students','value'=>number_format($totalStudents),'sub'=>number_format($activeStudents).' active','badge'=>$recentStudents>0?'+'.$recentStudents.' this month':null,'icon'=>'users','color'=>'primary'],
    ['label'=>'Total Staff','value'=>number_format($totalStaff),'sub'=>number_format($activeStaff).' active','badge'=>$recentStaff>0?'+'.$recentStaff.' this month':null,'icon'=>'chalkboard','color'=>'success'],
    ['label'=>'Total Parents','value'=>number_format($totalParents),'sub'=>number_format($activeParents).' active','badge'=>null,'icon'=>'users-group','color'=>'info'],
    ['label'=>'Monthly Bill','value'=>'₹'.number_format($monthlyBill),'sub'=>number_format($activeStudents).' × ₹'.$school->per_student_rate,'badge'=>$subscription?ucfirst(str_replace('_',' ',$subscription->status)):null,'icon'=>'currency-rupee','color'=>'warning'],
  ];
  @endphp
  @foreach($cards as $c)
  <div class="col-sm-6 col-xl-3">
    <x-stat-card
      title="{{ $c['label'] }}"
      value="{{ $c['value'] }}"
      icon="{{ $c['icon'] }}"
      color="{{ $c['color'] }}"
      badge="{{ $c['badge'] ?? null }}"
      subtitle="{{ $c['sub'] }}"
    />
  </div>
  @endforeach
</div>

{{-- Stat Cards Row 2: classes, subjects, fee collected, attendance --}}
<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="card h-100" style="border-radius:1rem;border:none;">
      <div class="card-body d-flex align-items-center gap-3">
        <span class="avatar-initial rounded bg-label-primary" style="width:48px;height:48px;display:flex;align-items:center;justify-content:center;border-radius:.75rem!important;font-size:1.3rem;flex-shrink:0;">
          <i class="ti tabler-door text-primary"></i>
        </span>
        <div>
          <h4 class="fw-bolder mb-0">{{ number_format($totalClasses) }}</h4>
          <p class="text-muted mb-0 small">Total Classes</p>
        </div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card h-100" style="border-radius:1rem;border:none;">
      <div class="card-body d-flex align-items-center gap-3">
        <span class="avatar-initial rounded bg-label-success" style="width:48px;height:48px;display:flex;align-items:center;justify-content:center;border-radius:.75rem!important;font-size:1.3rem;flex-shrink:0;">
          <i class="ti tabler-book text-success"></i>
        </span>
        <div>
          <h4 class="fw-bolder mb-0">{{ number_format($totalSubjects) }}</h4>
          <p class="text-muted mb-0 small">Subjects Assigned</p>
        </div>
      </div>
    </div>
  </div>
  @if(Helper::hasModule('fees'))
  <div class="col-sm-6 col-xl-3">
    <div class="card h-100" style="border-radius:1rem;border:none;">
      <div class="card-body d-flex align-items-center gap-3">
        <span class="avatar-initial rounded bg-label-warning" style="width:48px;height:48px;display:flex;align-items:center;justify-content:center;border-radius:.75rem!important;font-size:1.3rem;flex-shrink:0;">
          <i class="ti tabler-cash text-warning"></i>
        </span>
        <div class="min-w-0 flex-grow-1">
          <h4 class="fw-bolder mb-0">{{ Helper::formatCurrency($monthlyFeeCollection->total ?? 0) }}</h4>
          <p class="text-muted mb-1 small">Fees This Month <span class="badge bg-label-secondary">{{ $monthlyFeeCollection->receipts ?? 0 }} receipts</span></p>
          <a href="{{ route('tenant.fees.metrics.index') }}" class="small fw-semibold text-primary text-decoration-none">
            {{ __('fees.nav.analytics') }} <i class="ti tabler-arrow-right"></i>
          </a>
        </div>
      </div>
    </div>
  </div>
  @endif
  @if(Helper::hasModule('student_attendance'))
  <div class="col-sm-6 col-xl-3">
    <div class="card h-100" style="border-radius:1rem;border:none;">
      <div class="card-body d-flex align-items-center gap-3">
        <span class="avatar-initial rounded bg-label-info" style="width:48px;height:48px;display:flex;align-items:center;justify-content:center;border-radius:.75rem!important;font-size:1.3rem;flex-shrink:0;">
          <i class="ti tabler-user-check text-info"></i>
        </span>
        <div>
          <h4 class="fw-bolder mb-0">{{ $todayStudentAttendance->present ?? 0 }}</h4>
          <p class="text-muted mb-0 small">Students Present Today</p>
        </div>
      </div>
    </div>
  </div>
  @endif
</div>

{{-- Main content --}}
<div class="row g-4">

  {{-- Today's Attendance --}}
  @if(Helper::hasModule('student_attendance', 'staff_attendance'))
  <div class="col-lg-4">
    <div class="card h-100" style="border-radius:1rem;border:none;">
      <div class="card-header py-3 d-flex align-items-center gap-2">
        <span class="avatar-initial rounded bg-label-primary" style="width:34px;height:34px;display:flex;align-items:center;justify-content:center;border-radius:.6rem!important;font-size:1rem;flex-shrink:0;">
          <i class="ti tabler-user-check text-primary" style="font-size:1rem;"></i>
        </span>
        <div>
          <h5 class="mb-0 fw-bold">Today's Attendance</h5>
          <p class="text-muted small mb-0">{{ now()->format('d M Y') }}</p>
        </div>
      </div>
      <div class="card-body">
        @if(Helper::hasModule('student_attendance'))
        <p class="text-muted small fw-semibold text-uppercase mb-2">Students</p>
        @php
          $sp = $todayStudentAttendance->present ?? 0;
          $sa = $todayStudentAttendance->absent ?? 0;
          $sl = $todayStudentAttendance->late ?? 0;
          $st = $sp + $sa + $sl;
        @endphp
        @if($st > 0)
          <div class="d-flex gap-3 mb-3">
            <div class="text-center"><div class="fw-bolder text-success fs-5">{{ $sp }}</div><div class="small text-muted">Present</div></div>
            <div class="text-center"><div class="fw-bolder text-danger fs-5">{{ $sa }}</div><div class="small text-muted">Absent</div></div>
            <div class="text-center"><div class="fw-bolder text-warning fs-5">{{ $sl }}</div><div class="small text-muted">Late</div></div>
          </div>
          <div class="progress mb-3" style="height:8px;border-radius:50rem;">
            <div class="progress-bar bg-success" style="width:{{ $st>0?round($sp/$st*100):0 }}%;border-radius:50rem;"></div>
            <div class="progress-bar bg-danger" style="width:{{ $st>0?round($sa/$st*100):0 }}%;"></div>
            <div class="progress-bar bg-warning" style="width:{{ $st>0?round($sl/$st*100):0 }}%;border-radius:0 50rem 50rem 0;"></div>
          </div>
        @else
          <p class="text-muted small mb-3">No attendance marked yet today.</p>
        @endif
        @endif
        @if(Helper::hasModule('staff_attendance'))
        <p class="text-muted small fw-semibold text-uppercase mb-2">Staff</p>
        @php
          $sfp = $todayStaffAttendance->present ?? 0;
          $sfa = $todayStaffAttendance->absent ?? 0;
          $sft = $sfp + $sfa + ($todayStaffAttendance->late ?? 0);
        @endphp
        @if($sft > 0)
          <div class="d-flex gap-3">
            <div class="text-center"><div class="fw-bolder text-success fs-5">{{ $sfp }}</div><div class="small text-muted">Present</div></div>
            <div class="text-center"><div class="fw-bolder text-danger fs-5">{{ $sfa }}</div><div class="small text-muted">Absent</div></div>
          </div>
        @else
          <p class="text-muted small mb-0">No staff attendance marked yet.</p>
        @endif
        @endif
        <div class="mt-3 pt-3 border-top">
          <a href="{{ Helper::hasModule('student_attendance') ? route('tenant.attendance.students.index') : route('tenant.attendance.staff.index') }}" class="btn btn-sm btn-outline-primary w-100">
            <i class="ti tabler-clipboard-list me-1"></i> Mark Attendance
          </a>
        </div>
      </div>
    </div>
  </div>
  @endif

  {{-- Gender Breakdown --}}
  <div class="col-lg-4">
    <div class="card h-100" style="border-radius:1rem;border:none;">
      <div class="card-header py-3 d-flex align-items-center gap-2">
        <span class="avatar-initial rounded bg-label-info" style="width:34px;height:34px;display:flex;align-items:center;justify-content:center;border-radius:.6rem!important;font-size:1rem;flex-shrink:0;">
          <i class="ti tabler-chart-donut text-info" style="font-size:1rem;"></i>
        </span>
        <div>
          <h5 class="mb-0 fw-bold">Student Gender</h5>
          <p class="text-muted small mb-0">Breakdown by gender</p>
        </div>
      </div>
      <div class="card-body {{ array_sum($genderStats) === 0 ? 'd-flex flex-column justify-content-center' : '' }}">
        @php $gTotal = array_sum($genderStats); $gColors = ['male'=>'primary','female'=>'danger','other'=>'warning']; @endphp
        @if($gTotal > 0)
          @foreach($genderStats as $gender => $count)
            @php $pct = round(($count/$gTotal)*100); @endphp
            <div class="mb-3">
              <div class="d-flex justify-content-between mb-1">
                <span class="small fw-semibold text-capitalize">{{ $gender }}</span>
                <span class="small text-muted">{{ $count }} ({{ $pct }}%)</span>
              </div>
              <div class="progress" style="height:8px;border-radius:50rem;">
                <div class="progress-bar bg-{{ $gColors[$gender] ?? 'secondary' }}" style="width:{{ $pct }}%;border-radius:50rem;"></div>
              </div>
            </div>
          @endforeach
          <div class="d-flex justify-content-between pt-2 border-top">
            <span class="text-muted small">Total with profile</span>
            <span class="fw-semibold small">{{ $gTotal }}</span>
          </div>
        @else
          <x-empty-state
            icon="chart-donut"
            color="info"
            compact
            class="my-auto"
            title="No Student Profiles Yet"
            description="Gender breakdown will appear once students are enrolled."
          >
            @if($user->isSchoolAdmin())
              <x-slot:action>
                <x-button href="{{ route('tenant.students.create') }}" variant="outline-info" size="sm" icon="user-plus" class="rounded-pill">
                  Add Student
                </x-button>
              </x-slot:action>
            @endif
          </x-empty-state>
        @endif
      </div>
    </div>
  </div>

  {{-- Quick Actions --}}
  <div class="col-lg-4">
    <div class="card h-100" style="border-radius:1rem;border:none;">
      <div class="card-header py-3 d-flex align-items-center gap-2">
        <span class="avatar-initial rounded bg-label-warning" style="width:34px;height:34px;display:flex;align-items:center;justify-content:center;border-radius:.6rem!important;font-size:1rem;flex-shrink:0;">
          <i class="ti tabler-bolt text-warning" style="font-size:1rem;"></i>
        </span>
        <h5 class="mb-0 fw-bold">Quick Actions</h5>
      </div>
      <div class="card-body d-flex flex-column gap-2">
        @php
          $actions = [];
          if($user->isSchoolAdmin()) {
            $actions = [
              ['route'=>'tenant.students.create','label'=>'Add Student','sub'=>'Register new student','icon'=>'tabler-user-plus','color'=>'primary'],
              ['route'=>'tenant.staff.create','label'=>'Add Staff','sub'=>'Register new staff member','icon'=>'tabler-user-check','color'=>'success'],
            ];
            if (Helper::hasModule('fees')) {
              $actions[] = ['route'=>'tenant.fees.collections.create','label'=>'Collect Fee','sub'=>'Record a fee payment','icon'=>'tabler-cash','color'=>'warning'];
            }
            if (Helper::hasModule('notices')) {
              $actions[] = ['route'=>'tenant.notices.index','label'=>'Post Notice','sub'=>'Publish a school notice','icon'=>'tabler-speakerphone','color'=>'info'];
            }
if (Helper::hasModule('inventory')) {
              $actions[] = ['route'=>'tenant.inventory.dashboard','label'=>__('inventory.menu.title'),'sub'=>__('inventory.menu.title_sub'),'icon'=>'tabler-packages','color'=>'primary'];
            }
            if (Helper::hasModule('transport')) {
              $actions[] = ['route'=>'tenant.transport.dashboard','label'=>__('transport.menu.title'),'sub'=>'Fleet, routes & commuters','icon'=>'tabler-bus','color'=>'warning'];
            }
            $actions[] = ['route'=>'tenant.data-import.index','label'=>__('data_import.menu.title'),'sub'=>__('data_import.menu.subtitle'),'icon'=>'tabler-database-import','color'=>'primary'];
          } elseif($user->isTeacher()) {
            if (Helper::hasModule('student_attendance')) {
              $actions[] = ['route'=>'tenant.attendance.students.index','label'=>'Mark Attendance','sub'=>'Student attendance','icon'=>'tabler-clipboard-list','color'=>'primary'];
            }
            if (Helper::hasModule('exams_results')) {
              $actions[] = ['route'=>'tenant.results.marks.index','label'=>'Enter Marks','sub'=>'Record exam marks','icon'=>'tabler-pencil','color'=>'success'];
            }
          }
        @endphp
        @foreach($actions as $a)
          <a href="{{ route($a['route']) }}" class="d-flex align-items-center gap-3 text-decoration-none p-2 rounded-3"
             style="border:1px solid var(--bs-border-color);transition:all .2s;"
             onmouseenter="this.style.borderColor='var(--bs-{{ $a['color'] }})';this.style.background='var(--bs-{{ $a['color'] }}-bg-subtle)'"
             onmouseleave="this.style.borderColor='var(--bs-border-color)';this.style.background=''">
            <span class="avatar-initial rounded bg-label-{{ $a['color'] }}" style="width:38px;height:38px;display:flex;align-items:center;justify-content:center;border-radius:.6rem!important;font-size:1.1rem;flex-shrink:0;">
              <i class="ti {{ $a['icon'] }} text-{{ $a['color'] }}"></i>
            </span>
            <div class="flex-grow-1">
              <div class="fw-semibold text-body" style="font-size:.875rem;">{{ $a['label'] }}</div>
              <div class="text-muted" style="font-size:.75rem;">{{ $a['sub'] }}</div>
            </div>
            <i class="ti tabler-chevron-right text-muted"></i>
          </a>
        @endforeach
      </div>
    </div>
  </div>

  {{-- Subscription & ERP Plan --}}
  <div class="col-lg-4">
    <div class="card h-100" style="border-radius:1rem;border:none;">
      <div class="card-header py-3 d-flex align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2">
          <span class="avatar-initial rounded bg-label-warning" style="width:34px;height:34px;display:flex;align-items:center;justify-content:center;border-radius:.6rem!important;font-size:1rem;flex-shrink:0;">
            <i class="ti tabler-packages text-warning" style="font-size:1rem;"></i>
          </span>
          <div>
            <h5 class="mb-0 fw-bold">Plan &amp; Subscription</h5>
            <p class="text-muted small mb-0">Current ERP tier &amp; billing</p>
          </div>
        </div>
        @if($currentPlan)
          <span class="badge bg-label-{{ $currentPlan->badge_color ?: 'primary' }} rounded-pill">
            {{ $currentPlan->name }}
          </span>
        @else
          <span class="badge bg-label-secondary rounded-pill">Custom</span>
        @endif
      </div>
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center p-2 rounded-3 mb-3"
             style="background:var(--app-surface-subtle); border:1px solid var(--app-border-subtle);">
          <div>
            <div class="small text-muted">Active Modules</div>
            <div class="fw-semibold small">{{ $enabledModuleCount }} of {{ $totalModuleCount }} modules enabled</div>
          </div>
          <a href="{{ route('tenant.settings.school.edit') }}#tab-plan" class="btn btn-xs btn-outline-primary rounded-pill">
            View Plan
          </a>
        </div>

        @if($subscription)
          <div class="mb-3">
            <p class="text-muted small mb-1">Status</p>
            <span class="badge bg-label-{{ $subscription->status === 'active' ? 'success' : ($subscription->status === 'grace_warning' ? 'warning' : 'danger') }} fs-6">
              {{ ucfirst(str_replace('_',' ',$subscription->status)) }}
            </span>
          </div>
          <div class="mb-3">
            <p class="text-muted small mb-1">Billing Cycle</p>
            <p class="fw-semibold mb-0">{{ ucfirst(str_replace('_',' ',$subscription->billing_cycle)) }}</p>
          </div>
          <div class="mb-3">
            <p class="text-muted small mb-1">Period</p>
            <p class="fw-semibold mb-0 small">{{ $subscription->period_start->format('d M Y') }} → {{ $subscription->period_end->format('d M Y') }}</p>
          </div>
          <div class="mb-3">
            <p class="text-muted small mb-1">Amount Due</p>
            <h5 class="fw-bold text-primary mb-0">₹{{ number_format(($unpaidCyclesCount ?? 0) > 1 ? ($totalUnpaidAmount ?? $subscription->amount_due) : $subscription->amount_due) }}</h5>
            @if(($unpaidCyclesCount ?? 0) > 1)
              <span class="text-muted small">Across {{ $unpaidCyclesCount }} unpaid cycles</span>
            @endif
          </div>
          @if($subscription->days_overdue > 0)
            <div class="alert alert-danger py-2 mb-0 small"><i class="ti tabler-alert-circle me-1"></i>{{ $subscription->days_overdue }} days overdue. Contact admin.</div>
          @else
            <div class="alert alert-success py-2 mb-0 small"><i class="ti tabler-circle-check me-1"></i>Account is in good standing.</div>
          @endif
        @else
          <x-empty-state
            icon="receipt-off"
            color="warning"
            compact
            title="No active subscription found."
          />
        @endif

        @if($nextUpgradePlan)
          <div class="mt-3 p-3 rounded-3" style="background:rgba(105,108,255,.07); border:1px dashed rgba(105,108,255,.3);">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <span class="small fw-bold text-primary">
                <i class="ti tabler-sparkles me-1"></i>Upgrade to {{ $nextUpgradePlan->name }}
              </span>
              <span class="badge bg-label-primary" style="font-size:.68rem;">{{ $nextUpgradePlan->includedModuleCount() }} modules</span>
            </div>
            <p class="text-muted small mb-2">{{ $nextUpgradePlan->description }}</p>
            <a href="mailto:{{ $supportEmail }}?subject={{ rawurlencode('ERP Plan Upgrade Inquiry - ' . ($school?->school_name ?? 'School')) }}"
               class="btn btn-xs btn-primary rounded-pill">
              Request Upgrade
            </a>
          </div>
        @endif
      </div>
    </div>
  </div>

  {{-- Recent Notices --}}
  @if(Helper::hasModule('notices'))
  <div class="col-lg-8">
    <div class="card h-100" style="border-radius:1rem;border:none;">
      <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-2">
          <span class="avatar-initial rounded bg-label-info" style="width:34px;height:34px;display:flex;align-items:center;justify-content:center;border-radius:.6rem!important;font-size:1rem;flex-shrink:0;">
            <i class="ti tabler-speakerphone text-info" style="font-size:1rem;"></i>
          </span>
          <div>
            <h5 class="mb-0 fw-bold">Recent Notices</h5>
            <p class="text-muted small mb-0">Latest published announcements</p>
          </div>
        </div>
        <a href="{{ route('tenant.notices.index') }}" class="btn btn-sm btn-outline-info rounded-pill"><i class="ti tabler-arrow-right me-1"></i>View All</a>
      </div>
      <div class="card-body {{ $recentNotices->isEmpty() ? 'd-flex flex-column justify-content-center' : '' }}">
        @forelse($recentNotices as $notice)
          @php
            $audienceColor = match($notice->visible_to) {
              'all' => 'primary', 'parents' => 'info', 'staff' => 'success', 'students' => 'warning', default => 'secondary'
            };
          @endphp
          <div class="d-flex align-items-start gap-3 {{ !$loop->last ? 'mb-3 pb-3 border-bottom' : '' }}">
            <span class="avatar-initial rounded bg-label-{{ $audienceColor }}" style="width:36px;height:36px;display:flex;align-items:center;justify-content:center;border-radius:.6rem!important;font-size:.9rem;flex-shrink:0;">
              <i class="ti tabler-bell text-{{ $audienceColor }}"></i>
            </span>
            <div class="flex-grow-1">
              <div class="fw-semibold" style="font-size:.875rem;">{{ $notice->title }}</div>
              <div class="d-flex gap-2 mt-1">
                <span class="badge bg-label-{{ $audienceColor }}">{{ ucfirst($notice->visible_to) }}</span>
                <span class="text-muted small">{{ $notice->published_at ? \Carbon\Carbon::parse($notice->published_at)->diffForHumans() : '—' }}</span>
              </div>
            </div>
          </div>
        @empty
          <x-empty-state
            icon="bell-off"
            color="info"
            compact
            class="my-auto"
            title="No Notices Published Yet"
            description="Announcements and circulars shared with parents, staff, or students will appear here."
          >
            @if($user->isSchoolAdmin())
              <x-slot:action>
                <x-button href="{{ route('tenant.notices.index') }}" variant="outline-info" size="sm" icon="speakerphone" class="rounded-pill">
                  Post First Notice
                </x-button>
              </x-slot:action>
            @endif
          </x-empty-state>
        @endforelse
      </div>
    </div>
  </div>
  @endif

</div>

@endsection