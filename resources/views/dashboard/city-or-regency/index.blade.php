@extends('layouts.dashboard.app')

@section('title')
    Kota/Kabupaten | SIAK Dukcapil
@endsection

@section('content')
    <div class="toolbar" id="kt_toolbar">
        <div id="kt_toolbar_container" class="container-fluid d-flex flex-stack flex-wrap gap-2">
            <div data-kt-place="true" data-kt-place-mode="prepend"
                data-kt-place-parent="{default: '#kt_content_container', 'lg': '#kt_toolbar_container'}"
                class="page-title d-flex align-items-center me-3 flex-wrap mb-2 mb-lg-0 lh-1">
                <h1 class="d-flex align-items-center text-dark fw-bolder my-1 fs-3">
                    Kota/Kabupaten
                    <span class="h-20px border-gray-200 border-start ms-3 mx-2"></span>
                    <small class="text-muted fs-7 fw-bold my-1 ms-1">Master Data Kota/Kabupaten</small>
                </h1>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <button type="button" class="btn btn-sm btn-light-info fw-bold" data-bs-toggle="collapse" data-bs-target="#collapseGuideCity">
                    <i class="bi bi-info-circle me-1"></i> Petunjuk Import
                </button>
                <a href="{{ route('cityOrRegency.exportFormat') }}" class="btn btn-sm btn-light-warning fw-bold">
                    <i class="bi bi-file-earmark-arrow-down-fill me-1"></i> Unduh Format
                </a>
                <button type="button" class="btn btn-sm btn-light-danger fw-bold" data-bs-toggle="modal" data-bs-target="#kt_customers_export_modal">
                    <i class="bi bi-upload me-1"></i> Import
                </button>
                <a href="{{ route('cityOrRegency.export') }}" class="btn btn-sm btn-light-success fw-bold">
                    <i class="bi bi-file-earmark-excel-fill me-1"></i> Export
                </a>
                @can('Create City Or Regency')
                    <a href="{{ route('cityOrRegency.create') }}" class="btn btn-sm btn-primary fw-bold px-4" style="background:#002147; border:none;">
                        <i class="bi bi-plus-circle-fill text-warning me-1"></i> Tambah Kota/Kabupaten
                    </a>
                @endcan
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

            <div class="collapse mb-5" id="collapseGuideCity">
                <div class="alert alert-info border-0 shadow-sm mb-0">
                    <div class="fw-bolder fs-6 mb-2"><i class="bi bi-lightbulb-fill me-1"></i> Petunjuk Penggunaan Fitur Import Kota/Kabupaten</div>
                    <ol class="mb-0 fs-7 ps-5">
                        <li>Klik tombol <strong>Unduh Format</strong> untuk mengunduh template Excel.</li>
                        <li>Isi data Kota/Kabupaten sesuai kolom yang tersedia.</li>
                        <li>Klik tombol <strong>Import</strong>, pilih file Excel yang sudah diisi, lalu klik <strong>Unggah &amp; Import</strong>.</li>
                        <li>Pastikan data Provinsi terkait sudah diimpor terlebih dahulu.</li>
                    </ol>
                </div>
            </div>

            <div class="card card-flush shadow-sm border-0">
                <div class="card-header border-bottom py-5">
                    <div class="card-title d-flex align-items-center gap-3">
                        <span class="symbol symbol-38px symbol-circle">
                            <span class="symbol-label bg-light-primary text-primary">
                                <i class="bi bi-building fs-4"></i>
                            </span>
                        </span>
                        <div>
                            <h3 class="fw-bolder text-dark fs-5 mb-0">Daftar Kota / Kabupaten</h3>
                            <span class="text-muted fs-8">Total {{ $city_or_regencies->count() }} kota/kabupaten terdaftar</span>
                        </div>
                    </div>
                </div>
                <div class="card-body p-6">
                    <div class="table-responsive">
                        <table id="kt_datatable_example_1" class="table table-row-bordered align-middle gs-4 gy-3">
                            <thead>
                                <tr>
                                    <th class="w-50px text-center">No</th>
                                    <th class="min-w-100px">Kode Provinsi</th>
                                    <th class="min-w-160px">Provinsi</th>
                                    <th class="min-w-110px">Kode Kota/Kab</th>
                                    <th class="min-w-180px">Kota / Kabupaten</th>
                                    <th class="min-w-110px text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="fw-semibold text-gray-700 fs-7">
                                @foreach ($city_or_regencies as $cityOrRegency)
                                    <tr>
                                        <td class="text-center text-muted fw-bold">{{ $loop->iteration }}</td>
                                        <td>
                                            <span class="badge badge-light-secondary font-monospace fw-bold px-2 py-1">
                                                {{ $cityOrRegency->province->no_province ?? '-' }}
                                            </span>
                                        </td>
                                        <td>{{ $cityOrRegency->province->province_name ?? '-' }}</td>
                                        <td>
                                            <span class="badge badge-light-dark font-monospace fw-bolder px-3 py-2 fs-8">
                                                {{ $cityOrRegency->no_city_or_regency }}
                                            </span>
                                        </td>
                                        <td class="fw-bold text-gray-900">{{ $cityOrRegency->city_or_regency_name }}</td>
                                        <td class="text-end">
                                            <div class="d-inline-flex align-items-center gap-1">
                                                @can('Edit City Or Regency')
                                                    <a href="{{ route('cityOrRegency.edit', $cityOrRegency->id) }}"
                                                        class="btn btn-icon btn-sm btn-light-warning" style="width:32px;height:32px;border-radius:8px;" title="Edit">
                                                        <i class="bi bi-pencil-square fs-6"></i>
                                                    </a>
                                                @endcan
                                                @can('Delete City Or Regency')
                                                    <button type="button"
                                                        class="btn btn-icon btn-sm btn-light-danger" style="width:32px;height:32px;border-radius:8px;"
                                                        data-bs-toggle="modal" data-bs-target="#kt_modal_priority_{{ $cityOrRegency->id }}" title="Hapus">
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

    @foreach ($city_or_regencies as $cityOrRegency)
        <div class="modal fade" tabindex="-1" id="kt_modal_priority_{{ $cityOrRegency->id }}">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4 border-0 shadow">
                    <div class="modal-header bg-danger border-0">
                        <h5 class="modal-title text-white fw-bolder">
                            <i class="bi bi-trash-fill me-2"></i> Hapus Kota/Kabupaten
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-6">
                        <p class="fw-bold text-gray-800 fs-6 mb-3">Apakah Anda yakin ingin menghapus data kota/kabupaten ini?</p>
                        <div class="p-4 bg-light rounded-3 border">
                            <div class="fw-bolder text-dark fs-5">{{ $cityOrRegency->no_city_or_regency }} — {{ $cityOrRegency->city_or_regency_name }}</div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light border-0">
                        <button type="button" class="btn btn-sm btn-light fw-bold" data-bs-dismiss="modal">Batal</button>
                        <form action="{{ route('cityOrRegency.destroy', $cityOrRegency->id) }}" method="POST" class="d-inline">
                            @method('delete')
                            @csrf
                            <button class="btn btn-sm btn-danger fw-bold px-5" type="submit">Ya, Hapus</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endforeach

    <div class="modal fade" id="kt_customers_export_modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header border-0" style="background: #002147;">
                    <h5 class="modal-title text-white fw-bolder">
                        <i class="bi bi-file-earmark-spreadsheet-fill text-warning me-2"></i> Import Excel Kota/Kabupaten
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('cityOrRegency.import') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body p-6">
                        <label class="form-label fw-bold text-gray-800 fs-7 mb-2">Pilih File Excel (.xlsx)</label>
                        <input id="fileInput" type="file" name="your_file" accept=".xlsx,.xls" class="form-control form-control-solid" required>
                        <div class="form-text text-muted fs-8 mt-2">Pastikan kolom sesuai dengan template Unduh Format.</div>
                    </div>
                    <div class="modal-footer bg-light border-0">
                        <button type="button" class="btn btn-sm btn-light fw-bold" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-primary fw-bold px-5" style="background:#002147; border:none;">
                            <i class="bi bi-upload text-warning me-1"></i> Unggah &amp; Import
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
