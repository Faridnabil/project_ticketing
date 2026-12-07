@extends('layouts.dashboard.app')

@section('title')
    Dashboard | SIAK Dukcapil
@endsection

@section('content')
    <style>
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

        .font-regular {
            font-size: 0.95rem;
            font-weight: 600;
        }
    </style>

    <!--begin::Toolbar-->
    <div class="toolbar" id="kt_toolbar">
        <div id="kt_toolbar_container" class="container-fluid d-flex flex-stack">
            <div data-kt-place="true" data-kt-place-mode="prepend"
                data-kt-place-parent="{default: '#kt_content_container', 'lg': '#kt_toolbar_container'}"
                class="page-title d-flex align-items-center me-3 flex-wrap mb-5 mb-lg-0 lh-1">
                <h1 class="d-flex align-items-center text-dark fw-bolder my-1 fs-3">Dashboard
                    <span class="h-20px border-gray-200 border-start ms-3 mx-2"></span>
                    <small class="text-muted fs-7 fw-bold my-1 ms-1">Laporan Permasalahan Tiket</small>
                </h1>
            </div>
        </div>
    </div>
    <!--end::Toolbar-->

    <div class="post" id="kt_post">
        <div id="kt_content_container" class="container">
            <div class="row">
                <div class="col-xxl-12">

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
                        <div class="tab-pane fade show active" id="harian" role="tabpanel">
                            <!-- Modern Filter Card -->
                            <div class="card card-flush shadow-sm border-0 mb-6">
                                <div class="card-body p-5">
                                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="symbol symbol-35px symbol-circle">
                                                <span class="symbol-label bg-light-primary text-primary">
                                                    <i class="bi bi-geo-alt-fill fs-5"></i>
                                                </span>
                                            </span>
                                            <div>
                                                <h3 class="fw-bolder text-dark fs-6 mb-0">Filter Laporan Permasalahan Tiket per Daerah</h3>
                                                <span class="text-muted fs-8">Saring berdasarkan tahun, bulan, kategori permasalahan, dan provinsi</span>
                                            </div>
                                        </div>
                                        <span class="badge badge-light-warning fw-bold fs-8 px-3 py-2 text-dark">
                                            <i class="bi bi-bar-chart-steps me-1 text-warning"></i> Top 10 Daerah
                                        </span>
                                    </div>

                                    <form id="filterForm">
                                        <div class="row g-3 align-items-end">
                                            <div class="col-6 col-md-2">
                                                <label for="year" class="form-label fs-8 fw-bold text-uppercase text-gray-600">Tahun</label>
                                                <select class="form-select form-select-sm form-select-solid" id="year" name="year">
                                                    <option value="all">Semua Tahun</option>
                                                    @foreach($years as $y)
                                                        <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-6 col-md-2">
                                                <label for="month" class="form-label fs-8 fw-bold text-uppercase text-gray-600">Bulan</label>
                                                <select class="form-select form-select-sm form-select-solid" id="month" name="month">
                                                    <option value="all">Semua Bulan</option>
                                                    @for($i = 1; $i <= 12; $i++)
                                                        <option value="{{ $i }}" {{ $month == $i ? 'selected' : '' }}>
                                                            {{ DateTime::createFromFormat('!m', $i)->format('F') }}
                                                        </option>
                                                    @endfor
                                                </select>
                                            </div>
                                            <div class="col-6 col-md-2">
                                                <label for="category_id" class="form-label fs-8 fw-bold text-uppercase text-gray-600">Kategori</label>
                                                <select class="form-select form-select-sm form-select-solid" id="category_id" name="category_id">
                                                    <option value="all">Semua Kategori</option>
                                                    @foreach($categories as $cat)
                                                        <option value="{{ $cat->id }}" {{ $categoryId == $cat->id ? 'selected' : '' }}>
                                                            {{ $cat->category_name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-6 col-md-3">
                                                <label for="province_id" class="form-label fs-8 fw-bold text-uppercase text-gray-600">Provinsi</label>
                                                <select class="form-select form-select-sm form-select-solid" id="province_id" name="province_id">
                                                    <option value="all">Semua Provinsi</option>
                                                    @foreach($provinces as $province)
                                                        <option value="{{ $province->id }}" {{ $provinceId == $province->id ? 'selected' : '' }}>
                                                            {{ $province->province_name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-12 col-md-3 d-flex justify-content-md-end gap-2">
                                                <button type="submit" class="btn btn-sm btn-primary fw-bold flex-grow-1" style="background:#002147; border:none;">
                                                    <i class="bi bi-search text-warning me-1"></i> Tampilkan
                                                </button>
                                                <button id="resetFilter" type="button" class="btn btn-sm btn-light-danger fw-bold px-3" title="Atur Ulang">
                                                    <i class="bi bi-arrow-counterclockwise"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>

                            <!-- Chart Card -->
                            <div class="card card-flush shadow-sm border-0 mb-6">
                                <div class="card-header border-0 bg-primary py-5">
                                    <h3 class="card-title fw-bolder text-white mb-0">
                                        <i class="bi bi-bar-chart-fill text-warning me-2"></i>
                                        10 Daerah dengan Permasalahan Terbanyak
                                    </h3>
                                </div>
                                <div class="card-body p-6">
                                    <div style="position: relative; height: 320px;">
                                        <canvas id="problemChart"></canvas>
                                    </div>
                                </div>
                            </div>

                            <!-- Detail Table Card -->
                            <div class="card card-flush shadow-sm border-0">
                                <div class="card-header border-0 pt-6 pb-2">
                                    <div class="card-title flex-column align-items-start">
                                        <h3 class="fw-bolder text-dark fs-4 mb-1">Detail Kategori Permasalahan</h3>
                                        <span class="text-muted fs-8">Rincian sebaran kategori tiket pada masing-masing daerah</span>
                                    </div>
                                </div>
                                <div class="card-body pt-2">
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle table-row-dashed fs-7 gy-4">
                                            <thead>
                                                <tr class="text-start text-gray-500 fw-bolder fs-8 text-uppercase gs-0 border-bottom border-gray-200">
                                                    <th class="ps-4">Provinsi</th>
                                                    <th>Kota/Kabupaten</th>
                                                    <th>Kategori</th>
                                                    <th class="text-center pe-4">Jumlah Tiket</th>
                                                </tr>
                                            </thead>
                                            <tbody class="fw-semibold text-gray-700">
                                                @forelse($tableData as $data)
                                                    <tr>
                                                        <td class="ps-4 fw-bold text-gray-800">{{ $data['province'] }}</td>
                                                        <td>{{ $data['city'] }}</td>
                                                        <td>{!! $data['categories_html'] !!}</td>
                                                        <td class="text-center pe-4">
                                                            <span class="badge badge-light-primary fw-bolder px-3 py-2">{{ $data['total'] }}</span>
                                                        </td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="4" class="text-center text-muted py-8">
                                                            <i class="bi bi-inbox fs-2 d-block mb-2 text-gray-400"></i>
                                                            Tidak ada data permasalahan ditemukan
                                                        </td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            let problemChart = null;

            function initChart(chartData) {
                const canvas = document.getElementById('problemChart');
                if (!canvas) {
                    console.error('Canvas element not found!');
                    return;
                }
                const ctx = canvas.getContext('2d');

                const labels = chartData.map(item => item.label);
                const data = chartData.map(item => item.total);
                const backgroundColors = chartData.map(item => item.color);

                if (problemChart) {
                    problemChart.destroy();
                }

                problemChart = new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: 'Jumlah Tiket',
                            data: data,
                            backgroundColor: backgroundColors,
                            borderColor: backgroundColors,
                            borderWidth: 1,
                            barThickness: 25,
                            borderRadius: 6,
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: {
                            padding: {
                                right: 100
                            }
                        },
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return `Total: ${context.raw} tiket`;
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                beginAtZero: true,
                                grid: {
                                    display: false
                                },
                                ticks: {
                                    stepSize: 1
                                },
                                grace: '20%'
                            },
                            y: {
                                grid: {
                                    display: false
                                },
                                ticks: {
                                    font: {
                                        size: 11,
                                        weight: 'bold'
                                    }
                                }
                            }
                        }
                    },
                    plugins: [{
                        id: 'absolute-labels',
                        afterDraw: (chart) => {
                            const ctx = chart.ctx;
                            chart.data.datasets.forEach((dataset, i) => {
                                const meta = chart.getDatasetMeta(i);
                                meta.data.forEach((bar, index) => {
                                    const val = dataset.data[index];
                                    ctx.fillStyle = '#0f172a';
                                    ctx.font = 'bold 12px Arial';
                                    ctx.textAlign = 'left';
                                    ctx.textBaseline = 'middle';
                                    ctx.fillText(val, bar.x + 8, bar.y);
                                });
                            });
                        }
                    }]
                });
            }

            initChart(@json($chartData));

            $('#resetFilter').on('click', function () {
                $('#year').val('all').trigger('change');
                $('#month').val('all').trigger('change');
                $('#category_id').val('all').trigger('change');
                $('#province_id').val('all').trigger('change');

                $('#filterForm').submit();
            });

            $('#filterForm').on('submit', function(e) {
                e.preventDefault();

                const formData = $(this).serialize();
                const url = "{{ route('helpdesk.dashboard.indexProblem') }}";

                $.ajax({
                    url: url,
                    type: 'GET',
                    data: formData,
                    success: function(response) {
                        initChart(response.chartData);

                        let tableHtml = '';
                        if (response.tableData.length > 0) {
                            response.tableData.forEach(function(data) {
                                tableHtml += `
                                    <tr>
                                        <td class="ps-4 fw-bold text-gray-800">${data.province}</td>
                                        <td>${data.city}</td>
                                        <td>${data.categories_html}</td>
                                        <td class="text-center pe-4">
                                            <span class="badge badge-light-primary fw-bolder px-3 py-2">${data.total}</span>
                                        </td>
                                    </tr>
                                `;
                            });
                        } else {
                            tableHtml = `
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-8">
                                        <i class="bi bi-inbox fs-2 d-block mb-2 text-gray-400"></i>
                                        Tidak ada data permasalahan ditemukan
                                    </td>
                                </tr>
                            `;
                        }
                        $('table tbody').html(tableHtml);
                    },
                    error: function(xhr) {
                        console.error('Error:', xhr.responseText);
                    }
                });
            });
        });
    </script>
@endsection
