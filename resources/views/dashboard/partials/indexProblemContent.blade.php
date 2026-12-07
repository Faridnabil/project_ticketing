<style>
    .btn-custom {
        margin-right: 10px;
        border: 1px solid #e4e6ef;
        background-color: #ffffff;
        color: #7e8299;
        padding: 9px 20px;
        border-radius: 8px;
        display: inline-block;
        transition: all 0.2s ease-in-out;
        text-decoration: none !important;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.03);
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
        font-size: 0.9rem;
        font-weight: 600;
    }

    .region-accordion-card {
        border: 1px solid #eef0f5;
        border-radius: 12px;
        background: #ffffff;
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }

    .region-accordion-card:hover {
        border-color: #dbe3f0;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
    }

    .region-accordion-trigger {
        cursor: pointer;
        background: #ffffff;
        border: none;
        width: 100%;
        text-align: left;
        padding: 14px 16px;
    }

    .region-accordion-trigger .region-chevron {
        transition: transform 0.2s ease;
        color: #94a3b8;
    }

    .region-accordion-trigger[aria-expanded="true"] .region-chevron {
        transform: rotate(180deg);
        color: #475569;
    }

    .region-scroll-list {
        max-height: 415px;
        overflow-y: auto;
        padding-right: 4px;
    }

    .region-scroll-list::-webkit-scrollbar {
        width: 5px;
    }

    .region-scroll-list::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 4px;
    }

    .cat-mini-bar-track {
        width: 58px;
        height: 5px;
        background: #eef2f7;
        border-radius: 99px;
        overflow: hidden;
    }

    .cat-mini-bar-fill {
        height: 100%;
        border-radius: 99px;
    }
</style>

<!--begin::Toolbar-->
<div class="toolbar" id="kt_toolbar">
    <div id="kt_toolbar_container" class="container-fluid d-flex flex-stack">
        <div data-kt-place="true" data-kt-place-mode="prepend"
            data-kt-place-parent="{default: '#kt_content_container', 'lg': '#kt_toolbar_container'}"
            class="page-title d-flex align-items-center me-3 flex-wrap mb-3 mb-lg-0 lh-1">
            <h1 class="d-flex align-items-center text-dark fw-bolder my-1 fs-3">Dashboard
                <span class="h-20px border-gray-200 border-start ms-3 mx-2"></span>
                <small class="text-muted fs-7 fw-bold my-1 ms-1">Laporan Permasalahan Tiket</small>
            </h1>
        </div>
    </div>
</div>
<!--end::Toolbar-->

