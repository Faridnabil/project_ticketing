<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Laporan Permasalahan Tiket</title>
    <style>
        @page {
            size: a4 landscape;
            margin: 18px 20px;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10.5px;
            line-height: 1.45;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }

        header {
            background-color: #1c2732;
            color: #ffffff;
            padding: 10px 18px;
            border-radius: 5px;
            margin-bottom: 10px;
        }

        header img {
            height: 58px;
        }

        .title-block {
            text-align: center;
            margin-bottom: 4px;
        }

        .title-block h1 {
            margin: 0 0 3px 0;
            font-size: 17px;
            color: #002147;
            letter-spacing: 0.3px;
        }

        .title-block .subtitle {
            margin: 0;
            font-size: 11px;
            color: #475569;
        }

        .meta-bar {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            border: none;
        }

        .meta-bar td {
            border: none;
            padding: 2px 0;
            font-size: 10px;
            color: #475569;
        }

        .meta-bar .print-date {
            text-align: right;
            font-style: italic;
            color: #64748b;
        }

        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin: 0 -8px 10px -8px;
        }

        .kpi-card {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-top: 3px solid #002147;
            border-radius: 4px;
            padding: 8px 10px;
            vertical-align: top;
            width: 25%;
        }

        .kpi-label {
            font-size: 9px;
            text-transform: uppercase;
            font-weight: bold;
            color: #64748b;
            letter-spacing: 0.4px;
            margin-bottom: 3px;
        }

        .kpi-value {
            font-size: 16px;
            font-weight: bold;
            color: #002147;
            margin-bottom: 2px;
        }

        .kpi-sub {
            font-size: 9px;
            color: #475569;
        }

        .status-strip {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        .status-strip td {
            border: 1px solid #e2e8f0;
            background: #ffffff;
            padding: 5px 8px;
            text-align: center;
            width: 20%;
        }

        .status-name {
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            color: #64748b;
        }

        .status-count {
            font-size: 12px;
            font-weight: bold;
            margin-top: 2px;
        }

        .section-box {
            border: 1px solid #cbd5e1;
            border-radius: 5px;
            background: #ffffff;
            padding: 10px 12px;
            margin-bottom: 12px;
        }

        .section-title {
            font-size: 12px;
            font-weight: bold;
            color: #002147;
            margin: 0 0 2px 0;
            padding-bottom: 5px;
            border-bottom: 1px solid #e2e8f0;
        }

        .section-caption {
            font-size: 9.5px;
            color: #64748b;
            margin: 4px 0 8px 0;
        }

        .two-col {
            width: 100%;
            border-collapse: separate;
            border-spacing: 10px 0;
            margin: 0 -10px 12px -10px;
        }

        .two-col > tbody > tr > td {
            vertical-align: top;
            border: none;
            padding: 0;
        }

        .chart-table {
            width: 100%;
            border-collapse: collapse;
        }

        .chart-table td {
            border: none;
            padding: 4px 4px;
            vertical-align: middle;
        }

        .chart-label {
            width: 38%;
            font-size: 9.5px;
            font-weight: bold;
            color: #334155;
            text-align: right;
            padding-right: 8px;
        }

        .chart-bar-cell {
            width: 46%;
        }

        .chart-track {
            width: 100%;
            height: 14px;
            background: #f1f5f9;
            border-radius: 3px;
            overflow: hidden;
        }

        .chart-fill {
            height: 14px;
            border-radius: 3px;
        }

        .chart-val {
            width: 16%;
            font-size: 9.5px;
            font-weight: bold;
            color: #0f172a;
            text-align: right;
            white-space: nowrap;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }

        .data-table thead {
            display: table-header-group;
        }

        .data-table tbody tr {
            page-break-inside: avoid;
        }

        .data-table th,
        .data-table td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            vertical-align: top;
        }

        .data-table th {
            background-color: #f1f5f9;
            color: #002147;
            font-size: 9.5px;
            font-weight: bold;
            text-transform: uppercase;
            text-align: center;
        }

        .data-table tfoot td {
            background-color: #f8fafc;
            font-weight: bold;
            color: #002147;
        }

        .inner-cat-table {
            width: 100%;
            border-collapse: collapse;
        }

        .inner-cat-table td {
            border: none;
            border-bottom: 1px dashed #e2e8f0;
            padding: 3px 4px;
            font-size: 9.5px;
            vertical-align: middle;
        }

        .inner-cat-table tr:last-child td {
            border-bottom: none;
        }

        .dot {
            display: inline-block;
            width: 7px;
            height: 7px;
            border-radius: 50%;
            margin-right: 5px;
        }

        .mini-track {
            width: 65px;
            height: 6px;
            background: #e2e8f0;
            border-radius: 3px;
            overflow: hidden;
            display: inline-block;
            vertical-align: middle;
        }

        .mini-fill {
            height: 6px;
            border-radius: 3px;
        }

        .rank-badge {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 3px;
            color: #ffffff;
            font-weight: bold;
            font-size: 9.5px;
        }

        .cat-pill {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 3px;
            color: #ffffff;
            font-weight: bold;
            font-size: 9px;
        }

        .page-break {
            page-break-before: always;
        }

        footer {
            margin-top: 14px;
            padding-top: 6px;
            border-top: 1px solid #e2e8f0;
            font-size: 9.5px;
            text-align: center;
            color: #64748b;
        }
    </style>
