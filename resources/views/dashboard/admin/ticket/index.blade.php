@extends('layouts.dashboard.app')

@section('title')
    Tiket | SIAK Dukcapil
@endsection

@section('content')
    <div class="toolbar" id="kt_toolbar">
        <div id="kt_toolbar_container" class="container-fluid d-flex flex-stack flex-wrap gap-2">
            <div data-kt-place="true" data-kt-place-mode="prepend"
                data-kt-place-parent="{default: '#kt_content_container', 'lg': '#kt_toolbar_container'}"
                class="page-title d-flex align-items-center me-3 flex-wrap mb-2 mb-lg-0 lh-1">
                <h1 class="d-flex align-items-center text-dark fw-bolder my-1 fs-3">
                    Tiket
                    <span class="h-20px border-gray-200 border-start ms-3 mx-2"></span>
                    <small class="text-muted fs-7 fw-bold my-1 ms-1">Data Tiket Layanan</small>
                </h1>
            </div>
            @can('Create Ticket')
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('admin.ticket.create') }}" class="btn btn-sm btn-primary fw-bold px-5" style="background:#002147; border:none;">
                        <i class="bi bi-plus-circle-fill text-warning me-1"></i> Tambah Tiket
                    </a>
                </div>
            @endcan
        </div>
    </div>

    <div class="post d-flex flex-column-fluid" id="kt_post">
        <div id="kt_content_container" class="container-fluid">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-3 border-0 shadow-sm mb-5" role="alert">
                    <i class="bi bi-check-circle-fill fs-3 text-success"></i>
                    <div class="fw-semibold fs-7">{{ session('success') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-3 border-0 shadow-sm mb-5" role="alert">
                    <i class="bi bi-exclamation-triangle-fill fs-3 text-danger"></i>
                    <div class="fw-semibold fs-7">{{ session('error') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <div class="card card-flush shadow-sm border-0">
                <div class="card-body p-6">
                    @include('dashboard.partials.modern_ticket_list', [
                        'routePrefix' => 'admin.',
                        'indexRoute' => route('admin.ticket.index'),
                        'hasConfirmRoute' => false,
                        'forwardTargetLabel' => 'Koordinator',
                        'forwardRoleIds' => $koordinatorUsers,
                        'forwardTargetField' => 'level2',
                        'forwardClearFields' => ['level1'],
                        'forwardCondition' => 'level1_eq_2',
                    ])
                </div>
            </div>
        </div>
    </div>
@endsection
