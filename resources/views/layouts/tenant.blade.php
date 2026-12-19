@isset($pageConfigs)
  {!! Helper::updatePageConfig($pageConfigs) !!}
@endisset
@php
use Illuminate\Support\Facades\Auth;
$configData = Helper::appClasses();
$customizerHidden = $customizerHidden ?? 'customizer-hide';
$navbarDetached = 'navbar-detached';
$menuFixed = isset($configData['menuFixed']) ? $configData['menuFixed'] : '';
$navbarType = isset($configData['navbarType']) ? $configData['navbarType'] : '';
$footerFixed = isset($configData['footerFixed']) ? $configData['footerFixed'] : '';
$menuCollapsed = isset($configData['menuCollapsed']) ? $configData['menuCollapsed'] : '';
$container = isset($configData['contentLayout']) && $configData['contentLayout'] === 'compact'
  ? 'container-xxl'
  : 'container-fluid';
@endphp

@extends('layouts/commonMaster')

@push('head')
@php $__schoolSettings = \App\Models\SchoolSettings::current(); @endphp
<link rel="icon" type="image/x-icon" href="{{ asset($__schoolSettings->favicon_url) }}" />
<meta name="translate-url" content="{{ str_starts_with(request()->getPathInfo(), '/school/') && tenant() ? route('path.tenant.translate', ['tenant' => tenant('id')]) : route('tenant.translate') }}" />
@endpush

