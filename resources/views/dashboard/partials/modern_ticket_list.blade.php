@php
    $routePrefix = $routePrefix ?? 'helpdesk.';
    $indexRoute = $indexRoute ?? route($routePrefix . 'ticket.index');
    $hasConfirmRoute = $hasConfirmRoute ?? false;
    $forwardTargetLabel = $forwardTargetLabel ?? null; // e.g. 'Koordinator', 'Staff Subdit', 'SIAK Dev', 'Pejabat'
    $forwardRoleIds = $forwardRoleIds ?? [];
    $forwardTargetField = $forwardTargetField ?? null; // e.g. 'level2', 'level3', 'level4', 'level5'
    $forwardClearFields = $forwardClearFields ?? []; // e.g. ['level1']
    $forwardCondition = $forwardCondition ?? null; // e.g. 'level1_eq_2', 'level2_not_null', etc.
    $showProvinceFilter = isset($provinces) && $provinces->count() > 0;
    $effectiveStart = $tanggalMulai ?? request('tanggal_mulai');
    $effectiveEnd = $tanggalSelesai ?? request('tanggal_selesai');
@endphp

<style>
    .ticket-filter-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 18px 20px;
    }

    .ticket-filter-box .form-label {
        font-size: 0.76rem;
        font-weight: 700;
        color: #475569;
        margin-bottom: 5px;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }

    .status-pill-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 12px;
        border-radius: 999px;
        font-size: 0.8rem;
        font-weight: 700;
        border: 1px solid transparent;
        transition: all 0.18s ease;
        white-space: nowrap;
        cursor: pointer;
    }

    .status-pill-btn:hover {
        filter: brightness(0.95);
        transform: translateY(-1px);
    }

    .status-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        display: inline-block;
        flex-shrink: 0;
    }

    .ticket-action-btn {
        width: 32px;
        height: 32px;
        border-radius: 8px !important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: all 0.18s ease;
    }

    .ticket-action-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 3px 8px rgba(15, 23, 42, 0.12);
    }

    .ticket-table thead th {
        background: #f8fafc !important;
        color: #475569 !important;
        font-size: 0.74rem !important;
        font-weight: 700 !important;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        border-bottom: 1px solid #e2e8f0 !important;
        padding-top: 14px !important;
        padding-bottom: 14px !important;
        white-space: nowrap;
    }

    .ticket-table tbody td {
        vertical-align: middle;
        padding-top: 13px !important;
        padding-bottom: 13px !important;
        border-bottom: 1px solid #f1f5f9 !important;
    }

    .ticket-table tbody tr:hover {
        background-color: #f8fafc;
    }

    /* Floating Status Popover (attached to body, never clipped by table-responsive) */
    #floatingStatusPopover {
        position: fixed;
        z-index: 1085;
        min-width: 185px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 12px 32px rgba(15, 23, 42, 0.16);
        padding: 6px;
        display: none;
    }

    #floatingStatusPopover .popover-title {
        font-size: 0.7rem;
        font-weight: 800;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        padding: 6px 10px 6px;
        border-bottom: 1px solid #f1f5f9;
        margin-bottom: 4px;
    }

    #floatingStatusPopover .status-opt-btn {
        width: 100%;
        border: none;
        background: transparent;
        border-radius: 8px;
        padding: 8px 10px;
        font-size: 0.84rem;
        font-weight: 600;
        color: #1e293b;
        display: flex;
        align-items: center;
        justify-content: space-between;
        cursor: pointer;
        transition: background 0.15s ease;
        text-align: left;
    }

    #floatingStatusPopover .status-opt-btn:hover {
        background: #f1f5f9;
    }

    #floatingStatusPopover .status-opt-btn.is-current {
        background: #eff6ff;
        color: #1d4ed8;
        font-weight: 700;
    }
</style>

