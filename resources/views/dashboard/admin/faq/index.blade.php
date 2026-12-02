@extends('layouts.dashboard.app')

@section('title')
    Kelola FAQ | SIAK Dukcapil
@endsection

@section('content')
@php
    $requestedTab = request('tab');
    $isQueueTabActive = in_array($requestedTab, ['queue', 'unanswered', 'handovers'], true);
@endphp

<!--begin::Toolbar-->
<div class="toolbar" id="kt_toolbar">
    <div id="kt_toolbar_container" class="container-fluid d-flex flex-stack flex-wrap gap-2">
        <div class="page-title d-flex align-items-center me-3 flex-wrap mb-2 mb-lg-0 lh-1">
            <h1 class="d-flex align-items-center text-dark fw-bolder my-1 fs-3">Kelola FAQ
                <span class="h-20px border-gray-200 border-start ms-3 mx-2"></span>
                <small class="text-muted fs-7 fw-bold my-1 ms-1">Bank Solusi Kendala & Antrean Petugas</small>
            </h1>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="{{ route('admin.faq.export') }}" class="btn btn-sm btn-light-primary fw-bold" title="Ekspor seluruh FAQ ke Excel sesuai format ChatBot-template.xlsx">
                <i class="bi bi-file-earmark-arrow-down me-1"></i> Ekspor Excel
            </a>
            <button type="button" class="btn btn-sm btn-light-success fw-bold" data-bs-toggle="modal" data-bs-target="#modalImportFaq">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i> Impor Excel
            </button>
            <button type="button" class="btn btn-sm btn-primary fw-bold" style="background-color: #002147; border: none;" data-bs-toggle="modal" data-bs-target="#modalAddFaq">
                <i class="bi bi-plus-lg me-1"></i> Tambah FAQ Baru
            </button>
        </div>
    </div>
</div>
<!--end::Toolbar-->

