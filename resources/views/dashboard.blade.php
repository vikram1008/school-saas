@extends('layouts.master')

@section('title', 'Super Admin Dashboard')

@section('content')
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title text-primary">Welcome to {{ config('variables.templateName', 'School SaaS') }}</h5>
                <p class="mb-4">
                    {{ config('variables.templateDescription') }}
                </p>
            </div>
        </div>
    </div>
</div>
@endsection