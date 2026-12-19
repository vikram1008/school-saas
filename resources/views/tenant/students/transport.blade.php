@extends('layouts.tenant')

@section('title', __('transport.menu.my_transport') . ' - ' . $student->localized_full_name)

@section('content')
<div class="stu-portal">
    @include('tenant.students.partials.portal-header', ['student' => $student, 'activeYear' => $activeYear])
    @include('tenant.transport._portal_transport_details', ['allocation' => $allocation])
</div>
@endsection