<!--begin::Post-->
<div class="post d-flex flex-column-fluid" id="kt_post">
    <div id="kt_content_container" class="container-fluid">

        @if(session('success'))
            <div class="alert alert-success d-flex align-items-center p-4 mb-5">
                <i class="bi bi-check-circle-fill fs-3 text-success me-3"></i>
                <div class="d-flex flex-column">
                    <span>{{ session('success') }}</span>
                </div>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger d-flex align-items-center p-4 mb-5">
                <i class="bi bi-exclamation-triangle-fill fs-3 text-danger me-3"></i>
                <div class="d-flex flex-column">
                    <span>{{ session('error') }}</span>
                </div>
            </div>
        @endif

        @if(isset($errors) && $errors->any())
            <div class="alert alert-danger d-flex align-items-center p-4 mb-5">
                <i class="bi bi-exclamation-circle-fill fs-3 text-danger me-3"></i>
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Datalist Modul Global untuk Modal Tambah/Edit/Konversi -->
        <datalist id="moduleOptions">
            @foreach($modules as $mod)
                <option value="{{ $mod }}">
            @endforeach
        </datalist>

        <!--begin::Nav Tabs (2 Tab Terpadu: Daftar FAQ Resmi & Antrean/Pengalihan Petugas)-->
        <ul class="nav nav-custom nav-tabs nav-line-tabs nav-line-tabs-2x border-0 fs-6 fw-bold mb-5 gap-3">
            <li class="nav-item">
                <a class="nav-link text-active-primary pb-3 {{ !$isQueueTabActive ? 'active' : '' }} d-flex align-items-center gap-2" data-bs-toggle="tab" href="#tab_faq_templates">
                    <i class="bi bi-journal-check text-primary fs-4"></i>
                    <span>Daftar FAQ Resmi</span>
                    <span class="badge badge-light-primary fw-bolder fs-8 ms-1">{{ $faqs->count() }}</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-active-warning pb-3 {{ $isQueueTabActive ? 'active' : '' }} d-flex align-items-center gap-2" data-bs-toggle="tab" href="#tab_faq_queue">
                    <i class="bi bi-inbox-fill text-warning fs-4"></i>
                    <span>Antrean &amp; Pengalihan Petugas</span>
                    @if($pendingQueueCount > 0)
                        <span class="badge badge-warning text-white fw-bolder fs-8 ms-1" id="badgeTabQueueCount">{{ $pendingQueueCount }}</span>
                    @else
                        <span class="badge badge-light-success fw-bolder fs-8 ms-1" id="badgeTabQueueCount">0</span>
                    @endif
                </a>
            </li>
        </ul>
        <!--end::Nav Tabs-->

        <div class="tab-content" id="faqTabsContent">
            <!-- ==================== TAB 1: DAFTAR FAQ RESMI ==================== -->
            <div class="tab-pane fade {{ !$isQueueTabActive ? 'show active' : '' }}" id="tab_faq_templates" role="tabpanel">
                <div class="card card-flush shadow-sm">
                    <!--begin::Card header-->
                    <div class="card-header align-items-center py-5 gap-3">
                        <div class="card-title flex-wrap gap-4">
                            <div class="d-flex align-items-center gap-2">
                                <span class="fs-7 fw-bold text-gray-700 text-nowrap">Modul:</span>
                                <select id="faqModuleFilter" class="form-select form-select-sm form-select-solid w-150px fs-7">
                                    <option value="">Semua Modul</option>
                                    @foreach($modules as $mod)
                                        <option value="{{ $mod }}">{{ $mod }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="fs-7 fw-bold text-gray-700 text-nowrap">Kategori:</span>
                                <select id="faqCategoryFilter" class="form-select form-select-sm form-select-solid w-225px fs-7">
                                    <option value="">Semua Kategori</option>
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat }}">{{ $cat }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="card-toolbar d-flex align-items-center gap-2 flex-wrap">
                            @php
                                $moduleCounts = $faqs->groupBy(fn($f) => $f->module ?: 'SIAK')->map->count();
                            @endphp
                            @foreach($moduleCounts as $modName => $modTotal)
                                <span class="badge badge-light-primary fs-8 fw-bold px-3 py-2">
                                    Modul {{ $modName }}: {{ $modTotal }} FAQ
                                </span>
                            @endforeach
                        </div>
                    </div>
                    <!--end::Card header-->

                    <!--begin::Card body-->
                    <div class="card-body pt-0">
                        <table id="kt_datatable_faq" class="table table-row-bordered gy-5 align-middle">
                            <thead>
                                <tr class="text-start text-black-400 fw-bolder fs-7 text-uppercase gs-0">
                                    <th class="min-w-100px">ID / Modul</th>
                                    <th class="min-w-220px">Pertanyaan &amp; Variasi</th>
                                    <th class="min-w-220px">Jawaban Chatbot</th>
                                    <th class="min-w-130px">Kategori</th>
                                    <th class="min-w-75px text-center">Status</th>
                                    <th class="min-w-100px text-end pe-3">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="text-black-600 fw-bold fs-7">
                                @foreach($faqs as $faq)
                                    @php
                                        $modLabel = $faq->module ?: 'SIAK';
                                        $catLabel = $faq->category ?: 'Umum';
                                    @endphp
                                    <tr data-module="{{ $modLabel }}" data-category="{{ $catLabel }}">
                                        <td>
                                            <div class="d-flex flex-column align-items-start gap-1">
                                                <span class="badge badge-light-primary font-monospace fw-bolder fs-8 border border-primary border-opacity-25">
                                                    {{ $faq->faq_code ?: ('FAQ-' . str_pad($faq->id, 3, '0', STR_PAD_LEFT)) }}
                                                </span>
                                                <span class="badge badge-light-dark fs-9 fw-bold">
                                                    Modul: {{ $modLabel }}
                                                </span>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="fw-bolder text-dark fs-7">{{ $faq->question }}</div>
                                            @if($faq->variations)
                                                <div class="text-muted fs-9 mt-1">
                                                    <span class="fw-bold text-gray-600">Variasi:</span> {{ Str::limit($faq->variations, 90) }}
                                                </div>
                                            @endif
                                            <div class="d-flex align-items-center flex-wrap gap-2 mt-1">
                                                <span class="text-muted fs-9">
                                                    <i class="bi bi-people-fill text-gray-400 me-1"></i>{{ $faq->audience ?: \App\Models\Faq::DEFAULT_AUDIENCE }}
                                                </span>
                                                @if($faq->keywords)
                                                    <span class="text-muted fs-9">&bull; {{ Str::limit($faq->keywords, 40) }}</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td>
                                            <div class="text-gray-700 fs-8" style="max-height: 48px; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;" title="{{ $faq->answer }}">
                                                {{ Str::limit(strip_tags($faq->answer), 140) }}
                                            </div>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center flex-wrap gap-1">
                                                @if($faq->category_code)
                                                    <span class="badge badge-light-info font-monospace fw-bolder fs-9">{{ $faq->category_code }}</span>
                                                @endif
                                                <span class="badge badge-light-primary fw-bold fs-8">{{ $catLabel }}</span>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <form method="POST" action="{{ route('admin.faq.toggle', $faq->id) }}" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="badge {{ $faq->is_active ? 'badge-success' : 'badge-danger' }} border-0 py-1 px-2 cursor-pointer" title="Klik untuk mengubah status">
                                                    {{ $faq->is_active ? 'Aktif' : 'Nonaktif' }}
                                                </button>
                                            </form>
                                        </td>
                                        <td class="text-end pe-3 text-nowrap">
                                            <button type="button" class="btn btn-icon btn-light-primary btn-sm me-1" onclick="openShowFaqModal({{ json_encode($faq) }})" title="Lihat Detail Solusi FAQ Lengkap">
                                                <i class="bi bi-eye-fill fs-6"></i>
                                            </button>
                                            <button type="button" class="btn btn-icon btn-light-warning btn-sm me-1" onclick="openEditModal({{ json_encode($faq) }})" title="Edit FAQ">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>
                                            <form method="POST" action="{{ route('admin.faq.destroy', $faq->id) }}" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data FAQ ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-icon btn-light-danger btn-sm" title="Hapus FAQ">
                                                    <i class="bi bi-trash-fill"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- ==================== TAB 2 (TERPADU): ANTREAN & PENGALIHAN PETUGAS ==================== -->
            <div class="tab-pane fade {{ $isQueueTabActive ? 'show active' : '' }}" id="tab_faq_queue" role="tabpanel">
                <div class="card card-flush shadow-sm">
                    <div class="card-header pt-5 pb-3">
                        <div class="d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between w-100 gap-3">
                            <div>
                                <h3 class="card-title align-items-start flex-column m-0">
                                    <span class="card-label fw-bolder fs-5 text-dark">Antrean Pertanyaan Baru &amp; Pengalihan ke Petugas</span>
                                    <span class="text-muted mt-2 fw-bold fs-7">
                                        Pusat tindak lanjut percakapan chatbot: pengalihan WhatsApp/Call Center (kode rujukan <code class="fs-8">HO-xxxx</code>) dan pertanyaan baru pengguna yang belum memiliki FAQ resmi.
                                    </span>
                                </h3>
                            </div>
                            <div class="d-flex align-items-center gap-2 flex-wrap shrink-0">
                                <span class="badge badge-light-warning fw-bold fs-8 px-3 py-2">
                                    <i class="bi bi-headset text-warning me-1"></i>
                                    <span id="pendingHandoverCountText">{{ $pendingHandoverCount }}</span> Pengalihan WA Belum
                                </span>
                                <span class="badge badge-light-danger fw-bold fs-8 px-3 py-2">
                                    <i class="bi bi-patch-question-fill text-danger me-1"></i>
                                    <span id="unansweredCountBadgeText">{{ $unansweredCount }}</span> Pertanyaan Baru
                                </span>
                            </div>
                        </div>

                        <!-- Filter & Search Toolbar Terpadu -->
                        <div class="d-flex align-items-center flex-wrap gap-3 pt-4 mt-3 border-top border-gray-200 w-100">
                            <div class="position-relative" style="width: 300px; min-width: 220px;">
                                <i class="bi bi-search position-absolute top-50 translate-middle-y ms-3 text-muted"></i>
                                <input type="text" id="searchUnifiedQueue" class="form-control form-control-sm form-control-solid ps-9 fs-7" placeholder="Cari kode HO-xxxx, pertanyaan, penanya, draf...">
                            </div>
                            <div style="width: 215px;">
                                <select id="filterQueueType" class="form-select form-select-sm form-select-solid fs-7">
                                    <option value="">Semua Jenis Antrean</option>
                                    <option value="handover" {{ $requestedTab === 'handovers' ? 'selected' : '' }}>Pengalihan ke Petugas (WA)</option>
                                    <option value="unanswered" {{ $requestedTab === 'unanswered' ? 'selected' : '' }}>Pertanyaan Baru (Belum FAQ)</option>
                                </select>
                            </div>
                            <div style="width: 190px;">
                                <select id="filterQueueStatus" class="form-select form-select-sm form-select-solid fs-7">
                                    <option value="">Semua Status</option>
                                    <option value="belum">Belum Selesai / Menunggu</option>
                                    <option value="selesai">Selesai</option>
                                </select>
                            </div>
                            <button type="button" id="btnResetQueueFilter" class="btn btn-sm btn-light fs-8 text-nowrap" style="display: none;">
                                <i class="bi bi-arrow-counterclockwise me-1"></i> Reset Filter
                            </button>
                            <div class="text-muted fs-8 ms-auto" id="queueFilterStatusText"></div>
                        </div>
                    </div>

                    <div class="card-body pt-2">
                        <div class="table-responsive">
                            <table class="table align-middle table-row-dashed fs-7 gy-4" id="tableUnifiedQueue">
                                <thead>
                                    <tr class="text-start text-muted fw-bolder fs-8 text-uppercase gs-0">
                                        <th class="min-w-150px">Jenis &amp; Kode</th>
                                        <th class="min-w-140px">Waktu &amp; Penanya</th>
                                        <th class="min-w-300px">Pertanyaan &amp; Percakapan / Draf</th>
                                        <th class="min-w-100px text-center">Status</th>
                                        <th class="text-end min-w-170px pe-3 text-nowrap">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="text-gray-700 fw-semibold" id="tbodyUnifiedQueue">
                                    @forelse($queueItems as $qItem)
                                        <tr @if($qItem->type === 'handover') id="row-handover-{{ $qItem->id }}" @endif
                                            class="queue-row"
                                            data-id="{{ $qItem->id }}"
                                            data-type="{{ $qItem->type }}"
                                            data-status="{{ $qItem->status }}"
                                            data-ref="{{ strtolower((string) $qItem->reference_code) }}"
                                            data-question="{{ strtolower(e($qItem->question)) }}"
                                            data-draft="{{ strtolower(e((string) $qItem->draft_answer)) }}"
                                            data-user="{{ strtolower(e($qItem->all_users)) }}">
                                            <!-- JENIS & KODE -->
                                            <td>
                                                @if($qItem->type === 'handover')
                                                    <div class="d-flex flex-column align-items-start gap-1">
                                                        <span class="badge badge-light-warning text-warning fw-bold fs-9">
                                                            <i class="bi bi-headset text-warning me-1"></i>Pengalihan Petugas
                                                        </span>
                                                        <span class="badge badge-light-primary fw-bolder font-monospace fs-8 border border-primary border-opacity-25">
                                                            {{ $qItem->reference_code }}
                                                        </span>
                                                    </div>
                                                @else
                                                    <div class="d-flex flex-column align-items-start gap-1">
                                                        <span class="badge badge-light-danger text-danger fw-bold fs-9">
                                                            <i class="bi bi-patch-question-fill text-danger me-1"></i>Pertanyaan Baru
                                                        </span>
                                                        <span class="badge badge-light-secondary text-dark fw-bolder fs-9">
                                                            {{ $qItem->occurrence_count }}x ditanyakan
                                                        </span>
                                                    </div>
                                                @endif
                                            </td>

                                            <!-- WAKTU & PENANYA -->
                                            <td>
                                                <div class="text-gray-800 fw-bold fs-8">
                                                    {{ $qItem->timestamp ? $qItem->timestamp->format('d/m/Y H:i') : '-' }}
                                                </div>
                                                <div class="text-muted fs-9">
                                                    {{ $qItem->timestamp ? $qItem->timestamp->diffForHumans() : '' }}
                                                </div>
                                                <div class="text-muted fs-9 mt-1 d-flex align-items-center gap-1">
                                                    <i class="bi bi-person-circle text-primary fs-9"></i>
                                                    <span class="text-gray-700 fw-semibold">{{ $qItem->user_name }}</span>
                                                    @if($qItem->extra_users_count > 0)
                                                        <span class="badge badge-light-secondary fs-9 py-0 px-1" title="{{ $qItem->all_users }}">+{{ $qItem->extra_users_count }}</span>
                                                    @endif
                                                </div>
                                            </td>

                                            <!-- PERTANYAAN & DETAIL -->
                                            <td>
                                                <div class="fw-bold text-gray-900 fs-7 mb-1 text-break">
                                                    {{ $qItem->question }}
                                                </div>
                                                @if($qItem->type === 'handover')
                                                    <div>
                                                        <a href="javascript:void(0)" class="text-primary fw-bold fs-9 d-inline-flex align-items-center text-hover-primary btn-open-handover-conversation"
                                                           data-id="{{ $qItem->id }}"
                                                           data-ref="{{ $qItem->reference_code }}">
                                                            <i class="bi bi-caret-right-fill fs-9 me-1 text-primary"></i>
                                                            Lihat percakapan ({{ $qItem->message_count }} pesan)
                                                        </a>
                                                    </div>
                                                @else
                                                    @if($qItem->draft_answer)
                                                        <div class="text-muted fs-8 mb-1 text-truncate" style="max-width: 440px;" title="{{ $qItem->draft_answer }}">
                                                            Draf AI: {{ Str::limit($qItem->draft_answer, 110) }}
                                                        </div>
                                                    @endif
                                                    <div>
                                                        <a href="javascript:void(0)" class="text-primary fw-bold fs-9 d-inline-flex align-items-center text-hover-primary"
                                                           onclick="openShowUnansweredModal({{ json_encode($qItem->raw) }})">
                                                            <i class="bi bi-eye-fill fs-9 me-1 text-primary"></i>
                                                            Lihat detail &amp; draf solusi AI
                                                        </a>
                                                    </div>
                                                @endif
                                            </td>

                                            <!-- STATUS -->
                                            <td class="text-center status-col">
                                                @if($qItem->type === 'handover')
                                                    @if($qItem->status === 'belum')
                                                        <span class="badge badge-light-warning text-warning fw-bolder px-3 py-1 fs-9 rounded-pill">belum</span>
                                                    @else
                                                        <span class="badge badge-light-success text-success fw-bolder px-3 py-1 fs-9 rounded-pill">selesai</span>
                                                    @endif
                                                @else
                                                    <span class="badge badge-light-danger text-danger fw-bolder px-3 py-1 fs-9 rounded-pill">menunggu FAQ</span>
                                                @endif
                                            </td>

                                            <!-- AKSI -->
                                            <td class="text-end pe-3 text-nowrap">
                                                @if($qItem->type === 'handover')
                                                    <button type="button" class="btn btn-sm btn-light border px-3 py-1.5 fs-9 fw-bold btn-toggle-handover"
                                                            data-id="{{ $qItem->id }}"
                                                            data-status="{{ $qItem->status }}">
                                                        {{ $qItem->status === 'belum' ? 'Tandai selesai' : 'Buka kembali' }}
                                                    </button>
                                                @else
                                                    <div class="d-inline-flex align-items-center justify-content-end gap-2">
                                                        <button type="button" class="btn btn-sm btn-light-success fw-bold fs-9 d-inline-flex align-items-center gap-1 py-1.5 px-3"
                                                                onclick="openConvertModal({{ json_encode($qItem->raw) }})">
                                                            <i class="bi bi-plus-circle fs-8"></i>
                                                            <span>Jadikan FAQ</span>
                                                        </button>
                                                        <form action="{{ route('admin.faq.delete_unanswered', $qItem->id) }}" method="POST" class="d-inline m-0 p-0" onsubmit="return confirm('Hapus pertanyaan ini dari antrean?');">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-sm btn-icon btn-light-danger" title="Hapus dari antrean" style="width: 30px; height: 30px;">
                                                                <i class="bi bi-trash fs-7"></i>
                                                            </button>
                                                        </form>
                                                    </div>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr id="emptyUnifiedQueueRow">
                                            <td colspan="5" class="text-center py-12 text-muted">
                                                <i class="bi bi-patch-check-fill text-success fs-2x mb-3 d-block"></i>
                                                <div class="fw-bolder fs-5 text-dark">Belum Ada Antrean atau Pengalihan Petugas</div>
                                                <div class="text-muted fs-7 mt-1">Pertanyaan baru dan permintaan pengalihan WhatsApp dari chatbot akan otomatis muncul di sini.</div>
                                            </td>
                                        </tr>
                                    @endforelse
                                    <tr id="noMatchUnifiedQueueRow" style="display: none;">
                                        <td colspan="5" class="text-center py-8 text-muted fs-7">
                                            <i class="bi bi-search fs-2 d-block mb-2 text-muted"></i>
                                            Tidak ditemukan data yang cocok dengan filter pencarian.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination Footer Tab 2 -->
                        <div class="d-flex flex-column flex-md-row align-items-center justify-content-between pt-4 border-top gap-3" id="queuePaginationWrapper">
                            <div class="text-muted fs-8" id="queuePaginationInfo">
                                Menampilkan {{ $queueItems->count() }} data
                            </div>
                            <ul class="pagination pagination-sm m-0" id="queuePaginationNav">
                                <!-- Dynamic Pagination buttons -->
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!--end::Post-->

