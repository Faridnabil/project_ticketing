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

    {{-- Riwayat Tiket --}}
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
    {{-- card title --}}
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
    {{-- card main --}}
    <div class="post" id="kt_post">
        <div id="kt_content_container" class="container">
            <div class="row">
                <!--begin::Col-->
                <div class="col-xxl-12 ">

                    <div class="Header" style="margin-bottom: 25px; padding-left: 5px;">
                        <ul class="nav custom-tabs" role="tablist">
                            <li class="nav-item">
                                <a class="btn-custom font-regular {{ request()->routeIs('helpdesk.dashboard.index') ? 'active' : '' }}"
                                    href="{{ route('helpdesk.dashboard.index') }}">
                                    Data Harian Ini
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="btn-custom font-regular {{ request()->routeIs('helpdesk.dashboard.indexAll') ? 'active' : '' }}"
                                    href="{{ route('helpdesk.dashboard.indexAll') }}">
                                    Data Keseluruhan
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="btn-custom font-regular {{ request()->routeIs('helpdesk.dashboard.indexProblem') ? 'active' : '' }}"
                                    href="{{ route('helpdesk.dashboard.indexProblem') }}">
                                    Laporan Permasalahan Tiket
                                </a>
                            </li>
                        </ul>
                    </div>


                    <div class="tab-content">
                        <!-- Modern Filter Grafik Card -->
                        <div class="card card-flush shadow-sm border-0 mb-6">
                            <div class="card-body p-5">
                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="symbol symbol-35px symbol-circle">
                                            <span class="symbol-label bg-light-primary text-primary">
                                                <i class="bi bi-funnel-fill fs-5"></i>
                                            </span>
                                        </span>
                                        <div>
                                            <h3 class="fw-bolder text-dark fs-6 mb-0">Filter Periode Data Keseluruhan</h3>
                                            <span class="text-muted fs-8">Pilih tahun dan bulan untuk menganalisis tren keseluruhan tiket</span>
                                        </div>
                                    </div>
                                    <span class="badge badge-light-info fw-bold fs-8 px-3 py-2">
                                        <i class="bi bi-calendar-range me-1"></i>
                                        @if(request('year') && request('year') !== 'all')
                                            {{ request('month') && request('month') !== 'all' ? \Carbon\Carbon::create()->month((int) request('month'))->locale('id')->translatedFormat('F') . ' ' : '' }}{{ request('year') }}
                                        @else
                                            Semua Tahun
                                        @endif
                                    </span>
                                </div>

                                <div class="row g-3 align-items-end">
                                    <div class="col-12 col-md-3">
                                        <label for="filterYear" class="form-label fs-8 fw-bold text-uppercase text-gray-600">Tahun</label>
                                        <select id="filterYear" class="form-select form-select-sm form-select-solid">
                                            <option value="all" selected>Semua Tahun</option>
                                            @foreach (range(now()->year - 5, now()->year + 1) as $y)
                                                <option value="{{ $y }}">{{ $y }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-3">
                                        <label for="filterMonth" class="form-label fs-8 fw-bold text-uppercase text-gray-600">Bulan</label>
                                        <select id="filterMonth" class="form-select form-select-sm form-select-solid" disabled>
                                            <option value="all" selected>Semua Bulan</option>
                                            @foreach (range(1, 12) as $m)
                                                <option value="{{ $m }}">
                                                    {{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-6 d-flex justify-content-md-end gap-2">
                                        <button id="applyFilter" class="btn btn-sm btn-primary fw-bold px-5" style="background:#002147; border:none;">
                                            <i class="bi bi-search text-warning me-1"></i> Tampilkan
                                        </button>
                                        <button id="resetFilter" class="btn btn-sm btn-light-danger fw-bold px-4">
                                            <i class="bi bi-arrow-counterclockwise me-1"></i> Atur Ulang
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <script>
                        document.addEventListener('DOMContentLoaded', function () {
                            const filterYear = document.getElementById('filterYear');
                            const filterMonth = document.getElementById('filterMonth');
                            const applyFilter = document.getElementById('applyFilter');
                            const resetFilter = document.getElementById('resetFilter');

                            // Ambil parameter dari URL jika ada
                            const urlParams = new URLSearchParams(window.location.search);
                            let savedYear = urlParams.get('year') || "all";
                            let savedMonth = urlParams.get('month') || "all";

                            // Set nilai dari parameter yang tersimpan
                            filterYear.value = savedYear;
                            filterMonth.value = savedMonth;

                            // Jika tahun telah dipilih selain "Semua Tahun", maka bulan diaktifkan
                            filterMonth.disabled = savedYear === "all";

                            filterYear.addEventListener('change', function () {
                                if (filterYear.value === "all") {
                                    filterMonth.value = "all";
                                    filterMonth.disabled = true;
                                } else {
                                    filterMonth.disabled = false;
                                }
                            });

                            applyFilter.addEventListener('click', function () {
                                const year = filterYear.value;
                                const month = filterMonth.value;

                                const url = new URL(window.location.href);
                                url.searchParams.set('year', year);
                                url.searchParams.set('month', month);

                                window.location.href = url.toString();
                            });

                            resetFilter.addEventListener('click', function () {
                                window.location.href = window.location.pathname; // Reset ke semua data
                            });
                        });
                        </script>


                        <div class="col-xl-12">
                            <!-- Modern KPI Stat Cards -->
                            <div class="row g-5 mb-6">
                                <div class="col-12 col-sm-6 col-xl-3">
                                    <a href="{{ route('helpdesk.ticket.index', array_merge(request()->query(), ['status_id' => 2, 'TicketDiterima' => $tiket_masuk])) }}"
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
                                    <a href="{{ route('helpdesk.ticket.index', array_merge(request()->query(), ['status_id' => 3, 'TicketProses' => $tiket_proses])) }}"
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
                                    <a href="{{ route('helpdesk.ticket.index', array_merge(request()->query(), ['status_id' => 4, 'TicketSelesai' => $tiket_selesai])) }}"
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
                                                <div class="text-muted fs-9 mt-2">Akumulasi data keseluruhan</div>
                                            </div>
                                            <div class="kpi-icon" style="background:#e0e7ff; color:#002147;">
                                                <i class="bi bi-ticket-perforated-fill"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            @php
                                $selectedYear = request('year'); // Ambil nilai tahun dari request
                                $selectedMonth = request('month'); // Ambil nilai bulan dari request
                            @endphp

                            @if(!$selectedYear || $selectedYear === 'all')
                                <!-- Default Yearly Summary -->
                                <div class="row" id="yearlySummaryContainer">
                                    <div class="col-xxl-12">
                                        <div class="card card-flush shadow-sm border-0">
                                            <div class="card-header border-0 bg-primary py-5">
                                                <h3 class="card-title fw-bolder text-white mb-0">
                                                    <i class="bi bi-bar-chart-line-fill text-warning me-2"></i>
                                                    Total Tiket Pertahun
                                                </h3>
                                            </div>
                                            <div class="card-body p-6">
                                                <canvas id="yearlySummaryChart" width="80%" height="22px"></canvas>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @else
                                @if($selectedMonth && $selectedMonth !== 'all')
                                    <div class="row mb-6">
                                        <div class="col-xxl-12">
                                            <div class="card card-flush shadow-sm border-0">
                                                <div class="card-header border-0 bg-primary py-5">
                                                    <h3 id="cardTitle" class="card-title fw-bolder text-white mb-0">
                                                        <i class="bi bi-graph-up text-warning me-2"></i>
                                                        Tiket Perbulan - {{ \Carbon\Carbon::create()->month($selectedMonth)->format('F') }} {{ $selectedYear }}
                                                    </h3>
                                                </div>
                                                <div class="card-body p-6">
                                                    <canvas id="dailyDataChart" width="80%" height="22px"></canvas>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                <div class="row">
                                    <!-- Left Column -->
                                    <div class="col-xxl-12">
                                        <div class="card card-flush shadow-sm border-0">
                                            <div class="card-header border-0 bg-primary py-5">
                                                <h3 id="cardTitle2" class="card-title fw-bolder text-white mb-0">
                                                    <i class="bi bi-bar-chart-line-fill text-warning me-2"></i>
                                                    Tiket Pertahun - {{ $selectedYear }}
                                                </h3>
                                            </div>
                                            <div class="card-body p-6">
                                                <canvas id="ticketChart" width="80%" height="22px"></canvas>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif


                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    {{-- DATA TIKET GRAFIK --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const filterYear = document.getElementById('filterYear');
            const filterMonth = document.getElementById('filterMonth');
            const applyFilter = document.getElementById('applyFilter');
            const resetFilter = document.getElementById('resetFilter');

            const dailyChartEl = document.getElementById('dailyDataChart');
            const yearlyChartEl = document.getElementById('ticketChart');

            let dailyDataChart, ticketChart;

            function getSavedFilters() {
                const params = new URLSearchParams(window.location.search);
                return {
                    year: params.get('year') || 'all',
                    month: params.get('month') || 'all'
                };
            }

            function updateURL(year, month) {
                const url = new URL(window.location.href);
                url.searchParams.set('year', year);
                url.searchParams.set('month', month);
                window.location.href = url.toString();
            }

            function updateCharts(year, month) {
                let urlDaily = `/helpdesk/tickets/dailyChart`;
                let urlYearly = `/helpdesk/tickets/chart`;

                if (year !== "all") {
                    urlDaily += `?year=${year}`;
                    urlYearly += `?year=${year}`;
                    if (month !== "all") {
                        urlDaily += `&month=${month}`;
                        urlYearly += `&month=${month}`;
                    }
                }

                // Hanya fetch & render grafik harian jika canvas-nya ada di DOM
                if (dailyChartEl) {
                    const ctxDaily = dailyChartEl.getContext('2d');
                    fetch(urlDaily)
                        .then(response => response.json())
                        .then(data => {
                            if (dailyDataChart) dailyDataChart.destroy();

                            const selectedYear = savedFilters.year !== 'all' ? parseInt(savedFilters.year) : new Date().getFullYear();
                            const selectedMonth = savedFilters.month !== 'all' ? parseInt(savedFilters.month) - 1 : new Date().getMonth();

                            const hariIndonesia = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

                            const labelsWithDay = data.days.map(day => {
                                const date = new Date(selectedYear, selectedMonth, day);
                                return `${hariIndonesia[date.getDay()]}, ${day}`;
                            });

                            dailyDataChart = new Chart(ctxDaily, {
                                type: 'line',
                                data: {
                                    labels: labelsWithDay,
                                    datasets: [
                                        {
                                            label: 'Total Tiket',
                                            data: data.ticketsCreated,
                                            backgroundColor: 'rgba(54, 162, 235, 0.2)',
                                            borderColor: 'rgba(54, 162, 235, 1)',
                                            borderWidth: 1,
                                            fill: true
                                        },
                                        {
                                            label: 'Tiket Selesai Harian',
                                            data: data.ticketsClosed,
                                            backgroundColor: 'rgba(75, 192, 75, 0.2)',
                                            borderColor: 'rgba(75, 192, 75, 1)',
                                            borderWidth: 1,
                                            fill: true
                                        }
                                    ]
                                }
                            });
                        });
                }

                // Hanya fetch & render grafik bulanan/tahunan jika canvas-nya ada di DOM
                if (yearlyChartEl) {
                    const ctxYearly = yearlyChartEl.getContext('2d');
                    fetch(urlYearly)
                        .then(response => response.json())
                        .then(data => {
                            if (ticketChart) ticketChart.destroy();
                            ticketChart = new Chart(ctxYearly, {
                                type: 'bar',
                                data: {
                                    labels: data.months,
                                    datasets: [
                                        {
                                            label: 'Total Tiket',
                                            backgroundColor: 'rgba(54, 162, 235, 0.2)',
                                            borderColor: 'rgba(54, 162, 235, 1)',
                                            data: data.tickets
                                        },
                                        {
                                            label: 'Tiket Selesai',
                                            backgroundColor: 'rgba(75, 192, 75, 0.2)',
                                            borderColor: 'rgba(75, 192, 75, 1)',
                                            data: data.ticketsClosed
                                        }
                                    ]
                                }
                            });
                        });
                }
            }

            const savedFilters = getSavedFilters();
            filterYear.value = savedFilters.year;
            filterMonth.value = savedFilters.month;
            filterMonth.disabled = savedFilters.year === 'all';

            updateCharts(savedFilters.year, savedFilters.month);

            filterYear.addEventListener('change', function () {
                filterMonth.disabled = filterYear.value === 'all';
                if (filterYear.value === 'all') {
                    filterMonth.value = 'all';
                }
            });

            applyFilter.addEventListener('click', function () {
                updateURL(filterYear.value, filterMonth.value);
            });

            resetFilter.addEventListener('click', function () {
                window.location.href = window.location.pathname;
            });
        });

    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const ctxYearSummary = document.getElementById('yearlySummaryChart').getContext('2d');
            let yearlySummaryChart;

            function loadYearlySummary() {
                fetch('/helpdesk/tickets/yearlySummary')
                    .then(response => response.json())
                    .then(data => {
                        if (yearlySummaryChart) yearlySummaryChart.destroy();

                        yearlySummaryChart = new Chart(ctxYearSummary, {
                            type: 'bar',
                            data: {
                                labels: data.years,
                                datasets: [
                                    {
                                        label: 'Total Tiket',
                                        backgroundColor: 'rgba(54, 162, 235, 0.5)',
                                        borderColor: 'rgba(54, 162, 235, 1)',
                                        borderWidth: 1,
                                        data: data.total_tickets
                                    },
                                    {
                                        label: 'Tiket Selesai',
                                        backgroundColor: 'rgba(75, 192, 192, 0.5)',
                                        borderColor: 'rgba(75, 192, 192, 1)',
                                        borderWidth: 1,
                                        data: data.closed_tickets
                                    }
                                ]
                            },
                            options: {
                                responsive: true,
                                scales: {
                                    y: {
                                        beginAtZero: true
                                    }
                                }
                            }
                        });
                    });
            }

            loadYearlySummary();
        });

    </script>
@endsection
