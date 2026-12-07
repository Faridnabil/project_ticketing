@extends('layouts.dashboard.app')

@section('title')
    Data Pengguna | SIAK Dukcapil
@endsection

@section('content')
    <div class="toolbar" id="kt_toolbar">
        <div id="kt_toolbar_container" class="container-fluid d-flex flex-stack flex-wrap gap-2">
            <div data-kt-place="true" data-kt-place-mode="prepend"
                data-kt-place-parent="{default: '#kt_content_container', 'lg': '#kt_toolbar_container'}"
                class="page-title d-flex align-items-center me-3 flex-wrap mb-2 mb-lg-0 lh-1">
                <h1 class="d-flex align-items-center text-dark fw-bolder my-1 fs-3">
                    Pengguna
                    <span class="h-20px border-gray-200 border-start ms-3 mx-2"></span>
                    <small class="text-muted fs-7 fw-bold my-1 ms-1">Master Data Pengguna</small>
                </h1>
            </div>
            @can('Create User')
                <a href="{{ route('admin.user.create') }}" class="btn btn-sm btn-primary fw-bold px-4" style="background:#002147; border:none;">
                    <i class="bi bi-person-plus-fill text-warning me-1"></i> Tambah Pengguna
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
                            <span class="symbol-label bg-light-primary text-primary">
                                <i class="bi bi-people-fill fs-4"></i>
                            </span>
                        </span>
                        <div>
                            <h3 class="fw-bolder text-dark fs-5 mb-0">Daftar Pengguna</h3>
                            <span class="text-muted fs-8">Total {{ $users->count() }} pengguna terdaftar</span>
                        </div>
                    </div>
                </div>
                <div class="card-body p-6">
                    <div class="table-responsive">
                        <table id="kt_datatable_example_1" class="table table-row-bordered align-middle gs-4 gy-3">
                            <thead>
                                <tr>
                                    <th class="w-50px text-center">No</th>
                                    <th class="min-w-220px">Pengguna</th>
                                    <th class="min-w-130px">NIK</th>
                                    <th class="min-w-120px">Role</th>
                                    <th class="min-w-110px">Jenis Kelamin</th>
                                    <th class="min-w-130px">Bergabung</th>
                                    <th class="min-w-110px text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="fw-semibold text-gray-700 fs-7">
                                @foreach ($users as $user)
                                    <tr>
                                        <td class="text-center text-muted fw-bold">{{ $loop->iteration }}</td>
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <div class="symbol symbol-circle symbol-40px overflow-hidden shrink-0">
                                                    <img src="{{ asset($user->photo ? $user->photo : 'template/dist/assets/media/avatars/blank.png') }}"
                                                        alt="{{ $user->name }}" style="width:40px;height:40px;object-fit:cover;border:2px solid #e2e8f0;" />
                                                </div>
                                                <div class="d-flex flex-column min-w-0">
                                                    <span class="fw-bolder text-gray-900 fs-7 text-truncate">{{ $user->name }}</span>
                                                    <span class="text-muted fs-8 text-truncate">{{ $user->email }}</span>
                                                    @if ($user->no_hp)
                                                        <small class="text-success fw-semibold fs-9">
                                                            <i class="bi bi-whatsapp me-1"></i>{{ $user->no_hp }}
                                                        </small>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="font-monospace text-gray-800 fs-8">{{ $user->nik ?: '-' }}</span>
                                        </td>
                                        <td>
                                            @foreach ($user->getRoleNames() as $roleName)
                                                @php
                                                    $rBadge = match ($roleName) {
                                                        'Super Admin', 'Admin' => 'badge-light-primary text-primary',
                                                        'Helpdesk' => 'badge-light-success text-success',
                                                        'Koordinator' => 'badge-light-info text-info',
                                                        'Pejabat' => 'badge-light-warning text-warning',
                                                        default => 'badge-light-dark text-gray-800',
                                                    };
                                                @endphp
                                                <span class="badge {{ $rBadge }} fw-bold px-3 py-2 fs-8">{{ $roleName }}</span>
                                            @endforeach
                                        </td>
                                        <td>
                                            @if ($user->gender)
                                                <span class="badge badge-light-secondary text-gray-700 fw-bold px-3 py-1">{{ $user->gender }}</span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td class="text-nowrap">
                                            <span class="text-gray-600 fs-8">
                                                <i class="bi bi-calendar3 me-1 text-muted"></i>
                                                {{ $user->created_at ? \Carbon\Carbon::parse($user->created_at)->locale('id')->translatedFormat('d M Y') : '-' }}
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <div class="d-inline-flex align-items-center gap-1">
                                                @can('Edit User')
                                                    <a href="{{ route('admin.user.edit', $user->id) }}"
                                                        class="btn btn-icon btn-sm btn-light-warning" style="width:32px;height:32px;border-radius:8px;" title="Edit">
                                                        <i class="bi bi-pencil-square fs-6"></i>
                                                    </a>
                                                @endcan
                                                @can('Delete User')
                                                    <button type="button"
                                                        class="btn btn-icon btn-sm btn-light-danger" style="width:32px;height:32px;border-radius:8px;"
                                                        data-bs-toggle="modal" data-bs-target="#kt_modal_1{{ $user->id }}" title="Hapus">
                                                        <i class="bi bi-trash-fill fs-6"></i>
                                                    </button>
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

    @foreach ($users as $user)
        <div class="modal fade" tabindex="-1" id="kt_modal_1{{ $user->id }}">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4 border-0 shadow">
                    <div class="modal-header bg-danger border-0">
                        <h5 class="modal-title text-white fw-bolder">
                            <i class="bi bi-trash-fill me-2"></i> Hapus Pengguna
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-6">
                        <p class="fw-bold text-gray-800 fs-6 mb-3">Apakah Anda yakin ingin menghapus pengguna ini?</p>
                        <div class="p-4 bg-light rounded-3 border d-flex align-items-center gap-3">
                            <img src="{{ asset($user->photo ? $user->photo : 'template/dist/assets/media/avatars/blank.png') }}"
                                alt="{{ $user->name }}" class="rounded-circle" style="width:52px;height:52px;object-fit:cover;">
                            <div>
                                <div class="fw-bolder text-dark fs-6">{{ $user->name }}</div>
                                <div class="text-muted fs-8">{{ $user->email }}</div>
                                <span class="badge {{ $user->email_verified_at ? 'badge-light-success' : 'badge-light-warning' }} fs-9 mt-1">
                                    {{ $user->email_verified_at ? 'Terverifikasi' : 'Belum Verifikasi' }}
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light border-0">
                        <button type="button" class="btn btn-sm btn-light fw-bold" data-bs-dismiss="modal">Batal</button>
                        <form action="{{ route('admin.user.destroy', $user->id) }}" method="POST" class="d-inline">
                            @method('delete')
                            @csrf
                            <button class="btn btn-sm btn-danger fw-bold px-5" type="submit">Ya, Hapus</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
@endsection