<!--begin::Modal Add FAQ-->
<div class="modal fade" id="modalAddFaq" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-950px" style="max-width: 950px;">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.faq.store') }}">
                @csrf
                <div class="modal-header" style="background:#002147; color:#fff;">
                    <h5 class="modal-title text-white"><i class="bi bi-plus-circle me-2 text-warning"></i>Tambah FAQ Baru</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-6">
                    @include('dashboard.admin.faq.partials.form-fields', ['p' => 'add', 'rows' => 8])

                    <div class="form-check form-switch form-check-custom form-check-solid">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="addIsActive" checked />
                        <label class="form-check-label fw-bold fs-7" for="addIsActive">
                            Aktifkan langsung di Chat Assistant
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light fw-bold" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary fw-bold" style="background:#002147; border:none;">Simpan FAQ</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!--end::Modal Add FAQ-->

<!--begin::Modal Convert Unanswered to FAQ-->
<div class="modal fade" id="modalConvertUnanswered" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-950px" style="max-width: 950px;">
        <div class="modal-content">
            <form action="{{ route('admin.faq.convert') }}" method="POST">
                @csrf
                <input type="hidden" name="unanswered_id" id="convertUnansweredId" />
                <input type="hidden" name="return_tab" value="queue" />
                <div class="modal-header" style="background:#002147; color:#fff;">
                    <h5 class="modal-title text-white"><i class="bi bi-magic me-2 text-warning"></i>Jadikan FAQ Resmi</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-6">
                    <div class="alert alert-light-primary p-3 mb-4 fs-8">
                        <i class="bi bi-info-circle-fill text-primary me-1"></i>
                        Pertanyaan pengguna dan draf solusi telah disiapkan di bawah. Pilih <strong>Modul</strong> dan <strong>Kategori</strong> serta sempurnakan jawaban sebelum diterbitkan sebagai FAQ resmi.
                    </div>

                    @include('dashboard.admin.faq.partials.form-fields', ['p' => 'convert', 'rows' => 8])
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light fw-bold" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success fw-bold">
                        <i class="bi bi-check-circle me-1"></i> Simpan Sebagai FAQ Resmi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<!--end::Modal Convert Unanswered to FAQ-->

<!--begin::Modal Edit FAQ-->
<div class="modal fade" id="modalEditFaq" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-950px" style="max-width: 950px;">
        <div class="modal-content">
            <form id="editFaqForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header" style="background:#002147; color:#fff;">
                    <h5 class="modal-title text-white"><i class="bi bi-pencil-square me-2 text-warning"></i>Edit FAQ</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-6">
                    @include('dashboard.admin.faq.partials.form-fields', ['p' => 'edit', 'rows' => 10])

                    <div class="form-check form-switch form-check-custom form-check-solid">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editIsActive" />
                        <label class="form-check-label fw-bold fs-7" for="editIsActive">
                            Aktifkan di Chat Assistant
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light fw-bold" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary fw-bold" style="background:#002147; border:none;">Perbarui FAQ</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!--end::Modal Edit FAQ-->

