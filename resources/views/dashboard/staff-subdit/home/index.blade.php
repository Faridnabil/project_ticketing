@extends('layouts.dashboard.app')

@section('title')
    Dashboard | SIAK Dukcapil
@endsection

@section('content')
    <style>
        .col {
            flex: 1;
            margin-right: 10px;
            height: 100px;
            /* Set a specific height for uniformity */
        }

        .col:last-child {
            margin-right: 0;
        }
    </style>

    <style>
        .activity-log {
            padding: 15px;
            background-color: #f9fafc;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .log-header {
            margin-bottom: 10px;
        }

        .log-body span {
            display: block;
            margin-bottom: 5px;
        }

        .log-body hr {
            margin: 10px 0;
            border: 0;
            border-top: 1px solid #272727;
        }

        .btn-custom {
            margin-right: 12px;
            border: 1px solid #e4e6ef;
            background-color: #ffffff;
            color: #7e8299;
            padding: 12px 25px;
            border-radius: 8px;
            display: inline-block;
            transition: all 0.2s ease-in-out;
            text-decoration: none !important;
            box-shadow: 0 2px 5px rgba(0,0,0,0.03);
            cursor: pointer;
            border-bottom: 3px solid #e4e6ef;
        }

        .btn-custom:hover {
            background-color: #f8f9fa;
            color: #009ef7;
            border-bottom-color: #009ef7;
            transform: translateY(-1px);
        }

        .btn-custom.active {
            background-color: #009ef7;
            color: white !important;
            border-color: #009ef7;
            border-bottom: 3px solid #006eb3;
            box-shadow: 0 4px 10px rgba(0, 158, 247, 0.3);
        }

        .btn-custom.active strong {
            color: white !important;
        }

        .font-regular {
            font-size: 0.95rem;
            font-weight: 600;
        }
    </style>

    {{-- Riwayat Tiket  --}}
    <style>
        .timeline {
            list-style: none;
            padding: 0;
            position: relative;
        }

        .timeline:before {
            content: '';
            position: absolute;
            top: 0;
            bottom: 0;
            width: 4px;
            background: #ddd;
            left: 20px;
            margin: 0;
        }

        .timeline-item {
            margin-bottom: 20px;
            position: relative;
        }

        .timeline-item.current-status .timeline-content {
            border: 2px solid #007bff;
        }

        .timeline-date {
            margin-left: 33px;
            font-weight: bold;
            color: #888;
        }

        .timeline-content {
            margin-left: 40px;
            background: #fff;
            padding: 10px 20px;
            border-radius: 6px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .timeline-title {
            margin: 0 0 5px;
            font-size: 1.2em;
            font-weight: bold;
        }

        .timeline-text {
            margin: 0;
        }
    </style>

    <!--begin::Toolbar-->
    {{--  card title  --}}
    <div class="toolbar" id="kt_toolbar">
        <!--begin::Container-->
        <div id="kt_toolbar_container" class="container-fluid d-flex flex-stack">
            <!--begin::Page title-->
            <div data-kt-place="true" data-kt-place-mode="prepend"
                data-kt-place-parent="{default: '#kt_content_container', 'lg': '#kt_toolbar_container'}"
                class="page-title d-flex align-items-center me-3 flex-wrap mb-5 mb-lg-0 lh-1">
                <!--begin::Title-->
                <h1 class="d-flex align-items-center text-dark fw-bolder my-1 fs-3">Dashboard
                    <!--begin::Separator-->
                    <span class="h-20px border-gray-200 border-start ms-3 mx-2"></span>
                    <!--end::Separator-->
                    <!--begin::Description-->
                    <small class="text-muted fs-7 fw-bold my-1 ms-1"></small>
                    <!--end::Description-->
                </h1>
                <!--end::Title-->
            </div>
            <!--end::Page title-->
        </div>
        <!--end::Container-->
    </div>
    <!--end::Toolbar-->
    {{--  card main  --}}
    <div class="post" id="kt_post">
        <div id="kt_content_container" class="container">
            <div class="row">
                <!--begin::Col-->
                <div class="col-xxl-12 ">

                    <div class="Header" style="margin-bottom: 25px; padding-left: 5px;">
                        <ul class="nav custom-tabs" role="tablist">
                            <li class="nav-item">
                                <a class="btn-custom font-regular {{ request()->routeIs('staffSubdit.dashboard.index') ? 'active' : '' }}"
                                    href="{{ route('staffSubdit.dashboard.index') }}">
                                    Data Harian Ini
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="btn-custom font-regular {{ request()->routeIs('staffSubdit.dashboard.indexAll') ? 'active' : '' }}"
                                    href="{{ route('staffSubdit.dashboard.indexAll') }}">
                                    Data Keseluruhan
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="btn-custom font-regular {{ request()->routeIs('staffSubdit.dashboard.indexProblem') ? 'active' : '' }}"
                                    href="{{ route('staffSubdit.dashboard.indexProblem') }}">
                                    Laporan Permasalahan Tiket
                                </a>
                            </li>
                        </ul>
                    </div>


                    <div class="tab-content">
                        <!-- Data Harian -->
                        <div class="tab-pane fade show active" id="harian" role="tabpanel">

                            <!-- Modern Filter Waktu Card -->
                            <div class="card card-flush shadow-sm border-0 mb-6">
                                <div class="card-body p-5">
                                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="symbol symbol-35px symbol-circle">
                                                <span class="symbol-label bg-light-primary text-primary">
                                                    <i class="bi bi-sliders fs-5"></i>
                                                </span>
                                            </span>
                                            <div>
                                                <h3 class="fw-bolder text-dark fs-6 mb-0">Filter Waktu Data Harian</h3>
                                                <span class="text-muted fs-8">Pilih tanggal dan rentang jam untuk memantau tiket harian</span>
                                            </div>
                                        </div>
                                        <span class="badge badge-light-info fw-bold fs-8 px-3 py-2">
                                            <i class="bi bi-calendar3 me-1"></i>
                                            {{ \Carbon\Carbon::parse(request('selectedDate', now()->toDateString()))->locale('id')->translatedFormat('d F Y') }}
                                        </span>
                                    </div>

                                    <form method="get" action="{{ route('staffSubdit.dashboard.index') }}" class="row g-3 align-items-end">
                                        <div class="col-12 col-md-3">
                                            <label for="selectedDate" class="form-label fs-8 fw-bold text-uppercase text-gray-600">Tanggal</label>
                                            <input type="date" name="selectedDate" id="selectedDate"
                                                class="form-control form-control-sm form-control-solid"
                                                value="{{ request('selectedDate', now()->toDateString()) }}">
                                        </div>
                                        <div class="col-6 col-md-2">
                                            <label for="startTime" class="form-label fs-8 fw-bold text-uppercase text-gray-600">Waktu Mulai</label>
                                            <input type="time" name="startTime" id="startTime"
                                                class="form-control form-control-sm form-control-solid"
                                                value="{{ request('startTime', '00:00') }}">
                                        </div>
                                        <div class="col-6 col-md-2">
                                            <label for="endTime" class="form-label fs-8 fw-bold text-uppercase text-gray-600">Waktu Selesai</label>
                                            <input type="time" name="endTime" id="endTime"
                                                class="form-control form-control-sm form-control-solid"
                                                value="{{ request('endTime', '23:59') }}">
                                        </div>
                                        <div class="col-12 col-md-5 d-flex justify-content-md-end gap-2">
                                            <button type="submit" id="submitFilter" class="btn btn-sm btn-primary fw-bold px-5" style="background:#002147; border:none;">
                                                <i class="bi bi-search text-warning me-1"></i> Tampilkan
                                            </button>
                                            <a href="{{ route('staffSubdit.dashboard.index') }}" class="btn btn-sm btn-light-danger fw-bold px-4">
                                                <i class="bi bi-arrow-counterclockwise me-1"></i> Segarkan
                                            </a>
                                        </div>
                                    </form>
                                </div>
                            </div>

                            <!-- Modern KPI Stat Cards -->
                            <div class="row g-5 mb-6">
                                <div class="col-12 col-sm-6 col-xl-3">
                                    <a href="{{ route('staffSubdit.ticket.index', array_merge(request()->query(), ['status_id' => 2, 'TicketDiterima' => $tiket_masuk, 'year' => now()->year, 'month' => now()->format('m')])) }}"
                                        class="text-decoration-none d-block h-100">
                                        <div class="dashboard-kpi-card" style="border-top: 3px solid #dc2626;">
                                            <div class="d-flex align-items-center justify-content-between">
                                                <div>
                                                    <div class="kpi-label mb-1">Tiket Masuk</div>
                                                    <div class="kpi-value text-danger">{{ $tiket_masuk }}</div>
                                                    <div class="text-muted fs-9 mt-2">Klik untuk lihat detail <i class="bi bi-arrow-right ms-1"></i></div>
                                                </div>
                                                <div class="kpi-icon" style="background:#fee2e2; color:#dc2626;">
                                                    <i class="bi bi-inbox-fill"></i>
                                                </div>
                                            </div>
                                        </div>
                                    </a>
                                </div>

                                <div class="col-12 col-sm-6 col-xl-3">
                                    <a href="{{ route('staffSubdit.ticket.index', array_merge(request()->query(), ['status_id' => 3, 'TicketProses' => $tiket_proses, 'year' => now()->year, 'month' => now()->format('m')])) }}"
                                        class="text-decoration-none d-block h-100">
                                        <div class="dashboard-kpi-card" style="border-top: 3px solid #ea580c;">
                                            <div class="d-flex align-items-center justify-content-between">
                                                <div>
                                                    <div class="kpi-label mb-1">Tiket Dalam Proses</div>
                                                    <div class="kpi-value" style="color:#ea580c;">{{ $tiket_proses }}</div>
                                                    <div class="text-muted fs-9 mt-2">Klik untuk lihat detail <i class="bi bi-arrow-right ms-1"></i></div>
                                                </div>
                                                <div class="kpi-icon" style="background:#ffedd5; color:#ea580c;">
                                                    <i class="bi bi-hourglass-split"></i>
                                                </div>
                                            </div>
                                        </div>
                                    </a>
                                </div>

                                <div class="col-12 col-sm-6 col-xl-3">
                                    <a href="{{ route('staffSubdit.ticket.index', array_merge(request()->query(), ['status_id' => 4, 'TicketSelesai' => $tiket_selesai, 'year' => now()->year, 'month' => now()->format('m')])) }}"
                                        class="text-decoration-none d-block h-100">
                                        <div class="dashboard-kpi-card" style="border-top: 3px solid #16a34a;">
                                            <div class="d-flex align-items-center justify-content-between">
                                                <div>
                                                    <div class="kpi-label mb-1">Tiket Selesai</div>
                                                    <div class="kpi-value text-success">{{ $tiket_selesai }}</div>
                                                    <div class="text-muted fs-9 mt-2">Klik untuk lihat detail <i class="bi bi-arrow-right ms-1"></i></div>
                                                </div>
                                                <div class="kpi-icon" style="background:#dcfce7; color:#16a34a;">
                                                    <i class="bi bi-check-circle-fill"></i>
                                                </div>
                                            </div>
                                        </div>
                                    </a>
                                </div>

                                <div class="col-12 col-sm-6 col-xl-3">
                                    <div class="dashboard-kpi-card" style="border-top: 3px solid #002147;">
                                        <div class="d-flex align-items-center justify-content-between">
                                            <div>
                                                <div class="kpi-label mb-1">Total Tiket</div>
                                                <div class="kpi-value" style="color:#002147;">{{ $total_tiket }}</div>
                                                <div class="text-muted fs-9 mt-2">Akumulasi periode filter</div>
                                            </div>
                                            <div class="kpi-icon" style="background:#e0e7ff; color:#002147;">
                                                <i class="bi bi-ticket-perforated-fill"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Modern Chart Card -->
                            <div class="card card-flush shadow-sm border-0">
                                <div class="card-header border-0 bg-primary py-5">
                                    <h3 id="cardTitle" class="card-title fw-bolder text-white mb-0">
                                        <i class="bi bi-bar-chart-line-fill text-warning me-2"></i>
                                        Tiket Perhari - {{ $month ? \Carbon\Carbon::create()->month($month)->format('F') : 'Mingguan' }} {{ $year ?? now()->year }}
                                    </h3>
                                </div>
                                <div class="card-body p-6">
                                    <canvas id="TodaydailyDataChart" width="80%" height="22px"></canvas>
                                </div>
                            </div>
                        </div>

                    </div>

                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const selectedDate = urlParams.get('selectedDate') || new Date().toISOString().split('T')[
                0]; // Default ke hari ini
            const startTime = urlParams.get('startTime') || '00:00';
            const endTime = urlParams.get('endTime') || '23:59';

            fetchAndRenderChart(selectedDate, startTime, endTime);

            function fetchAndRenderChart(selectedDate, startTime, endTime) {
                fetch(
                        `{{ route('staffSubdit.tickets.todaydailychart') }}?selectedDate=${encodeURIComponent(selectedDate)}&startTime=${encodeURIComponent(startTime)}&endTime=${encodeURIComponent(endTime)}`
                    )
                    .then(response => response.json())
                    .then(data => {
                        const ctx = document.getElementById('TodaydailyDataChart').getContext('2d');

                        // Hapus chart sebelumnya jika ada
                        if (window.todaysChart) {
                            window.todaysChart.destroy();
                        }

                        // Buat chart baru
                        window.todaysChart = new Chart(ctx, {
                            type: 'bar',
                            data: {
                                labels: ['Shift 1 (07:00-15:00)', 'Shift 2 (15:00-23:00)',
                                    'Shift 3 (23:00-07:00)'
                                ],
                                datasets: [{
                                        label: 'Tiket Masuk',
                                        data: data.ticketsCreated,
                                        backgroundColor: 'rgba(255, 99, 132, 0.5)',
                                        borderColor: 'rgba(255, 99, 132, 1)',
                                        borderWidth: 1,
                                    },
                                    {
                                        label: 'Tiket Selesai',
                                        data: data.ticketsClosed,
                                        backgroundColor: 'rgba(75, 192, 192, 0.5)',
                                        borderColor: 'rgba(75, 192, 192, 1)',
                                        borderWidth: 1,
                                    },
                                ],
                            },
                            options: {
                                responsive: true,
                                plugins: {
                                    legend: {
                                        position: 'top'
                                    },
                                    tooltip: {
                                        callbacks: {
                                            label: function(tooltipItem) {
                                                return tooltipItem.dataset.label + ': ' +
                                                    tooltipItem.raw;
                                            },
                                        },
                                    },
                                },
                                scales: {
                                    x: {
                                        title: {
                                            display: true,
                                            text: 'Shift'
                                        }
                                    },
                                    y: {
                                        beginAtZero: true,
                                        title: {
                                            display: true,
                                            text: 'Jumlah Tiket'
                                        }
                                    },
                                },
                            },
                        });
                    })
                    .catch(error => console.error('Error fetching chart data:', error));
            }
        });
    </script>

@endsection
