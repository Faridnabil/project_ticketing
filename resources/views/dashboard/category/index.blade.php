@extends('layouts.dashboard.app')

@section('title')
    Kategori | SIAK Dukcapil
@endsection

@section('content')
    <div class="toolbar" id="kt_toolbar">
        <div id="kt_toolbar_container" class="container-fluid d-flex flex-stack flex-wrap gap-2">
            <div data-kt-place="true" data-kt-place-mode="prepend"
                data-kt-place-parent="{default: '#kt_content_container', 'lg': '#kt_toolbar_container'}"
                class="page-title d-flex align-items-center me-3 flex-wrap mb-2 mb-lg-0 lh-1">
                <h1 class="d-flex align-items-center text-dark fw-bolder my-1 fs-3">
                    Kategori
                    <span class="h-20px border-gray-200 border-start ms-3 mx-2"></span>
                    <small class="text-muted fs-7 fw-bold my-1 ms-1">Master Data Kategori Permasalahan</small>
                </h1>
            </div>
            @can('Create Category')
                <a href="{{ route('category.create') }}" class="btn btn-sm btn-primary fw-bold px-4" style="background:#002147; border:none;">
                    <i class="bi bi-plus-circle-fill text-warning me-1"></i> Tambah Kategori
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
                                <i class="bi bi-tags-fill fs-4"></i>
                            </span>
                        </span>
                        <div>
                            <h3 class="fw-bolder text-dark fs-5 mb-0">Daftar Kategori</h3>
                            <span class="text-muted fs-8">Total {{ $categories->count() }} kategori tersedia</span>
                        </div>
                    </div>
                </div>
                <div class="card-body p-6">
                    <div class="table-responsive">
                        <table id="kt_datatable_example_1" class="table table-row-bordered align-middle gs-4 gy-3">
                            <thead>
                                <tr>
                                    <th class="w-50px text-center">No</th>
                                    <th class="min-w-120px">Kode Singkatan</th>
                                    <th class="min-w-160px">Kategori</th>
                                    <th class="min-w-250px">Keterangan</th>
                                    <th class="min-w-110px text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="fw-semibold text-gray-700 fs-7">
                                @foreach ($categories as $category)
                                    <tr>
                                        <td class="text-center text-muted fw-bold">{{ $loop->iteration }}</td>
                                        <td>
                                            <span class="badge badge-light-dark font-monospace fw-bolder px-3 py-2 fs-8">
                                                {{ $category->code ?? '-' }}
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge fw-bold px-3 py-2 rounded-pill"
                                                style="background-color: {{ $category->color ?? '#64748b' }}; color: #fff; font-size: 0.78rem;">
                                                {{ $category->category_name }}
                                            </span>
                                        </td>
                                        <td class="text-gray-600">
                                            {!! nl2br(e(wordwrap($category->description ?? '-', 65, "\n", true))) !!}
                                        </td>
                                        <td class="text-end">
                                            <div class="d-inline-flex align-items-center gap-1">
                                                @can('Edit Category')
                                                    <a href="{{ route('category.edit', $category->id) }}"
                                                        class="btn btn-icon btn-sm btn-light-warning" style="width:32px;height:32px;border-radius:8px;" title="Edit">
                                                        <i class="bi bi-pencil-square fs-6"></i>
                                                    </a>
                                                @endcan
                                                @can('Delete Category')
                                                    <button type="button"
                                                        class="btn btn-icon btn-sm btn-light-danger" style="width:32px;height:32px;border-radius:8px;"
                                                        data-bs-toggle="modal" data-bs-target="#kt_modal_priority_{{ $category->id }}" title="Hapus">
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

    @foreach ($categories as $category)
        <div class="modal fade" tabindex="-1" id="kt_modal_priority_{{ $category->id }}">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4 border-0 shadow">
                    <div class="modal-header bg-danger border-0">
                        <h5 class="modal-title text-white fw-bolder">
                            <i class="bi bi-trash-fill me-2"></i> Hapus Kategori
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-6">
                        <p class="fw-bold text-gray-800 fs-6 mb-3">Apakah Anda yakin ingin menghapus kategori ini?</p>
                        <div class="p-4 bg-light rounded-3 border">
                            <div class="fw-bolder text-dark fs-5">{{ $category->category_name }}</div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light border-0">
                        <button type="button" class="btn btn-sm btn-light fw-bold" data-bs-dismiss="modal">Batal</button>
                        <form action="{{ route('category.destroy', $category->id) }}" method="POST" class="d-inline">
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