<!--begin::Modal Import Excel (Format ChatBot-template.xlsx)-->
<div class="modal fade" id="modalImportFaq" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.faq.import') }}" enctype="multipart/form-data">
                @csrf
                <div class="modal-header" style="background:#002147; color:#fff;">
                    <h5 class="modal-title text-white"><i class="bi bi-file-earmark-excel me-2 text-warning fs-4"></i>Impor FAQ dari Excel (Format ChatBot-template.xlsx)</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-6">
                    <div class="alert alert-light-primary p-4 mb-5 border border-primary border-opacity-25 rounded-3">
                        <div class="fw-bold fs-7 text-primary mb-2 d-flex align-items-center gap-2">
                            <i class="bi bi-info-circle-fill text-primary fs-5"></i>
                            <span>Struktur Workbook Resmi (<code>ChatBot-template.xlsx</code>)</span>
                        </div>
                        <ul class="fs-8 text-gray-700 mb-3 ps-4">
                            <li><strong>Setiap Sheet = 1 Modul</strong> (contoh: sheet <code>IKD</code> dan sheet <code>SIAK</code>).</li>
                            <li>Header terletak pada <strong>Baris ke-2 mulai Kolom B sampai Kolom H</strong> (Baris 1 kosong).</li>
                            <li><strong>Kolom ID</strong>: jika diisi kode yang sudah ada (misal <code>IKD-001</code>) maka FAQ diperbarui; jika dikosongkan maka dibuatkan ID otomatis per modul (<code>IKD-xxx</code> / <code>SIAK-xxx</code>).</li>
                        </ul>
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm text-center fs-8 mb-0 bg-white">
                                <thead class="fw-bold text-dark" style="background-color: #d9ffff;">
                                    <tr>
                                        <th class="py-2">Kolom B</th>
                                        <th class="py-2">Kolom C</th>
                                        <th class="py-2">Kolom D</th>
                                        <th class="py-2">Kolom E</th>
                                        <th class="py-2">Kolom F</th>
                                        <th class="py-2">Kolom G</th>
                                        <th class="py-2">Kolom H</th>
                                    </tr>
                                    <tr class="text-primary">
                                        <th>ID</th>
                                        <th>Kode Singkatan</th>
                                        <th>Kategori</th>
                                        <th>Pengguna Chatbot</th>
                                        <th>Pertanyaan Utama</th>
                                        <th>Variasi Pertanyaan</th>
                                        <th>Jawaban Chatbot</th>
                                    </tr>
                                </thead>
                                <tbody class="text-gray-700">
                                    <tr>
                                        <td class="font-monospace fw-bold">IKD-001</td>
                                        <td class="font-monospace">IKD</td>
                                        <td><span class="badge badge-light-primary">IKD</span></td>
                                        <td>ADB/Pegawai Dukcapil</td>
                                        <td class="text-start">Apa yang perlu saya jelaskan kepada pemohon tentang IKD?</td>
                                        <td class="text-start">definisi IKD; KTP digital itu apa</td>
                                        <td class="text-start">Jelaskan bahwa IKD adalah representasi digital...</td>
                                    </tr>
                                    <tr>
                                        <td class="font-monospace fw-bold">SIAK-001</td>
                                        <td class="font-monospace">AST</td>
                                        <td><span class="badge badge-light-info">Aplikasi SIAK Terpusat</span></td>
                                        <td>ADB/Pegawai Dukcapil</td>
                                        <td class="text-start">Kenapa saya tidak bisa login ke SIAK?</td>
                                        <td class="text-start">Tidak bisa masuk; login gagal</td>
                                        <td class="text-start">Pastikan akun benar dan jaringan tersedia...</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-3 fs-9 text-muted">
                            <strong>Daftar Kode Singkatan Resmi:</strong>
                            @foreach($categoryMap as $cCode => $cLabel)
                                <span class="badge badge-light border text-gray-700 me-1 mb-1"><code>{{ $cCode }}</code> = {{ $cLabel }}</span>
                            @endforeach
                        </div>
                    </div>

                    <div class="mb-5">
                        <label class="required form-label fw-bold fs-7">Pilih Berkas Excel / CSV:</label>
                        <input type="file" name="file" class="form-control form-control-solid fs-7" accept=".xlsx,.xls,.csv" required />
                        <small class="text-muted fs-9 mt-1 d-block">Mendukung Microsoft Excel (<code>.xlsx</code>, <code>.xls</code>) sesuai format <code>ChatBot-template.xlsx</code> dan CSV (<code>.csv</code>).</small>
                    </div>

                    <div class="card bg-light-secondary border border-gray-200 p-4 rounded-3">
                        <div class="fw-bold fs-8 text-dark mb-2 d-flex align-items-center gap-1">
                            <i class="bi bi-cloud-arrow-down-fill text-success fs-5"></i> Unduh Template atau Ekspor Data Saat Ini:
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <a href="{{ route('admin.faq.template') }}" class="btn btn-sm btn-success fw-bold">
                                <i class="bi bi-file-earmark-excel-fill me-1"></i> Unduh Template Kosong (ChatBot-template.xlsx)
                            </a>
                            <a href="{{ route('admin.faq.export') }}" class="btn btn-sm btn-light-primary fw-bold">
                                <i class="bi bi-file-earmark-arrow-down-fill me-1"></i> Ekspor Seluruh FAQ (.xlsx)
                            </a>
                        </div>
                        <small class="text-muted fs-9 mt-2 d-block">
                            *Template kosong otomatis memakai nomor ID berikutnya yang masih tersedia pada masing-masing modul agar tidak menimpa data yang ada.
                        </small>
                    </div>
                </div>
                <div class="modal-footer py-3">
                    <button type="button" class="btn btn-light fw-bold btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success fw-bold btn-sm">
                        <i class="bi bi-upload me-1"></i> Unggah &amp; Impor Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==================== MODAL: SHOW DETAIL FAQ RESMI ==================== -->
<div class="modal fade" id="modalShowFaqDetail" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-900px" style="max-width: 900px;">
        <div class="modal-content border-0 shadow">
            <div class="modal-header py-4 px-6" style="background-color: #002147;">
                <h3 class="modal-title text-white fw-bolder d-flex align-items-center gap-2">
                    <i class="bi bi-file-earmark-text-fill text-warning fs-3"></i> Detail Solusi FAQ Resmi
                </h3>
                <div class="btn btn-icon btn-sm btn-active-light-primary text-white" data-bs-dismiss="modal">
                    <i class="bi bi-x fs-2"></i>
                </div>
            </div>

            <div class="modal-body p-6">
                <!-- Question Card -->
                <div class="card bg-light-primary border border-primary border-opacity-25 rounded p-4 mb-4">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="badge badge-primary font-monospace fw-bolder fs-8" id="showFaqCodeBadge">SIAK-001</span>
                            <span class="badge badge-dark fw-bold fs-8" id="showFaqModuleBadge">Modul: SIAK</span>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="badge badge-light-primary fw-bolder fs-8" id="showFaqCategoryBadge"></span>
                            <span class="badge fs-8 fw-bold" id="showFaqStatusBadge"></span>
                        </div>
                    </div>
                    <div class="fw-bolder text-dark fs-5 mb-2" id="showFaqQuestion"></div>
                    <div id="showFaqVariationsWrapper" class="d-none pt-2 border-top border-primary border-opacity-10">
                        <span class="fs-8 fw-bold text-uppercase text-muted d-block mb-1">Variasi Pertanyaan:</span>
                        <div id="showFaqVariations" class="d-flex flex-wrap gap-1"></div>
                    </div>
                </div>

                <!-- Solution Card -->
                <div class="card border border-gray-200 rounded p-4 mb-4 bg-white shadow-xs">
                    <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-2">
                        <span class="fs-8 fw-bold text-uppercase text-dark d-flex align-items-center gap-1">
                            <i class="bi bi-patch-check-fill text-success fs-6"></i> Jawaban Chatbot Terverifikasi:
                        </span>
                        <span class="badge badge-success fs-9 fw-bold">● Terverifikasi Kedinasan</span>
                    </div>
                    <div class="text-gray-800 fs-7 lh-base" id="showFaqAnswer" style="white-space: pre-wrap; word-break: break-word;"></div>
                </div>

                <!-- Meta Info Grid -->
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="card border border-gray-200 rounded p-3 h-100 bg-light" style="background: #f8fafc;">
                            <span class="fs-8 fw-bold text-uppercase text-muted d-block mb-2">
                                <i class="bi bi-people-fill text-primary me-1"></i> Pengguna Chatbot &amp; Kata Kunci:
                            </span>
                            <div class="fs-8 text-dark fw-bold mb-2" id="showFaqAudience">ADB/Pegawai Dukcapil</div>
                            <div id="showFaqKeywords" class="d-flex flex-wrap gap-1"></div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="card border border-gray-200 rounded p-3 h-100 bg-light" style="background: #f8fafc;">
                            <span class="fs-8 fw-bold text-uppercase text-muted d-block mb-2">
                                <i class="bi bi-clock-history text-primary me-1"></i> Riwayat Pencatatan:
                            </span>
                            <div class="fs-8 text-gray-700 d-flex flex-column gap-1">
                                <div>Dibuat Pada: <strong id="showFaqCreatedAt">-</strong></div>
                                <div>Dibuat Oleh: <strong id="showFaqCreatedBy">-</strong></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer py-3 px-6 bg-light d-flex justify-content-between">
                <button type="button" class="btn btn-warning btn-sm fw-bold" id="btnEditFromShowModal">
                    <i class="bi bi-pencil-square me-1"></i> Edit FAQ Ini
                </button>
                <button type="button" class="btn btn-light btn-sm fw-bold" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- ==================== MODAL: SHOW DETAIL PERTANYAAN BARU ==================== -->