<!--begin::Modern Filter Panel-->
<div class="ticket-filter-box mb-6">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-funnel-fill text-primary fs-5"></i>
            <span class="fw-bolder text-gray-900 fs-6">Filter Pencarian Tiket</span>
            @if (!empty($isDefaultToday))
                <span class="badge badge-light-info fw-bold fs-9 px-2 py-1">
                    <i class="bi bi-calendar-check me-1"></i> Default: Hari Ini ({{ \Carbon\Carbon::now()->locale('id')->translatedFormat('d M Y') }})
                </span>
            @endif
        </div>
        <span class="badge badge-light-primary fw-bold fs-8 px-3 py-2">
            {{ $tickets->count() }} tiket ditampilkan
        </span>
    </div>

    <form id="filterForm" method="GET" action="{{ $indexRoute }}" class="row g-3">
        <div class="col-6 col-md-3 col-xl-2">
            <label class="form-label">Dari Tanggal</label>
            <input type="date" name="tanggal_mulai" class="form-control form-control-sm bg-white"
                value="{{ $effectiveStart }}">
        </div>
        <div class="col-6 col-md-3 col-xl-2">
            <label class="form-label">Sampai Tanggal</label>
            <input type="date" name="tanggal_selesai" class="form-control form-control-sm bg-white"
                value="{{ $effectiveEnd }}">
        </div>

        <div class="col-6 col-md-3 col-xl-2">
            <label class="form-label">Disposisi</label>
            <select name="level" class="form-select form-select-sm bg-white" data-control="select2"
                data-placeholder="Semua Disposisi">
                <option value="all">Semua Disposisi</option>
                @foreach ($levels as $level)
                    <option value="{{ $level->id }}" {{ request('level') == $level->id ? 'selected' : '' }}>
                        {{ $level->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-6 col-md-3 col-xl-2">
            <label class="form-label">Kategori</label>
            <select name="category_id" class="form-select form-select-sm bg-white" data-control="select2"
                data-placeholder="Semua Kategori">
                <option value="all">Semua Kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" {{ request('category_id') == $category->id ? 'selected' : '' }}>
                        {{ $category->category_name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-6 col-md-3 col-xl-2">
            <label class="form-label">Prioritas</label>
            <select name="priority_id" class="form-select form-select-sm bg-white" data-control="select2"
                data-placeholder="Semua Prioritas">
                <option value="all">Semua Prioritas</option>
                @foreach ($priorities as $priority)
                    <option value="{{ $priority->id }}" {{ request('priority_id') == $priority->id ? 'selected' : '' }}>
                        {{ $priority->priority_name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-6 col-md-3 col-xl-2">
            <label class="form-label">Status</label>
            <select name="status_id" class="form-select form-select-sm bg-white" data-control="select2"
                data-placeholder="Semua Status">
                <option value="all">Semua Status</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->id }}" {{ request('status_id') == $status->id ? 'selected' : '' }}>
                        {{ $status->status_name }}
                    </option>
                @endforeach
            </select>
        </div>

        @if ($showProvinceFilter)
            <div class="col-6 col-md-4 col-xl-3">
                <label class="form-label">Provinsi</label>
                <select id="province_id_filter" name="province_id" class="form-select form-select-sm bg-white"
                    data-control="select2">
                    <option value="all">Semua Provinsi</option>
                    @foreach ($provinces as $province)
                        <option value="{{ $province->id }}" {{ request('province_id') == $province->id ? 'selected' : '' }}>
                            {{ $province->no_province }} - {{ $province->province_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-4 col-xl-3">
                <label class="form-label">Kabupaten / Kota</label>
                <select id="city_or_regency_id_filter" name="city_or_regency_id"
                    class="form-select form-select-sm bg-white" data-control="select2">
                    <option value="all">Semua Kabupaten/Kota</option>
                    @foreach ($city_or_regencies ?? [] as $city)
                        <option value="{{ $city->id }}" {{ request('city_or_regency_id') == $city->id ? 'selected' : '' }}>
                            {{ $city->no_city_or_regency }} - {{ $city->city_or_regency_name }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif

        <div class="col-12 {{ $showProvinceFilter ? 'col-md-4 col-xl-6' : '' }} d-flex align-items-end justify-content-md-end gap-2">
            <button type="submit" class="btn btn-sm btn-primary fw-bold px-5" style="background:#002147; border:none;">
                <i class="bi bi-search text-warning me-1"></i> Tampilkan
            </button>
            <a href="{{ $indexRoute }}" class="btn btn-sm btn-light-danger fw-bold px-4" title="Reset ke hari ini">
                <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
            </a>
        </div>
    </form>
</div>
<!--end::Modern Filter Panel-->

<div class="table-responsive">
    <table id="kt_datatable_example_1" class="table ticket-table table-row-bordered align-middle gs-4 gy-3">
        <thead>
            <tr>
                <th class="w-45px text-center">No</th>
                <th class="min-w-140px">Nomor Tiket</th>
                <th class="min-w-130px">Kategori</th>
                <th class="min-w-120px">Disposisi</th>
                <th class="min-w-100px">Prioritas</th>
                <th class="min-w-130px">Dibuat Tanggal</th>
                <th class="min-w-150px">Status</th>
                <th class="min-w-150px text-end">Aksi</th>
            </tr>
        </thead>
        <tbody class="fw-semibold text-gray-700 fs-7">
            @forelse ($tickets as $ticket)
                @php
                    $disposisiName = null;
                    if ($ticket->level1 != null) {
                        $disposisiName = $ticket->helpdesk->name ?? null;
                    } elseif ($ticket->level2 != null) {
                        $disposisiName = $ticket->koordinator->name ?? null;
                    } elseif ($ticket->level3 != null) {
                        $disposisiName = $ticket->staffSubdit->name ?? null;
                    } elseif ($ticket->level4 != null) {
                        $disposisiName = $ticket->siakDev->name ?? null;
                    } elseif ($ticket->level5 != null) {
                        $disposisiName = $ticket->pejabat->name ?? null;
                    }

                    $priorityStyleMap = [
                        '4' => ['bg' => '#fee2e2', 'text' => '#b91c1c', 'dot' => '#dc2626'],
                        '3' => ['bg' => '#ffedd5', 'text' => '#c2410c', 'dot' => '#ea580c'],
                        '2' => ['bg' => '#dbeafe', 'text' => '#1d4ed8', 'dot' => '#2563eb'],
                        '1' => ['bg' => '#dcfce7', 'text' => '#15803d', 'dot' => '#16a34a'],
                    ];
                    $pStyle = $priorityStyleMap[(string) $ticket->priority_id] ?? ['bg' => '#f1f5f9', 'text' => '#475569', 'dot' => '#64748b'];

                    $statusStyleMap = [
                        '1' => ['label' => 'Tertunda', 'bg' => '#fee2e2', 'text' => '#b91c1c', 'dot' => '#dc2626', 'border' => '#fecaca'],
                        '2' => ['label' => 'Diterima', 'bg' => '#dbeafe', 'text' => '#1d4ed8', 'dot' => '#2563eb', 'border' => '#bfdbfe'],
                        '3' => ['label' => 'Proses', 'bg' => '#ffedd5', 'text' => '#c2410c', 'dot' => '#ea580c', 'border' => '#fed7aa'],
                        '4' => ['label' => 'Selesai', 'bg' => '#dcfce7', 'text' => '#15803d', 'dot' => '#16a34a', 'border' => '#bbf7d0'],
                        '5' => ['label' => 'Buka Kembali', 'bg' => '#fef9c3', 'text' => '#a16207', 'dot' => '#ca8a04', 'border' => '#fde047'],
                    ];
                    $sStyle = $statusStyleMap[(string) $ticket->status_id] ?? ['label' => '-', 'bg' => '#f1f5f9', 'text' => '#475569', 'dot' => '#64748b', 'border' => '#e2e8f0'];
                    $canChangeStatus = in_array((string) $ticket->status_id, ['2', '3', '5'], true);

                    $canShowForward = false;
                    if ($forwardTargetLabel && $forwardTargetField) {
                        if ($forwardCondition === 'level1_eq_2') {
                            $canShowForward = $ticket->level1 == 2;
                        } elseif ($forwardCondition === 'level2_not_null') {
                            $canShowForward = $ticket->level2 != null;
                        } elseif ($forwardCondition === 'level3_not_null') {
                            $canShowForward = $ticket->level3 != null;
                        } elseif ($forwardCondition === 'level4_not_null') {
                            $canShowForward = $ticket->level4 != null;
                        } elseif ($forwardCondition === 'level5_not_null') {
                            $canShowForward = $ticket->level5 != null;
                        }
                    }
                @endphp
                <tr>
                    <td class="text-center text-muted fw-bold">{{ $loop->iteration }}</td>
                    <td>
                        <a href="{{ route($routePrefix . 'ticket.show', $ticket->id) }}"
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
                    <td>
                        @if ($disposisiName)
                            <span class="badge badge-light-dark fw-bold px-3 py-2 fs-8">
                                <i class="bi bi-person-badge me-1 text-gray-600"></i>{{ $disposisiName }}
                            </span>
                        @else
                            <span class="badge badge-light text-muted fw-bold">-</span>
                        @endif
                    </td>
                    <td data-order="{{ (int) $ticket->priority_id }}">
                        <span class="status-pill-btn"
                            style="background: {{ $pStyle['bg'] }}; color: {{ $pStyle['text'] }}; cursor: default;">
                            <span class="status-dot" style="background: {{ $pStyle['dot'] }};"></span>
                            {{ $ticket->priority->priority_name ?? '-' }}
                        </span>
                    </td>
                    <td class="text-nowrap">
                        <span class="text-gray-700 fs-8 fw-semibold">
                            <i class="bi bi-calendar3 me-1 text-muted"></i>
                            {{ \Carbon\Carbon::parse($ticket->created_at)->locale('id')->translatedFormat('d M Y') }}
                        </span>
                    </td>
                    <td>
                        @if ($canChangeStatus)
                            <button type="button"
                                class="status-pill-btn btn-open-status-popover"
                                data-ticket-id="{{ $ticket->id }}"
                                data-ticket-code="{{ $ticket->no_ticket }}"
                                data-current-status="{{ $ticket->status_id }}"
                                data-status-action="{{ route($routePrefix . 'tickets.statusTicket', $ticket->id) }}"
                                data-confirm-url="{{ $hasConfirmRoute ? route($routePrefix . 'tickets.confirm', $ticket->id) : '' }}"
                                title="Klik untuk ubah status"
                                style="background: {{ $sStyle['bg'] }}; color: {{ $sStyle['text'] }}; border-color: {{ $sStyle['border'] }};">
                                <span class="status-dot" style="background: {{ $sStyle['dot'] }};"></span>
                                <span>{{ $sStyle['label'] }}</span>
                                <i class="bi bi-chevron-down ms-1" style="font-size: 0.65rem;"></i>
                            </button>
                        @else
                            <span class="status-pill-btn"
                                style="background: {{ $sStyle['bg'] }}; color: {{ $sStyle['text'] }}; border-color: {{ $sStyle['border'] }}; cursor: default;">
                                <span class="status-dot" style="background: {{ $sStyle['dot'] }};"></span>
                                {{ $sStyle['label'] }}
                            </span>
                        @endif
                    </td>
                    <td class="text-end">
                        <div class="d-inline-flex align-items-center gap-1">
                            @can('Show Ticket')
                                <a href="{{ route($routePrefix . 'ticket.show', $ticket->id) }}"
                                    class="btn btn-icon btn-sm btn-light-primary ticket-action-btn"
                                    title="Lihat Detail Tiket">
                                    <i class="bi bi-eye-fill fs-6"></i>
                                </a>
                            @endcan

                            @can('Edit Ticket')
                                <a href="{{ route($routePrefix . 'ticket.edit', $ticket->id) }}"
                                    class="btn btn-icon btn-sm btn-light-warning ticket-action-btn"
                                    title="Edit Tiket">
                                    <i class="bi bi-pencil-square fs-6"></i>
                                </a>
                            @endcan

                            @if ($canShowForward)
                                @can('Send Ticket')
                                    <button type="button"
                                        class="btn btn-icon btn-sm btn-light-info ticket-action-btn"
                                        data-bs-toggle="modal"
                                        data-bs-target="#kt_modal_ticket2_{{ $ticket->id }}"
                                        title="Alihkan ke {{ $forwardTargetLabel }}">
                                        <i class="fas fa-paper-plane fs-6"></i>
                                    </button>
                                @endcan
                            @endif

                            @can('Delete Ticket')
                                <button type="button"
                                    class="btn btn-icon btn-sm btn-light-danger ticket-action-btn"
                                    data-bs-toggle="modal"
                                    data-bs-target="#kt_modal_ticket_{{ $ticket->id }}"
                                    title="Hapus Tiket">
                                    <i class="bi bi-trash-fill fs-6"></i>
                                </button>
                            @endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center py-10 text-muted">
                        <i class="bi bi-inbox fs-2x d-block mb-2 text-gray-400"></i>
                        @if (!empty($isDefaultToday))
                            Belum ada data tiket untuk hari ini ({{ \Carbon\Carbon::now()->locale('id')->translatedFormat('d M Y') }}). Gunakan filter di atas untuk melihat tanggal lainnya.
                        @else
                            Data tiket tidak ditemukan untuk filter yang dipilih.
                        @endif
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

{{-- Hidden Shared Status Submit Form --}}
<form id="sharedTicketStatusForm" method="POST" action="" class="d-none">
    @csrf
    <input type="hidden" name="status_id" id="sharedTicketStatusValue" value="">
    <input type="hidden" name="completion_notes" id="sharedTicketCompletionNotes" value="">
</form>

{{-- Modals per Ticket --}}
@foreach ($tickets as $ticket)
    @can('Delete Ticket')
        <div class="modal fade" tabindex="-1" id="kt_modal_ticket_{{ $ticket->id }}">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4 border-0 shadow">
                    <div class="modal-header bg-danger border-0">
                        <h5 class="modal-title text-white fw-bolder">
                            <i class="bi bi-trash-fill me-2"></i> Hapus Tiket
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-6">
                        <p class="fw-bold text-gray-800 fs-6 mb-3">Apakah Anda yakin ingin menghapus tiket ini?</p>
                        <div class="p-4 bg-light rounded-3 border">
                            <div class="fw-bolder font-monospace text-dark fs-5">{{ $ticket->no_ticket }}</div>
                            @if ($ticket->category)
                                <div class="text-muted fs-8 mt-1">Kategori: <strong class="text-gray-800">{{ $ticket->category->category_name }}</strong></div>
                            @endif
                        </div>
                        <p class="text-danger fs-8 mt-3 mb-0">
                            <i class="bi bi-exclamation-circle me-1"></i> Tindakan ini tidak dapat dibatalkan.
                        </p>
                    </div>
                    <div class="modal-footer bg-light border-0">
                        <button type="button" class="btn btn-sm btn-light fw-bold" data-bs-dismiss="modal">Batal</button>
                        <form action="{{ route($routePrefix . 'ticket.destroy', $ticket->id) }}" method="POST">
                            @method('delete')
                            @csrf
                            <button class="btn btn-sm btn-danger fw-bold px-5" type="submit">
                                <i class="bi bi-trash-fill me-1"></i> Ya, Hapus
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endcan

    @if ($forwardTargetLabel && $forwardTargetField)
        @can('Send Ticket')
            <div class="modal fade" tabindex="-1" id="kt_modal_ticket2_{{ $ticket->id }}">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content rounded-4 border-0 shadow">
                        <div class="modal-header border-0" style="background: #002147;">
                            <h5 class="modal-title text-white fw-bolder">
                                <i class="bi bi-send-fill text-warning me-2"></i> Alihkan Tiket ke {{ $forwardTargetLabel }}
                            </h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form action="{{ route($routePrefix . 'tickets.send', $ticket->id) }}" method="POST">
                            @method('PUT')
                            @csrf
                            <div class="modal-body p-6">
                                <p class="fw-semibold text-gray-700 fs-7 mb-4">
                                    Apakah Anda yakin ingin mengalihkan penanganan tiket ini kepada <strong>{{ $forwardTargetLabel }}</strong>?
                                </p>
                                <div class="p-4 bg-light rounded-3 border">
                                    <div class="fw-bolder font-monospace text-dark fs-5 mb-2">{{ $ticket->no_ticket }}</div>
                                    <div class="d-flex flex-column gap-1 fs-8 text-gray-700">
                                        <div><span class="text-muted">Kategori:</span> <strong>{{ $ticket->category->category_name ?? '-' }}</strong></div>
                                        <div><span class="text-muted">Status:</span> <strong>{{ $ticket->status->status_name ?? '-' }}</strong></div>
                                        <div><span class="text-muted">Provinsi:</span> <strong>{{ $ticket->province->province_name ?? '-' }}</strong></div>
                                        <div><span class="text-muted">Kabupaten/Kota:</span> <strong>{{ $ticket->cityOrRegency->city_or_regency_name ?? '-' }}</strong></div>
                                    </div>
                                </div>
                                @foreach ($forwardClearFields as $clrField)
                                    <input type="hidden" name="{{ $clrField }}" value="">
                                @endforeach
                                <select name="{{ $forwardTargetField }}" hidden required>
                                    @foreach ($forwardRoleIds as $roleId)
                                        <option value="{{ $roleId }}">{{ $roleId }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="modal-footer bg-light border-0">
                                <button type="button" class="btn btn-sm btn-light fw-bold" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-sm btn-primary fw-bold px-5" style="background: #002147; border: none;">
                                    <i class="fas fa-paper-plane text-warning me-1"></i> Kirim Tiket
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endcan
    @endif
@endforeach

<script>
    (function() {
        document.addEventListener('DOMContentLoaded', function() {
            // Buat floating popover langsung di document.body agar tidak pernah terpotong overflow table
            let popover = document.getElementById('floatingStatusPopover');
            if (!popover) {
                popover = document.createElement('div');
                popover.id = 'floatingStatusPopover';
                document.body.appendChild(popover);
            }

            let activeTriggerBtn = null;

            const statusOptions = [
                { id: '2', label: 'Diterima', dot: '#2563eb' },
                { id: '3', label: 'Proses', dot: '#ea580c' },
                { id: '4', label: 'Selesai', dot: '#16a34a' },
            ];

            function closeStatusPopover() {
                popover.style.display = 'none';
                activeTriggerBtn = null;
            }

            function openStatusPopover(btn) {
                const ticketCode = btn.getAttribute('data-ticket-code') || '';
                const currentStatus = String(btn.getAttribute('data-current-status') || '');
                const statusAction = btn.getAttribute('data-status-action') || '';
                const confirmUrl = btn.getAttribute('data-confirm-url') || '';

                let html = `<div class="popover-title">Ubah Status</div>`;
                statusOptions.forEach(function(opt) {
                    const isCurrent = opt.id === currentStatus;
                    html += `
                        <button type="button" class="status-opt-btn ${isCurrent ? 'is-current' : ''}"
                            data-opt-id="${opt.id}" data-opt-label="${opt.label}">
                            <span class="d-flex align-items-center gap-2">
                                <span class="status-dot" style="background: ${opt.dot};"></span>
                                <span>${opt.label}</span>
                            </span>
                            ${isCurrent ? '<i class="bi bi-check2 text-primary"></i>' : ''}
                        </button>
                    `;
                });
                popover.innerHTML = html;
                popover.style.display = 'block';
                popover.style.visibility = 'hidden';

                const rect = btn.getBoundingClientRect();
                const popW = popover.offsetWidth || 185;
                const popH = popover.offsetHeight || 150;
                const vw = window.innerWidth;
                const vh = window.innerHeight;

                let top = rect.bottom + 6;
                if (top + popH > vh - 12 && rect.top - popH - 6 > 12) {
                    top = rect.top - popH - 6;
                }
                let left = rect.left;
                if (left + popW > vw - 12) {
                    left = Math.max(12, rect.right - popW);
                }

                popover.style.top = top + 'px';
                popover.style.left = left + 'px';
                popover.style.visibility = 'visible';
                activeTriggerBtn = btn;

                popover.querySelectorAll('.status-opt-btn').forEach(function(optBtn) {
                    optBtn.addEventListener('click', function() {
                        const newStatusId = this.getAttribute('data-opt-id');
                        const statusLabel = this.getAttribute('data-opt-label');
                        closeStatusPopover();

                        if (newStatusId === currentStatus) return;

                        // Jika status Selesai (4) dan role punya halaman konfirmasi khusus
                        if (newStatusId === '4' && confirmUrl) {
                            window.location.href = confirmUrl;
                            return;
                        }

                        const sharedForm = document.getElementById('sharedTicketStatusForm');
                        const sharedVal = document.getElementById('sharedTicketStatusValue');

                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                title: 'Ubah Status Tiket?',
                                html: `Ubah status tiket <strong>${ticketCode}</strong> menjadi <strong>${statusLabel}</strong>?`,
                                icon: 'question',
                                showCancelButton: true,
                                confirmButtonText: 'Ya, Ubah Status',
                                cancelButtonText: 'Batal',
                                confirmButtonColor: '#002147',
                            }).then(function(result) {
                                if (result.isConfirmed && sharedForm && sharedVal) {
                                    sharedForm.action = statusAction;
                                    sharedVal.value = newStatusId;
                                    sharedForm.submit();
                                }
                            });
                        } else if (window.confirm(`Ubah status tiket ${ticketCode} menjadi ${statusLabel}?`)) {
                            if (sharedForm && sharedVal) {
                                sharedForm.action = statusAction;
                                sharedVal.value = newStatusId;
                                sharedForm.submit();
                            }
                        }
                    });
                });
            }

            // Event delegation agar tetap berfungsi di semua halaman DataTables
            document.addEventListener('click', function(e) {
                const trigger = e.target.closest('.btn-open-status-popover');
                if (trigger) {
                    e.preventDefault();
                    e.stopPropagation();
                    if (activeTriggerBtn === trigger && popover.style.display === 'block') {
                        closeStatusPopover();
                    } else {
                        openStatusPopover(trigger);
                    }
                    return;
                }
                if (!e.target.closest('#floatingStatusPopover')) {
                    closeStatusPopover();
                }
            });

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') closeStatusPopover();
            });
            window.addEventListener('scroll', closeStatusPopover, true);
            window.addEventListener('resize', closeStatusPopover);

            // Province -> City AJAX loader untuk filter
            function loadCitiesFilter(provinceId, selectedCityId = null) {
                const citySelect = $('#city_or_regency_id_filter');
                if (!citySelect.length) return;
                if (provinceId && provinceId !== 'all') {
                    citySelect.prop('disabled', true).html('<option value="all">Loading...</option>');
                    fetch(`/get-cities/${provinceId}`)
                        .then(response => response.json())
                        .then(data => {
                            citySelect.prop('disabled', false).html('<option value="all">Semua Kabupaten/Kota</option>');
                            data.forEach(city => {
                                citySelect.append(`<option value="${city.id}" ${city.id == selectedCityId ? 'selected' : ''}>${city.no_city_or_regency} - ${city.city_or_regency_name}</option>`);
                            });
                            citySelect.trigger('change');
                        })
                        .catch(() => {
                            citySelect.prop('disabled', false);
                        });
                } else {
                    citySelect.html('<option value="all">Semua Kabupaten/Kota</option>').trigger('change');
                }
            }

            $('#province_id_filter').on('change', function() {
                loadCitiesFilter($(this).val());
            });

            const initialProvinceFilter = $('#province_id_filter').val();
            if (initialProvinceFilter && initialProvinceFilter !== 'all') {
                loadCitiesFilter(initialProvinceFilter, "{{ request('city_or_regency_id') }}");
            }
        });
    })();
</script>
