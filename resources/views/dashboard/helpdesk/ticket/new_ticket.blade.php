@extends('layouts.dashboard.app')

@section('title')
    Tiket | SIAK Dukcapil
@endsection

@section('content')
    @php
        $showCreateTab = $errors->any() || request('tab') === 'create';
    @endphp

    <style>
        .ticket-nav-tabs {
            display: inline-flex;
            background: #ffffff;
            padding: 6px;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
            gap: 6px;
        }

        .ticket-nav-tabs .nav-link {
            border: none;
            border-radius: 8px;
            padding: 10px 20px;
            font-weight: 600;
            font-size: 0.92rem;
            color: #64748b;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s ease;
        }

        .ticket-nav-tabs .nav-link:hover {
            color: #002147;
            background: #f1f5f9;
        }

        .ticket-nav-tabs .nav-link.active {
            background: #002147;
            color: #ffffff !important;
            box-shadow: 0 4px 12px rgba(0, 33, 71, 0.22);
        }

        .ticket-nav-tabs .nav-link.active i {
            color: #f59e0b !important;
        }

        .custom-dropzone {
            border: 2px dashed #cbd5e1;
            border-radius: 12px;
            padding: 24px;
            text-align: center;
            cursor: pointer;
            background-color: #f8fafc;
            transition: all 0.2s ease;
        }

        .custom-dropzone:hover {
            border-color: #002147;
            background-color: #f1f5f9;
        }

        .preview {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 16px;
            justify-content: center;
        }

        .preview-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            width: 110px;
            word-break: break-word;
            text-align: center;
        }

        .preview-img {
            width: 90px;
            height: 90px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #002147;
            box-shadow: 0 2px 8px rgba(0, 33, 71, 0.15);
        }

        .preview-icon {
            font-size: 3rem;
            line-height: 1;
            margin-bottom: 4px;
        }

        .preview-name {
            font-size: 0.72rem;
            color: #5e6278;
            margin-top: 5px;
            max-width: 110px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            display: block;
        }
    </style>

    <!--begin::Toolbar-->
    <div class="toolbar" id="kt_toolbar">
        <div id="kt_toolbar_container" class="container-fluid d-flex flex-stack">
            <div data-kt-place="true" data-kt-place-mode="prepend"
                data-kt-place-parent="{default: '#kt_content_container', 'lg': '#kt_toolbar_container'}"
                class="page-title d-flex align-items-center me-3 flex-wrap mb-5 mb-lg-0 lh-1">
                <h1 class="d-flex align-items-center text-dark fw-bolder my-1 fs-3">
                    Tiket
                    <span class="h-20px border-gray-200 border-start ms-3 mx-2"></span>
                    <small class="text-muted fs-7 fw-bold my-1 ms-1">Kelola &amp; Buat Tiket Layanan</small>
                </h1>
            </div>
        </div>
    </div>
    <!--end::Toolbar-->

    <!--begin::Post-->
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

            <!--begin::Segmented Tabs-->
            <div class="mb-6">
                <ul class="nav ticket-nav-tabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link {{ !$showCreateTab ? 'active' : '' }}" data-bs-toggle="tab" href="#tab_data_tiket" role="tab">
                            <i class="bi bi-ticket-perforated-fill fs-5"></i>
                            <span>Data Tiket</span>
                            <span class="badge badge-sm ms-1" style="background: rgba(148,163,184,0.22); color: inherit;">
                                {{ $tickets->count() }}
                            </span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ $showCreateTab ? 'active' : '' }}" data-bs-toggle="tab" href="#tab_buat_tiket" role="tab">
                            <i class="bi bi-plus-circle-fill fs-5"></i>
                            <span>Buat Tiket</span>
                        </a>
                    </li>
                </ul>
            </div>
            <!--end::Segmented Tabs-->

            <div class="tab-content">
                <!-- ==================== TAB 1: DATA TIKET ==================== -->
                <div class="tab-pane fade {{ !$showCreateTab ? 'show active' : '' }}" id="tab_data_tiket" role="tabpanel">
                    <div class="card card-flush shadow-sm border-0">
                        <div class="card-body p-6">
                            @include('dashboard.partials.modern_ticket_list', [
                                'routePrefix' => 'helpdesk.',
                                'indexRoute' => route('helpdesk.ticket.index'),
                                'hasConfirmRoute' => true,
                                'forwardTargetLabel' => 'Koordinator',
                                'forwardRoleIds' => $koordinatorUsers,
                                'forwardTargetField' => 'level2',
                                'forwardClearFields' => ['level1'],
                                'forwardCondition' => 'level1_eq_2',
                            ])
                        </div>
                    </div>
                </div>

                <!-- ==================== TAB 2: BUAT TIKET ==================== -->
                <div class="tab-pane fade {{ $showCreateTab ? 'show active' : '' }}" id="tab_buat_tiket" role="tabpanel">
                    <div class="card card-flush shadow-sm border-0">
                        <div class="card-header border-bottom pt-6 pb-4">
                            <div class="card-title d-flex align-items-center gap-3">
                                <span class="symbol symbol-40px symbol-circle">
                                    <span class="symbol-label bg-light-primary text-primary">
                                        <i class="bi bi-file-earmark-plus-fill fs-4"></i>
                                    </span>
                                </span>
                                <div>
                                    <h3 class="fw-bolder text-dark fs-4 mb-0">Tambah Tiket Baru</h3>
                                    <span class="text-muted fs-8">Lengkapi informasi kendala untuk membuat tiket layanan baru</span>
                                </div>
                            </div>
                        </div>
                        <div class="card-body pt-6">
                            <form class="row g-5 needs-validation" method="POST"
                                action="{{ route('helpdesk.ticket.store') }}" enctype="multipart/form-data" novalidate>
                                @csrf
                                <input type="hidden" name="no_ticket" value="{{ old('no_ticket') }}">
                                <input type="hidden" name="created_by" value="{{ auth()->user()->name }}">
                                <select name="level1" hidden required>
                                    @foreach ($helpdeskRoles as $roleId)
                                        <option value="{{ $roleId }}" {{ old('level1') == $roleId ? 'selected' : '' }}>
                                            {{ $roleId }}
                                        </option>
                                    @endforeach
                                </select>

                                <div class="col-md-6">
                                    <label for="category_id_create" class="form-label fw-bold text-gray-800 fs-7 required">Kategori Permasalahan</label>
                                    <select name="category_id" id="category_id_create"
                                        class="form-select form-select-solid @error('category_id') is-invalid @enderror"
                                        data-control="select2" data-placeholder="Pilih Kategori" required>
                                        <option></option>
                                        @foreach ($categories as $category)
                                            <option value="{{ $category->id }}"
                                                {{ old('category_id') == $category->id ? 'selected' : '' }}>
                                                {{ $category->code ? $category->code . ' - ' : '' }}{{ $category->category_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('category_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-3">
                                    <label for="province_id_create" class="form-label fw-bold text-gray-800 fs-7 required">Nama Propinsi</label>
                                    <select id="province_id_create" data-control="select2" name="province_id"
                                        class="form-select form-select-solid @error('province_id') is-invalid @enderror" required>
                                        <option value="" selected disabled>Pilih Propinsi</option>
                                        @foreach ($provinces as $province)
                                            <option value="{{ $province->id }}"
                                                {{ old('province_id') == $province->id ? 'selected' : '' }}>
                                                {{ $province->no_province }} - {{ $province->province_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('province_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-3">
                                    <label for="city_or_regency_id_create" class="form-label fw-bold text-gray-800 fs-7 required">Nama Kabupaten/Kota</label>
                                    <select id="city_or_regency_id_create" data-control="select2" name="city_or_regency_id"
                                        class="form-select form-select-solid @error('city_or_regency_id') is-invalid @enderror" required>
                                        <option value="" selected disabled>Pilih Kabupaten/Kota</option>
                                    </select>
                                    @error('city_or_regency_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="status_id_create" class="form-label fw-bold text-gray-800 fs-7 required">Status</label>
                                    <select name="status_id" id="status_id_create"
                                        class="form-select form-select-solid @error('status_id') is-invalid @enderror"
                                        data-control="select2" data-placeholder="Pilih Status" required>
                                        <option></option>
                                        @foreach ($statuses as $status)
                                            @if ($status->status_name !== 'Buka Kembali')
                                                <option value="{{ $status->id }}"
                                                    {{ old('status_id') == $status->id ? 'selected' : '' }}>
                                                    {{ $status->status_name }}
                                                </option>
                                            @endif
                                        @endforeach
                                    </select>
                                    @error('status_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-3">
                                    <label for="pic" class="form-label fw-bold text-gray-800 fs-7">PIC</label>
                                    <input type="text" name="pic" value="{{ old('pic') }}"
                                        class="form-control form-control-solid @error('pic') is-invalid @enderror" id="pic"
                                        placeholder="Masukkan nama PIC">
                                    @error('pic')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-3">
                                    <label for="jabatan" class="form-label fw-bold text-gray-800 fs-7">Jabatan</label>
                                    <input type="text" name="jabatan" value="{{ old('jabatan') }}"
                                        class="form-control form-control-solid @error('jabatan') is-invalid @enderror" id="jabatan"
                                        placeholder="Masukkan jabatan">
                                    @error('jabatan')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="priority_id_create" class="form-label fw-bold text-gray-800 fs-7 required">Prioritas</label>
                                    <select name="priority_id" id="priority_id_create"
                                        class="form-select form-select-solid @error('priority_id') is-invalid @enderror"
                                        data-control="select2" data-placeholder="Pilih Prioritas" required>
                                        <option></option>
                                        @foreach ($priorities as $priority)
                                            <option value="{{ $priority->id }}"
                                                {{ old('priority_id') == $priority->id ? 'selected' : '' }}>
                                                {{ $priority->priority_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('priority_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="no_hp" class="form-label fw-bold text-gray-800 fs-7">No. HP / WhatsApp</label>
                                    <input type="number" name="no_hp" value="{{ old('no_hp') }}"
                                        class="form-control form-control-solid @error('no_hp') is-invalid @enderror" id="no_hp"
                                        placeholder="Masukkan nomor HP / WhatsApp">
                                    @error('no_hp')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-12">
                                    <label for="description" class="form-label fw-bold text-gray-800 fs-7">Deskripsi Permasalahan</label>
                                    <textarea name="description" class="form-control form-control-solid @error('description') is-invalid @enderror" id="description"
                                        cols="10" rows="3">{{ old('description') }}</textarea>
                                    @error('description')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-12">
                                    <label class="d-block fw-bold text-gray-800 fs-7 mb-2">Lampiran</label>
                                    <div class="custom-dropzone"
                                        onclick="document.getElementById('attachments_create').click()">
                                        <i class="bi bi-cloud-arrow-up-fill text-primary fs-3x"></i>
                                        <div class="dz-message">
                                            <h4 class="fs-6 fw-bolder text-gray-800 mb-1 mt-3">Letakkan file di sini atau klik untuk mengunggah</h4>
                                            <span class="fs-8 fw-semibold text-muted">Maksimal 5 file lampiran</span>
                                        </div>
                                        <div class="preview" id="preview_create"></div>
                                    </div>
                                    <input type="file" id="attachments_create" name="attachments[]"
                                        class="form-control d-none" multiple>
                                    @error('attachments')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-12 d-flex justify-content-end gap-3 pt-4 border-top">
                                    <button type="button" class="btn btn-light fw-bold px-5" onclick="location.reload()">Batal</button>
                                    <button class="btn btn-primary fw-bold px-6" style="background: #002147; border: none;" type="submit">
                                        <i class="bi bi-check-lg text-warning me-1"></i> Simpan Tiket
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!--end::Post-->
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Province-City Logic for Create Form
        function loadCitiesCreate(provinceId, selectedCityId = null) {
            const citySelect = $('#city_or_regency_id_create');
            if (provinceId) {
                fetch(`/get-cities/${provinceId}`)
                    .then(response => response.json())
                    .then(data => {
                        citySelect.html('<option value="" selected disabled>Pilih Kabupaten/Kota</option>');
                        data.forEach(city => {
                            citySelect.append(`<option value="${city.id}" ${city.id == selectedCityId ? 'selected' : ''}>${city.no_city_or_regency} - ${city.city_or_regency_name}</option>`);
                        });
                        citySelect.trigger('change');
                    });
            } else {
                citySelect.html('<option value="" selected disabled>Pilih Kabupaten/Kota</option>').trigger('change');
            }
        }

        $('#province_id_create').on('change', function() {
            loadCitiesCreate($(this).val());
        });

        // CKEditor for description
        if (document.querySelector('#description')) {
            ClassicEditor.create(document.querySelector('#description')).catch(error => console.error(error));
        }

        // File Upload Preview (Lampiran - Buat Tiket)
        const attachmentInput = document.getElementById('attachments_create');
        const previewContainer = document.getElementById('preview_create');

        if (attachmentInput && previewContainer) {
            attachmentInput.addEventListener('change', function () {
                previewContainer.innerHTML = '';

                const maxFiles = 5;
                const files = Array.from(this.files).slice(0, maxFiles);
                if (files.length === 0) return;

                files.forEach(function (file) {
                    const wrapper = document.createElement('div');
                    wrapper.classList.add('preview-item');

                    if (file.type.startsWith('image/')) {
                        const reader = new FileReader();
                        reader.onload = function (e) {
                            wrapper.innerHTML =
                                '<img src="' + e.target.result + '" class="preview-img" title="' + file.name + '">' +
                                '<span class="preview-name">' + file.name + '</span>';
                        };
                        reader.readAsDataURL(file);
                    } else {
                        const ext = file.name.split('.').pop().toLowerCase();
                        const iconMap = { pdf: '📄', doc: '📝', docx: '📝', xls: '📊', xlsx: '📊', zip: '🗜️', txt: '📃' };
                        const icon = iconMap[ext] || '📁';
                        wrapper.innerHTML =
                            '<div class="preview-icon">' + icon + '</div>' +
                            '<span class="preview-name">' + file.name + '</span>';
                    }

                    previewContainer.appendChild(wrapper);
                });

                if (this.files.length > maxFiles) {
                    const warning = document.createElement('p');
                    warning.className = 'text-warning mt-2 mb-0 fs-7 fw-bold';
                    warning.textContent = 'Hanya ' + maxFiles + ' file pertama yang akan diunggah.';
                    previewContainer.appendChild(warning);
                }
            });
        }
    });
</script>
@endsection