<div class="modal fade" id="modalShowUnansweredDetail" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-900px" style="max-width: 900px;">
        <div class="modal-content border-0 shadow">
            <div class="modal-header py-4 px-6" style="background-color: #002147;">
                <h3 class="modal-title text-white fw-bolder d-flex align-items-center gap-2">
                    <i class="bi bi-chat-square-text-fill text-warning fs-3"></i> Detail Pertanyaan Baru &amp; Draf Solusi AI
                </h3>
                <div class="btn btn-icon btn-sm btn-active-light-primary text-white" data-bs-dismiss="modal">
                    <i class="bi bi-x fs-2"></i>
                </div>
            </div>

            <div class="modal-body p-6">
                <!-- Question Card -->
                <div class="card bg-light-danger border border-danger border-opacity-25 rounded p-4 mb-4">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                        <span class="fs-8 fw-bold text-uppercase text-danger">Pertanyaan Pengguna:</span>
                        <span class="badge badge-danger fw-bolder fs-8" id="showUnansweredFreqBadge"></span>
                    </div>
                    <div class="fw-bolder text-dark fs-5" id="showUnansweredQuestion"></div>
                </div>

                <!-- AI Draft Solution Card -->
                <div class="card border border-gray-200 rounded p-4 mb-4 bg-white shadow-xs">
                    <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-2">
                        <span class="fs-8 fw-bold text-uppercase text-dark d-flex align-items-center gap-1">
                            <i class="bi bi-robot text-info fs-6"></i> Draf Solusi Sistem (AI Gemini):
                        </span>
                        <span class="badge badge-light-info fs-9 fw-bold">Dihasilkan Otomatis oleh AI</span>
                    </div>
                    <div class="text-gray-800 fs-7 lh-base" id="showUnansweredDraft" style="white-space: pre-wrap; word-break: break-word;"></div>
                </div>

                <!-- User Penanya and Time -->
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="card border border-gray-200 rounded p-3 h-100 bg-light" style="background: #f8fafc;">
                            <span class="fs-8 fw-bold text-uppercase text-muted d-block mb-2">
                                <i class="bi bi-person-circle text-primary me-1"></i> User yang Bertanya:
                            </span>
                            <div id="showUnansweredUser" class="d-flex align-items-center gap-2"></div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="card border border-gray-200 rounded p-3 h-100 bg-light" style="background: #f8fafc;">
                            <span class="fs-8 fw-bold text-uppercase text-muted d-block mb-2">
                                <i class="bi bi-clock-history text-primary me-1"></i> Terakhir Ditanyakan:
                            </span>
                            <div class="fs-8 text-gray-700">
                                <strong id="showUnansweredTime">-</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer py-3 px-6 bg-light d-flex justify-content-between">
                <button type="button" class="btn btn-success btn-sm fw-bold" id="btnConvertFromShowModal">
                    <i class="bi bi-plus-circle me-1"></i> Jadikan FAQ Resmi Sekarang
                </button>
                <button type="button" class="btn btn-light btn-sm fw-bold" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
<!--end::Modal Show Detail-->

<!-- ==================== MODAL LIHAT PERCAKAPAN HANDOVER ==================== -->
<div class="modal fade" id="modalHandoverChat" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header py-4 px-6 border-bottom bg-light-primary">
                <div>
                    <h3 class="modal-title fw-bolder text-gray-900 fs-5 mb-1">
                        Percakapan Lengkap
                        <span class="badge badge-primary font-monospace fs-8 ms-2" id="chatModalRefCode">HO-xxxx</span>
                    </h3>
                    <div class="text-muted fs-8">
                        <span id="chatModalUserName">Pengguna</span> &bull; Waktu Pengalihan: <span id="chatModalTime">-</span>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-icon btn-light" data-bs-dismiss="modal">
                    <i class="bi bi-x fs-2"></i>
                </button>
            </div>
            <div class="modal-body p-5" style="max-height: 480px; overflow-y: auto; background-color: #f9f9fc;">
                <div id="chatModalLoading" class="text-center py-10">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Memuat percakapan...</span>
                    </div>
                    <div class="text-gray-500 fs-8 mt-2">Memuat rekaman percakapan...</div>
                </div>
                <div id="chatModalMessages" class="d-flex flex-column gap-3 d-none">
                </div>
            </div>
            <div class="modal-footer py-3 px-6 bg-light d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted fs-8">ID Sesi: <code class="font-monospace" id="chatModalSessionId">sess_xxx</code></span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-light fs-8 fw-bold" data-bs-dismiss="modal">Tutup</button>
                    <button type="button" class="btn btn-sm btn-success fs-8 fw-bold" id="btnModalToggleStatus" data-id="" data-status="">
                        Tandai Selesai
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
<!--end::Modal Handover Chat-->
@endsection