@section('layoutContent')
  <div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">

      {{-- ===================== SIDEBAR ===================== --}}
      <aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme">
        <div class="app-brand demo">
          @php
            $brandRoute = auth('tenant')->user() ? route(auth('tenant')->user()->getDashboardRoute()) : route('tenant.dashboard');
          @endphp
          <a href="{{ $brandRoute }}" class="app-brand-link">
            @include('tenant.partials.school-logo', ['size' => 'sm', 'showName' => true, 'darkMode' => false])
          </a>
          <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto d-block d-xl-none">
            <i class="icon-base ti tabler-x"></i>
          </a>
        </div>

        <div class="menu-inner-shadow"></div>

        {{-- Subscription Warning Banner --}}
        @if(isset($subscriptionBanner))
          @php $banner = $subscriptionBanner; @endphp
          <div class="mx-3 mt-3">
            <div class="alert {{ $banner['status'] === 'grace_readonly' ? 'alert-danger' : 'alert-warning' }} p-2 small mb-0">
              <i class="icon-base ti {{ $banner['status'] === 'grace_readonly' ? 'tabler-lock' : 'tabler-alert-triangle' }} me-1"></i>
              @if($banner['status'] === 'grace_readonly')
                <strong>Read-Only Mode</strong><br>{{ $banner['days_overdue'] }} days overdue.
              @else
                <strong>Payment Overdue</strong><br>{{ $banner['days_overdue'] }} days overdue.
              @endif
            </div>
          </div>
        @endif

        <ul class="menu-inner py-1">

          {{-- ════════════════════════════════ --}}
          {{--   SCHOOL ADMIN MENU             --}}
          {{-- ════════════════════════════════ --}}
          @if(auth('tenant')->user()?->isSchoolAdmin())

            {{-- ── DASHBOARD ── --}}
            <li class="menu-item {{ request()->routeIs('tenant.dashboard') ? 'active' : '' }}">
              <a href="{{ route('tenant.dashboard') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-layout-dashboard"></i>
                <div>Dashboard</div>
              </a>
            </li>

            {{-- ── 1. PEOPLE & ADMISSIONS ── --}}
            <li class="menu-header small text-uppercase">
              <span class="menu-header-text">People &amp; Admissions</span>
            </li>

            <li class="menu-item {{ request()->routeIs('tenant.students.*') ? 'active open' : '' }}">
              <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon icon-base ti tabler-users"></i>
                <div>Students / छात्र</div>
              </a>
              <ul class="menu-sub">
                <li class="menu-item {{ request()->routeIs('tenant.students.index', 'tenant.students.show', 'tenant.students.edit') ? 'active' : '' }}">
                  <a href="{{ route('tenant.students.index') }}" class="menu-link">
                    <div>All Students / सभी छात्र</div>
                  </a>
                </li>
                <li class="menu-item {{ request()->routeIs('tenant.students.create') ? 'active' : '' }}">
                  <a href="{{ route('tenant.students.create') }}" class="menu-link">
                    <div>Add Student</div>
                  </a>
                </li>
                @if(Helper::hasModule('student_promotion'))
                <li class="menu-item {{ request()->routeIs('tenant.students.promotion') ? 'active' : '' }}">
                  <a href="{{ route('tenant.students.promotion') }}" class="menu-link">
                    <div>Promotion / पदोन्नति</div>
                  </a>
                </li>
                @endif
                @if(Helper::hasModule('transfer_certificates'))
                <li class="menu-item {{ request()->routeIs('tenant.students.tc.*') ? 'active' : '' }}">
                  <a href="{{ route('tenant.students.tc.index') }}" class="menu-link">
                    <div>Transfer Certificates (TC)</div>
                  </a>
                </li>
                @endif
              </ul>
            </li>

            <li class="menu-item {{ request()->routeIs('tenant.parents.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.parents.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-users-group"></i>
                <div>Parents / अभिभावक</div>
              </a>
            </li>

            <li class="menu-item {{ request()->routeIs('tenant.staff.index', 'tenant.staff.create', 'tenant.staff.show', 'tenant.staff.edit') ? 'active open' : '' }}">
              <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon icon-base ti tabler-chalkboard"></i>
                <div>Staff / स्टाफ</div>
              </a>
              <ul class="menu-sub">
                <li class="menu-item {{ request()->routeIs('tenant.staff.index', 'tenant.staff.show', 'tenant.staff.edit') ? 'active' : '' }}">
                  <a href="{{ route('tenant.staff.index') }}" class="menu-link">
                    <div>All Staff</div>
                  </a>
                </li>
                <li class="menu-item {{ request()->routeIs('tenant.staff.create') ? 'active' : '' }}">
                  <a href="{{ route('tenant.staff.create') }}" class="menu-link">
                    <div>Add Staff</div>
                  </a>
                </li>
              </ul>
            </li>

            {{-- ── 2. ATTENDANCE & LEAVE ── --}}
            @if(Helper::hasModule('student_attendance', 'staff_attendance', 'leave'))
            <li class="menu-header small text-uppercase">
              <span class="menu-header-text">Attendance &amp; Leave</span>
            </li>
            @endif

            @if(Helper::hasModule('student_attendance'))
            <li class="menu-item {{ request()->routeIs('tenant.attendance.students.index') ? 'active' : '' }}">
              <a href="{{ route('tenant.attendance.students.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-user-check"></i>
                <div>Student Attendance / उपस्थिति</div>
              </a>
            </li>
            @if(auth('tenant')->user()?->isSchoolAdmin())
            <li class="menu-item {{ request()->routeIs('tenant.attendance.students.unlock-requests.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.attendance.students.unlock-requests.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-shield-lock"></i>
                <div>Unlock Requests</div>
              </a>
            </li>
            @endif
            @endif

            @if(Helper::hasModule('staff_attendance'))
            <li class="menu-item {{ request()->routeIs('tenant.attendance.staff.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.attendance.staff.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-id-badge"></i>
                <div>Staff Attendance</div>
              </a>
            </li>
            @endif

            @if(Helper::hasModule('student_attendance'))
            <li class="menu-item {{ request()->routeIs('tenant.attendance.reports.*') ? 'active open' : '' }}">
              <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon icon-base ti tabler-chart-bar"></i>
                <div>Attendance Reports</div>
              </a>
              <ul class="menu-sub">
                <li class="menu-item {{ request()->routeIs('tenant.attendance.reports.daily') ? 'active' : '' }}">
                  <a href="{{ route('tenant.attendance.reports.daily') }}" class="menu-link">
                    <div>Daily Summary</div>
                  </a>
                </li>
                <li class="menu-item {{ request()->routeIs('tenant.attendance.reports.students.monthly') ? 'active' : '' }}">
                  <a href="{{ route('tenant.attendance.reports.students.monthly') }}" class="menu-link">
                    <div>Student Monthly</div>
                  </a>
                </li>
                @if(Helper::hasModule('staff_attendance'))
                <li class="menu-item {{ request()->routeIs('tenant.attendance.reports.staff.monthly') ? 'active' : '' }}">
                  <a href="{{ route('tenant.attendance.reports.staff.monthly') }}" class="menu-link">
                    <div>Staff Monthly</div>
                  </a>
                </li>
                @endif
              </ul>
            </li>
            @elseif(Helper::hasModule('staff_attendance'))
            <li class="menu-item {{ request()->routeIs('tenant.attendance.reports.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.attendance.reports.staff.monthly') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-chart-bar"></i>
                <div>Staff Attendance Report</div>
              </a>
            </li>
            @endif

            @if(Helper::hasModule('leave'))
            <li class="menu-item {{ request()->routeIs('tenant.leave.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.leave.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-calendar-off"></i>
                <div>Leave Management / अवकाश</div>
              </a>
            </li>
            @endif

            {{-- ── 3. FEES & FINANCE ── --}}
            @if(Helper::hasModule('fees'))
            <li class="menu-header small text-uppercase">
              <span class="menu-header-text">Fees &amp; Finance / वित्त</span>
            </li>

            <li class="menu-item {{ request()->routeIs('tenant.fees.collections.create') ? 'active' : '' }}">
              <a href="{{ route('tenant.fees.collections.create') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-cash"></i>
                <div>Collect Fee / शुल्क संग्रह</div>
              </a>
            </li>

            <li class="menu-item {{ request()->routeIs('tenant.fees.collections.index', 'tenant.fees.collections.ledger', 'tenant.fees.receipt') ? 'active' : '' }}">
              <a href="{{ route('tenant.fees.collections.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-report-money"></i>
                <div>Collections &amp; Ledger</div>
              </a>
            </li>

            <li class="menu-item {{ request()->routeIs('tenant.fees.metrics.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.fees.metrics.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-chart-area-line"></i>
                <div>{{ __('fees.nav.metrics') }}</div>
              </a>
            </li>

            <li class="menu-item {{ request()->routeIs('tenant.fees.reports.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.fees.reports.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-chart-pie"></i>
                <div>{{ __('fees.nav.reports') }}</div>
              </a>
            </li>

            <li class="menu-item {{ request()->routeIs('tenant.fees.structures.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.fees.structures.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-file-invoice"></i>
                <div>Fee Structure</div>
              </a>
            </li>

            <li class="menu-item {{ request()->routeIs('tenant.fees.heads.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.fees.heads.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-tags"></i>
                <div>Fee Heads</div>
              </a>
            </li>

            <li class="menu-item {{ request()->routeIs('tenant.fees.overrides.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.fees.overrides.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-percentage"></i>
                <div>Fee Concessions / छूट</div>
              </a>
            </li>
            @endif

            @if(Helper::hasModule('payroll'))
            @if(!Helper::hasModule('fees'))
            <li class="menu-header small text-uppercase">
              <span class="menu-header-text">{{ __('payroll.menu.section_finance') }}</span>
            </li>
            @endif
            <li class="menu-item {{ request()->routeIs('tenant.payroll.index', 'tenant.payroll.components*', 'tenant.payroll.structures*', 'tenant.payroll.runs*', 'tenant.payroll.payslips*') ? 'active open' : '' }}">
              <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon icon-base ti tabler-wallet"></i>
                <div>{{ __('payroll.menu.title') }}</div>
              </a>
              <ul class="menu-sub">
                <li class="menu-item {{ request()->routeIs('tenant.payroll.index', 'tenant.payroll.runs*', 'tenant.payroll.payslips*') ? 'active' : '' }}">
                  <a href="{{ route('tenant.payroll.index') }}" class="menu-link">
                    <div>{{ __('payroll.menu.runs') }}</div>
                  </a>
                </li>
                <li class="menu-item {{ request()->routeIs('tenant.payroll.structures*') ? 'active' : '' }}">
                  <a href="{{ route('tenant.payroll.structures.index') }}" class="menu-link">
                    <div>{{ __('payroll.menu.structures') }}</div>
                  </a>
                </li>
                <li class="menu-item {{ request()->routeIs('tenant.payroll.components*') ? 'active' : '' }}">
                  <a href="{{ route('tenant.payroll.components') }}" class="menu-link">
                    <div>{{ __('payroll.menu.components') }}</div>
                  </a>
                </li>
              </ul>
            </li>
            @endif

            {{-- ── 4. ACADEMICS & EXAMS ── --}}
            @if(Helper::hasModule('timetable', 'homework', 'exams_results'))
            <li class="menu-header small text-uppercase">
              <span class="menu-header-text">Academics &amp; Exams / परीक्षा</span>
            </li>
            @endif

            @if(Helper::hasModule('timetable'))
            <li class="menu-item {{ request()->routeIs('tenant.timetable.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.timetable.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-calendar-time"></i>
                <div>Timetable / समय-सारणी</div>
              </a>
            </li>
            @endif

            @if(Helper::hasModule('homework'))
            <li class="menu-item {{ request()->routeIs('tenant.homework.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.homework.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-notebook"></i>
                <div>{{ __('homework.menu.title') }}</div>
              </a>
            </li>
            @endif

            @if(Helper::hasModule('exams_results'))
            <li class="menu-item {{ request()->routeIs('tenant.results.marks.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.results.marks.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-pencil"></i>
                <div>Enter Marks / अंक दर्ज</div>
              </a>
            </li>

            <li class="menu-item {{ request()->routeIs('tenant.results.exams.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.results.exams.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-clipboard-list"></i>
                <div>Exams / परीक्षाएं</div>
              </a>
            </li>

            <li class="menu-item {{ request()->routeIs('tenant.results.report-cards.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.results.report-cards.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-certificate"></i>
                <div>Report Cards</div>
              </a>
            </li>

            <li class="menu-item {{ request()->routeIs('tenant.results.grade-scales.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.results.grade-scales.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-award"></i>
                <div>Grade Scale</div>
              </a>
            </li>
            @endif

            {{-- ── 5. CAMPUS & COMMUNICATION ── --}}
            @if(Helper::hasModule('notices', 'school_calendar', 'portal_banners', 'library', 'inventory', 'id_cards', 'transport'))
            <li class="menu-header small text-uppercase">
              <span class="menu-header-text">Campus &amp; Library</span>
            </li>
            @endif

            @if(Helper::hasModule('id_cards'))
            <li class="menu-item {{ request()->routeIs('tenant.id-cards.*') ? 'active open' : '' }}">
              <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon icon-base ti tabler-id"></i>
                <div>{{ __('id_cards.menu.title') }}</div>
              </a>
              <ul class="menu-sub">
                <li class="menu-item {{ request()->routeIs('tenant.id-cards.index', 'tenant.id-cards.students.*', 'tenant.id-cards.staff.*') ? 'active' : '' }}">
                  <a href="{{ route('tenant.id-cards.index') }}" class="menu-link">
                    <div>{{ __('id_cards.menu.generate_print') }}</div>
                  </a>
                </li>
                <li class="menu-item {{ request()->routeIs('tenant.id-cards.settings*') ? 'active' : '' }}">
                  <a href="{{ route('tenant.id-cards.settings') }}" class="menu-link">
                    <div>{{ __('id_cards.menu.template_settings') }}</div>
                  </a>
                </li>
              </ul>
            </li>
            @endif

            @if(Helper::hasModule('notices'))
            <li class="menu-item {{ request()->routeIs('tenant.notices.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.notices.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-speakerphone"></i>
                <div>Notices / सूचनाएं</div>
              </a>
            </li>
            @endif

            @if(Helper::hasModule('school_calendar'))
            <li class="menu-item {{ request()->routeIs('tenant.calendar.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.calendar.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-calendar-event"></i>
                <div>{{ __('calendar.menu.title') }}</div>
              </a>
            </li>
            @endif

            @if(Helper::hasModule('portal_banners'))
            <li class="menu-item {{ request()->routeIs('tenant.banners.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.banners.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-sparkles"></i>
                <div>{{ __('banners.menu.short') }}</div>
              </a>
            </li>
            @endif

            @if(Helper::hasModule('library'))
            <li class="menu-item {{ request()->routeIs('tenant.library.*') ? 'active open' : '' }}">
              <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon icon-base ti tabler-books"></i>
                <div>Library / पुस्तकालय</div>
              </a>
              <ul class="menu-sub">
                <li class="menu-item {{ request()->routeIs('tenant.library.dashboard') ? 'active' : '' }}">
                  <a href="{{ route('tenant.library.dashboard') }}" class="menu-link">
                    <i class="menu-icon icon-base ti tabler-layout-dashboard"></i>
                    <div>Dashboard</div>
                  </a>
                </li>
                <li class="menu-item {{ request()->routeIs('tenant.library.books') ? 'active' : '' }}">
                  <a href="{{ route('tenant.library.books') }}" class="menu-link">
                    <i class="menu-icon icon-base ti tabler-book-2"></i>
                    <div>Book Catalogue</div>
                  </a>
                </li>
                <li class="menu-item {{ request()->routeIs('tenant.library.members') ? 'active' : '' }}">
                  <a href="{{ route('tenant.library.members') }}" class="menu-link">
                    <i class="menu-icon icon-base ti tabler-id-badge-2"></i>
                    <div>Members</div>
                  </a>
                </li>
                <li class="menu-item {{ request()->routeIs('tenant.library.issues') ? 'active' : '' }}">
                  <a href="{{ route('tenant.library.issues') }}" class="menu-link">
                    <i class="menu-icon icon-base ti tabler-book-upload"></i>
                    <div>Issue & Return</div>
                  </a>
                </li>
              </ul>
            </li>
            @endif

            @if(Helper::hasModule('inventory'))
              @include('tenant.inventory.partials._sidebar-menu')
            @endif

            @if(Helper::hasModule('transport'))
            <li class="menu-item {{ request()->routeIs('tenant.transport.*') ? 'active open' : '' }}">
              <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon icon-base ti tabler-bus"></i>
                <div>{{ __('transport.menu.title') }}</div>
              </a>
              <ul class="menu-sub">
                <li class="menu-item {{ request()->routeIs('tenant.transport.dashboard') ? 'active' : '' }}">
                  <a href="{{ route('tenant.transport.dashboard') }}" class="menu-link">
                    <i class="menu-icon icon-base ti tabler-layout-dashboard"></i>
                    <div>{{ __('transport.menu.dashboard') }}</div>
                  </a>
                </li>
                <li class="menu-item {{ request()->routeIs('tenant.transport.vehicles') ? 'active' : '' }}">
                  <a href="{{ route('tenant.transport.vehicles') }}" class="menu-link">
                    <i class="menu-icon icon-base ti tabler-bus"></i>
                    <div>{{ __('transport.menu.vehicles') }}</div>
                  </a>
                </li>
                <li class="menu-item {{ request()->routeIs('tenant.transport.staff') ? 'active' : '' }}">
                  <a href="{{ route('tenant.transport.staff') }}" class="menu-link">
                    <i class="menu-icon icon-base ti tabler-steering-wheel"></i>
                    <div>{{ __('transport.menu.staff') }}</div>
                  </a>
                </li>
                <li class="menu-item {{ request()->routeIs('tenant.transport.routes*') ? 'active' : '' }}">
                  <a href="{{ route('tenant.transport.routes') }}" class="menu-link">
                    <i class="menu-icon icon-base ti tabler-route"></i>
                    <div>{{ __('transport.menu.routes') }}</div>
                  </a>
                </li>
                <li class="menu-item {{ request()->routeIs('tenant.transport.allocations*') ? 'active' : '' }}">
                  <a href="{{ route('tenant.transport.allocations') }}" class="menu-link">
                    <i class="menu-icon icon-base ti tabler-users-group"></i>
                    <div>{{ __('transport.menu.allocations') }}</div>
                  </a>
                </li>
                <li class="menu-item {{ request()->routeIs('tenant.transport.logs') ? 'active' : '' }}">
                  <a href="{{ route('tenant.transport.logs') }}" class="menu-link">
                    <i class="menu-icon icon-base ti tabler-gas-station"></i>
                    <div>{{ __('transport.menu.logs') }}</div>
                  </a>
                </li>
                <li class="menu-item {{ request()->routeIs('tenant.transport.reports.*') ? 'active' : '' }}">
                  <a href="{{ route('tenant.transport.reports.index') }}" class="menu-link">
                    <i class="menu-icon icon-base ti tabler-chart-bar"></i>
                    <div>{{ __('transport.menu.reports') }}</div>
                  </a>
                </li>
              </ul>
            </li>
            @endif

            {{-- ── 6. ACADEMIC SETUP ── --}}
            <li class="menu-header small text-uppercase">
              <span class="menu-header-text">Academic Setup</span>
            </li>

            <li class="menu-item {{ request()->routeIs('tenant.academic-years.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.academic-years.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-calendar"></i>
                <div>Academic Years</div>
              </a>
            </li>

            <li class="menu-item {{ request()->routeIs('tenant.classes.*') || request()->routeIs('tenant.subjects.*') ? 'active open' : '' }}">
              <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon icon-base ti tabler-layout-grid"></i>
                <div>Classes &amp; Subjects</div>
              </a>
              <ul class="menu-sub">
                <li class="menu-item {{ request()->routeIs('tenant.classes.index') ? 'active' : '' }}">
                  <a href="{{ route('tenant.classes.index') }}" class="menu-link">
                    <i class="menu-icon icon-base ti tabler-door"></i>
                    <div>Classes</div>
                  </a>
                </li>
                <li class="menu-item {{ request()->routeIs('tenant.subjects.index') ? 'active' : '' }}">
                  <a href="{{ route('tenant.subjects.index') }}" class="menu-link">
                    <i class="menu-icon icon-base ti tabler-book"></i>
                    <div>Subjects</div>
                  </a>
                </li>
                <li class="menu-item {{ request()->routeIs('tenant.subjects.assign') ? 'active' : '' }}">
                  <a href="{{ route('tenant.subjects.assign') }}" class="menu-link">
                    <i class="menu-icon icon-base ti tabler-book-upload"></i>
                    <div>Assign Subjects</div>
                  </a>
                </li>
              </ul>
            </li>

            {{-- ── 7. ADMINISTRATION ── --}}
            <li class="menu-header small text-uppercase">
              <span class="menu-header-text">Administration</span>
            </li>

            <li class="menu-item {{ request()->routeIs('tenant.staff.permissions.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.staff.permissions.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-shield-check"></i>
                <div>Staff Permissions</div>
              </a>
            </li>

            <li class="menu-item {{ request()->routeIs('tenant.settings.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.settings.school.edit') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-settings"></i>
                <div>School Settings</div>
              </a>
            </li>

            <li class="menu-item {{ request()->routeIs('tenant.data-import.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.data-import.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-database-import"></i>
                <div>{{ __('data_import.menu.title') }}</div>
              </a>
            </li>

            @if(Helper::hasModule('public_website'))
            <li class="menu-item {{ request()->routeIs('tenant.enquiries.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.enquiries.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-mail-opened"></i>
                <div>Website Enquiries</div>
              </a>
            </li>
            @endif

            @if(Helper::hasModule('activity_logs'))
            <li class="menu-item {{ request()->routeIs('tenant.activity-logs.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.activity-logs.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-history"></i>
                <div>Audit Logs</div>
              </a>
            </li>
            @endif

          @endif
          {{-- /isSchoolAdmin --}}

          {{-- ════════════════════════════════ --}}
          {{--   STAFF MENU (teacher/accountant/librarian/receptionist) --}}
          {{-- ════════════════════════════════ --}}
          @if(auth('tenant')->user()?->isStaff())
            @php
              $staffUser = auth('tenant')->user();
              $staffShowStudentAtt = $staffUser->hasPermission('can_mark_student_attendance');
              $staffShowStaffAtt = $staffUser->hasPermission('can_mark_staff_attendance');
              $staffShowMyAttendance = Helper::hasModule('staff_attendance');
              $staffShowMarks = $staffUser->hasPermission('can_enter_marks');
              $staffShowCollectFees = $staffUser->hasPermission('can_collect_fees');
              $staffShowNotices = $staffUser->hasAnyPermission('can_view_notices', 'can_post_notices');
              $staffShowCalendar = $staffUser->hasAnyPermission('can_view_calendar', 'can_manage_calendar');
              $staffShowBanners = $staffUser->hasPermission('can_manage_banners');
              $staffShowLeave = Helper::hasModule('leave');
              $staffShowManageTimetable = $staffUser->hasPermission('can_manage_timetable');
              $staffShowViewTimetable = $staffUser->hasPermission('can_view_timetable');
              $staffShowHomework = $staffUser->hasAnyPermission('can_view_homework', 'can_manage_homework');
              $staffShowExams = $staffUser->hasAnyPermission('can_view_exams', 'can_manage_exams');
              $staffShowManageExams = $staffUser->hasPermission('can_manage_exams');
              $staffShowReportCards = $staffUser->hasPermission('can_view_report_cards');
              $staffShowAttReports = $staffUser->hasPermission('can_view_attendance_reports');
              $staffShowStaffAttReports = $staffUser->hasPermission('can_view_staff_attendance_reports');
              $staffShowFeeReports = $staffUser->hasPermission('can_view_fee_reports');
              $staffShowFeeSetup = $staffUser->hasPermission('can_manage_fee_setup');
              $staffShowMyPayslips = Helper::hasModule('payroll');
              $staffShowPayroll = $staffUser->hasAnyPermission('can_view_payroll', 'can_manage_payroll');
              $staffShowStudents = $staffUser->hasAnyPermission('can_view_students', 'can_manage_students');
              $staffShowManageStudents = $staffUser->hasPermission('can_manage_students');
              $staffShowPromoteStudents = $staffUser->hasPermission('can_promote_students');
              $staffShowTC = $staffUser->hasPermission('can_manage_transfer_certificates');
              $staffShowStaff = $staffUser->hasPermission('can_view_staff');
              $staffShowParents = $staffUser->hasAnyPermission('can_view_parents', 'can_manage_parents');
              $staffShowLibrary = $staffUser->hasPermission('can_manage_library');