</head>

<body>
    <!-- Header Section (Sesuai Format Laporan Lainnya, aman tanpa PHP GD) -->
    <header>
        @if(extension_loaded('gd') && file_exists(public_path('template/dist/assets/media/logos/logo.png')))
            <img src="{{ public_path('template/dist/assets/media/logos/logo.png') }}" alt="Logo SIAK Dukcapil" />
        @else
            <table style="width: 100%; border-collapse: collapse; border: none;">
                <tr>
                    <td style="border: none; padding: 0; border-left: 4px solid #c9a23f; padding-left: 12px;">
                        <div style="font-size: 13px; font-weight: bold; color: #ffffff; letter-spacing: 0.4px;">
                            DIREKTORAT JENDERAL KEPENDUDUKAN DAN PENCATATAN SIPIL
                        </div>
                        <div style="font-size: 9.5px; color: #cbd5e1; margin-top: 2px; letter-spacing: 0.6px;">
                            KEMENTERIAN DALAM NEGERI REPUBLIK INDONESIA &mdash; SISTEM TICKETING SIAK TERPUSAT
                        </div>
                    </td>
                </tr>
            </table>
        @endif
    </header>

    <div class="title-block">
        <h1>Laporan Permasalahan Tiket</h1>
        <p class="subtitle">
            Periode: <strong>{{ $filterSummary['periode'] }}</strong>
            &nbsp;|&nbsp; Kategori: <strong>{{ $filterSummary['kategori'] }}</strong>
            &nbsp;|&nbsp; Provinsi: <strong>{{ $filterSummary['provinsi'] }}</strong>
        </p>
    </div>

    <table class="meta-bar">
        <tr>
            <td>
                Pengelompokan Wilayah:
                <strong>{{ $filterSummary['is_province_selected'] ? 'Provinsi & Kota/Kabupaten' : 'Per Provinsi' }}</strong>
            </td>
            <td class="print-date">
                Dicetak pada: {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB
            </td>
        </tr>
    </table>

    <!-- Ringkasan Hitungan Utama (KPI) -->
    <table class="kpi-table">
        <tr>
            <td class="kpi-card" style="border-top-color: #002147;">
                <div class="kpi-label">Total Tiket Terfilter</div>
                <div class="kpi-value">{{ number_format($summary['total_tickets'], 0, ',', '.') }}</div>
                <div class="kpi-sub">Total tiket masuk sesuai filter</div>
            </td>
            <td class="kpi-card" style="border-top-color: #36A2EB;">
                <div class="kpi-label">Jumlah Wilayah Terdampak</div>
                <div class="kpi-value">{{ number_format($summary['total_regions'], 0, ',', '.') }}</div>
                <div class="kpi-sub">{{ $filterSummary['is_province_selected'] ? 'Kota/Kabupaten tercatat' : 'Provinsi tercatat' }}</div>
            </td>
            <td class="kpi-card" style="border-top-color: #FF6384;">
                <div class="kpi-label">Wilayah Tertinggi (Ranking 1)</div>
                <div class="kpi-value" style="font-size: 12px; line-height: 1.25;">{{ $summary['top_region_label'] }}</div>
                <div class="kpi-sub">{{ number_format($summary['top_region_total'], 0, ',', '.') }} Tiket</div>
            </td>
            <td class="kpi-card" style="border-top-color: #c9a23f;">
                <div class="kpi-label">Kategori Permasalahan</div>
                <div class="kpi-value">{{ number_format($summary['total_categories'], 0, ',', '.') }}</div>
                <div class="kpi-sub">Kategori aktif pada periode ini</div>
            </td>
        </tr>
    </table>

    <!-- Ringkasan Status Tiket -->
    <table class="status-strip">
        <tr>
            @foreach($statusSummary as $st)
                <td>
                    <div class="status-name">{{ $st['label'] }}</div>
                    <div class="status-count" style="color: {{ $st['color'] }};">
                        {{ number_format($st['total'], 0, ',', '.') }}
                        <span style="font-size: 9px; color: #64748b; font-weight: normal;">({{ $st['percentage'] }}%)</span>
                    </div>
                </td>
            @endforeach
        </tr>
    </table>

    <!-- Visual Side-by-Side: Top 10 Wilayah Bermasalah + Rekap Kategori -->
    @php
        $maxChartVal = 1;
        foreach ($chartData as $cd) {
            if (($cd['total'] ?? 0) > $maxChartVal) {
                $maxChartVal = (int) $cd['total'];
            }
        }
    @endphp

    <table class="two-col">
        <tbody>
            <tr>
                <!-- Kiri: Grafik Batang Top 10 Wilayah Bermasalah -->
                <td style="width: 58%;">
                    <div class="section-box" style="margin-bottom: 0;">
                        <div class="section-title">Top 10 Wilayah Bermasalah</div>
                        <div class="section-caption">Berdasarkan jumlah tiket &mdash; {{ $filterSummary['periode'] }}</div>

                        @if(count($chartData) > 0)
                            <table class="chart-table">
                                @foreach($chartData as $item)
                                    @php
                                        $barWidth = max(4, round(($item['total'] / $maxChartVal) * 100, 1));
                                    @endphp
                                    <tr>
                                        <td class="chart-label">{{ $item['rank'] }}. {{ $item['label'] }}</td>
                                        <td class="chart-bar-cell">
                                            <div class="chart-track">
                                                <div class="chart-fill" style="width: {{ $barWidth }}%; background-color: {{ $item['color'] }};"></div>
                                            </div>
                                        </td>
                                        <td class="chart-val">
                                            {{ $item['total'] }} <span style="font-weight: normal; color: #64748b;">({{ $item['percentage'] }}%)</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </table>
                        @else
                            <div style="text-align: center; color: #64748b; padding: 24px 0;">
                                Tidak ada data wilayah bermasalah pada filter ini.
                            </div>
                        @endif
                    </div>
                </td>

                <!-- Kanan: Rekapitulasi per Kategori -->
                <td style="width: 42%;">
                    <div class="section-box" style="margin-bottom: 0;">
                        <div class="section-title">Rekapitulasi per Kategori</div>
                        <div class="section-caption">Distribusi jumlah tiket berdasarkan kategori permasalahan</div>

                        @if(count($categorySummary) > 0)
                            <table class="data-table" style="margin-top: 0;">
                                <thead>
                                    <tr>
                                        <th style="width: 10%;">No</th>
                                        <th style="width: 56%; text-align: left;">Kategori</th>
                                        <th style="width: 17%;">Jumlah</th>
                                        <th style="width: 17%;">Porsi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($categorySummary as $cIdx => $cat)
                                        <tr>
                                            <td style="text-align: center;">{{ $cIdx + 1 }}</td>
                                            <td>
                                                <span class="cat-pill" style="background-color: {{ $cat['color'] }};">
                                                    {{ $cat['name'] }}
                                                </span>
                                            </td>
                                            <td style="text-align: right; font-weight: bold;">{{ number_format($cat['total'], 0, ',', '.') }}</td>
                                            <td style="text-align: right;">{{ $cat['percentage'] }}%</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="2" style="text-align: right;">Total Keseluruhan</td>
                                        <td style="text-align: right;">{{ number_format($summary['total_tickets'], 0, ',', '.') }}</td>
                                        <td style="text-align: right;">100%</td>
                                    </tr>
                                </tfoot>
                            </table>
                        @else
                            <div style="text-align: center; color: #64748b; padding: 24px 0;">
                                Tidak ada data kategori pada filter ini.
                            </div>
                        @endif
                    </div>
                </td>
            </tr>
        </tbody>
    </table>

    <!-- Rincian Lengkap Wilayah & Kategori (Mulai di Halaman Baru agar Rapi) -->
    <div class="section-box page-break">
        <div class="section-title">Rincian Wilayah &amp; Detail Kategori Permasalahan</div>
        <div class="section-caption">
            Menampilkan seluruh {{ count($tableData) }} wilayah terdampak beserta hitungan detail masing-masing kategori
        </div>

        @if(count($tableData) > 0)
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 8%;">Ranking</th>
                        <th style="width: 28%; text-align: left;">Wilayah</th>
                        <th style="width: 10%;">Total Tiket</th>
                        <th style="width: 9%;">Porsi</th>
                        <th style="width: 45%; text-align: left;">Rincian Kategori (Jumlah &amp; Persentase Wilayah)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($tableData as $region)
                        @php
                            $rCats = $region['categories'] ?? [];
                            $rTotal = max(1, (int) ($region['total'] ?? 1));
                        @endphp
                        <tr>
                            <td style="text-align: center;">
                                <span class="rank-badge" style="background-color: {{ $region['color'] ?? '#36A2EB' }};">
                                    #{{ $region['rank'] }}
                                </span>
                            </td>
                            <td>
                                <div style="font-weight: bold; color: #0f172a; text-transform: uppercase;">
                                    {{ $region['label'] }}
                                </div>
                                <div style="font-size: 9px; color: #64748b; margin-top: 2px;">
                                    {{ count($rCats) }} Kategori Permasalahan
                                </div>
                            </td>
                            <td style="text-align: center; font-weight: bold; font-size: 12px; color: #002147;">
                                {{ number_format($region['total'], 0, ',', '.') }}
                            </td>
                            <td style="text-align: center; font-weight: bold; color: #475569;">
                                {{ $region['percentage'] }}%
                            </td>
                            <td style="padding: 4px 6px;">
                                @if(count($rCats) > 0)
                                    <table class="inner-cat-table">
                                        @foreach($rCats as $cat)
                                            @php
                                                $catBarPct = min(100, max(6, round(($cat['total'] / $rTotal) * 100)));
                                            @endphp
                                            <tr>
                                                <td style="width: 52%;">
                                                    <span class="dot" style="background-color: {{ $cat['color'] }};"></span>
                                                    <span style="font-weight: bold; color: #334155;">{{ $cat['name'] }}</span>
                                                </td>
                                                <td style="width: 24%; text-align: right;">
                                                    <div class="mini-track">
                                                        <div class="mini-fill" style="width: {{ $catBarPct }}%; background-color: {{ $cat['color'] }};"></div>
                                                    </div>
                                                </td>
                                                <td style="width: 24%; text-align: right; white-space: nowrap;">
                                                    <strong>{{ $cat['total'] }}</strong>
                                                    <span style="color: #64748b;">({{ $cat['percentage'] }}%)</span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </table>
                                @else
                                    <span style="color: #64748b;">Tidak ada rincian kategori.</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2" style="text-align: right;">TOTAL KESELURUHAN ({{ count($tableData) }} Wilayah)</td>
                        <td style="text-align: center; font-size: 12px;">{{ number_format($summary['total_tickets'], 0, ',', '.') }}</td>
                        <td style="text-align: center;">100%</td>
                        <td>{{ $summary['total_categories'] }} Kategori Permasalahan Aktif</td>
                    </tr>
                </tfoot>
            </table>
        @else
            <div style="text-align: center; color: #64748b; padding: 20px 0;">
                Tidak ada data permasalahan ditemukan untuk filter yang dipilih.
            </div>
        @endif
    </div>

    <!-- Footer Section (Sesuai Format Laporan Lainnya) -->
    <footer>
        <p style="margin: 0;">Dokumen ini dicetak secara otomatis dari sistem ticket | SIAK DUKCAPIL {{ now()->format('Y') }}</p>
    </footer>
</body>

</html>

