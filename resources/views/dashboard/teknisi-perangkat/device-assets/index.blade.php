@extends('layouts.dashboard.app')

@section('title')
    Aset Perangkat | SIAK Dukcapil
@endsection

@section('content')
    <div class="toolbar" id="kt_toolbar">
        <div id="kt_toolbar_container" class="container-fluid d-flex flex-stack flex-wrap gap-2">
            <div data-kt-place="true" data-kt-place-mode="prepend"
                data-kt-place-parent="{default: '#kt_content_container', 'lg': '#kt_toolbar_container'}"
                class="page-title d-flex align-items-center me-3 flex-wrap mb-2 mb-lg-0 lh-1">
                <h1 class="d-flex align-items-center text-dark fw-bolder my-1 fs-3">
                    Aset Perangkat
                    <span class="h-20px border-gray-200 border-start ms-3 mx-2"></span>
                    <small class="text-muted fs-7 fw-bold my-1 ms-1">Master Data Aset Perangkat</small>
                </h1>
            </div>
            @can('Create Aset Perangkat')
                <a href="{{ route('teknisiHardware.deviceAssets.create') }}" class="btn btn-sm btn-primary fw-bold px-4" style="background:#002147; border:none;">
                    <i class="bi bi-plus-circle-fill text-warning me-1"></i> Tambah Aset Perangkat
                </a>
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

            <div class="card card-flush shadow-sm border-0">
                <div class="card-header border-bottom py-5">
                    <div class="card-title d-flex align-items-center gap-3">
                        <span class="symbol symbol-38px symbol-circle">
                            <span class="symbol-label bg-light-info text-info">
                                <i class="bi bi-pc-display fs-4"></i>
                            </span>
                        </span>
                        <div>
                            <h3 class="fw-bolder text-dark fs-5 mb-0">Daftar Aset Perangkat</h3>
                            <span class="text-muted fs-8">Total {{ $deviceAssets->count() }} perangkat tercatat</span>
                        </div>
                    </div>
                </div>
                <div class="card-body p-6">
                    <div class="table-responsive">
                        <table id="kt_datatable_example_1" class="table table-row-bordered align-middle gs-4 gy-3">
                            <thead>
                                <tr>
                                    <th class="w-50px text-center">No</th>
                                    <th class="min-w-160px">Nama Perangkat</th>
                                    <th class="min-w-120px">Foto Lokasi</th>
                                    <th class="min-w-120px">Foto Perangkat</th>
                                    <th class="min-w-200px">Keterangan</th>
                                    <th class="min-w-100px text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="fw-semibold text-gray-700 fs-7">
                                @foreach ($deviceAssets as $deviceAsset)
                                    <tr>
                                        <td class="text-center text-muted fw-bold">{{ $loop->iteration }}</td>
                                        <td class="fw-bolder text-gray-900">{{ $deviceAsset->device_name }}</td>
                                        <td>
                                            @if ($deviceAsset->photo_location)
                                                <a href="{{ asset('storage/' . $deviceAsset->photo_location) }}" target="_blank">
                                                    <img src="{{ asset('storage/' . $deviceAsset->photo_location) }}"
                                                        alt="Foto Lokasi" class="rounded-3 border shadow-xs"
                                                        style="width: 72px; height: 56px; object-fit: cover;">
                                                </a>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($deviceAsset->photo_device)
                                                <a href="{{ asset('storage/' . $deviceAsset->photo_device) }}" target="_blank">
                                                    <img src="{{ asset('storage/' . $deviceAsset->photo_device) }}"
                                                        alt="Foto Perangkat" class="rounded-3 border shadow-xs"
                                                        style="width: 72px; height: 56px; object-fit: cover;">
                                                </a>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td class="text-gray-600">{{ $deviceAsset->description ?: '-' }}</td>
                                        <td class="text-end">
                                            <div class="d-inline-flex align-items-center gap-1">
                                                @can('Edit Aset Perangkat')
                                                    <a href="{{ route('teknisiHardware.deviceAssets.edit', $deviceAsset->id) }}"
                                                        class="btn btn-icon btn-sm btn-light-warning" style="width:32px;height:32px;border-radius:8px;" title="Edit">
                                                        <i class="bi bi-pencil-square fs-6"></i>
                                                    </a>
                                                @endcan
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
