@extends('admin.layouts.app')

@section('title', 'Option Dependencies')

@section('content')
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-1">Option Dependencies</h1>
                <p class="text-muted mb-0">Control an Option or Option Group when a Trigger Option is selected.</p>
            </div>

            <a href="{{ route('admin.option-dependencies.create') }}" class="btn btn-primary">+ Add Option Dependency</a>
        </div>

        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <strong>Dependency list</strong>
                <span class="text-muted small">{{ $dependencies->total() }} dependency(s)</span>
            </div>
            <div class="card-body p-0">
                @include('admin.option-dependencies.table', ['dependencyOffset' => ($dependencies->firstItem() ?? 1) - 1, 'dependencyProduct' => null])
            </div>
        </div>

        @if ($dependencies->hasPages())
            <div class="mt-3">{{ $dependencies->links('pagination::bootstrap-4') }}</div>
        @endif
    </div>
@endsection
