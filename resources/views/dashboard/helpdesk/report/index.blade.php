@extends('layouts.dashboard.app')

@section('title')
    Laporan Tiket | SIAK Dukcapil
@endsection

@section('content')
    <div class="toolbar" id="kt_toolbar">
        <div id="kt_toolbar_container" class="container-fluid d-flex flex-stack flex-wrap gap-2">
            <div class="page-title d-flex align-items-center me-3 flex-wrap mb-2 mb-lg-0 lh-1">
                <h1 class="d-flex align-items-center text-dark fw-bolder my-1 fs-3">
                    Laporan Tiket
                    <span class="h-20px border-gray-200 border-start ms-3 mx-2"></span>
                    <small class="text-muted fs-7 fw-bold my-1 ms-1">Rekap &amp; Ekspor Laporan Layanan</small>
                </h1>
            </div>
            <button type="button" class="btn btn-sm btn-light-info fw-bold" data-bs-toggle="collapse" data-bs-target="#collapseReportGuide">
                <i class="bi bi-info-circle me-1"></i> Panduan Penggunaan
            </button>
        </div>
    </div>

    <div class="post d-flex flex-column-fluid" id="kt_post">
        <div id="kt_content_container" class="container-fluid">
            <div class="collapse mb-5" id="collapseReportGuide">
                <div class="alert alert-info border-0 shadow-sm mb-0">
                    <div class="fw-bolder fs-6 mb-2"><i class="bi bi-lightbulb-fill me-1"></i> Panduan Penggunaan Laporan</div>
                    <ol class="mb-0 fs-7 ps-5">
                        <li>Masukkan <strong>Tanggal Awal</strong> dan <strong>Tanggal Akhir</strong> periode pelaporan.</li>
                        <li>Tambahkan filter opsional (Kategori, Prioritas, Status, Disposisi) bila diperlukan.</li>
                        <li>Klik <strong>Tampilkan</strong> untuk memuat data laporan, lalu gunakan tombol <strong>Export Excel</strong> atau <strong>Lihat / Export PDF</strong>.</li>
                    </ol>
                </div>
            </div>

            <div class="card card-flush shadow-sm border-0 mb-6">
                <div class="card-body p-6">
                    <div class="p-5 rounded-3 border" style="background: #f8fafc; border-color: #e2e8f0 !important;">
                        <div class="d-flex align-items-center gap-2 mb-4">
                            <i class="bi bi-funnel-fill text-primary fs-5"></i>
                            <span class="fw-bolder text-gray-900 fs-6">Filter Laporan Tiket</span>
                        </div>

                        <form action="{{ route('helpdesk.report.filter') }}" method="post" id="filter-form" class="row g-3">
                            @csrf
                            <div class="col-6 col-md-3 col-xl-2">
                                <label for="tanggal_awal" class="form-label fs-8 fw-bold text-uppercase text-gray-600 required">Tanggal Awal</label>
                                <input type="date" id="tanggal_awal" name="awal" required class="form-control form-control-sm bg-white"
                                    value="{{ old('awal', $req1) }}">
                            </div>
                            <div class="col-6 col-md-3 col-xl-2">
                                <label for="tanggal_akhir" class="form-label fs-8 fw-bold text-uppercase text-gray-600 required">Tanggal Akhir</label>
                                <input type="date" id="tanggal_akhir" name="akhir" required class="form-control form-control-sm bg-white"
                                    value="{{ old('akhir', $req2) }}">
                            </div>
                            <div class="col-6 col-md-3 col-xl-2">
                                <label for="category_id" class="form-label fs-8 fw-bold text-uppercase text-gray-600">Kategori</label>
                                <select name="category_id" id="category_id" class="form-select form-select-sm bg-white" data-control="select2"
                                    data-placeholder="Semua Kategori">
                                    <option value="all">Semua Kategori</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}"
                                            {{ old('category_id', request('category_id')) == $category->id ? 'selected' : '' }}>
                                            {{ $category->category_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6 col-md-3 col-xl-2">
                                <label for="priority_id" class="form-label fs-8 fw-bold text-uppercase text-gray-600">Prioritas</label>
                                <select name="priority_id" id="priority_id" class="form-select form-select-sm bg-white" data-control="select2"
                                    data-placeholder="Semua Prioritas">
                                    <option value="all">Semua Prioritas</option>
                                    @foreach ($priorities as $priority)
                                        <option value="{{ $priority->id }}"
                                            {{ old('priority_id', request('priority_id')) == $priority->id ? 'selected' : '' }}>
                                            {{ $priority->priority_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6 col-md-3 col-xl-2">
                                <label for="status_id" class="form-label fs-8 fw-bold text-uppercase text-gray-600">Status</label>
                                <select name="status_id" id="status_id" class="form-select form-select-sm bg-white" data-control="select2"
                                    data-placeholder="Semua Status">
                                    <option value="all">Semua Status</option>
                                    @foreach ($statuses as $status)
                                        <option value="{{ $status->id }}"
                                            {{ old('status_id', request('status_id')) == $status->id ? 'selected' : '' }}>
                                            {{ $status->status_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6 col-md-3 col-xl-2">
                                <label for="level" class="form-label fs-8 fw-bold text-uppercase text-gray-600">Disposisi</label>
                                <select name="level" id="level" class="form-select form-select-sm bg-white" data-control="select2"
                                    data-placeholder="Semua Disposisi">
                                    <option value="all">Semua Disposisi</option>
                                    @foreach ($levels as $level)
                                        <option value="{{ $level->id }}"
                                            {{ old('level', request('level')) == $level->id ? 'selected' : '' }}>
                                            {{ $level->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12 d-flex justify-content-end gap-2 pt-2">
                                <button type="submit" class="btn btn-sm btn-primary fw-bold px-5" style="background:#002147; border:none;">
                                    <i class="bi bi-search text-warning me-1"></i> Tampilkan
                                </button>
                                <button type="button" id="reset_report_filter" class="btn btn-sm btn-light-danger fw-bold px-4">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            @if (isset($tickets))
                <div class="card card-flush shadow-sm border-0">
                    <div class="card-header border-bottom py-5 flex-wrap gap-3">
                        <div class="card-title d-flex align-items-center gap-3">
                            <span class="symbol symbol-38px symbol-circle">
                                <span class="symbol-label bg-light-primary text-primary">
                                    <i class="bi bi-file-earmark-bar-graph-fill fs-4"></i>
                                </span>
                            </span>
                            <div>
                                <h3 class="fw-bolder text-dark fs-5 mb-0">Hasil Laporan Tiket</h3>
                                <span class="text-muted fs-8">{{ count($tickets) }} tiket ditemukan</span>
                            </div>
                        </div>
                        <div class="card-toolbar d-flex align-items-center gap-2">
                            <form action="{{ route('helpdesk.report.export') }}" method="GET" class="d-inline">
                                <input type="hidden" name="awal" value="{{ old('awal', $req1) }}">
                                <input type="hidden" name="akhir" value="{{ old('akhir', $req2) }}">
                                <input type="hidden" name="category_id" value="{{ old('category_id', request('category_id')) }}">
                                <input type="hidden" name="priority_id" value="{{ old('priority_id', request('priority_id')) }}">
                                <input type="hidden" name="status_id" value="{{ old('status_id', request('status_id')) }}">
                                <input type="hidden" name="level" value="{{ old('level', request('level')) }}">
                                <button type="submit" class="btn btn-sm btn-light-success fw-bold">
                                    <i class="bi bi-file-earmark-excel-fill me-1"></i> Export Excel
                                </button>
                            </form>
                            <button type="button" class="btn btn-sm btn-light-danger fw-bold" data-bs-toggle="modal"
                                data-bs-target="#pdfPreviewModal">
                                <i class="bi bi-file-earmark-pdf-fill me-1"></i> Lihat &amp; Export PDF
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-6">
                        <div class="table-responsive">
                            <table id="kt_datatable_example_1" class="table table-row-bordered align-middle gs-4 gy-3">
                                <thead>
                                    <tr>
                                        <th class="min-w-130px">Nomor Tiket</th>
                                        <th class="min-w-110px">Tanggal</th>
                                        <th class="min-w-80px">No Prov</th>
                                        <th class="min-w-140px">Provinsi</th>
                                        <th class="min-w-80px">No Kab</th>
                                        <th class="min-w-140px">Kabupaten/Kota</th>
                                        <th class="min-w-180px">Permasalahan</th>
                                        <th class="min-w-180px">Solusi</th>
                                        <th class="min-w-120px">Kategori</th>
                                        <th class="min-w-110px">Disposisi</th>
                                        <th class="min-w-100px">Prioritas</th>
                                        <th class="min-w-110px">Status</th>
                                        <th class="min-w-140px">Catatan</th>
                                    </tr>
                                </thead>
                                <tbody class="fw-semibold text-gray-700 fs-7">
                                    @if (isset($hitung) && $hitung == 0)
                                        <tr>
                                            <td colspan="13" class="text-center py-10 text-muted">
                                                <i class="bi bi-inbox fs-2x d-block mb-2 text-gray-400"></i>
                                                Tidak ada tiket pada rentang tanggal yang dipilih.
                                            </td>
                                        </tr>
                                    @else
                                        @foreach ($tickets as $ticket)
                                            @php
                                                $disposisi = '-';
                                                if ($ticket->level1) {
                                                    $disposisi = $ticket->helpdesk->name ?? '-';
                                                } elseif ($ticket->level2) {
                                                    $disposisi = $ticket->koordinator->name ?? '-';
                                                } elseif ($ticket->level3) {
                                                    $disposisi = $ticket->staffSubdit->name ?? '-';
                                                } elseif ($ticket->level4) {
                                                    $disposisi = $ticket->siakDev->name ?? '-';
                                                } elseif ($ticket->level5) {
                                                    $disposisi = $ticket->pejabat->name ?? '-';
                                                }
                                                $priority = match ($ticket->priority_id) {
                                                    4 => 'Critical',
                                                    3 => 'High',
                                                    2 => 'Medium',
                                                    1 => 'Low',
                                                    default => '-',
                                                };
                                                $status = match ($ticket->status_id) {
                                                    1 => 'Tertunda',
                                                    2 => 'Diterima',
                                                    3 => 'Proses',
                                                    4 => 'Selesai',
                                                    5 => 'Buka Kembali',
                                                    default => '-',
                                                };
                                            @endphp
                                            <tr>
                                                <td class="font-monospace fw-bolder text-gray-900">{{ $ticket->no_ticket }}</td>
                                                <td class="text-nowrap">{{ $ticket->created_at->format('d-m-Y') }}</td>
                                                <td>{{ $ticket->province->no_province ?? '-' }}</td>
                                                <td>{{ $ticket->province->province_name ?? '-' }}</td>
                                                <td>{{ $ticket->cityOrRegency->no_city_or_regency ?? '-' }}</td>
                                                <td>{{ $ticket->cityOrRegency->city_or_regency_name ?? '-' }}</td>
                                                <td>{{ Str::limit(strip_tags(html_entity_decode($ticket->description ?? '')), 80) ?: '-' }}</td>
                                                <td>{{ Str::limit(strip_tags(html_entity_decode($ticket->completion_notes ?? '')), 80) ?: '-' }}</td>
                                                <td>{{ $ticket->category->category_name ?? '-' }}</td>
                                                <td><span class="badge badge-light-dark fw-bold">{{ $disposisi }}</span></td>
                                                <td><span class="badge badge-light-primary fw-bold">{{ $priority }}</span></td>
                                                <td><span class="badge badge-light-info fw-bold">{{ $status }}</span></td>
                                                <td>{{ Str::limit(strip_tags(html_entity_decode($ticket->completion_notes ?? '')), 30) ?: '-' }}</td>
                                            </tr>
                                        @endforeach
                                    @endif
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Modal Preview PDF -->
                <div class="modal fade" id="pdfPreviewModal" tabindex="-1" aria-labelledby="pdfPreviewModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-xl modal-dialog-centered">
                        <div class="modal-content rounded-4 border-0 shadow">
                            <div class="modal-header border-0" style="background: #002147;">
                                <h5 class="modal-title text-white fw-bolder" id="pdfPreviewModalLabel">
                                    <i class="bi bi-file-earmark-pdf-fill text-warning me-2"></i> Preview Laporan PDF
                                </h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body p-0">
                                <iframe id="pdfPreviewIframe" src="" width="100%" height="520px" frameborder="0"></iframe>
                            </div>
                            <div class="modal-footer bg-light border-0">
                                <form action="{{ route('helpdesk.report.export_pdf') }}" method="GET" class="d-inline">
                                    <input type="hidden" name="awal" value="{{ old('awal', $req1) }}">
                                    <input type="hidden" name="akhir" value="{{ old('akhir', $req2) }}">
                                    <input type="hidden" name="category_id" value="{{ old('category_id', request('category_id')) }}">
                                    <input type="hidden" name="priority_id" value="{{ old('priority_id', request('priority_id')) }}">
                                    <input type="hidden" name="status_id" value="{{ old('status_id', request('status_id')) }}">
                                    <input type="hidden" name="level" value="{{ old('level', request('level')) }}">
                                    <button type="submit" class="btn btn-sm btn-danger fw-bold px-5">
                                        <i class="bi bi-file-earmark-pdf-fill me-1"></i> Export PDF
                                    </button>
                                </form>
                                <button type="button" class="btn btn-sm btn-light fw-bold" data-bs-dismiss="modal">Tutup</button>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const resetBtn = document.getElementById('reset_report_filter');
            if (resetBtn) {
                resetBtn.addEventListener('click', function() {
                    document.getElementById('tanggal_awal').value = '';
                    document.getElementById('tanggal_akhir').value = '';
                    $('#category_id').val('all').trigger('change');
                    $('#priority_id').val('all').trigger('change');
                    $('#status_id').val('all').trigger('change');
                    $('#level').val('all').trigger('change');
                });
            }

            const modal = document.getElementById('pdfPreviewModal');
            const iframe = document.getElementById('pdfPreviewIframe');
            if (modal && iframe) {
                modal.addEventListener('show.bs.modal', function() {
                    const params = new URLSearchParams({
                        awal: "{{ old('awal', $req1 ?? '') }}",
                        akhir: "{{ old('akhir', $req2 ?? '') }}",
                        category_id: "{{ old('category_id', request('category_id')) }}",
                        priority_id: "{{ old('priority_id', request('priority_id')) }}",
                        status_id: "{{ old('status_id', request('status_id')) }}",
                        level: "{{ old('level', request('level')) }}"
                    });
                    iframe.src = "{{ route('helpdesk.report.preview_pdf') }}?" + params.toString();
                });
            }
        });
    </script>
@endsection
