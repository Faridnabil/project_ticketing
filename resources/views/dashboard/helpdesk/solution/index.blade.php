@extends('layouts.dashboard.app')

@section('title')
    Solusi Teknis | SIAK Dukcapil
@endsection

@section('content')
    <div class="toolbar" id="kt_toolbar">
        <div id="kt_toolbar_container" class="container-fluid d-flex flex-stack flex-wrap gap-2">
            <div data-kt-place="true" data-kt-place-mode="prepend"
                data-kt-place-parent="{default: '#kt_content_container', 'lg': '#kt_toolbar_container'}"
                class="page-title d-flex align-items-center me-3 flex-wrap mb-2 mb-lg-0 lh-1">
                <h1 class="d-flex align-items-center text-dark fw-bolder my-1 fs-3">
                    Solusi Teknis
                    <span class="h-20px border-gray-200 border-start ms-3 mx-2"></span>
                    <small class="text-muted fs-7 fw-bold my-1 ms-1">Arsip Solusi Penyelesaian Tiket</small>
                </h1>
            </div>
            <a href="{{ route('helpdesk.reportNoted.export') }}" class="btn btn-sm btn-light-success fw-bold">
                <i class="bi bi-file-earmark-excel-fill me-1"></i> Export Excel
            </a>
        </div>
    </div>

    <div class="post d-flex flex-column-fluid" id="kt_post">
        <div id="kt_content_container" class="container-fluid">
            <div class="card card-flush shadow-sm border-0">
                <div class="card-body p-6">
                    <!--begin::Filter Panel-->
                    <div class="p-5 rounded-3 border mb-6" style="background: #f8fafc; border-color: #e2e8f0 !important;">
                        <div class="d-flex align-items-center justify-content-between mb-4">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-funnel-fill text-primary fs-5"></i>
                                <span class="fw-bolder text-gray-900 fs-6">Filter Solusi Teknis</span>
                            </div>
                            <span class="badge badge-light-primary fw-bold fs-8 px-3 py-2">{{ count($tickets) }} solusi ditemukan</span>
                        </div>

                        <form method="GET" action="{{ route('helpdesk.solution.index') }}" class="row g-3 align-items-end">
                            <div class="col-6 col-md-3">
                                <label for="start_date" class="form-label fs-8 fw-bold text-uppercase text-gray-600">Tanggal Mulai</label>
                                <input type="date" id="start_date" name="start_date" class="form-control form-control-sm bg-white"
                                    value="{{ old('start_date', request('start_date')) }}">
                            </div>
                            <div class="col-6 col-md-3">
                                <label for="end_date" class="form-label fs-8 fw-bold text-uppercase text-gray-600">Tanggal Akhir</label>
                                <input type="date" id="end_date" name="end_date" class="form-control form-control-sm bg-white"
                                    value="{{ old('end_date', request('end_date')) }}">
                            </div>
                            <div class="col-12 col-md-3">
                                <label for="category_id" class="form-label fs-8 fw-bold text-uppercase text-gray-600">Kategori</label>
                                <select name="category_id" id="category_id" class="form-select form-select-sm bg-white" data-control="select2"
                                    data-placeholder="Semua Kategori">
                                    <option value="all" {{ request('category_id') == 'all' ? 'selected' : '' }}>Semua Kategori</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}"
                                            {{ old('category_id', request('category_id')) == $category->id ? 'selected' : '' }}>
                                            {{ $category->category_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-md-3 d-flex justify-content-md-end gap-2">
                                <button type="submit" class="btn btn-sm btn-primary fw-bold px-5" style="background:#002147; border:none;">
                                    <i class="bi bi-search text-warning me-1"></i> Tampilkan
                                </button>
                                <button type="button" id="resetBtn" class="btn btn-sm btn-light-danger fw-bold px-4">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
                                </button>
                            </div>
                        </form>
                    </div>
                    <!--end::Filter Panel-->

                    <div class="table-responsive">
                        <table id="kt_datatable_example_1" class="table table-row-bordered align-middle gs-4 gy-3">
                            <thead>
                                <tr>
                                    <th class="w-50px text-center">No</th>
                                    <th class="min-w-140px">Nomor Tiket</th>
                                    <th class="min-w-140px">Kategori</th>
                                    <th class="min-w-110px">Prioritas</th>
                                    <th class="min-w-140px">Diselesaikan Tanggal</th>
                                    <th class="min-w-110px text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="fw-semibold text-gray-700 fs-7">
                                @foreach ($tickets as $ticket)
                                    @php
                                        $pMap = [
                                            '4' => ['bg' => '#fee2e2', 'text' => '#b91c1c', 'dot' => '#dc2626'],
                                            '3' => ['bg' => '#ffedd5', 'text' => '#c2410c', 'dot' => '#ea580c'],
                                            '2' => ['bg' => '#dbeafe', 'text' => '#1d4ed8', 'dot' => '#2563eb'],
                                            '1' => ['bg' => '#dcfce7', 'text' => '#15803d', 'dot' => '#16a34a'],
                                        ];
                                        $pStyle = $pMap[(string) $ticket->priority_id] ?? ['bg' => '#f1f5f9', 'text' => '#475569', 'dot' => '#64748b'];
                                    @endphp
                                    <tr>
                                        <td class="text-center text-muted fw-bold">{{ $loop->iteration }}</td>
                                        <td>
                                            <a href="{{ route('helpdesk.tickets.solution', $ticket->id) }}"
                                                class="font-monospace fw-bolder text-gray-900 text-hover-primary text-decoration-none">
                                                {{ $ticket->no_ticket }}
                                            </a>
                                        </td>
                                        <td>
                                            @if ($ticket->category)
                                                <span class="badge fw-bold px-3 py-2 rounded-pill"
                                                    style="background-color: {{ $ticket->category->color ?? '#64748b' }}; color: #fff; font-size: 0.76rem;">
                                                    {{ $ticket->category->category_name }}
                                                </span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td data-order="{{ (int) $ticket->priority_id }}">
                                            <span class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill fw-bold fs-8"
                                                style="background: {{ $pStyle['bg'] }}; color: {{ $pStyle['text'] }};">
                                                <span style="width:7px;height:7px;border-radius:50%;background:{{ $pStyle['dot'] }};display:inline-block;"></span>
                                                {{ $ticket->priority->priority_name ?? '-' }}
                                            </span>
                                        </td>
                                        <td class="text-nowrap">
                                            <span class="text-gray-600 fs-8">
                                                <i class="bi bi-calendar-check me-1 text-muted"></i>
                                                {{ \Carbon\Carbon::parse($ticket->updated_at)->locale('id')->translatedFormat('d M Y') }}
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <div class="d-inline-flex align-items-center gap-1">
                                                @can('Show Ticket')
                                                    <a href="{{ route('helpdesk.tickets.solution', $ticket->id) }}"
                                                        class="btn btn-icon btn-sm btn-light-primary" style="width:32px;height:32px;border-radius:8px;" title="Lihat Solusi">
                                                        <i class="bi bi-eye-fill fs-6"></i>
                                                    </a>
                                                @endcan
                                                @can('Edit Ticket')
                                                    <a href="{{ route('helpdesk.solution.edit', $ticket->id) }}"
                                                        class="btn btn-icon btn-sm btn-light-warning" style="width:32px;height:32px;border-radius:8px;" title="Ubah Solusi">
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

@section('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const resetBtn = document.getElementById('resetBtn');
            if (resetBtn) {
                resetBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    document.getElementById('start_date').value = '';
                    document.getElementById('end_date').value = '';
                    $('#category_id').val('all').trigger('change');
                });
            }
        });
    </script>
@endsection
