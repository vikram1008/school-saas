@php
$configData = Helper::appClasses();
@endphp

@extends('layouts/layoutMaster')

@section('title', 'Home')

@section('content')
<div class="container py-5">
    <div class="row align-items-center g-5 mb-5">
        <div class="col-lg-7">
            <span class="badge bg-label-primary mb-3">Multi-Tenant School ERP</span>
            <h1 class="display-5 fw-bold mb-3">{{ config('variables.templateName', 'School SaaS') }}</h1>
            <p class="lead text-muted mb-4">
                {{ config('variables.templateDescription', 'Complete school management platform for admissions, attendance, fees, examinations, library, transport, and parent communication.') }}
            </p>
            <div class="d-flex flex-wrap gap-3">
                <a href="{{ route('superadmin.login') }}" class="btn btn-primary btn-lg">
                    <i class="icon-base ti tabler-shield-lock me-2"></i>Super Admin HQ
                </a>
                <a href="{{ url('/login') }}" class="btn btn-outline-primary btn-lg">
                    <i class="icon-base ti tabler-building-community me-2"></i>School Portal
                </a>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h5 class="fw-semibold mb-3">Core Platform Modules</h5>
                    <ul class="list-unstyled mb-0 d-grid gap-2 text-muted">
                        <li><i class="icon-base ti tabler-check text-success me-2"></i>Student Information &amp; Admissions</li>
                        <li><i class="icon-base ti tabler-check text-success me-2"></i>Fee Demands, Collections &amp; Receipts</li>
                        <li><i class="icon-base ti tabler-check text-success me-2"></i>Daily Attendance, Timetable &amp; Exams</li>
                        <li><i class="icon-base ti tabler-check text-success me-2"></i>Library, Notices &amp; Parent Portal</li>
                        <li><i class="icon-base ti tabler-check text-success me-2"></i>Bilingual EN / HI &amp; Custom School Branding</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
