@extends('layouts.dashboard.app')

@section('title')
    Aktifitas | SIAK Dukcapil
@endsection

@section('content')
    <style>
        .activity-log {
            padding: 16px;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
        }

        .attendance-nav-tabs {
            display: inline-flex;
            background: #f8fafc;
            padding: 5px;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            gap: 6px;
            flex-wrap: wrap;
        }

        .attendance-nav-tabs .nav-link {
            border: none;
            border-radius: 8px;
            padding: 9px 20px;
            font-weight: 600;
            font-size: 0.9rem;
            color: #64748b;
            transition: all 0.2s ease;
        }

        .attendance-nav-tabs .nav-link:hover {
            color: #002147;
            background: #e2e8f0;
        }

        .attendance-nav-tabs .nav-link.active {
            background: #002147;
            color: #ffffff !important;
            box-shadow: 0 4px 10px rgba(0, 33, 71, 0.2);
        }

        .attendance-panel-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 20px;
        }

        .attendance-status-banner {
            border-radius: 12px;
            padding: 14px 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }

        .attendance-status-banner.status-active {
            background: linear-gradient(135deg, #ecfdf5 0%, #f0fdf4 100%);
            border: 1px solid #bbf7d0;
        }

        .attendance-status-banner.status-idle {
            background: linear-gradient(135deg, #eff6ff 0%, #f8fafc 100%);
            border: 1px solid #bfdbfe;
        }

        .ck-editor__editable_inline {
            min-height: 150px;
            border-radius: 0 0 8px 8px !important;
        }
    </style>

    <!--begin::Toolbar-->
    <div class="toolbar" id="kt_toolbar">
        <div id="kt_toolbar_container" class="container-fluid d-flex flex-stack">
            <div data-kt-place="true" data-kt-place-mode="prepend"
                data-kt-place-parent="{default: '#kt_content_container', 'lg': '#kt_toolbar_container'}"
                class="page-title d-flex align-items-center me-3 flex-wrap mb-5 mb-lg-0 lh-1">
                <h1 class="d-flex align-items-center text-dark fw-bolder my-1 fs-3">Aktifitas
                    <span class="h-20px border-gray-200 border-start ms-3 mx-2"></span>
                    <small class="text-muted fs-7 fw-bold my-1 ms-1">Absensi &amp; Log Aktifitas Shift</small>
                </h1>
            </div>
        </div>
    </div>
    <!--end::Toolbar-->

    <div class="post d-flex flex-column-fluid" id="kt_post">
        <div id="kt_content_container" class="container-fluid">
            <div class="card card-flush shadow-sm border-0">
                <div class="card-header border-bottom py-5 d-flex align-items-center justify-content-between flex-wrap gap-3">
                    <ul class="nav attendance-nav-tabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link {{ request('active_tab', 'absen') == 'absen' ? 'active' : '' }}"
                                data-bs-toggle="tab" href="#absen" role="tab"
                                aria-selected="{{ request('active_tab', 'absen') == 'absen' ? 'true' : 'false' }}">
                                <i class="bi bi-clock-history me-1"></i> Aktifitas
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request('active_tab', 'absen') == 'absen_bulanan' ? 'active' : '' }}"
                                data-bs-toggle="tab" href="#absen_bulanan" role="tab"
                                aria-selected="{{ request('active_tab', 'absen') == 'absen_bulanan' ? 'true' : 'false' }}">
                                <i class="bi bi-calendar3 me-1"></i> Data Perbulan
                            </a>
                        </li>
                        <!-- <li class="nav-item">
                            <a class="nav-link {{ request('active_tab', 'absen') == 'lupa_absen' ? 'active' : '' }}"
                                data-bs-toggle="tab" href="#lupa_absen" role="tab"
                                aria-selected="{{ request('active_tab', 'absen') == 'lupa_absen' ? 'true' : 'false' }}">
                                <i class="bi bi-exclamation-circle me-1"></i> Lupa Absen
                            </a>
                        </li> -->
                    </ul>

                    <span class="badge badge-light-primary fw-bold fs-8 px-4 py-2">
                        <i class="bi bi-calendar-event me-1"></i>
                        {{ \Carbon\Carbon::now('Asia/Jakarta')->locale('id')->translatedFormat('l, d F Y') }}
                    </span>
                </div>

                <div class="card-body p-6">
                    <div class="tab-content">
                        <!-- TAB 1: Aktifitas Harian -->
                        <div class="tab-pane fade {{ request('active_tab', 'absen') == 'absen' ? 'show active' : '' }}"
                            id="absen" role="tabpanel">
                            @php
                                use Carbon\Carbon;
                                use App\Models\Attendance;
                                use Illuminate\Support\Facades\Auth;

                                $today = Carbon::now('Asia/Jakarta')->format('Y-m-d');
                                $yesterday = Carbon::now('Asia/Jakarta')->subDay()->format('Y-m-d');

                                $absen = Attendance::where('user_id', Auth::user()->id)
                                    ->where(function ($query) {
                                        $query
                                            ->where('check_in', 'Shift 1')
                                            ->orWhere('check_in', 'Shift 2')
                                            ->orWhere('check_in', 'Shift 3');
                                    })
                                    ->where(function ($query) {
                                        $query->whereNull('check_out')
                                              ->orWhere('check_out', '');
                                    })
                                    ->whereDate('date_check_in', '>=', $yesterday)
                                    ->orderBy('created_at', 'desc')
                                    ->first();
                            @endphp

                            @if ($absen)
                                @php
                                    $checkInCarbon = \Carbon\Carbon::parse($absen->date_check_in, 'Asia/Jakarta');
                                @endphp
                                <div class="attendance-status-banner status-active mb-6">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="symbol symbol-44px symbol-circle">
                                            <span class="symbol-label bg-success">
                                                <i class="bi bi-person-check-fill fs-3" style="color: #ffffff !important;"></i>
                                            </span>
                                        </span>
                                        <div>
                                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                                <span class="fw-bolder text-dark fs-6">Sedang Bertugas &mdash; {{ $absen->check_in }}</span>
                                                <span class="badge badge-light-success text-success fw-bold fs-9 px-2 py-1" id="liveDutyDuration" data-checkin-iso="{{ $checkInCarbon->toIso8601String() }}">
                                                    <i class="bi bi-hourglass-split me-1"></i> Menghitung durasi...
                                                </span>
                                            </div>
                                            <div class="text-gray-700 fs-8 mt-1">
                                                Absen masuk tercatat pada <strong>{{ $checkInCarbon->locale('id')->translatedFormat('d F Y, H:i') }} WIB</strong>.
                                                Lengkapi <strong class="text-danger">lampiran bukti (wajib)</strong> dan log aktifitas untuk melakukan absen pulang.
                                            </div>
                                        </div>
                                    </div>
                                    <span class="badge badge-success fw-bold px-3 py-2">
                                        <i class="bi bi-check-circle-fill me-1" style="color: #ffffff !important;"></i> Aktif Bertugas
                                    </span>
                                </div>

                                <div class="attendance-panel-box mb-7">
                                    <form id="formCheckOut" class="row g-4 needs-validation" method="POST"
                                        action="{{ route('helpdesk.attendance.update', $absen->id) }}"
                                        enctype="multipart/form-data" novalidate>
                                        @csrf
                                        @method('PUT')

                                        <div class="col-md-4">
                                            <label for="nameCheckOut" class="form-label fs-8 fw-bold text-uppercase text-gray-600">Nama Lengkap</label>
                                            <input type="text"
                                                class="form-control form-control-solid fw-semibold @error('name') is-invalid @enderror"
                                                id="nameCheckOut" name="name" value="{{ $absen->name }}" readonly required>
                                            <input type="hidden" name="check_out" value="{{ $absen->check_in }}">
                                        </div>

                                        <div class="col-md-4">
                                            <label class="form-label fs-8 fw-bold text-uppercase text-gray-600 d-flex align-items-center justify-content-between">
                                                <span>Tanggal &amp; Jam Pulang</span>
                                                <span class="badge badge-light-primary text-primary fs-9 fw-bold">Otomatis</span>
                                            </label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light border-gray-300 text-primary">
                                                    <i class="bi bi-clock-fill"></i>
                                                </span>
                                                <input type="text"
                                                    class="form-control form-control-solid fw-bold text-dark"
                                                    id="liveCheckOutDisplay"
                                                    value="{{ now('Asia/Jakarta')->locale('id')->translatedFormat('d F Y, H:i:s') }} WIB"
                                                    readonly>
                                            </div>
                                            <input type="hidden" name="date_check_out" id="dateCheckOutHidden"
                                                value="{{ now('Asia/Jakarta')->format('Y-m-d H:i:s') }}">
                                            <div class="form-text fs-9 text-muted">Mengikuti waktu perangkat Anda secara real-time</div>
                                        </div>

                                        @if (empty($absen->check_out))
                                            <div class="col-md-4">
                                                <label for="fileInput" class="form-label fs-8 fw-bold text-uppercase text-gray-600 d-flex align-items-center justify-content-between">
                                                    <span>Lampiran Bukti (Foto / File)</span>
                                                    <span class="badge badge-light-danger text-danger fs-9 fw-bolder">WAJIB</span>
                                                </label>
                                                <input id="fileInput" type="file" name="attachment"
                                                    class="form-control bg-white border-dashed border-gray-400"
                                                    accept=".jpg,.jpeg,.png,.pdf,.docx" required>
                                                <div id="checkOutFileStatus" class="mt-2 d-flex align-items-center gap-2 fs-9 fw-semibold text-warning">
                                                    <i class="bi bi-exclamation-triangle-fill text-warning"></i>
                                                    <span>Belum ada file dipilih (JPG, JPEG, PNG, PDF, DOCX).</span>
                                                </div>
                                            </div>

                                            <div class="col-md-12">
                                                <label for="activityCheckOut" class="form-label fs-8 fw-bold text-uppercase text-gray-600">Log Aktifitas Shift</label>
                                                <textarea name="activity" class="form-control" id="activityCheckOut"></textarea>
                                            </div>

                                            <div class="col-md-12 d-flex justify-content-end pt-2">
                                                <div id="checkOutSection">
                                                    <button type="submit" class="btn btn-sm btn-danger fw-bold px-6" id="submitCheckOut">
                                                        <i class="bi bi-box-arrow-right me-1" style="color: #ffffff !important;"></i> Absen Pulang
                                                    </button>
                                                </div>
                                            </div>
                                        @endif
                                    </form>
                                </div>
                            @else
                                <div class="attendance-status-banner status-idle mb-6">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="symbol symbol-40px symbol-circle">
                                            <span class="symbol-label bg-primary text-white" style="background:#002147 !important;">
                                                <i class="bi bi-clock-fill text-warning fs-4"></i>
                                            </span>
                                        </span>
                                        <div>
                                            <div class="fw-bolder text-dark fs-6">Belum Absen Masuk</div>
                                            <div class="text-muted fs-8">Pilih shift tugas Anda hari ini lalu klik tombol Masuk untuk memulai pencatatan aktifitas.</div>
                                        </div>
                                    </div>
                                    <span class="badge badge-light-primary fw-bold px-3 py-2">Siap Bertugas</span>
                                </div>

                                <div class="attendance-panel-box mb-7">
                                    <form class="row g-4 align-items-end needs-validation" method="POST"
                                        action="{{ route('helpdesk.attendance.store') }}"
                                        enctype="multipart/form-data" novalidate>
                                        @csrf
                                        <div class="col-md-6">
                                            <label for="nameCheckIn" class="form-label fs-8 fw-bold text-uppercase text-gray-600">Nama Lengkap</label>
                                            <input type="text" class="form-control form-control-solid"
                                                id="nameCheckIn" name="name" value="{{ Auth::user()->name }}" readonly>
                                        </div>

                                        <div class="col-md-3">
                                            <label for="shiftSelect" class="form-label fs-8 fw-bold text-uppercase text-gray-600">Pilih Shift <span class="text-danger">*</span></label>
                                            <select class="form-select bg-white" id="shiftSelect" name="check_in" required autofocus>
                                                <option value="" selected disabled>-- Pilih Shift --</option>
                                                <option value="Shift 1">Shift 1</option>
                                                <option value="Shift 2">Shift 2</option>
                                                <option value="Shift 3">Shift 3</option>
                                            </select>
                                        </div>

                                        <input type="hidden" name="date_check_in">
                                        <input type="hidden" name="user_id" value="{{ Auth::user()->id }}">

                                        <div class="col-md-3 d-flex justify-content-md-end">
                                            <div id="checkInSection" class="w-100">
                                                <button type="submit" class="btn btn-primary fw-bold w-100" id="submitCheckIn"
                                                    style="background:#002147; border:none;">
                                                    <i class="bi bi-box-arrow-in-right text-warning me-1"></i> Absen Masuk
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                </div>

                                <script>
                                    document.getElementById('submitCheckIn')?.addEventListener('click', function(e) {
                                        var shiftSelect = document.getElementById('shiftSelect');
                                        if (!shiftSelect.value) {
                                            e.preventDefault();
                                            if (typeof window.siakToast === 'function') {
                                                window.siakToast('warning', 'Shift wajib dipilih sebelum melakukan absen masuk.', 'Shift Belum Dipilih');
                                            } else {
                                                alert('Shift wajib dipilih sebelum absen.');
                                            }
                                            shiftSelect.focus();
                                        }
                                    });
                                </script>
                            @endif

                            <!-- Riwayat Absensi Hari Ini -->
                            <div class="d-flex align-items-center justify-content-between mb-4">
                                <div>
                                    <h4 class="fw-bolder text-dark fs-5 mb-0">Riwayat Absensi Hari Ini</h4>
                                    <span class="text-muted fs-8">Daftar catatan masuk dan pulang petugas pada hari ini</span>
                                </div>
                                <span class="badge badge-light-dark fw-bold fs-8 px-3 py-2">
                                    {{ $attendanceToday->count() }} Catatan
                                </span>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-hover align-middle table-row-dashed fs-7 gy-4 border rounded">
                                    <thead>
                                        <tr class="text-start text-gray-500 fw-bolder fs-8 text-uppercase gs-0 bg-light">
                                            <th class="ps-4">Nama Petugas</th>
                                            <th>Tanggal</th>
                                            <th>Shift</th>
                                            <th>Jam</th>
                                            <th class="text-center pe-4">Status Absen</th>
                                        </tr>
                                    </thead>
                                    <tbody class="fw-semibold text-gray-700">
                                        @forelse ($attendanceToday as $attendance_today)
                                            <tr>
                                                <td class="ps-4 fw-bold text-gray-800">{{ $attendance_today->name }}</td>
                                                <td>{{ date('d F Y', strtotime($attendance_today->date_check_in)) }}</td>
                                                <td>
                                                    <span class="badge badge-light-primary fw-bold px-3 py-2">
                                                        {{ $attendance_today->check_in ?: $attendance_today->check_out }}
                                                    </span>
                                                </td>
                                                <td class="fw-bold text-dark">
                                                    <i class="bi bi-clock text-muted me-1"></i>
                                                    {{ date('H:i', strtotime($attendance_today->date_check_in)) }} WIB
                                                </td>
                                                <td class="text-center pe-4">
                                                    @if ($attendance_today->check_in)
                                                        <span class="badge badge-light-success fw-bold px-3 py-2">
                                                            <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
                                                        </span>
                                                    @endif
                                                </td>
                                            </tr>
                                            @if ($attendance_today->check_out)
                                                <tr>
                                                    <td class="ps-4 fw-bold text-gray-800">{{ $attendance_today->name }}</td>
                                                    <td>{{ date('d F Y', strtotime($attendance_today->date_check_out)) }}</td>
                                                    <td>
                                                        <span class="badge badge-light-primary fw-bold px-3 py-2">
                                                            {{ $attendance_today->check_out }}
                                                        </span>
                                                    </td>
                                                    <td class="fw-bold text-dark">
                                                        <i class="bi bi-clock text-muted me-1"></i>
                                                        {{ date('H:i', strtotime($attendance_today->date_check_out)) }} WIB
                                                    </td>
                                                    <td class="text-center pe-4">
                                                        @if ($attendance_today->attachment == null)
                                                            <span class="badge badge-light-secondary fw-bold px-3 py-2">Keluar</span>
                                                        @else
                                                            <a href="#" data-bs-toggle="modal"
                                                                data-bs-target="#modal_checkout_{{ $attendance_today->id }}"
                                                                class="badge badge-light-info fw-bold px-3 py-2 text-decoration-none">
                                                                <i class="bi bi-paperclip me-1"></i> Keluar (Lihat File)
                                                            </a>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endif
                                        @empty
                                            <tr>
                                                <td colspan="5" class="text-center text-muted py-8">
                                                    <i class="bi bi-calendar-x fs-2 d-block mb-2 text-gray-400"></i>
                                                    Belum ada data absensi hari ini
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- TAB 2: Data Perbulan -->
                        <div class="tab-pane fade {{ request('active_tab', 'absen') == 'absen_bulanan' ? 'show active' : '' }}"
                            id="absen_bulanan" role="tabpanel">
                            <div class="attendance-panel-box mb-6">
                                <form method="GET" action="{{ route('helpdesk.attendance.index') }}" class="row g-3 align-items-end">
                                    <div class="col-12 col-md-3">
                                        <label for="shift_filter" class="form-label fs-8 fw-bold text-uppercase text-gray-600">Shift</label>
                                        <select name="check_in" id="shift_filter" class="form-select form-select-sm bg-white"
                                            data-control="select2" data-placeholder="Pilih Shift">
                                            <option value="all">Semua Shift</option>
                                            @foreach ($allCheckIns as $checkIn)
                                                <option value="{{ $checkIn }}"
                                                    {{ request('check_in') == $checkIn ? 'selected' : '' }}>
                                                    {{ $checkIn }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="col-6 col-md-3">
                                        <label for="attendance_start_date" class="form-label fs-8 fw-bold text-uppercase text-gray-600">Dari Tanggal</label>
                                        <input type="date" id="attendance_start_date" name="start_date"
                                            class="form-control form-control-sm bg-white" value="{{ request('start_date') }}">
                                    </div>

                                    <div class="col-6 col-md-3">
                                        <label for="attendance_end_date" class="form-label fs-8 fw-bold text-uppercase text-gray-600">Sampai Tanggal</label>
                                        <input type="date" id="attendance_end_date" name="end_date"
                                            class="form-control form-control-sm bg-white" value="{{ request('end_date') }}">
                                    </div>

                                    <input type="hidden" name="active_tab" id="active_tab"
                                        value="{{ request('active_tab', 'absen') }}">

                                    <div class="col-12 col-md-3 d-flex justify-content-md-end gap-2">
                                        <button type="submit" class="btn btn-sm btn-primary fw-bold flex-grow-1"
                                            style="background:#002147; border:none;">
                                            <i class="bi bi-funnel-fill text-warning me-1"></i> Filter
                                        </button>
                                        <a href="#" id="clear-filters" class="btn btn-sm btn-light-danger fw-bold px-4" title="Atur Ulang">
                                            <i class="bi bi-arrow-counterclockwise"></i>
                                        </a>
                                    </div>
                                </form>
                            </div>

                            <div class="table-responsive">
                                <table id="kt_datatable_example_1" class="table table-hover align-middle table-row-dashed fs-7 gy-4">
                                    <thead>
                                        <tr class="text-start text-gray-500 fw-bolder fs-8 text-uppercase gs-0 border-bottom border-gray-200">
                                            <th class="ps-3 min-w-40px">No</th>
                                            <th class="min-w-140px">Nama</th>
                                            <th class="min-w-110px">Tanggal</th>
                                            <th class="min-w-90px">Shift</th>
                                            <th class="min-w-90px">Jam Masuk</th>
                                            <th class="min-w-90px">Jam Pulang</th>
                                            <th class="text-center min-w-80px">Dokumen</th>
                                            <th class="text-center min-w-100px pe-3">Aktifitas</th>
                                        </tr>
                                    </thead>
                                    <tbody class="fw-semibold text-gray-700">
                                        @if ($attendances->count())
                                            @foreach ($attendances as $attendance)
                                                <tr>
                                                    <td class="ps-3 text-muted">{{ $loop->iteration }}</td>
                                                    <td class="fw-bold text-gray-800">{{ $attendance->name }}</td>
                                                    <td>{{ date('d F Y', strtotime($attendance->date_check_in)) }}</td>
                                                    <td>
                                                        <span class="badge badge-light-primary fw-bold px-3 py-2">
                                                            {{ $attendance->check_in ?: $attendance->check_out }}
                                                        </span>
                                                    </td>
                                                    <td>
                                                        @if ($attendance->check_in)
                                                            <span class="badge badge-light-success fw-bold px-3 py-2">
                                                                {{ date('H:i', strtotime($attendance->date_check_in)) }}
                                                            </span>
                                                        @else
                                                            <span class="text-muted">-</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @if ($attendance->check_out)
                                                            <span class="badge badge-light-warning text-dark fw-bold px-3 py-2">
                                                                {{ date('H:i', strtotime($attendance->date_check_out)) }}
                                                            </span>
                                                        @else
                                                            <span class="text-muted">-</span>
                                                        @endif
                                                    </td>
                                                    <td class="text-center">
                                                        @if ($attendance->attachment == null)
                                                            <span class="text-muted fs-8">-</span>
                                                        @else
                                                            @php
                                                                $ext = strtolower(pathinfo($attendance->attachment, PATHINFO_EXTENSION));
                                                                if (in_array($ext, ['jpg', 'jpeg', 'png'])) {
                                                                    $docIcon = 'bi-image-fill';
                                                                    $docClass = 'btn-light-success';
                                                                } elseif ($ext === 'pdf') {
                                                                    $docIcon = 'bi-file-earmark-pdf-fill';
                                                                    $docClass = 'btn-light-danger';
                                                                } elseif ($ext === 'docx') {
                                                                    $docIcon = 'bi-file-earmark-word-fill';
                                                                    $docClass = 'btn-light-primary';
                                                                } else {
                                                                    $docIcon = 'bi-file-earmark-text-fill';
                                                                    $docClass = 'btn-light-secondary';
                                                                }
                                                            @endphp
                                                            <button type="button" class="btn btn-icon btn-sm {{ $docClass }}"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#kt_modal_attendance_{{ $attendance->id }}_{{ $loop->index }}"
                                                                title="Lihat Dokumen ({{ strtoupper($ext) }})">
                                                                <i class="bi {{ $docIcon }} fs-5"></i>
                                                            </button>
                                                        @endif
                                                    </td>
                                                    <td class="text-center pe-3">
                                                        <button type="button" class="btn btn-sm btn-light-info fw-bold px-3"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#kt_modal_attendanceLog_{{ $attendance->id }}_{{ $loop->index }}"
                                                            title="Lihat Detail Aktifitas">
                                                            <i class="bi bi-journal-text me-1"></i> Detail
                                                        </button>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- TAB 3: Lupa Absen -->
                        <!-- <div class="tab-pane fade {{ request('active_tab', 'absen') == 'lupa_absen' ? 'show active' : '' }}"
                            id="lupa_absen" role="tabpanel">
                            <div class="attendance-status-banner status-idle mb-6">
                                <div class="d-flex align-items-center gap-3">
                                    <span class="symbol symbol-40px symbol-circle">
                                        <span class="symbol-label bg-warning text-dark">
                                            <i class="bi bi-exclamation-triangle-fill fs-4"></i>
                                        </span>
                                    </span>
                                </div>
                            </div>

                            <div class="attendance-panel-box">
                                <form class="row g-4 needs-validation" method="POST"
                                    action="{{ route('helpdesk.attendance.storeForgot') }}"
                                    enctype="multipart/form-data" novalidate>
                                    @csrf

                                    <div class="col-md-6">
                                        <label for="nameForgot" class="form-label fs-8 fw-bold text-uppercase text-gray-600">Nama Helpdesk</label>
                                        <input type="text" class="form-control form-control-solid"
                                            id="nameForgot" name="name" value="{{ Auth::user()->name }}" readonly>
                                        <div class="form-text fs-9 text-muted">Nama otomatis diambil dari akun Anda.</div>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="fileInput2" class="form-label fs-8 fw-bold text-uppercase text-gray-600">Lampiran Bukti</label>
                                        <input id="fileInput2" type="file" name="attachment"
                                            class="form-control bg-white"
                                            accept=".jpg,.jpeg,.png,.pdf,.docx">
                                        <div class="form-text fs-9 text-muted">Format: jpg, jpeg, png, pdf, docx</div>
                                    </div>

                                    <div class="col-md-3">
                                        <label for="shiftSelectIn" class="form-label fs-8 fw-bold text-uppercase text-gray-600">Shift Masuk</label>
                                        <select class="form-select bg-white" id="shiftSelectIn" name="check_in" required>
                                            <option value="" selected disabled>-- Pilih Shift --</option>
                                            <option value="Shift 1">Shift 1</option>
                                            <option value="Shift 2">Shift 2</option>
                                            <option value="Shift 3">Shift 3</option>
                                        </select>
                                    </div>

                                    <div class="col-md-3">
                                        <label for="dateCheckInForgot" class="form-label fs-8 fw-bold text-uppercase text-gray-600">Tanggal &amp; Jam Masuk</label>
                                        <input type="datetime-local" id="dateCheckInForgot" name="date_check_in" class="form-control bg-white" required>
                                    </div>

                                    <div class="col-md-3">
                                        <label for="shiftSelectOut" class="form-label fs-8 fw-bold text-uppercase text-gray-600">Shift Keluar</label>
                                        <select class="form-select bg-white" id="shiftSelectOut" name="check_out" required>
                                            <option value="" selected disabled>-- Pilih Shift --</option>
                                            <option value="Shift 1">Shift 1</option>
                                            <option value="Shift 2">Shift 2</option>
                                            <option value="Shift 3">Shift 3</option>
                                        </select>
                                    </div>

                                    <div class="col-md-3">
                                        <label for="dateCheckOutForgot" class="form-label fs-8 fw-bold text-uppercase text-gray-600">Tanggal &amp; Jam Keluar</label>
                                        <input type="datetime-local" id="dateCheckOutForgot" name="date_check_out" class="form-control bg-white" required>
                                    </div>

                                    <div class="col-md-12">
                                        <label for="activityForgot" class="form-label fs-8 fw-bold text-uppercase text-gray-600">Log Aktifitas</label>
                                        <textarea name="activity" class="form-control" id="activityForgot" rows="5"></textarea>
                                    </div>

                                    <input type="hidden" name="user_id" value="{{ Auth::user()->id }}">

                                    <div class="col-md-12 d-flex justify-content-end pt-2">
                                        <button type="submit" class="btn btn-sm btn-primary fw-bold px-6" id="submitForgot"
                                            style="background:#002147; border:none;">
                                            <i class="bi bi-check2-circle text-warning me-1"></i> Simpan Data Absensi
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div> -->

                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modals: Data Perbulan -->
    @foreach ($attendances as $attendance)
        <div class="modal fade" tabindex="-1" id="kt_modal_attendance_{{ $attendance->id }}_{{ $loop->index }}">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
                    <div class="modal-header border-0 py-4" style="background: #002147;">
                        <h5 class="modal-title fw-bold text-white mb-0">
                            <i class="bi bi-file-earmark-text text-warning me-2"></i> Dokumen Lampiran &mdash; {{ $attendance->name }}
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-5">
                        @if (str_ends_with(strtolower($attendance->attachment ?? ''), '.pdf'))
                            <iframe src="{{ Storage::url($attendance->attachment) }}" style="width: 100%; height: 560px; border-radius: 8px;" frameborder="0"></iframe>
                        @elseif (str_ends_with(strtolower($attendance->attachment ?? ''), '.jpg') ||
                                str_ends_with(strtolower($attendance->attachment ?? ''), '.jpeg') ||
                                str_ends_with(strtolower($attendance->attachment ?? ''), '.png'))
                            <img src="{{ Storage::url($attendance->attachment) }}" class="img-fluid rounded shadow-sm w-100" alt="Lampiran Absensi" />
                        @elseif (str_ends_with(strtolower($attendance->attachment ?? ''), '.docx'))
                            <div class="text-center py-8">
                                <i class="bi bi-file-earmark-word-fill text-primary fs-3x mb-3 d-block"></i>
                                <p class="text-muted mb-4">File Word (.docx) tidak dapat ditampilkan langsung di browser.</p>
                                <a href="{{ Storage::url($attendance->attachment) }}" download class="btn btn-sm btn-primary fw-bold" style="background:#002147; border:none;">
                                    <i class="bi bi-download me-1"></i> Unduh File .docx
                                </a>
                            </div>
                        @else
                            <div class="text-center py-8 text-muted">File tidak dapat ditampilkan.</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" tabindex="-1" id="kt_modal_attendanceLog_{{ $attendance->id }}_{{ $loop->index }}">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
                    <div class="modal-header border-0 py-4" style="background: #002147;">
                        <h5 class="modal-title fw-bold text-white mb-0" id="activityModalLabel{{ $attendance->id }}">
                            <i class="bi bi-journal-text text-warning me-2"></i> Detail Aktifitas &mdash; {{ $attendance->name }}
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-6">
                        <div class="activity-log">
                            {!! $attendance->activity ?: '<span class="text-muted fst-italic">Tidak ada catatan aktifitas.</span>' !!}
                        </div>
                    </div>
                    <div class="modal-footer border-top py-3">
                        <button type="button" class="btn btn-sm btn-light-secondary fw-bold" data-bs-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach

    <!-- Modals: Checkout Hari Ini -->
    @foreach ($attendances as $attendance_today)
        @php
            $ext = strtolower(pathinfo($attendance_today->attachment ?? '', PATHINFO_EXTENSION));
            $fileUrl = $attendance_today->attachment ? Storage::url($attendance_today->attachment) : '#';
        @endphp

        <div class="modal fade" tabindex="-1" id="modal_checkout_{{ $attendance_today->id }}">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
                    <div class="modal-header border-0 py-4" style="background: #002147;">
                        <h5 class="modal-title fw-bold text-white mb-0">
                            <i class="bi bi-paperclip text-warning me-2"></i> Preview Dokumen Absensi
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-5">
                        @if ($ext === 'pdf')
                            <iframe src="{{ $fileUrl }}" style="width: 100%; height: 560px; border-radius: 8px;" frameborder="0"></iframe>
                        @elseif (in_array($ext, ['jpg', 'jpeg', 'png']))
                            <img src="{{ $fileUrl }}" class="img-fluid rounded shadow-sm w-100" alt="attachment image" />
                        @elseif ($ext === 'docx')
                            <div class="text-center py-8">
                                <i class="bi bi-file-earmark-word-fill text-primary fs-3x mb-3 d-block"></i>
                                <p class="text-muted mb-4">File ini tidak dapat ditampilkan secara langsung di browser.</p>
                                <a href="{{ $fileUrl }}" download class="btn btn-sm btn-primary fw-bold" style="background:#002147; border:none;">
                                    <i class="bi bi-download me-1"></i> Unduh File Sekarang
                                </a>
                            </div>
                        @else
                            <div class="text-center py-8">
                                <p class="text-muted mb-3">Tipe file tidak dikenali.</p>
                                <a href="{{ $fileUrl }}" download class="btn btn-sm btn-light-primary fw-bold">
                                    <i class="bi bi-download me-1"></i> Unduh File
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endforeach

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Initialize CKEditor for both Check-Out and Lupa Absen textareas
            ['#activityCheckOut', '#activityForgot'].forEach(selector => {
                const el = document.querySelector(selector);
                if (el && typeof ClassicEditor !== 'undefined') {
                    ClassicEditor.create(el).catch(error => console.error(error));
                }
            });

            // Jam Pulang Realtime Otomatis mengikuti komputer pengguna + Durasi Bertugas
            const liveDisplay = document.getElementById('liveCheckOutDisplay');
            const hiddenCheckOut = document.getElementById('dateCheckOutHidden');
            const dutyDurEl = document.getElementById('liveDutyDuration');
            const idMonths = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

            function pad2(n) { return String(n).padStart(2, '0'); }

            function updateRealtimeClock() {
                const now = new Date();
                if (liveDisplay) {
                    const displayStr = `${pad2(now.getDate())} ${idMonths[now.getMonth()]} ${now.getFullYear()}, ${pad2(now.getHours())}:${pad2(now.getMinutes())}:${pad2(now.getSeconds())} WIB`;
                    liveDisplay.value = displayStr;
                }
                if (hiddenCheckOut) {
                    hiddenCheckOut.value = `${now.getFullYear()}-${pad2(now.getMonth() + 1)}-${pad2(now.getDate())} ${pad2(now.getHours())}:${pad2(now.getMinutes())}:${pad2(now.getSeconds())}`;
                }
                if (dutyDurEl) {
                    const iso = dutyDurEl.getAttribute('data-checkin-iso');
                    if (iso) {
                        const diffMs = Math.max(0, now.getTime() - new Date(iso).getTime());
                        const totalMins = Math.floor(diffMs / 60000);
                        const hrs = Math.floor(totalMins / 60);
                        const mins = totalMins % 60;
                        dutyDurEl.innerHTML = `<i class="bi bi-hourglass-split me-1"></i> Durasi: ${hrs} jam ${mins} menit`;
                    }
                }
            }
            if (liveDisplay || dutyDurEl) {
                updateRealtimeClock();
                setInterval(updateRealtimeClock, 1000);
            }

            // File extension validation & status indicator on all attachment inputs
            document.querySelectorAll('input[name="attachment"]').forEach(input => {
                input.addEventListener('change', function(event) {
                    const allowedExtensions = ['jpg', 'jpeg', 'png', 'pdf', 'docx'];
                    const file = event.target.files[0];
                    const statusEl = (this.id === 'fileInput') ? document.getElementById('checkOutFileStatus') : null;

                    if (file) {
                        const extension = file.name.split('.').pop().toLowerCase();
                        if (!allowedExtensions.includes(extension)) {
                            if (typeof window.siakToast === 'function') {
                                window.siakToast('warning', 'Format file tidak diizinkan. Gunakan format: jpg, jpeg, png, pdf, atau docx.', 'Format File Tidak Valid');
                            } else {
                                alert('Format file tidak diizinkan. Silakan unggah file dengan format: jpg, jpeg, png, pdf, atau docx.');
                            }
                            event.target.value = '';
                            if (statusEl) {
                                statusEl.className = 'mt-2 d-flex align-items-center gap-2 fs-9 fw-semibold text-warning';
                                statusEl.innerHTML = '<i class="bi bi-exclamation-triangle-fill text-warning"></i><span>Belum ada file dipilih (wajib diisi).</span>';
                            }
                            return;
                        }
                        if (statusEl) {
                            const sizeKb = (file.size / 1024).toFixed(1);
                            statusEl.className = 'mt-2 d-flex align-items-center gap-2 fs-9 fw-bold text-success';
                            statusEl.innerHTML = `<i class="bi bi-check-circle-fill text-success"></i><span class="text-truncate" title="${file.name}">${file.name} (${sizeKb} KB) siap diunggah</span>`;
                        }
                    } else if (statusEl) {
                        statusEl.className = 'mt-2 d-flex align-items-center gap-2 fs-9 fw-semibold text-warning';
                        statusEl.innerHTML = '<i class="bi bi-exclamation-triangle-fill text-warning"></i><span>Belum ada file dipilih (wajib diisi).</span>';
                    }
                });
            });

            // Validasi wajib lampiran sebelum Absen Pulang agar tombol tidak terkunci bila lupa upload
            const checkOutForm = document.getElementById('formCheckOut');
            if (checkOutForm) {
                checkOutForm.addEventListener('submit', function(e) {
                    const fileInput = document.getElementById('fileInput');
                    if (fileInput && (!fileInput.files || fileInput.files.length === 0)) {
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        fileInput.classList.add('is-invalid');
                        fileInput.focus();
                        if (typeof window.siakToast === 'function') {
                            window.siakToast('warning', 'Harap unggah foto bukti atau file laporan terlebih dahulu sebelum melakukan absen pulang.', 'Lampiran Wajib Diisi');
                        } else {
                            alert('Harap unggah foto bukti atau file laporan terlebih dahulu sebelum melakukan absen pulang.');
                        }
                        return false;
                    }
                    if (fileInput) fileInput.classList.remove('is-invalid');
                    updateRealtimeClock();
                });
            }

            // Tab persistence via URL query parameter
            const urlParams = new URLSearchParams(window.location.search);
            const activeTab = urlParams.get('active_tab') || 'absen';

            function activateTab(tabId) {
                const targetTab = document.querySelector(`.attendance-nav-tabs a[href="#${tabId}"]`);
                const tabPane = document.getElementById(tabId);

                if (targetTab && tabPane) {
                    document.querySelectorAll('.attendance-nav-tabs .nav-link').forEach(tab => tab.classList.remove('active'));
                    document.querySelectorAll('.tab-content > .tab-pane').forEach(pane => pane.classList.remove('show', 'active'));

                    targetTab.classList.add('active');
                    tabPane.classList.add('show', 'active');
                }
            }

            activateTab(activeTab);

            const clearButton = document.getElementById('clear-filters');
            if (clearButton) {
                clearButton.addEventListener('click', (event) => {
                    event.preventDefault();
                    window.location.href = "{{ route('helpdesk.attendance.index') }}?active_tab=absen_bulanan";
                });
            }

            document.querySelectorAll('.attendance-nav-tabs .nav-link').forEach(tab => {
                tab.addEventListener('click', function() {
                    const newTab = this.getAttribute('href').substring(1);
                    const inputTab = document.getElementById('active_tab');
                    if (inputTab) inputTab.value = newTab;

                    const newUrl = new URL(window.location.href);
                    newUrl.searchParams.set('active_tab', newTab);
                    history.replaceState(null, '', newUrl.toString());
                });
            });

            // Prevent double submission (hanya jika submit tidak dibatalkan validasi)
            document.querySelectorAll('form').forEach(form => {
                form.addEventListener('submit', function(e) {
                    if (e.defaultPrevented) return;
                    const submitBtn = this.querySelector('button[type="submit"]');
                    if (submitBtn && !submitBtn.disabled) {
                        submitBtn.disabled = true;
                        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Memproses...';
                    }
                });
            });
        });
    </script>
@endsection
