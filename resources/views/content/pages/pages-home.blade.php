@php
$configData = Helper::appClasses();
@endphp

@extends('layouts/layoutMaster')

@section('title', 'Home')

@section('content')
<h4>{{ config('variables.templateName', 'School SaaS') }}</h4>
<p>{{ config('variables.templateDescription') }}</p>
<a href="{{ route('superadmin.login') }}" class="btn btn-primary">Open Super Admin HQ</a>
@endsection