$staffShowInventory = $staffUser->hasAnyPermission('can_view_inventory', 'can_manage_inventory');
              $staffShowTransport = Helper::hasModule('transport') && $staffUser->hasAnyPermission('can_view_transport', 'can_manage_transport');
              $staffShowIdCards = $staffUser->hasPermission('can_generate_id_cards');
              $staffShowDataImport = $staffShowManageStudents || ($staffShowFeeSetup && Helper::hasModule('fees'));
            @endphp

            {{-- ── DASHBOARD ── --}}
            <li class="menu-item {{ request()->routeIs('tenant.staff.dashboard') ? 'active' : '' }}">
              <a href="{{ route('tenant.staff.dashboard') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-layout-dashboard"></i>
                <div>Dashboard</div>
              </a>
            </li>

            {{-- ── 1. PEOPLE & DIRECTORY ── --}}
            @if($staffShowStudents || $staffShowPromoteStudents || $staffShowTC || $staffShowParents || $staffShowStaff)
            <li class="menu-header small text-uppercase">
              <span class="menu-header-text">People &amp; Directory</span>
            </li>
            @if($staffShowStudents && ($staffShowManageStudents || $staffShowPromoteStudents || $staffShowTC))
            <li class="menu-item {{ request()->routeIs('tenant.students.*') ? 'active open' : '' }}">
              <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon icon-base ti tabler-users"></i>
                <div>Students</div>
              </a>
              <ul class="menu-sub">
                <li class="menu-item {{ request()->routeIs('tenant.students.index', 'tenant.students.show', 'tenant.students.edit') ? 'active' : '' }}">
                  <a href="{{ route('tenant.students.index') }}" class="menu-link">
                    <div>All Students</div>
                  </a>
                </li>
                @if($staffShowManageStudents)
                <li class="menu-item {{ request()->routeIs('tenant.students.create') ? 'active' : '' }}">
                  <a href="{{ route('tenant.students.create') }}" class="menu-link">
                    <div>Add Student</div>
                  </a>
                </li>
                @endif
                @if($staffShowPromoteStudents)
                <li class="menu-item {{ request()->routeIs('tenant.students.promotion') ? 'active' : '' }}">
                  <a href="{{ route('tenant.students.promotion') }}" class="menu-link">
                    <div>Promotion</div>
                  </a>
                </li>
                @endif
                @if($staffShowTC)
                <li class="menu-item {{ request()->routeIs('tenant.students.tc.*') ? 'active' : '' }}">
                  <a href="{{ route('tenant.students.tc.index') }}" class="menu-link">
                    <div>Transfer Certificates (TC)</div>
                  </a>
                </li>
                @endif
              </ul>
            </li>
            @else
              @if($staffShowStudents)
              <li class="menu-item {{ request()->routeIs('tenant.students.index', 'tenant.students.show', 'tenant.students.edit', 'tenant.students.create') ? 'active' : '' }}">
                <a href="{{ route('tenant.students.index') }}" class="menu-link">
                  <i class="menu-icon icon-base ti tabler-users"></i>
                  <div>Students</div>
                </a>
              </li>
              @endif
              @if($staffShowPromoteStudents)
              <li class="menu-item {{ request()->routeIs('tenant.students.promotion') ? 'active' : '' }}">
                <a href="{{ route('tenant.students.promotion') }}" class="menu-link">
                  <i class="menu-icon icon-base ti tabler-trending-up"></i>
                  <div>Student Promotion</div>
                </a>
              </li>
              @endif
              @if($staffShowTC)
              <li class="menu-item {{ request()->routeIs('tenant.students.tc.*') ? 'active' : '' }}">
                <a href="{{ route('tenant.students.tc.index') }}" class="menu-link">
                  <i class="menu-icon icon-base ti tabler-file-certificate"></i>
                  <div>Transfer Certificates (TC)</div>
                </a>
              </li>
              @endif
            @endif
            @if($staffShowParents)
            <li class="menu-item {{ request()->routeIs('tenant.parents.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.parents.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-users-group"></i>
                <div>Parents</div>
              </a>
            </li>
            @endif
            @if($staffShowStaff)
            <li class="menu-item {{ request()->routeIs('tenant.staff.index', 'tenant.staff.create', 'tenant.staff.show', 'tenant.staff.edit') ? 'active' : '' }}">
              <a href="{{ route('tenant.staff.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-chalkboard"></i>
                <div>Staff Directory</div>
              </a>
            </li>
            @endif
            @endif

            {{-- ── 2. ATTENDANCE & LEAVE ── --}}
            @if($staffShowStudentAtt || $staffShowStaffAtt || $staffShowMyAttendance || ($staffShowAttReports && Helper::hasModule('student_attendance')) || ($staffShowStaffAttReports && Helper::hasModule('staff_attendance')) || $staffShowLeave)
            <li class="menu-header small text-uppercase">
              <span class="menu-header-text">Attendance &amp; Leave</span>
            </li>
            @endif

            @if($staffShowMyAttendance)
            <li class="menu-item {{ request()->routeIs('tenant.attendance.my') ? 'active' : '' }}">
              <a href="{{ route('tenant.attendance.my') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-calendar-user"></i>
                <div>My Attendance</div>
              </a>
            </li>
            @endif

            @if($staffShowStudentAtt)
            <li class="menu-item {{ request()->routeIs('tenant.attendance.students.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.attendance.students.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-user-check"></i>
                <div>Student Attendance</div>
              </a>
            </li>
            @endif

            @if($staffShowStaffAtt)
            <li class="menu-item {{ request()->routeIs('tenant.attendance.staff.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.attendance.staff.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-id-badge"></i>
                <div>Staff Attendance</div>
              </a>
            </li>
            @endif

            @php
              $staffCanSeeStudentReports = $staffShowAttReports && Helper::hasModule('student_attendance');
              $staffCanSeeStaffReports = $staffShowStaffAttReports && Helper::hasModule('staff_attendance');
            @endphp
            @if($staffCanSeeStudentReports || $staffCanSeeStaffReports)
              @if($staffCanSeeStudentReports)
              <li class="menu-item {{ request()->routeIs('tenant.attendance.reports.*') ? 'active open' : '' }}">
                <a href="javascript:void(0);" class="menu-link menu-toggle">
                  <i class="menu-icon icon-base ti tabler-chart-bar"></i>
                  <div>Attendance Reports</div>
                </a>
                <ul class="menu-sub">
                  <li class="menu-item {{ request()->routeIs('tenant.attendance.reports.daily') ? 'active' : '' }}">
                    <a href="{{ route('tenant.attendance.reports.daily') }}" class="menu-link">
                      <div>Daily Summary</div>
                    </a>
                  </li>
                  <li class="menu-item {{ request()->routeIs('tenant.attendance.reports.students.monthly') ? 'active' : '' }}">
                    <a href="{{ route('tenant.attendance.reports.students.monthly') }}" class="menu-link">
                      <div>Student Monthly</div>
                    </a>
                  </li>
                  @if($staffCanSeeStaffReports)
                  <li class="menu-item {{ request()->routeIs('tenant.attendance.reports.staff.monthly') ? 'active' : '' }}">
                    <a href="{{ route('tenant.attendance.reports.staff.monthly') }}" class="menu-link">
                      <div>Staff Monthly</div>
                    </a>
                  </li>
                  @endif
                </ul>
              </li>
              @else
              <li class="menu-item {{ request()->routeIs('tenant.attendance.reports.*') ? 'active' : '' }}">
                <a href="{{ route('tenant.attendance.reports.staff.monthly') }}" class="menu-link">
                  <i class="menu-icon icon-base ti tabler-chart-bar"></i>
                  <div>Staff Monthly Report</div>
                </a>
              </li>
              @endif
            @endif

            @if($staffShowLeave)
            <li class="menu-item {{ request()->routeIs('tenant.leave.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.leave.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-calendar-off"></i>
                <div>{{ $staffUser->hasPermission('can_approve_student_leave') ? 'Leave Management' : 'My Leave' }}</div>
              </a>
            </li>
            @endif

            {{-- ── 3. FEES & FINANCE ── --}}
            @if($staffShowCollectFees || $staffShowFeeReports || $staffShowFeeSetup || $staffShowMyPayslips || $staffShowPayroll)
            <li class="menu-header small text-uppercase">
              <span class="menu-header-text">Fees &amp; Finance</span>
            </li>
            @if($staffShowMyPayslips)
            <li class="menu-item {{ request()->routeIs('tenant.payroll.my-payslips*') ? 'active' : '' }}">
              <a href="{{ route('tenant.payroll.my-payslips') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-receipt-rupee"></i>
                <div>{{ __('payroll.menu.my_payslips') }}</div>
              </a>
            </li>
            @endif
            @if($staffShowPayroll)
            <li class="menu-item {{ request()->routeIs('tenant.payroll.index', 'tenant.payroll.components*', 'tenant.payroll.structures*', 'tenant.payroll.runs*', 'tenant.payroll.payslips*') ? 'active open' : '' }}">
              <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon icon-base ti tabler-wallet"></i>
                <div>{{ __('payroll.menu.title') }}</div>
              </a>
              <ul class="menu-sub">
                <li class="menu-item {{ request()->routeIs('tenant.payroll.index', 'tenant.payroll.runs*', 'tenant.payroll.payslips*') ? 'active' : '' }}">
                  <a href="{{ route('tenant.payroll.index') }}" class="menu-link">
                    <div>{{ __('payroll.menu.runs') }}</div>
                  </a>
                </li>
                <li class="menu-item {{ request()->routeIs('tenant.payroll.structures*') ? 'active' : '' }}">
                  <a href="{{ route('tenant.payroll.structures.index') }}" class="menu-link">
                    <div>{{ __('payroll.menu.structures') }}</div>
                  </a>
                </li>
                <li class="menu-item {{ request()->routeIs('tenant.payroll.components*') ? 'active' : '' }}">
                  <a href="{{ route('tenant.payroll.components') }}" class="menu-link">
                    <div>{{ __('payroll.menu.components') }}</div>
                  </a>
                </li>
              </ul>
            </li>
            @endif
            @if($staffShowCollectFees)
            <li class="menu-item {{ request()->routeIs('tenant.fees.collections.create') ? 'active' : '' }}">
              <a href="{{ route('tenant.fees.collections.create') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-cash"></i>
                <div>Collect Fee</div>
              </a>
            </li>
            @endif
            @if($staffShowFeeReports || $staffShowCollectFees)
            <li class="menu-item {{ request()->routeIs('tenant.fees.collections.index', 'tenant.fees.collections.ledger', 'tenant.fees.receipt') ? 'active' : '' }}">
              <a href="{{ route('tenant.fees.collections.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-report-money"></i>
                <div>Collections &amp; Ledger</div>
              </a>
            </li>
            @endif
            @if($staffShowFeeReports)
            <li class="menu-item {{ request()->routeIs('tenant.fees.metrics.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.fees.metrics.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-chart-area-line"></i>
                <div>{{ __('fees.nav.metrics') }}</div>
              </a>
            </li>
            <li class="menu-item {{ request()->routeIs('tenant.fees.reports.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.fees.reports.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-chart-pie"></i>
                <div>{{ __('fees.nav.reports') }}</div>
              </a>
            </li>
            @endif
            @if($staffShowFeeSetup)
            <li class="menu-item {{ request()->routeIs('tenant.fees.structures.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.fees.structures.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-file-invoice"></i>
                <div>Fee Structure</div>
              </a>
            </li>
            <li class="menu-item {{ request()->routeIs('tenant.fees.heads.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.fees.heads.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-tags"></i>
                <div>Fee Heads</div>
              </a>
            </li>
            <li class="menu-item {{ request()->routeIs('tenant.fees.overrides.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.fees.overrides.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-percentage"></i>
                <div>Fee Concessions</div>
              </a>
            </li>
            @endif
            @endif

            {{-- ── 4. ACADEMICS & EXAMS ── --}}
            @if($staffShowManageTimetable || $staffShowViewTimetable || $staffShowHomework || $staffShowMarks || $staffShowExams || $staffShowReportCards || $staffShowManageExams)
            <li class="menu-header small text-uppercase">
              <span class="menu-header-text">Academics &amp; Exams</span>
            </li>
            @endif

            @if($staffShowManageTimetable)
            <li class="menu-item {{ request()->routeIs('tenant.timetable.index', 'tenant.timetable.slots') ? 'active' : '' }}">
              <a href="{{ route('tenant.timetable.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-calendar-time"></i>
                <div>Manage Timetable</div>
              </a>
            </li>
            @endif

            @if($staffShowViewTimetable)
            <li class="menu-item {{ request()->routeIs('tenant.timetable.teacher') ? 'active' : '' }}">
              <a href="{{ route('tenant.timetable.teacher') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-calendar"></i>
                <div>My Timetable</div>
              </a>
            </li>
            @endif

            @if($staffShowHomework)
            <li class="menu-item {{ request()->routeIs('tenant.homework.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.homework.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-notebook"></i>
                <div>{{ __('homework.menu.title') }}</div>
              </a>
            </li>
            @endif

            @if($staffShowMarks)
            <li class="menu-item {{ request()->routeIs('tenant.results.marks.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.results.marks.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-pencil"></i>
                <div>Enter Marks</div>
              </a>
            </li>
            @endif

            @if($staffShowExams)
            <li class="menu-item {{ request()->routeIs('tenant.results.exams.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.results.exams.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-clipboard-list"></i>
                <div>Exams</div>
              </a>
            </li>
            @endif

            @if($staffShowReportCards)
            <li class="menu-item {{ request()->routeIs('tenant.results.report-cards.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.results.report-cards.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-certificate"></i>
                <div>Report Cards</div>
              </a>
            </li>
            @endif

            @if($staffShowManageExams)
            <li class="menu-item {{ request()->routeIs('tenant.results.grade-scales.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.results.grade-scales.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-award"></i>
                <div>Grade Scale</div>
              </a>
            </li>
            @endif

            {{-- ── 5. CAMPUS & LIBRARY ── --}}
            @if($staffShowNotices || $staffShowCalendar || $staffShowBanners || $staffShowLibrary || $staffShowInventory || $staffShowIdCards || $staffShowTransport)
            <li class="menu-header small text-uppercase">
              <span class="menu-header-text">Campus &amp; Library</span>
            </li>
            @endif

            @if($staffShowIdCards)
            <li class="menu-item {{ request()->routeIs('tenant.id-cards.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.id-cards.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-id"></i>
                <div>{{ __('id_cards.menu.title') }}</div>
              </a>
            </li>
            @endif

            @if($staffShowNotices)
            <li class="menu-item {{ request()->routeIs('tenant.notices.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.notices.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-speakerphone"></i>
                <div>Notices</div>
              </a>
            </li>
            @endif

            @if($staffShowCalendar)
            <li class="menu-item {{ request()->routeIs('tenant.calendar.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.calendar.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-calendar-event"></i>
                <div>{{ __('calendar.menu.title') }}</div>
              </a>
            </li>
            @endif

            @if($staffShowBanners)
            <li class="menu-item {{ request()->routeIs('tenant.banners.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.banners.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-sparkles"></i>
                <div>{{ __('banners.menu.short') }}</div>
              </a>
            </li>
            @endif

            @if($staffShowLibrary)
            <li class="menu-item {{ request()->routeIs('tenant.library.*') ? 'active open' : '' }}">
              <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon icon-base ti tabler-books"></i>
                <div>Library / पुस्तकालय</div>
              </a>
              <ul class="menu-sub">
                <li class="menu-item {{ request()->routeIs('tenant.library.dashboard') ? 'active' : '' }}">
                  <a href="{{ route('tenant.library.dashboard') }}" class="menu-link">
                    <i class="menu-icon icon-base ti tabler-layout-dashboard"></i>
                    <div>Dashboard</div>
                  </a>
                </li>
                <li class="menu-item {{ request()->routeIs('tenant.library.books') ? 'active' : '' }}">
                  <a href="{{ route('tenant.library.books') }}" class="menu-link">
                    <i class="menu-icon icon-base ti tabler-books"></i>
                    <div>Book Catalogue</div>
                  </a>
                </li>
                <li class="menu-item {{ request()->routeIs('tenant.library.members') ? 'active' : '' }}">
                  <a href="{{ route('tenant.library.members') }}" class="menu-link">
                    <i class="menu-icon icon-base ti tabler-id-badge-2"></i>
                    <div>Members</div>
                  </a>
                </li>
                <li class="menu-item {{ request()->routeIs('tenant.library.issues') ? 'active' : '' }}">
                  <a href="{{ route('tenant.library.issues') }}" class="menu-link">
                    <i class="menu-icon icon-base ti tabler-book-upload"></i>
                    <div>Issue & Return</div>
                  </a>
                </li>
              </ul>
            </li>
            @endif

            @if($staffShowInventory)
              @include('tenant.inventory.partials._sidebar-menu')
            @endif

            @if($staffShowTransport)
            <li class="menu-item {{ request()->routeIs('tenant.transport.*') ? 'active open' : '' }}">
              <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon icon-base ti tabler-bus"></i>
                <div>{{ __('transport.menu.title') }}</div>
              </a>
              <ul class="menu-sub">
                <li class="menu-item {{ request()->routeIs('tenant.transport.dashboard') ? 'active' : '' }}">
                  <a href="{{ route('tenant.transport.dashboard') }}" class="menu-link">
                    <i class="menu-icon icon-base ti tabler-layout-dashboard"></i>
                    <div>{{ __('transport.menu.dashboard') }}</div>
                  </a>
                </li>
                <li class="menu-item {{ request()->routeIs('tenant.transport.vehicles') ? 'active' : '' }}">
                  <a href="{{ route('tenant.transport.vehicles') }}" class="menu-link">
                    <i class="menu-icon icon-base ti tabler-bus"></i>
                    <div>{{ __('transport.menu.vehicles') }}</div>
                  </a>
                </li>
                <li class="menu-item {{ request()->routeIs('tenant.transport.staff') ? 'active' : '' }}">
                  <a href="{{ route('tenant.transport.staff') }}" class="menu-link">
                    <i class="menu-icon icon-base ti tabler-steering-wheel"></i>
                    <div>{{ __('transport.menu.staff') }}</div>
                  </a>
                </li>
                <li class="menu-item {{ request()->routeIs('tenant.transport.routes*') ? 'active' : '' }}">
                  <a href="{{ route('tenant.transport.routes') }}" class="menu-link">
                    <i class="menu-icon icon-base ti tabler-route"></i>
                    <div>{{ __('transport.menu.routes') }}</div>
                  </a>
                </li>
                <li class="menu-item {{ request()->routeIs('tenant.transport.allocations*') ? 'active' : '' }}">
                  <a href="{{ route('tenant.transport.allocations') }}" class="menu-link">
                    <i class="menu-icon icon-base ti tabler-users-group"></i>
                    <div>{{ __('transport.menu.allocations') }}</div>
                  </a>
                </li>
                <li class="menu-item {{ request()->routeIs('tenant.transport.logs') ? 'active' : '' }}">
                  <a href="{{ route('tenant.transport.logs') }}" class="menu-link">
                    <i class="menu-icon icon-base ti tabler-gas-station"></i>
                    <div>{{ __('transport.menu.logs') }}</div>
                  </a>
                </li>
                <li class="menu-item {{ request()->routeIs('tenant.transport.reports.*') ? 'active' : '' }}">
                  <a href="{{ route('tenant.transport.reports.index') }}" class="menu-link">
                    <i class="menu-icon icon-base ti tabler-chart-bar"></i>
                    <div>{{ __('transport.menu.reports') }}</div>
                  </a>
                </li>
              </ul>
            </li>
            @endif

            @if($staffShowDataImport)
            <li class="menu-header small text-uppercase">
              <span class="menu-header-text">Data &amp; Tools</span>
            </li>
            <li class="menu-item {{ request()->routeIs('tenant.data-import.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.data-import.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-database-import"></i>
                <div>{{ __('data_import.menu.title') }}</div>
              </a>
            </li>
            @endif

          @endif
          {{-- /isStaff --}}

          {{-- ════════════════════════════════ --}}
          {{--   PARENT PORTAL MENU            --}}
          {{-- ════════════════════════════════ --}}
          @if(auth('tenant')->user()?->isParent() && Helper::hasModule('parent_portal'))
            @php
              $__parentProfile = auth('tenant')->user()?->parentProfile;
              $__children = $__parentProfile?->students ?? collect();
              $__parentChildModules = Helper::hasModule('student_attendance', 'fees', 'exams_results', 'timetable', 'homework', 'library', 'transport', 'id_cards');
            @endphp

            <li class="menu-header small text-uppercase mt-2">
              <span class="menu-header-text">Parent Portal / अभिभावक</span>
            </li>

            {{-- 1. My Dashboard --}}
            <li class="menu-item {{ request()->routeIs('tenant.parent-portal.dashboard') ? 'active' : '' }}">
              <a href="{{ route('tenant.parent-portal.dashboard') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-smart-home"></i>
                <div>Dashboard / मुख्य पृष्ठ</div>
              </a>
            </li>

            {{-- 2. Notices --}}
            @if(Helper::hasModule('notices'))
            <li class="menu-item {{ request()->routeIs('tenant.parent-portal.notices') ? 'active' : '' }}">
              <a href="{{ route('tenant.parent-portal.notices') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-speakerphone"></i>
                <div>Notices / सूचनाएं</div>
              </a>
            </li>
            @endif

            {{-- 2b. School Calendar --}}
            @if(Helper::hasModule('school_calendar'))
            <li class="menu-item {{ request()->routeIs('tenant.parent-portal.calendar*') ? 'active' : '' }}">
              <a href="{{ route('tenant.parent-portal.calendar') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-calendar-event"></i>
                <div>{{ __('calendar.menu.title') }}</div>
              </a>
            </li>
            @endif

            {{-- 3. Leave Applications --}}
            @if(Helper::hasModule('leave'))
            <li class="menu-item {{ request()->routeIs('tenant.leave.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.leave.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-calendar-time"></i>
                <div>Leave Applications / अवकाश</div>
              </a>
            </li>
            @endif

            @if($__parentChildModules && $__children->count() === 1)
              @php $__singleChild = $__children->first(); @endphp
              <li class="menu-header small text-uppercase mt-3">
                <span class="menu-header-text">{{ $__singleChild->first_name }} ({{ $__singleChild->class?->name ?? 'Class' }})</span>
              </li>

              <li class="menu-item {{ request()->routeIs('tenant.parent-portal.child') && request()->route('studentId') == $__singleChild->id ? 'active' : '' }}">
                <a href="{{ route('tenant.parent-portal.child', $__singleChild->id) }}" class="menu-link">
                  <i class="menu-icon icon-base ti tabler-user-circle"></i>
                  <div>Child Overview / विवरण</div>
                </a>
              </li>

              @if(Helper::hasModule('id_cards'))
              <li class="menu-item {{ request()->routeIs('tenant.parent-portal.id-card*') && request()->route('studentId') == $__singleChild->id ? 'active' : '' }}">
                <a href="{{ route('tenant.parent-portal.id-card', $__singleChild->id) }}" class="menu-link">
                  <i class="menu-icon icon-base ti tabler-id"></i>
                  <div>Student ID Card / छात्र परिचय पत्र</div>
                </a>
              </li>
              @endif

              @if(Helper::hasModule('student_attendance'))
              <li class="menu-item {{ request()->routeIs('tenant.parent-portal.attendance') && request()->route('studentId') == $__singleChild->id ? 'active' : '' }}">
                <a href="{{ route('tenant.parent-portal.attendance', $__singleChild->id) }}" class="menu-link">
                  <i class="menu-icon icon-base ti tabler-calendar-check"></i>
                  <div>Attendance / उपस्थिति</div>
                </a>
              </li>
              @endif

              @if(Helper::hasModule('fees'))
              <li class="menu-item {{ request()->routeIs('tenant.parent-portal.fees') && request()->route('studentId') == $__singleChild->id ? 'active' : '' }}">
                <a href="{{ route('tenant.parent-portal.fees', $__singleChild->id) }}" class="menu-link">
                  <i class="menu-icon icon-base ti tabler-receipt-2"></i>
                  <div>Fees & Receipts / शुल्क</div>
                </a>
              </li>
              @endif

              @if(Helper::hasModule('exams_results'))
              <li class="menu-item {{ request()->routeIs('tenant.parent-portal.results') && request()->route('studentId') == $__singleChild->id ? 'active' : '' }}">
                <a href="{{ route('tenant.parent-portal.results', $__singleChild->id) }}" class="menu-link">
                  <i class="menu-icon icon-base ti tabler-certificate"></i>
                  <div>Exam Results / परिणाम</div>
                </a>
              </li>
              @endif

              @if(Helper::hasModule('timetable'))
              <li class="menu-item {{ request()->routeIs('tenant.parent-portal.timetable', 'tenant.parent-portal.print-timetable') && request()->route('studentId') == $__singleChild->id ? 'active' : '' }}">
                <a href="{{ route('tenant.parent-portal.timetable', $__singleChild->id) }}" class="menu-link">
                  <i class="menu-icon icon-base ti tabler-clock-hour-4"></i>
                  <div>Timetable / समय-सारणी</div>
                </a>
              </li>
              @endif

              @if(Helper::hasModule('homework'))
              <li class="menu-item {{ request()->routeIs('tenant.parent-portal.homework*') && request()->route('studentId') == $__singleChild->id ? 'active' : '' }}">
                <a href="{{ route('tenant.parent-portal.homework', $__singleChild->id) }}" class="menu-link">
                  <i class="menu-icon icon-base ti tabler-notebook"></i>
                  <div>{{ __('homework.menu.title') }}</div>
                </a>
              </li>
              @endif

              @if(Helper::hasModule('library'))
              <li class="menu-item {{ request()->routeIs('tenant.parent-portal.library') && request()->route('studentId') == $__singleChild->id ? 'active' : '' }}">
                <a href="{{ route('tenant.parent-portal.library', $__singleChild->id) }}" class="menu-link">
                  <i class="menu-icon icon-base ti tabler-books"></i>
                  <div>Library Books / पुस्तकालय</div>
                </a>
              </li>
              @endif
              @if(Helper::hasModule('transport'))
              <li class="menu-item {{ request()->routeIs('tenant.parent-portal.transport') && request()->route('studentId') == $__singleChild->id ? 'active' : '' }}">
                <a href="{{ route('tenant.parent-portal.transport', $__singleChild->id) }}" class="menu-link">
                  <i class="menu-icon icon-base ti tabler-bus"></i>
                  <div>{{ __('transport.menu.my_transport') }}</div>
                </a>
              </li>
              @endif
            @elseif($__parentChildModules && $__children->count() > 1)
              <li class="menu-header small text-uppercase mt-3">
                <span class="menu-header-text">Children / बच्चे</span>
              </li>

              @foreach($__children as $__child)
                @php
                  $isChildActive = (request()->routeIs('tenant.parent-portal.child') && request()->route('studentId') == $__child->id)
                    || (request()->routeIs('tenant.parent-portal.attendance') && request()->route('studentId') == $__child->id)
                    || (request()->routeIs('tenant.parent-portal.fees') && request()->route('studentId') == $__child->id)
                    || (request()->routeIs('tenant.parent-portal.results') && request()->route('studentId') == $__child->id)
                    || (request()->routeIs('tenant.parent-portal.timetable', 'tenant.parent-portal.print-timetable') && request()->route('studentId') == $__child->id)
                    || (request()->routeIs('tenant.parent-portal.homework*') && request()->route('studentId') == $__child->id)
                    || (request()->routeIs('tenant.parent-portal.library') && request()->route('studentId') == $__child->id)
                    || (request()->routeIs('tenant.parent-portal.transport') && request()->route('studentId') == $__child->id)
                    || (request()->routeIs('tenant.parent-portal.id-card*') && request()->route('studentId') == $__child->id);
                @endphp
                <li class="menu-item {{ $isChildActive ? 'active open' : '' }}">
                  <a href="javascript:void(0);" class="menu-link menu-toggle">
                    <i class="menu-icon icon-base ti tabler-school"></i>
                    <div>{{ $__child->first_name }} ({{ $__child->class?->name ?? 'Student' }})</div>
                  </a>
                  <ul class="menu-sub">
                    <li class="menu-item {{ request()->routeIs('tenant.parent-portal.child') && request()->route('studentId') == $__child->id ? 'active' : '' }}">
                      <a href="{{ route('tenant.parent-portal.child', $__child->id) }}" class="menu-link">
                        <div>Overview / विवरण</div>
                      </a>
                    </li>
                    @if(Helper::hasModule('id_cards'))
                    <li class="menu-item {{ request()->routeIs('tenant.parent-portal.id-card*') && request()->route('studentId') == $__child->id ? 'active' : '' }}">
                      <a href="{{ route('tenant.parent-portal.id-card', $__child->id) }}" class="menu-link">
                        <div>Student ID Card / छात्र परिचय पत्र</div>
                      </a>
                    </li>
                    @endif
                    @if(Helper::hasModule('student_attendance'))
                    <li class="menu-item {{ request()->routeIs('tenant.parent-portal.attendance') && request()->route('studentId') == $__child->id ? 'active' : '' }}">
                      <a href="{{ route('tenant.parent-portal.attendance', $__child->id) }}" class="menu-link">
                        <div>Attendance / उपस्थिति</div>
                      </a>
                    </li>
                    @endif
                    @if(Helper::hasModule('fees'))
                    <li class="menu-item {{ request()->routeIs('tenant.parent-portal.fees') && request()->route('studentId') == $__child->id ? 'active' : '' }}">
                      <a href="{{ route('tenant.parent-portal.fees', $__child->id) }}" class="menu-link">
                        <div>Fees & Receipts / शुल्क</div>
                      </a>
                    </li>
                    @endif
                    @if(Helper::hasModule('exams_results'))
                    <li class="menu-item {{ request()->routeIs('tenant.parent-portal.results') && request()->route('studentId') == $__child->id ? 'active' : '' }}">
                      <a href="{{ route('tenant.parent-portal.results', $__child->id) }}" class="menu-link">
                        <div>Exam Results / परिणाम</div>
                      </a>
                    </li>
                    @endif
                    @if(Helper::hasModule('timetable'))
                    <li class="menu-item {{ request()->routeIs('tenant.parent-portal.timetable', 'tenant.parent-portal.print-timetable') && request()->route('studentId') == $__child->id ? 'active' : '' }}">
                      <a href="{{ route('tenant.parent-portal.timetable', $__child->id) }}" class="menu-link">
                        <div>Timetable / समय-सारणी</div>
                      </a>
                    </li>
                    @endif
                    @if(Helper::hasModule('homework'))
                    <li class="menu-item {{ request()->routeIs('tenant.parent-portal.homework*') && request()->route('studentId') == $__child->id ? 'active' : '' }}">
                      <a href="{{ route('tenant.parent-portal.homework', $__child->id) }}" class="menu-link">
                        <div>{{ __('homework.menu.title') }}</div>
                      </a>
                    </li>
                    @endif
                    @if(Helper::hasModule('library'))
                    <li class="menu-item {{ request()->routeIs('tenant.parent-portal.library') && request()->route('studentId') == $__child->id ? 'active' : '' }}">
                      <a href="{{ route('tenant.parent-portal.library', $__child->id) }}" class="menu-link">
                        <div>Library Books / पुस्तकालय</div>
                      </a>
                    </li>
                    @endif
                    @if(Helper::hasModule('transport'))
                    <li class="menu-item {{ request()->routeIs('tenant.parent-portal.transport') && request()->route('studentId') == $__child->id ? 'active' : '' }}">
                      <a href="{{ route('tenant.parent-portal.transport', $__child->id) }}" class="menu-link">
                        <div>{{ __('transport.menu.my_transport') }}</div>
                      </a>
                    </li>
                    @endif
                  </ul>
                </li>
              @endforeach
            @endif

          @endif
          {{-- /isParent --}}

          {{-- ════════════════════════════════ --}}
          {{--   STUDENT PORTAL MENU           --}}
          {{-- ════════════════════════════════ --}}
          @if(auth('tenant')->user()?->isStudent() && Helper::hasModule('student_portal'))

            <li class="menu-header small text-uppercase mt-2">
              <span class="menu-header-text text-muted">Student Portal</span>
            </li>

            <li class="menu-item {{ request()->routeIs('tenant.student.dashboard') ? 'active' : '' }}">
              <a href="{{ route('tenant.student.dashboard') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-home-2"></i>
                <div>My Dashboard</div>
              </a>
            </li>

            <li class="menu-item {{ request()->routeIs('tenant.student.profile') ? 'active' : '' }}">
              <a href="{{ route('tenant.student.profile') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-user-circle"></i>
                <div>My Profile</div>
              </a>
            </li>

            @if(Helper::hasModule('id_cards'))
            <li class="menu-item {{ request()->routeIs('tenant.student.id-card*') ? 'active' : '' }}">
              <a href="{{ route('tenant.student.id-card') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-id"></i>
                <div>My ID Card</div>
              </a>
            </li>
            @endif

            @if(Helper::hasModule('student_attendance'))
            <li class="menu-item {{ request()->routeIs('tenant.student.attendance') ? 'active' : '' }}">
              <a href="{{ route('tenant.student.attendance') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-calendar-check"></i>
                <div>Attendance</div>
              </a>
            </li>
            @endif

            @if(Helper::hasModule('fees'))
            <li class="menu-item {{ request()->routeIs('tenant.student.fees*') ? 'active' : '' }}">
              <a href="{{ route('tenant.student.fees') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-receipt-2"></i>
                <div>Fee &amp; Receipts</div>
              </a>
            </li>
            @endif

            @if(Helper::hasModule('timetable'))
            <li class="menu-item {{ request()->routeIs('tenant.student.timetable', 'tenant.student.print-timetable') ? 'active' : '' }}">
              <a href="{{ route('tenant.student.timetable') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-clock-hour-4"></i>
                <div>Timetable</div>
              </a>
            </li>
            @endif

            @if(Helper::hasModule('homework'))
            <li class="menu-item {{ request()->routeIs('tenant.student.homework*') ? 'active' : '' }}">
              <a href="{{ route('tenant.student.homework') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-notebook"></i>
                <div>{{ __('homework.menu.title') }}</div>
              </a>
            </li>
            @endif

            @if(Helper::hasModule('exams_results'))
            <li class="menu-item {{ request()->routeIs('tenant.student.results', 'tenant.student.print-report-card') ? 'active' : '' }}">
              <a href="{{ route('tenant.student.results') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-certificate"></i>
                <div>My Results</div>
              </a>
            </li>
            @endif

            @if(Helper::hasModule('library'))
            <li class="menu-item {{ request()->routeIs('tenant.student.library') ? 'active' : '' }}">
              <a href="{{ route('tenant.student.library') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-books"></i>
                <div>Library Books</div>
              </a>
            </li>
            @endif
            @if(Helper::hasModule('transport'))
            <li class="menu-item {{ request()->routeIs('tenant.student.transport') ? 'active' : '' }}">
              <a href="{{ route('tenant.student.transport') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-bus"></i>
                <div>{{ __('transport.menu.my_transport') }}</div>
              </a>
            </li>
            @endif

            @if(Helper::hasModule('notices'))
            <li class="menu-item {{ request()->routeIs('tenant.student.notices') ? 'active' : '' }}">
              <a href="{{ route('tenant.student.notices') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-speakerphone"></i>
                <div>Notices</div>
              </a>
            </li>
            @endif

            @if(Helper::hasModule('school_calendar'))
            <li class="menu-item {{ request()->routeIs('tenant.student.calendar*') ? 'active' : '' }}">
              <a href="{{ route('tenant.student.calendar') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-calendar-event"></i>
                <div>{{ __('calendar.menu.title') }}</div>
              </a>
            </li>
            @endif

            @if(Helper::hasModule('leave'))
            <li class="menu-item {{ request()->routeIs('tenant.leave.*') ? 'active' : '' }}">
              <a href="{{ route('tenant.leave.index') }}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-calendar-off"></i>
                <div>Leave Applications</div>
              </a>
            </li>
            @endif

          @endif
          {{-- /isStudent --}}

        </ul>
      </aside>
      {{-- /Sidebar --}}

      <div class="layout-page">

        {{-- ===================== NAVBAR ===================== --}}
        <nav class="layout-navbar container-xxl navbar navbar-expand-xl navbar-detached align-items-center bg-navbar-theme">
          <div class="layout-menu-toggle navbar-nav align-items-xl-center me-3 me-xl-0 d-xl-none">
            <a class="nav-item nav-link px-0 me-xl-4" href="javascript:void(0)">
              <i class="icon-base ti tabler-menu-2 icon-lg"></i>
            </a>
          </div>

          {{-- Subscription banner (large screens) --}}
          @if(isset($subscriptionBanner))
            @php $banner = $subscriptionBanner; @endphp
            <div class="d-none d-xl-flex align-items-center gap-2 flex-grow-1">
              <div class="alert {{ $banner['status'] === 'grace_readonly' ? 'alert-danger' : 'alert-warning' }} py-1 px-3 mb-0 small">
                <i class="icon-base ti {{ $banner['status'] === 'grace_readonly' ? 'tabler-lock-exclamation' : 'tabler-alert-triangle' }} me-1"></i>
                @if($banner['status'] === 'grace_readonly')
                  <strong>Read-Only Mode:</strong> {{ $banner['days_overdue'] }} days overdue. Amount due: <strong>₹{{ number_format($banner['amount_due']) }}</strong>.
                @else
                  <strong>Payment Overdue:</strong> {{ $banner['days_overdue'] }} days overdue. Amount due: <strong>₹{{ number_format($banner['amount_due']) }}</strong>.
                @endif
                Contact <a href="mailto:{{ $banner['support_email'] }}" class="alert-link">{{ $banner['support_email'] }}</a>
              </div>
            </div>
          @endif

          @php
            $__authTenantUser = auth('tenant')->user();
            $__authUserName = $__authTenantUser?->name ?? 'U';
            $__authUserInitial = mb_strtoupper(mb_substr($__authUserName, 0, 1)) ?: 'U';
            $__authUserPhotoUrl = $__authTenantUser?->profile_photo_url;
            $__switchToParentProfile = $__authTenantUser?->resolveSwitchableParentProfile();
            $__originStaffId = (int) session('portal_switch_staff_user_id', 0);
            $__originParentId = (int) session('portal_switch_parent_user_id', 0);
            $__canReturnToStaff = (bool) (
                $__authTenantUser?->isParent()
                && $__originStaffId > 0
                && $__originParentId === $__authTenantUser->id
                && $__authTenantUser->parentProfile?->linked_staff_user_id === $__originStaffId
                && $__authTenantUser->parentProfile?->is_active
                && \App\Models\TenantUser::where('id', $__originStaffId)->where('is_active', true)->exists()
            );
          @endphp

          @if(auth('tenant')->user()?->isParent())
            <div class="d-none d-md-flex align-items-center gap-2">
              <span class="badge bg-label-primary rounded-pill px-3 py-2 fw-medium d-flex align-items-center gap-2">
                <i class="icon-base ti tabler-heart-handshake fs-6 text-primary"></i>
                <span class="text-heading fw-semibold">Parent Portal / अभिभावक पोर्टल</span>
              </span>
              @if($__canReturnToStaff)
                <form method="POST" action="{{ route('tenant.portal-switch.to-staff') }}" class="d-inline">
                  @csrf
                  <button type="submit" class="btn btn-sm btn-primary rounded-pill d-inline-flex align-items-center gap-1">
                    <i class="icon-base ti tabler-chalkboard"></i>
                    <span>Back to Staff Portal</span>
                  </button>
                </form>
              @endif
            </div>
          @elseif(auth('tenant')->user()?->isStudent() && Helper::hasModule('student_portal'))
            <div class="d-none d-md-flex align-items-center gap-2">
              <span class="badge bg-label-primary rounded-pill px-3 py-2 fw-medium d-flex align-items-center gap-2">
                <i class="icon-base ti tabler-school fs-6 text-primary"></i>
                <span class="text-heading fw-semibold">Student Portal / छात्र पोर्टल</span>
              </span>
            </div>
          @elseif(auth('tenant')->user()?->isStaff())
            <div class="d-none d-md-flex align-items-center gap-2">
              <span class="badge bg-label-primary rounded-pill px-3 py-2 fw-medium d-flex align-items-center gap-2">
                <i class="icon-base ti tabler-chalkboard fs-6 text-primary"></i>
                <span class="text-heading fw-semibold">Staff Portal / स्टाफ पोर्टल</span>
              </span>
              @if($__switchToParentProfile)
                <form method="POST" action="{{ route('tenant.portal-switch.to-parent') }}" class="d-inline">
                  @csrf
                  <button type="submit" class="btn btn-sm btn-outline-primary rounded-pill d-inline-flex align-items-center gap-1">
                    <i class="icon-base ti tabler-heart-handshake"></i>
                    <span>Switch to Parent Portal</span>
                  </button>
                </form>
              @endif
            </div>
          @elseif($__switchToParentProfile)
            <div class="d-none d-md-flex align-items-center">
              <form method="POST" action="{{ route('tenant.portal-switch.to-parent') }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-primary rounded-pill d-inline-flex align-items-center gap-1">
                  <i class="icon-base ti tabler-heart-handshake"></i>
                  <span>Switch to Parent Portal</span>
                </button>
              </form>
            </div>
          @endif

          <div class="navbar-nav-right d-flex align-items-center ms-auto">
            <ul class="navbar-nav flex-row align-items-center ms-auto">

              {{-- Language Switcher (browser-local only; skipped on superadmin) --}}
              <x-language-switcher variant="navbar" />

              {{-- Notification Bell --}}
              @php
                $unreadNotifications = auth('tenant')->user()?->unreadNotifications ?? collect();
                $unreadCount = $unreadNotifications->count();
              @endphp
              <li class="nav-item navbar-dropdown dropdown me-1">
                <a class="nav-link dropdown-toggle hide-arrow position-relative px-2" href="javascript:void(0);"
                   data-bs-toggle="dropdown" id="notificationDropdown">
                  <i class="icon-base ti tabler-bell icon-lg"></i>
                  @if($unreadCount > 0)
                    <span class="badge bg-danger rounded-pill position-absolute" style="top:2px;right:2px;font-size:9px;min-width:16px;height:16px;padding:2px 4px">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
                  @endif
                </a>
                <ul class="dropdown-menu dropdown-menu-end p-0" style="min-width:340px;max-width:360px">
                  <li class="px-3 pt-3 pb-2 d-flex justify-content-between align-items-center border-bottom">
                    <h6 class="mb-0 fw-bold">Notifications</h6>
                    @if($unreadCount > 0)
                      <form method="POST" action="{{ route('tenant.notifications.mark-all-read') }}">
                        @csrf
                        <button type="submit" class="btn btn-link btn-sm text-muted p-0" style="font-size:12px">Mark all read</button>
                      </form>
                    @endif
                  </li>
                  <div style="max-height:360px;overflow-y:auto">
                    @forelse($unreadNotifications->take(10) as $notification)
                      @php $d = $notification->data; @endphp
                      <li>
                        <a href="{{ route('tenant.notifications.read', $notification->id) }}"
                           class="dropdown-item py-3 px-3 border-bottom d-flex gap-3 align-items-start">
                          <div class="avatar avatar-sm flex-shrink-0">
                            <span class="avatar-initial rounded-circle bg-label-{{ $d['color'] ?? 'primary' }}">
                              <i class="icon-base ti {{ $d['icon'] ?? 'tabler-bell' }}" style="font-size:0.9rem"></i>
                            </span>
                          </div>
                          <div class="flex-grow-1" style="min-width:0">
                            <p class="fw-semibold mb-0 small">{{ $d['title'] ?? 'Notification' }}</p>
                            <p class="text-muted mb-0" style="font-size:11px;white-space:normal">{{ Str::limit($d['message'] ?? '', 70) }}</p>
                            <p class="text-muted mb-0" style="font-size:10px">{{ $notification->created_at->diffForHumans() }}</p>
                          </div>
                        </a>
                      </li>
                    @empty
                      <li>
                        <x-empty-state
                          icon="bell-off"
                          color="secondary"
                          compact
                          title="No new notifications"
                        />
                      </li>
                    @endforelse
                  </div>
                  <li class="text-center py-2 border-top">
                    <a href="{{ route('tenant.notifications.index') }}" class="small text-primary">View all notifications</a>
                  </li>
                </ul>
              </li>

              {{-- User Dropdown --}}
              <li class="nav-item navbar-dropdown dropdown-user dropdown">
                <a class="nav-link dropdown-toggle hide-arrow p-0" href="javascript:void(0);"
                   data-bs-toggle="dropdown">
                  <x-avatar
                    :src="$__authUserPhotoUrl"
                    :name="$__authUserName"
                    :initials="$__authUserInitial"
                    status="online"
                  />
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                  @php
                    $__studentCanViewProfile = $__authTenantUser?->isStudent() && Helper::hasModule('student_portal');
                  @endphp
                  <li>
                    <a class="dropdown-item mt-0" href="{{ $__studentCanViewProfile ? route('tenant.student.profile') : '#' }}">
                      <div class="d-flex align-items-center">
                        <div class="flex-shrink-0 me-2">
                          <x-avatar
                            :src="$__authUserPhotoUrl"
                            :name="$__authUserName"
                            :initials="$__authUserInitial"
                          />
                        </div>
                        <div class="flex-grow-1">
                          <small class="fw-semibold d-block">
                            {{ auth('tenant')->user()?->name }}
                          </small>
                          <small class="text-muted">
                            {{ ucfirst(str_replace('_', ' ', auth('tenant')->user()?->role ?? '')) }}
                          </small>
                        </div>
                      </div>
                    </a>
                  </li>
                  <li><div class="dropdown-divider my-1"></div></li>
                  @if($__studentCanViewProfile)
                    <li>
                      <a class="dropdown-item {{ request()->routeIs('tenant.student.profile') ? 'active' : '' }}"
                         href="{{ route('tenant.student.profile') }}">
                        <i class="icon-base ti tabler-user-circle me-1"></i> Profile
                      </a>
                    </li>
                  @endif
                  <li>
                    <a class="dropdown-item {{ request()->routeIs('tenant.account.password.*') ? 'active' : '' }}"
                       href="{{ route('tenant.account.password.edit') }}">
                      <i class="icon-base ti tabler-key me-1"></i> Change Password
                    </a>
                  </li>
                  <li><div class="dropdown-divider my-1"></div></li>
                  @if($__switchToParentProfile)
                    <li>
                      <form method="POST" action="{{ route('tenant.portal-switch.to-parent') }}">
                        @csrf
                        <button type="submit" class="dropdown-item text-primary">
                          <i class="icon-base ti tabler-heart-handshake me-1"></i> Switch to Parent Portal
                        </button>
                      </form>
                    </li>
                    <li><div class="dropdown-divider my-1"></div></li>
                  @elseif($__canReturnToStaff)
                    <li>
                      <form method="POST" action="{{ route('tenant.portal-switch.to-staff') }}">
                        @csrf
                        <button type="submit" class="dropdown-item text-primary">
                          <i class="icon-base ti tabler-chalkboard me-1"></i> Back to Staff Portal
                        </button>
                      </form>
                    </li>
                    <li><div class="dropdown-divider my-1"></div></li>
                  @endif
                  <li>
                    <form method="POST" action="{{ route('tenant.logout') }}">
                      @csrf
                      <button type="submit" class="dropdown-item text-danger">
                        <i class="icon-base ti tabler-logout me-1"></i> Logout
                      </button>
                    </form>
                  </li>
                </ul>
              </li>

            </ul>
          </div>
        </nav>
        {{-- /Navbar --}}

        {{-- Content Wrapper --}}
        <div class="content-wrapper">
          <div class="{{ $container }} flex-grow-1 container-p-y">
            @if(! empty($academicYearSetupBanner))
              <div class="card app-card mb-4 border-start border-4 border-warning" role="region" aria-label="Academic Year Setup">
                <div class="card-body py-3 px-4">
                  <div class="d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-3">
                    <div class="d-flex align-items-start align-items-sm-center gap-3">
                      <span class="avatar-initial rounded bg-label-warning text-warning flex-shrink-0" style="width:44px;height:44px;display:flex;align-items:center;justify-content:center;border-radius:.75rem!important;font-size:1.35rem;">
                        <i class="ti tabler-calendar-off"></i>
                      </span>
                      <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                          <h6 class="mb-0 fw-bold text-heading">
                            {{ $academicYearSetupBanner['has_any'] ? 'No Active Academic Year' : 'Academic Year Setup Required' }}
                          </h6>
                          <span class="badge bg-label-warning rounded-pill">First Step</span>
                        </div>
                        <p class="mb-0 text-muted small">
                          @if($academicYearSetupBanner['has_any'])
                            You have academic years created, but none is currently active. Activate one to manage classes and daily operations.
                          @else
                            Create your first academic year under <strong>Academic Setup → Academic Years</strong> to start setting up classes, students, attendance, fees, and exams.
                          @endif
                        </p>
                      </div>
                    </div>
                    <x-button
                      :href="$academicYearSetupBanner['action_url']"
                      variant="primary"
                      size="sm"
                      icon="calendar"
                      class="flex-shrink-0"
                    >
                      {{ $academicYearSetupBanner['has_any'] ? 'Activate Academic Year' : 'Create Academic Year' }}
                    </x-button>
                  </div>
                </div>
              </div>
            @endif

            @yield('content')
          </div>
          <div class="content-backdrop fade"></div>
        </div>
      </div>

    </div>
    <div class="layout-overlay layout-menu-toggle"></div>
    <div class="drag-target"></div>
  </div>
@endsection

@push('scripts')
  @vite(['resources/assets/js/hindi-autofill.js'])
  @vite(['resources/assets/js/swal-confirms.js'])
  {{-- Global double-submit guard --}}
  <script>
    (function () {
      'use strict';

      /**
       * Prevent double-submissions on any form that does not have
       * data-no-loading="true" set explicitly.
       */
      document.addEventListener('submit', function (e) {
        var form = e.target;
        if (e.defaultPrevented || form.dataset.noLoading === 'true') { return; }

        var btn = form.querySelector('[type="submit"]:not([data-no-loading="true"])');
        if (!btn || btn.disabled) { return; }

        // Capture original content before mutation
        var originalHtml = btn.innerHTML;
        var originalWidth = btn.offsetWidth;

        btn.disabled = true;
        btn.style.minWidth = originalWidth + 'px';
        btn.innerHTML =
          '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>' +
          'Please wait…';

        // Safety net: re-enable after 15 s in case the page doesn't navigate
        setTimeout(function () {
          btn.disabled = false;
          btn.innerHTML = originalHtml;
          btn.style.minWidth = '';
        }, 15000);
      });
    })();
  </script>
@endpush