<div class="post" id="kt_post">
    <div id="kt_content_container" class="container-fluid">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
            <ul class="nav custom-tabs" role="tablist">
                <li class="nav-item">
                    <a class="btn-custom font-regular {{ request()->routeIs($routePrefix . '.dashboard.index') ? 'active' : '' }}"
                        href="{{ route($routePrefix . '.dashboard.index') }}">
                        Data Harian Ini
                    </a>
                </li>
                <li class="nav-item">
                    <a class="btn-custom font-regular {{ request()->routeIs($routePrefix . '.dashboard.indexAll') ? 'active' : '' }}"
                        href="{{ route($routePrefix . '.dashboard.indexAll') }}">
                        Data Keseluruhan
                    </a>
                </li>
                <li class="nav-item">
                    <a class="btn-custom font-regular {{ request()->routeIs($routePrefix . '.dashboard.indexProblem') ? 'active' : '' }}"
                        href="{{ route($routePrefix . '.dashboard.indexProblem') }}">
                        Laporan Permasalahan Tiket
                    </a>
                </li>
            </ul>
            <div>
                <button id="btnExportProblemPdf" type="button" class="btn btn-sm btn-danger fw-bold px-4 shadow-sm" title="Export PDF Detail Sesuai Filter">
                    <i class="bi bi-file-earmark-pdf-fill me-1"></i> Export PDF
                </button>
            </div>
        </div>

        <!-- Compact Filter Card -->
        <div class="card card-flush shadow-sm border-0 mb-4">
            <div class="card-body py-3 px-5">
                <form id="filterForm">
                    <div class="row g-3 align-items-end">
                        <div class="col-6 col-md-2">
                            <label for="date" class="form-label fs-9 fw-bold text-uppercase text-gray-600 mb-1">Harian (Tanggal)</label>
                            <input type="date" class="form-control form-control-sm form-control-solid" id="date" name="date" value="{{ $date ?? '' }}">
                        </div>
                        <div class="col-6 col-md-2">
                            <label for="year" class="form-label fs-9 fw-bold text-uppercase text-gray-600 mb-1">Tahun</label>
                            <select class="form-select form-select-sm form-select-solid" id="year" name="year">
                                <option value="all">Semua Tahun</option>
                                @foreach($years as $y)
                                    <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <label for="month" class="form-label fs-9 fw-bold text-uppercase text-gray-600 mb-1">Bulan</label>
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
                            <label for="category_id" class="form-label fs-9 fw-bold text-uppercase text-gray-600 mb-1">Kategori</label>
                            <select class="form-select form-select-sm form-select-solid" id="category_id" name="category_id">
                                <option value="all">Semua Kategori</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}" {{ $categoryId == $cat->id ? 'selected' : '' }}>
                                        {{ $cat->category_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <label for="province_id" class="form-label fs-9 fw-bold text-uppercase text-gray-600 mb-1">Provinsi</label>
                            <select class="form-select form-select-sm form-select-solid" id="province_id" name="province_id">
                                <option value="all">Semua Provinsi</option>
                                @foreach($provinces as $province)
                                    <option value="{{ $province->id }}" {{ $provinceId == $province->id ? 'selected' : '' }}>
                                        {{ $province->province_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-2 d-flex gap-2">
                            <button type="submit" class="btn btn-sm btn-primary fw-bold flex-grow-1 px-3" style="background:#002147; border:none;" title="Terapkan Filter">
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

        <!-- 1-Page Side-by-Side Layout -->
        <div class="row g-4 align-items-stretch">
            <!-- Kiri: Chart Top 10 Wilayah Bermasalah -->
            <div class="col-lg-7 d-flex">
                <div class="card card-flush shadow-sm border-0 w-100">
                    <div class="card-header border-0 pt-5 pb-2 px-6">
                        <div class="card-title flex-column align-items-start m-0">
                            <h3 class="fw-bolder text-dark fs-5 mb-1">Top 10 Wilayah Bermasalah</h3>
                            <span class="text-muted fs-8">
                                Berdasarkan jumlah tiket &mdash;
                                <span id="chartPeriodSubtitle">
                                    @if(!empty($date))
                                        Tanggal {{ \Carbon\Carbon::parse($date)->locale('id')->translatedFormat('d F Y') }}
                                    @elseif($year && $year !== 'all')
                                        Tahun {{ $year }}
                                    @else
                                        Semua Tahun
                                    @endif
                                </span>
                            </span>
                        </div>
                    </div>
                    <div class="card-body pt-2 pb-5 px-6">
                        <div style="position: relative; height: 400px;">
                            <canvas id="problemChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kanan: Rincian Wilayah (Accordion) -->
            <div class="col-lg-5 d-flex">
                <div class="card card-flush shadow-sm border-0 w-100">
                    <div class="card-header border-0 pt-5 pb-2 px-6">
                        <div class="card-title flex-column align-items-start m-0">
                            <h3 class="fw-bolder text-dark fs-5 mb-0">Rincian Wilayah</h3>
                        </div>
                    </div>
                    <div class="card-body pt-3 pb-5 px-5">
                        <div id="regionAccordionContainer" class="region-scroll-list">
                            @forelse($tableData as $idx => $data)
                                @php
                                    $collapseId = 'regionCollapse_' . $idx;
                                    $isFirst = ($idx === 0);
                                    $cats = $data['categories'] ?? [];
                                    $regionTotal = max(1, (int) ($data['total'] ?? 1));
                                @endphp
                                <div class="region-accordion-card mb-3 overflow-hidden">
                                    <button type="button"
                                            class="region-accordion-trigger d-flex align-items-center justify-content-between gap-3"
                                            data-bs-toggle="collapse"
                                            data-bs-target="#{{ $collapseId }}"
                                            aria-expanded="{{ $isFirst ? 'true' : 'false' }}">
                                        <div class="d-flex align-items-center gap-3 min-w-0">
                                            <span style="width: 4px; height: 32px; border-radius: 4px; background: {{ $data['color'] ?? '#36A2EB' }}; flex-shrink: 0;"></span>
                                            <div class="min-w-0">
                                                <div class="fw-bolder text-gray-900 fs-7 text-uppercase text-truncate" title="{{ $data['label'] ?? $data['province'] }}">
                                                    {{ $data['label'] ?? $data['province'] }}
                                                </div>
                                                <div class="text-muted fs-9 fw-bold text-uppercase mt-1">
                                                    RANKING {{ $data['rank'] ?? ($idx + 1) }}
                                                </div>
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-center gap-3 shrink-0">
                                            <div class="text-end lh-sm">
                                                <div class="fw-bolder text-dark fs-5">{{ $data['total'] }}</div>
                                                <div class="text-muted fs-9">Tiket</div>
                                            </div>
                                            <i class="bi bi-chevron-down fs-7 region-chevron"></i>
                                        </div>
                                    </button>
                                    <div id="{{ $collapseId }}" class="collapse {{ $isFirst ? 'show' : '' }}" data-bs-parent="#regionAccordionContainer">
                                        <div class="px-5 pb-4 pt-2 border-top border-gray-100 bg-light-light">
                                            <div class="d-flex align-items-center justify-content-between mb-3">
                                                <span class="text-muted fw-bolder fs-9 text-uppercase ls-1">Rincian Kategori</span>
                                                <span class="text-muted fst-italic fs-9">{{ count($cats) }} Kategori</span>
                                            </div>
                                            @forelse($cats as $cat)
                                                @php
                                                    $pct = min(100, max(8, round(($cat['total'] / $regionTotal) * 100)));
                                                @endphp
                                                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                                    <div class="d-flex align-items-center gap-2 min-w-0">
                                                        <span style="width: 6px; height: 6px; border-radius: 50%; background: {{ $cat['color'] ?? '#36A2EB' }}; flex-shrink: 0;"></span>
                                                        <span class="text-gray-700 fs-8 fw-semibold text-truncate">{{ $cat['name'] }}</span>
                                                    </div>
                                                    <div class="d-flex align-items-center gap-2 shrink-0">
                                                        <div class="cat-mini-bar-track">
                                                            <div class="cat-mini-bar-fill" style="width: {{ $pct }}%; background: {{ $cat['color'] ?? '#36A2EB' }};"></div>
                                                        </div>
                                                        <span class="fw-bolder text-dark fs-8 text-end" style="min-width: 20px;">{{ $cat['total'] }}</span>
                                                    </div>
                                                </div>
                                            @empty
                                                <div class="text-muted fs-8">Tidak ada rincian kategori.</div>
                                            @endforelse
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="text-center text-muted py-10">
                                    <i class="bi bi-inbox fs-2 d-block mb-2 text-gray-400"></i>
                                    Tidak ada data permasalahan ditemukan
                                </div>
                            @endforelse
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

        function escapeHtml(text) {
            const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
            return (text || '').toString().replace(/[&<>"']/g, m => map[m]);
        }

        function wrapLabel(text, maxChars = 24) {
            const words = (text || '').split(' ');
            const lines = [];
            let current = '';
            words.forEach(w => {
                if ((current + ' ' + w).trim().length > maxChars && current) {
                    lines.push(current.trim());
                    current = w;
                } else {
                    current = (current + ' ' + w).trim();
                }
            });
            if (current) lines.push(current.trim());
            return lines.length > 1 ? lines : text;
        }

        function initChart(chartData) {
            const canvas = document.getElementById('problemChart');
            if (!canvas) return;
            const ctx = canvas.getContext('2d');

            const labels = chartData.map(item => wrapLabel(item.label, 26));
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
                        borderWidth: 0,
                        barThickness: 22,
                        borderRadius: 6,
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: {
                        padding: {
                            right: 28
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
                                color: '#f1f5f9',
                                borderDash: [4, 4]
                            },
                            ticks: {
                                display: false,
                                stepSize: 1
                            },
                            border: {
                                display: false
                            },
                            grace: '15%'
                        },
                        y: {
                            grid: {
                                display: false
                            },
                            ticks: {
                                color: '#475569',
                                font: {
                                    size: 10.5,
                                    weight: '600'
                                }
                            }
                        }
                    }
                }
            });
        }

        function renderRegionAccordion(tableData) {
            const container = document.getElementById('regionAccordionContainer');
            if (!container) return;

            if (!Array.isArray(tableData) || tableData.length === 0) {
                container.innerHTML = `
                    <div class="text-center text-muted py-10">
                        <i class="bi bi-inbox fs-2 d-block mb-2 text-gray-400"></i>
                        Tidak ada data permasalahan ditemukan
                    </div>
                `;
                return;
            }

            let html = '';
            tableData.forEach((data, idx) => {
                const collapseId = `regionCollapse_${idx}`;
                const isFirst = idx === 0;
                const cats = Array.isArray(data.categories) ? data.categories : [];
                const regionTotal = Math.max(1, parseInt(data.total || 1, 10));
                const titleLabel = data.label || data.province || '-';
                const barColor = data.color || '#36A2EB';

                let catsHtml = '';
                if (cats.length > 0) {
                    cats.forEach(cat => {
                        const pct = Math.min(100, Math.max(8, Math.round((cat.total / regionTotal) * 100)));
                        const cColor = cat.color || '#36A2EB';
                        catsHtml += `
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <span style="width: 6px; height: 6px; border-radius: 50%; background: ${escapeHtml(cColor)}; flex-shrink: 0;"></span>
                                    <span class="text-gray-700 fs-8 fw-semibold text-truncate">${escapeHtml(cat.name)}</span>
                                </div>
                                <div class="d-flex align-items-center gap-2 shrink-0">
                                    <div class="cat-mini-bar-track">
                                        <div class="cat-mini-bar-fill" style="width: ${pct}%; background: ${escapeHtml(cColor)};"></div>
                                    </div>
                                    <span class="fw-bolder text-dark fs-8 text-end" style="min-width: 20px;">${cat.total}</span>
                                </div>
                            </div>
                        `;
                    });
                } else {
                    catsHtml = '<div class="text-muted fs-8">Tidak ada rincian kategori.</div>';
                }

                html += `
                    <div class="region-accordion-card mb-3 overflow-hidden">
                        <button type="button"
                                class="region-accordion-trigger d-flex align-items-center justify-content-between gap-3"
                                data-bs-toggle="collapse"
                                data-bs-target="#${collapseId}"
                                aria-expanded="${isFirst ? 'true' : 'false'}">
                            <div class="d-flex align-items-center gap-3 min-w-0">
                                <span style="width: 4px; height: 32px; border-radius: 4px; background: ${escapeHtml(barColor)}; flex-shrink: 0;"></span>
                                <div class="min-w-0">
                                    <div class="fw-bolder text-gray-900 fs-7 text-uppercase text-truncate" title="${escapeHtml(titleLabel)}">
                                        ${escapeHtml(titleLabel)}
                                    </div>
                                    <div class="text-muted fs-9 fw-bold text-uppercase mt-1">
                                        RANKING ${data.rank || (idx + 1)}
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-3 shrink-0">
                                <div class="text-end lh-sm">
                                    <div class="fw-bolder text-dark fs-5">${data.total}</div>
                                    <div class="text-muted fs-9">Tiket</div>
                                </div>
                                <i class="bi bi-chevron-down fs-7 region-chevron"></i>
                            </div>
                        </button>
                        <div id="${collapseId}" class="collapse ${isFirst ? 'show' : ''}" data-bs-parent="#regionAccordionContainer">
                            <div class="px-5 pb-4 pt-2 border-top border-gray-100 bg-light-light">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <span class="text-muted fw-bolder fs-9 text-uppercase ls-1">Rincian Kategori</span>
                                    <span class="text-muted fst-italic fs-9">${cats.length} Kategori</span>
                                </div>
                                ${catsHtml}
                            </div>
                        </div>
                    </div>
                `;
            });

            container.innerHTML = html;
        }

        function formatIndonesianDate(isoDate) {
            if (!isoDate) return '';
            const parts = isoDate.split('-');
            if (parts.length !== 3) return isoDate;
            const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            const mIdx = parseInt(parts[1], 10) - 1;
            const day = parseInt(parts[2], 10);
            return `Tanggal ${day} ${months[mIdx] || parts[1]} ${parts[0]}`;
        }

        function updatePeriodSubtitle() {
            const sub = document.getElementById('chartPeriodSubtitle');
            if (!sub) return;
            const dVal = ($('#date').val() || '').trim();
            if (dVal) {
                sub.textContent = formatIndonesianDate(dVal);
                return;
            }
            const yVal = $('#year').val();
            const mVal = $('#month').val();
            const mText = mVal && mVal !== 'all' ? $('#month option:selected').text().trim() : '';
            const yText = yVal && yVal !== 'all' ? `Tahun ${yVal}` : 'Semua Tahun';
            sub.textContent = mText ? `${mText} — ${yText}` : yText;
        }

        $('#date').on('change', function () {
            if ($(this).val()) {
                $('#year').val('all');
                $('#month').val('all');
            }
        });

        $('#year, #month').on('change', function () {
            if ($(this).val() && $(this).val() !== 'all') {
                $('#date').val('');
            }
        });

        $('#btnExportProblemPdf').on('click', function () {
            const formData = $('#filterForm').serialize();
            const exportUrl = "{{ route('dashboard.problem.exportPdf') }}" + (formData ? ('?' + formData) : '');
            window.location.href = exportUrl;
        });

        initChart(@json($chartData));

        $('#resetFilter').on('click', function () {
            $('#date').val('');
            $('#year').val('all').trigger('change');
            $('#month').val('all').trigger('change');
            $('#category_id').val('all').trigger('change');
            $('#province_id').val('all').trigger('change');

            $('#filterForm').submit();
        });

        $('#filterForm').on('submit', function(e) {
            e.preventDefault();

            const formData = $(this).serialize();
            const url = "{{ route($routePrefix . '.dashboard.indexProblem') }}";

            $.ajax({
                url: url,
                type: 'GET',
                data: formData,
                success: function(response) {
                    updatePeriodSubtitle();
                    initChart(response.chartData);
                    renderRegionAccordion(response.tableData);
                },
                error: function(xhr) {
                    console.error('Error:', xhr.responseText);
                }
            });
        });
    });
</script>