@section('scripts')
<script>
    const FAQ_NEXT_CODES = @json($nextCodes);
    const FAQ_CATEGORY_MAP = @json($categoryMap);
    const FAQ_UNANSWERED_COUNT = {{ (int) $unansweredCount }};
    let currentHandoverPendingCount = {{ (int) $pendingHandoverCount }};

    // ==========================================
    // FORM HELPERS FOR MODALS (Add / Edit / Convert)
    // ==========================================
    function normalizeModuleName(val) {
        const cleaned = (val || '').toString().trim().toUpperCase().replace(/[^A-Z0-9]+/g, '');
        return cleaned || 'SIAK';
    }

    function predictNextCodeForModule(mod) {
        const normalized = normalizeModuleName(mod);
        return FAQ_NEXT_CODES[normalized] || (normalized + '-001');
    }

    function syncCategoryHidden(prefix) {
        const selectEl = document.getElementById(prefix + 'CategoryCode');
        const hiddenEl = document.getElementById(prefix + 'Category');
        if (!selectEl || !hiddenEl) return;
        const opt = selectEl.options[selectEl.selectedIndex];
        hiddenEl.value = opt ? (opt.getAttribute('data-name') || opt.textContent.trim()) : 'Umum';
    }

    function setFormCategory(prefix, code, name) {
        const selectEl = document.getElementById(prefix + 'CategoryCode');
        const hiddenEl = document.getElementById(prefix + 'Category');
        if (!selectEl) return;

        // Bersihkan opsi kustom sementara
        Array.from(selectEl.options).forEach(o => {
            if (o.getAttribute('data-custom') === '1') o.remove();
        });

        const upperCode = (code || '').trim().toUpperCase();
        const targetName = (name || '').trim();
        let matched = false;

        if (upperCode) {
            for (const opt of selectEl.options) {
                if (opt.value.toUpperCase() === upperCode) {
                    opt.selected = true;
                    matched = true;
                    break;
                }
            }
        }

        if (!matched && targetName) {
            for (const opt of selectEl.options) {
                if ((opt.getAttribute('data-name') || '').toLowerCase() === targetName.toLowerCase()) {
                    opt.selected = true;
                    matched = true;
                    break;
                }
            }
        }

        if (!matched && (upperCode || targetName)) {
            const customOpt = document.createElement('option');
            customOpt.value = upperCode || '';
            customOpt.setAttribute('data-name', targetName || upperCode || 'Umum');
            customOpt.setAttribute('data-custom', '1');
            customOpt.textContent = upperCode ? `${upperCode} — ${targetName || upperCode}` : targetName;
            selectEl.appendChild(customOpt);
            customOpt.selected = true;
        }

        if (hiddenEl) {
            syncCategoryHidden(prefix);
        }
    }

    function bindModalFormEvents(prefix, isEditMode = false) {
        const modInput = document.getElementById(prefix + 'Module');
        const codePreview = document.getElementById(prefix + 'CodePreview');
        const catSelect = document.getElementById(prefix + 'CategoryCode');

        if (catSelect) {
            catSelect.addEventListener('change', () => syncCategoryHidden(prefix));
            syncCategoryHidden(prefix);
        }

        if (modInput && codePreview && !isEditMode) {
            modInput.addEventListener('input', function() {
                codePreview.value = predictNextCodeForModule(this.value);
            });
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        bindModalFormEvents('add', false);
        bindModalFormEvents('convert', false);
        bindModalFormEvents('edit', true);

        // Siapkan default Modal Tambah FAQ saat dibuka
        const addModalEl = document.getElementById('modalAddFaq');
        if (addModalEl) {
            addModalEl.addEventListener('show.bs.modal', function() {
                const modFilter = document.getElementById('faqModuleFilter');
                const activeMod = (modFilter && modFilter.value) ? modFilter.value : 'SIAK';
                const addMod = document.getElementById('addModule');
                const addPreview = document.getElementById('addCodePreview');
                if (addMod && !addMod.value.trim()) {
                    addMod.value = activeMod;
                }
                if (addMod && addPreview) {
                    addPreview.value = predictNextCodeForModule(addMod.value);
                }
                if (activeMod === 'IKD') {
                    setFormCategory('add', 'IKD', 'IKD');
                }
                syncCategoryHidden('add');
            });
        }

        const editMod = document.getElementById('editModule');
        const editPreview = document.getElementById('editCodePreview');
        if (editMod && editPreview) {
            editMod.addEventListener('input', function() {
                const origMod = this.getAttribute('data-original-module') || '';
                const origCode = this.getAttribute('data-original-code') || '';
                const currentMod = normalizeModuleName(this.value);
                if (origCode && origMod === currentMod) {
                    editPreview.value = origCode;
                } else {
                    editPreview.value = predictNextCodeForModule(currentMod) + ' (baru)';
                }
            });
        }
    });

    // ==========================================
    // TAB 1: DATATABLE & FILTER MODUL / KATEGORI
    // ==========================================
    $(document).ready(function() {
        $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
            if (settings.nTable.id !== 'kt_datatable_faq') {
                return true;
            }
            const selectedMod = $('#faqModuleFilter').val();
            const selectedCat = $('#faqCategoryFilter').val();
            const rowNode = settings.aoData[dataIndex] ? settings.aoData[dataIndex].nTr : null;
            if (!rowNode) return true;

            const rowMod = rowNode.getAttribute('data-module') || '';
            const rowCat = rowNode.getAttribute('data-category') || '';

            if (selectedMod && rowMod !== selectedMod) return false;
            if (selectedCat && rowCat !== selectedCat) return false;
            return true;
        });

        var tableFaq = $("#kt_datatable_faq").DataTable({
            "language": {
                "lengthMenu": "Show _MENU_",
                "emptyTable": "Tidak ada data FAQ yang ditampilkan."
            },
            "dom": "<'row'" +
                "<'col-sm-6 d-flex align-items-center justify-content-start'l>" +
                "<'col-sm-6 d-flex align-items-center justify-content-end'f>" +
                ">" +
                "<'table-responsive'tr>" +
                "<'row'" +
                "<'col-sm-12 col-md-5 d-flex align-items-center justify-content-center justify-content-md-start'i>" +
                "<'col-sm-12 col-md-7 d-flex align-items-center justify-content-center justify-content-md-end'p>" +
                ">",
            "pageLength": 10,
            "lengthMenu": [5, 10, 25, 50, 100],
            "order": [],
            "columnDefs": [
                { targets: [5], orderable: false }
            ]
        });

        $('#faqModuleFilter, #faqCategoryFilter').on('change', function() {
            tableFaq.draw();
        });
    });

    function openEditModal(faq) {
        document.getElementById('editFaqForm').action = "/admin/faqs/" + faq.id;
        const modName = normalizeModuleName(faq.module || 'SIAK');
        const faqCode = faq.faq_code || 'Otomatis';

        const editMod = document.getElementById('editModule');
        editMod.value = modName;
        editMod.setAttribute('data-original-module', modName);
        editMod.setAttribute('data-original-code', faq.faq_code || '');

        document.getElementById('editCodePreview').value = faqCode;
        setFormCategory('edit', faq.category_code, faq.category || 'Umum');
        document.getElementById('editAudience').value = faq.audience || '{{ \App\Models\Faq::DEFAULT_AUDIENCE }}';
        document.getElementById('editQuestion').value = faq.question || '';
        document.getElementById('editVariations').value = faq.variations || '';
        document.getElementById('editAnswer').value = faq.answer || '';
        document.getElementById('editKeywords').value = faq.keywords || '';
        document.getElementById('editIsActive').checked = !!faq.is_active;

        const modalEl = document.getElementById('modalEditFaq');
        (bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl)).show();
    }

    function openConvertModal(item) {
        document.getElementById('convertUnansweredId').value = item.id;
        const lowerQ = (item.question || '').toLowerCase();
        const isIkd = lowerQ.includes('ikd') || lowerQ.includes('identitas kependudukan digital');
        const defaultMod = isIkd ? 'IKD' : 'SIAK';

        document.getElementById('convertModule').value = defaultMod;
        document.getElementById('convertCodePreview').value = predictNextCodeForModule(defaultMod);
        setFormCategory('convert', isIkd ? 'IKD' : 'AST', isIkd ? 'IKD' : 'Aplikasi SIAK Terpusat');
        document.getElementById('convertAudience').value = '{{ \App\Models\Faq::DEFAULT_AUDIENCE }}';
        document.getElementById('convertQuestion').value = item.question || '';
        document.getElementById('convertVariations').value = '';
        document.getElementById('convertAnswer').value = item.ai_draft_answer || '';
        document.getElementById('convertKeywords').value = '';

        const modalEl = document.getElementById('modalConvertUnanswered');
        (bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl)).show();
    }

    // ==========================================
    // SHOW DETAIL FAQ RESMI (TAB 1)
    // ==========================================
    let currentFaqForEdit = null;
    function openShowFaqModal(faq) {
        currentFaqForEdit = faq;
        document.getElementById('showFaqCodeBadge').textContent = faq.faq_code || ('FAQ-' + String(faq.id).padStart(3, '0'));
        document.getElementById('showFaqModuleBadge').textContent = 'Modul: ' + (faq.module || 'SIAK');
        document.getElementById('showFaqQuestion').textContent = faq.question || '-';
        document.getElementById('showFaqAnswer').innerHTML = formatFaqTextToHtml(faq.answer);

        const catPrefix = faq.category_code ? `[${faq.category_code}] ` : '';
        document.getElementById('showFaqCategoryBadge').textContent = catPrefix + (faq.category || 'Umum');
        document.getElementById('showFaqAudience').textContent = faq.audience || '{{ \App\Models\Faq::DEFAULT_AUDIENCE }}';

        // Variasi Pertanyaan
        const varWrap = document.getElementById('showFaqVariationsWrapper');
        const varContainer = document.getElementById('showFaqVariations');
        if (faq.variations && faq.variations.trim() !== '') {
            const vars = faq.variations.split(/[;\r\n]+/).map(s => s.trim()).filter(Boolean);
            if (vars.length > 0) {
                varContainer.innerHTML = vars.map(v => `<span class="badge badge-light bg-white border text-gray-800 fs-8 px-2 py-1">${escapeFaqHtml(v)}</span>`).join('');
                varWrap.classList.remove('d-none');
            } else {
                varWrap.classList.add('d-none');
            }
        } else {
            varWrap.classList.add('d-none');
        }

        const statusBadge = document.getElementById('showFaqStatusBadge');
        if (faq.is_active) {
            statusBadge.className = 'badge badge-success fw-bold fs-8';
            statusBadge.textContent = '● Aktif';
        } else {
            statusBadge.className = 'badge badge-danger fw-bold fs-8';
            statusBadge.textContent = '● Nonaktif';
        }

        // Keywords
        const kwContainer = document.getElementById('showFaqKeywords');
        if (faq.keywords) {
            const list = faq.keywords.split(',').map(s => s.trim()).filter(Boolean);
            kwContainer.innerHTML = list.map(kw => `<span class="badge badge-light-primary fs-8 px-2 py-1">${escapeFaqHtml(kw)}</span>`).join('');
        } else {
            kwContainer.innerHTML = '<span class="text-muted fs-9">Tidak ada kata kunci tambahan</span>';
        }

        // Created Info
        document.getElementById('showFaqCreatedAt').textContent = faq.created_at ? new Date(faq.created_at).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }) : '-';
        document.getElementById('showFaqCreatedBy').textContent = faq.creator ? faq.creator.name : 'Administrator';

        const modalEl = document.getElementById('modalShowFaqDetail');
        (bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl)).show();
    }

    document.getElementById('btnEditFromShowModal')?.addEventListener('click', function() {
        const modalEl = document.getElementById('modalShowFaqDetail');
        const modal = bootstrap.Modal.getInstance(modalEl);
        if (modal) modal.hide();
        if (currentFaqForEdit) {
            openEditModal(currentFaqForEdit);
        }
    });

    // ==========================================
    // SHOW DETAIL PERTANYAAN BARU (TAB 2)
    // ==========================================
    let currentUnansweredForConvert = null;
    function openShowUnansweredModal(item) {
        currentUnansweredForConvert = item;
        document.getElementById('showUnansweredQuestion').textContent = item.question;
        document.getElementById('showUnansweredDraft').innerHTML = formatFaqTextToHtml(item.ai_draft_answer || 'Belum ada draf solusi sistem.');
        document.getElementById('showUnansweredFreqBadge').textContent = (item.occurrence_count || 1) + 'x Ditanyakan';

        const primaryUser = item.last_user || (item.related_users && item.related_users[0] ? item.related_users[0] : null);
        const primaryName = primaryUser ? primaryUser.name : 'Pengguna Portal';
        const primaryEmail = primaryUser ? (primaryUser.email || primaryUser.nik || 'Pengguna Aplikasi') : 'Pengguna Portal Terdaftar';

        document.getElementById('showUnansweredUser').innerHTML = `
            <div class="symbol symbol-30px symbol-circle">
                <span class="symbol-label bg-light-primary text-primary fw-bolder fs-7">
                    ${escapeFaqHtml(primaryName.charAt(0).toUpperCase())}
                </span>
            </div>
            <div class="d-flex flex-column">
                <span class="text-dark fw-bold fs-7">${escapeFaqHtml(primaryName)}</span>
                <span class="text-muted fs-8">${escapeFaqHtml(primaryEmail)}</span>
            </div>
        `;

        document.getElementById('showUnansweredTime').textContent = item.updated_at ? new Date(item.updated_at).toLocaleString('id-ID', { day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' }) + ' WIB' : '-';

        const modalEl = document.getElementById('modalShowUnansweredDetail');
        (bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl)).show();
    }

    document.getElementById('btnConvertFromShowModal')?.addEventListener('click', function() {
        const modalEl = document.getElementById('modalShowUnansweredDetail');
        const modal = bootstrap.Modal.getInstance(modalEl);
        if (modal) modal.hide();
        if (currentUnansweredForConvert) {
            openConvertModal(currentUnansweredForConvert);
        }
    });

    function escapeFaqHtml(text) {
        if (!text) return '';
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return text.toString().replace(/[&<>"']/g, m => map[m]);
    }

    function formatFaqTextToHtml(text) {
        if (!text) return '<span class="text-muted">Tidak ada catatan solusi tersimpan.</span>';
        let safe = escapeFaqHtml(text);
        safe = safe.replace(/\*\*(.*?)\*\*/g, '<strong class="text-dark">$1</strong>');
        safe = safe.replace(/\[(.*?)\]\((.*?)\)/g, '<a href="$2" target="_blank" class="fw-bold text-decoration-underline">$1</a>');
        safe = safe.replace(/`([^`]+)`/g, '<code class="px-1 py-0.5 rounded fs-9">$1</code>');
        safe = safe.replace(/\n/g, '<br>');
        return safe;
    }

    // ==========================================
    // TAB 2 TERPADU: ANTREAN PERTANYAAN BARU & PENGALIHAN KE PETUGAS
    // ==========================================
    (function initUnifiedQueueTab() {
        const modalElement = document.getElementById('modalHandoverChat');
        const chatModalRefCode = document.getElementById('chatModalRefCode');
        const chatModalUserName = document.getElementById('chatModalUserName');
        const chatModalTime = document.getElementById('chatModalTime');
        const chatModalSessionId = document.getElementById('chatModalSessionId');
        const chatModalLoading = document.getElementById('chatModalLoading');
        const chatModalMessages = document.getElementById('chatModalMessages');
        const btnModalToggleStatus = document.getElementById('btnModalToggleStatus');

        const pendingHandoverText = document.getElementById('pendingHandoverCountText');
        const badgeTabQueue = document.getElementById('badgeTabQueueCount');

        function getChatModalInstance() {
            if (!modalElement) return null;
            if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                return bootstrap.Modal.getInstance(modalElement) || new bootstrap.Modal(modalElement);
            }
            return null;
        }

        // 1. Open Conversation Modal (Handover)
        $(document).on('click', '.btn-open-handover-conversation', function() {
            const id = this.getAttribute('data-id');
            const ref = this.getAttribute('data-ref');

            if (chatModalRefCode) chatModalRefCode.textContent = ref;
            if (chatModalLoading) chatModalLoading.classList.remove('d-none');
            if (chatModalMessages) {
                chatModalMessages.classList.add('d-none');
                chatModalMessages.innerHTML = '';
            }
            if (btnModalToggleStatus) btnModalToggleStatus.setAttribute('data-id', id);

            const instance = getChatModalInstance();
            if (instance) instance.show();

            fetch(`/admin/faqs/handovers/${id}/conversation`, {
                headers: { 'Accept': 'application/json' }
            })
            .then(res => res.json())
            .then(data => {
                if (chatModalLoading) chatModalLoading.classList.add('d-none');
                if (chatModalMessages) chatModalMessages.classList.remove('d-none');

                if (data.success) {
                    const h = data.handover;
                    if (chatModalUserName) chatModalUserName.textContent = h.user_name || 'Pengguna';
                    if (chatModalTime) chatModalTime.textContent = h.created_at;
                    if (chatModalSessionId) chatModalSessionId.textContent = h.session_id;

                    if (btnModalToggleStatus) {
                        btnModalToggleStatus.setAttribute('data-status', h.status);
                        if (h.status === 'belum') {
                            btnModalToggleStatus.textContent = 'Tandai Selesai';
                            btnModalToggleStatus.className = 'btn btn-sm btn-success fs-8 fw-bold';
                        } else {
                            btnModalToggleStatus.textContent = 'Buka Kembali';
                            btnModalToggleStatus.className = 'btn btn-sm btn-light-warning fs-8 fw-bold';
                        }
                    }

                    if (data.messages && data.messages.length > 0) {
                        let html = '';
                        data.messages.forEach(msg => {
                            const isUser = msg.sender === 'user';
                            html += `
                                <div class="d-flex ${isUser ? 'justify-content-end' : 'justify-content-start'}">
                                    <div class="d-flex align-items-start gap-2" style="max-width: 80%;">
                                        ${!isUser ? `
                                            <div class="symbol symbol-30px symbol-circle bg-light-primary text-primary d-flex align-items-center justify-content-center shrink-0 mt-1">
                                                <i class="bi bi-robot fs-6"></i>
                                            </div>
                                        ` : ''}
                                        <div class="p-3 rounded-3 ${isUser ? 'bg-primary text-white shadow-sm' : 'bg-white border text-gray-800 shadow-xs'}">
                                            <div class="d-flex align-items-center justify-content-between gap-3 mb-1">
                                                <span class="fs-9 fw-bold ${isUser ? 'text-white-50' : 'text-primary'}">${escapeFaqHtml(msg.sender_name)}</span>
                                                <span class="fs-9 ${isUser ? 'text-white-50' : 'text-muted'}">${escapeFaqHtml(msg.timestamp)}</span>
                                            </div>
                                            <div class="fs-7 lh-base">${formatFaqTextToHtml(msg.message)}</div>
                                        </div>
                                        ${isUser ? `
                                            <div class="symbol symbol-30px symbol-circle bg-light-info text-info d-flex align-items-center justify-content-center shrink-0 mt-1">
                                                <i class="bi bi-person-fill fs-6"></i>
                                            </div>
                                        ` : ''}
                                    </div>
                                </div>
                            `;
                        });
                        if (chatModalMessages) chatModalMessages.innerHTML = html;
                    } else if (chatModalMessages) {
                        chatModalMessages.innerHTML = `<div class="text-center py-8 text-muted fs-8">Tidak ada catatan pesan dalam sesi ini.</div>`;
                    }
                }
            })
            .catch(err => {
                if (chatModalLoading) chatModalLoading.classList.add('d-none');
                if (chatModalMessages) {
                    chatModalMessages.classList.remove('d-none');
                    chatModalMessages.innerHTML = `<div class="alert alert-danger fs-8 py-3">Gagal memuat percakapan: ${escapeFaqHtml(err.message)}</div>`;
                }
            });
        });

        // 2. Toggle Handover Status Handler
        function toggleHandoverStatus(id, triggerBtn, callback) {
            const originalContent = triggerBtn ? triggerBtn.innerHTML : '';
            if (triggerBtn) {
                triggerBtn.disabled = true;
                triggerBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Memproses...';
            }

            fetch(`/admin/faqs/handovers/${id}/toggle-status`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(res => res.json())
            .then(data => {
                if (triggerBtn) triggerBtn.disabled = false;

                if (data.success) {
                    const row = document.getElementById(`row-handover-${id}`);
                    if (row) {
                        row.setAttribute('data-status', data.status);
                        const statusCol = row.querySelector('.status-col');
                        const toggleBtn = row.querySelector('.btn-toggle-handover');

                        if (data.status === 'belum') {
                            if (statusCol) statusCol.innerHTML = `<span class="badge badge-light-warning text-warning fw-bolder px-3 py-1 fs-9 rounded-pill">belum</span>`;
                            if (toggleBtn) {
                                toggleBtn.textContent = 'Tandai selesai';
                                toggleBtn.setAttribute('data-status', 'belum');
                            }
                        } else {
                            if (statusCol) statusCol.innerHTML = `<span class="badge badge-light-success text-success fw-bolder px-3 py-1 fs-9 rounded-pill">selesai</span>`;
                            if (toggleBtn) {
                                toggleBtn.textContent = 'Buka kembali';
                                toggleBtn.setAttribute('data-status', 'selesai');
                            }
                        }
                    }

                    currentHandoverPendingCount = parseInt(data.pending_count || 0);
                    if (pendingHandoverText) pendingHandoverText.textContent = currentHandoverPendingCount;

                    const totalPendingQueue = FAQ_UNANSWERED_COUNT + currentHandoverPendingCount;
                    if (badgeTabQueue) {
                        badgeTabQueue.textContent = totalPendingQueue;
                        badgeTabQueue.className = totalPendingQueue > 0
                            ? 'badge badge-warning text-white fw-bolder fs-8 ms-1'
                            : 'badge badge-light-success fw-bolder fs-8 ms-1';
                    }

                    applyQueueFilter(false);
                    if (callback) callback(data);
                } else {
                    if (triggerBtn) triggerBtn.innerHTML = originalContent;
                    alert('Gagal: ' + (data.message || 'Terjadi kesalahan sistem'));
                }
            })
            .catch(err => {
                if (triggerBtn) {
                    triggerBtn.disabled = false;
                    triggerBtn.innerHTML = originalContent;
                }
                alert('Gagal memperbarui status: ' + err.message);
            });
        }

        $(document).on('click', '.btn-toggle-handover', function() {
            toggleHandoverStatus(this.getAttribute('data-id'), this);
        });

        if (btnModalToggleStatus) {
            btnModalToggleStatus.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                toggleHandoverStatus(id, this, function(data) {
                    btnModalToggleStatus.setAttribute('data-status', data.status);
                    if (data.status === 'belum') {
                        btnModalToggleStatus.textContent = 'Tandai Selesai';
                        btnModalToggleStatus.className = 'btn btn-sm btn-success fs-8 fw-bold';
                    } else {
                        btnModalToggleStatus.textContent = 'Buka Kembali';
                        btnModalToggleStatus.className = 'btn btn-sm btn-light-warning fs-8 fw-bold';
                    }
                });
            });
        }

        // 3. Unified Filter & Pagination (10 per page)
        const searchInput = document.getElementById('searchUnifiedQueue');
        const filterType = document.getElementById('filterQueueType');
        const filterStatus = document.getElementById('filterQueueStatus');
        const btnReset = document.getElementById('btnResetQueueFilter');
        const statusText = document.getElementById('queueFilterStatusText');
        const paginationWrapper = document.getElementById('queuePaginationWrapper');
        const paginationInfo = document.getElementById('queuePaginationInfo');
        const paginationNav = document.getElementById('queuePaginationNav');
        const noMatchRow = document.getElementById('noMatchUnifiedQueueRow');

        const allRows = Array.from(document.querySelectorAll('#tbodyUnifiedQueue tr.queue-row'));
        let filteredRows = [...allRows];
        const pageSize = 10;
        let currentPage = 1;

        function renderQueuePage() {
            const total = filteredRows.length;
            const totalPages = Math.ceil(total / pageSize) || 1;
            if (currentPage > totalPages) currentPage = totalPages;
            if (currentPage < 1) currentPage = 1;

            allRows.forEach(row => row.style.display = 'none');

            if (allRows.length === 0) {
                if (noMatchRow) noMatchRow.style.display = 'none';
                if (paginationInfo) paginationInfo.textContent = 'Menampilkan 0 data';
                if (paginationWrapper) paginationWrapper.classList.add('d-none');
                return;
            }

            if (total === 0) {
                if (noMatchRow) noMatchRow.style.display = 'table-row';
                if (paginationInfo) paginationInfo.textContent = 'Tidak ada data yang sesuai dengan filter.';
                if (paginationNav) paginationNav.innerHTML = '';
                return;
            } else {
                if (noMatchRow) noMatchRow.style.display = 'none';
            }

            const start = (currentPage - 1) * pageSize;
            const end = start + pageSize;
            filteredRows.slice(start, end).forEach(row => row.style.display = 'table-row');

            if (paginationInfo) {
                paginationInfo.textContent = total <= pageSize
                    ? `Menampilkan ${total} data`
                    : `Menampilkan ${start + 1}-${Math.min(end, total)} dari ${total} data`;
            }

            if (paginationNav) {
                if (totalPages <= 1) {
                    paginationNav.innerHTML = '';
                    if (paginationWrapper) paginationWrapper.classList.remove('d-none');
                } else {
                    if (paginationWrapper) paginationWrapper.classList.remove('d-none');
                    let navHtml = `<li class="page-item ${currentPage === 1 ? 'disabled' : ''}">
                        <a class="page-link py-1 px-2 fs-8" href="javascript:void(0)" data-page="${currentPage - 1}"><i class="bi bi-chevron-left"></i></a>
                    </li>`;

                    for (let p = 1; p <= totalPages; p++) {
                        navHtml += `<li class="page-item ${p === currentPage ? 'active' : ''}">
                            <a class="page-link py-1 px-2 fs-8" href="javascript:void(0)" data-page="${p}">${p}</a>
                        </li>`;
                    }

                    navHtml += `<li class="page-item ${currentPage === totalPages ? 'disabled' : ''}">
                        <a class="page-link py-1 px-2 fs-8" href="javascript:void(0)" data-page="${currentPage + 1}"><i class="bi bi-chevron-right"></i></a>
                    </li>`;

                    paginationNav.innerHTML = navHtml;
                    paginationNav.querySelectorAll('a.page-link').forEach(link => {
                        link.addEventListener('click', function(e) {
                            e.preventDefault();
                            const target = parseInt(this.getAttribute('data-page'));
                            if (!isNaN(target) && target >= 1 && target <= totalPages) {
                                currentPage = target;
                                renderQueuePage();
                            }
                        });
                    });
                }
            }
        }

        function applyQueueFilter(resetPage = true) {
            const query = (searchInput ? searchInput.value : '').toLowerCase().trim();
            const typeVal = filterType ? filterType.value : '';
            const statusVal = filterStatus ? filterStatus.value : '';

            const isFiltered = query.length > 0 || typeVal !== '' || statusVal !== '';
            if (btnReset) btnReset.style.display = isFiltered ? 'inline-flex' : 'none';

            filteredRows = allRows.filter(row => {
                const rowType = row.getAttribute('data-type') || '';
                const rowStatus = row.getAttribute('data-status') || '';

                if (typeVal && rowType !== typeVal) return false;
                if (statusVal && rowStatus !== statusVal) return false;

                if (query) {
                    const searchCorpus = [
                        row.textContent || '',
                        row.getAttribute('data-ref') || '',
                        row.getAttribute('data-question') || '',
                        row.getAttribute('data-draft') || '',
                        row.getAttribute('data-user') || ''
                    ].join(' ').toLowerCase().replace(/\s+/g, ' ');

                    const terms = query.split(/\s+/).filter(Boolean);
                    if (!terms.every(term => searchCorpus.includes(term))) {
                        return false;
                    }
                }

                return true;
            });

            if (resetPage) currentPage = 1;
            renderQueuePage();

            if (statusText) {
                statusText.textContent = isFiltered ? `Ditemukan: ${filteredRows.length} data` : '';
            }
        }

        if (searchInput) searchInput.addEventListener('input', () => applyQueueFilter(true));
        if (filterType) filterType.addEventListener('change', () => applyQueueFilter(true));
        if (filterStatus) filterStatus.addEventListener('change', () => applyQueueFilter(true));
        if (btnReset) {
            btnReset.addEventListener('click', function() {
                if (searchInput) searchInput.value = '';
                if (filterType) filterType.value = '';
                if (filterStatus) filterStatus.value = '';
                applyQueueFilter(true);
            });
        }

        applyQueueFilter(true);
    })();
</script>
@endsection
