@extends('layouts.dashboard.app')

@section('title')
    Tiket | SIAK Dukcapil
@endsection

@section('content')
    <div class="toolbar" id="kt_toolbar">
        <div id="kt_toolbar_container" class="container-fluid d-flex flex-stack">
            <div data-kt-place="true" data-kt-place-mode="prepend"
                data-kt-place-parent="{default: '#kt_content_container', 'lg': '#kt_toolbar_container'}"
                class="page-title d-flex align-items-center me-3 flex-wrap mb-5 mb-lg-0 lh-1">
                <h1 class="d-flex align-items-center text-dark fw-bolder my-1 fs-3">
                    Tiket
                    <span class="h-20px border-gray-200 border-start ms-3 mx-2"></span>
                    <small class="text-muted fs-7 fw-bold my-1 ms-1">Data Tiket Staff Subdit</small>
                </h1>
            </div>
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
                        'routePrefix' => 'staffSubdit.',
                        'indexRoute' => route('staffSubdit.ticket.index'),
                        'hasConfirmRoute' => true,
                        'forwardTargetLabel' => 'SIAK Dev',
                        'forwardRoleIds' => $siakDevUsers,
                        'forwardTargetField' => 'level4',
                        'forwardClearFields' => ['level1', 'level2', 'level3'],
                        'forwardCondition' => 'level3_not_null',
                    ])
                </div>
            </div>
        </div>
    </div>
@endsection
