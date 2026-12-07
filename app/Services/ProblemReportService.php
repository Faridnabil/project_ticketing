<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Province;
use App\Models\Ticket;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProblemReportService
{
    public const COLOR_PALETTE = [
        '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF',
        '#FF9F40', '#8AC24A', '#FF5722', '#607D8B', '#9C27B0',
    ];

    /**
     * Bangun seluruh data Laporan Permasalahan Tiket sesuai filter (termasuk filter harian).
     */
    public function buildReportData(Request $request, bool $forPdf = false): array
    {
        $date = trim((string) $request->query('date', ''));
        if ($date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = '';
        }

        $month = $request->query('month');
        $year = $request->query('year');
        $provinceId = $request->query('province_id');
        $cityId = $request->query('city_id');
        $categoryId = $request->query('category_id');

        $applyFilters = function ($query) use ($date, $year, $month, $provinceId, $cityId, $categoryId) {
            if ($date !== '') {
                $query->whereDate('created_at', $date);
            } else {
                $query->when($year, function ($q) use ($year) {
                    if ($year !== 'all' && $year) {
                        $q->whereYear('created_at', $year);
                    }
                })
                ->when($month, function ($q) use ($month) {
                    if ($month !== 'all' && $month) {
                        $q->whereMonth('created_at', $month);
                    }
                });
            }

            $query->when($provinceId, function ($q) use ($provinceId) {
                if ($provinceId !== 'all' && $provinceId) {
                    $q->where('province_id', $provinceId);
                }
            })
            ->when($cityId, function ($q) use ($cityId) {
                if ($cityId !== 'all' && $cityId) {
                    $q->where('city_or_regency_id', $cityId);
                }
            })
            ->when($categoryId, function ($q) use ($categoryId) {
                if ($categoryId !== 'all' && $categoryId) {
                    $q->where('category_id', $categoryId);
                }
            });
        };

        $isProvinceSelected = ($provinceId && $provinceId !== 'all');

        // Total tiket keseluruhan sesuai filter
        $totalQuery = Ticket::query();
        $applyFilters($totalQuery);
        $totalTicketsAll = (int) $totalQuery->count();

        if ($isProvinceSelected) {
            $regionQuery = Ticket::with(['province', 'cityOrRegency'])
                ->select('province_id', 'city_or_regency_id', DB::raw('count(*) as total'))
                ->groupBy('province_id', 'city_or_regency_id')
                ->orderByDesc('total');
        } else {
            $regionQuery = Ticket::with(['province'])
                ->select('province_id', DB::raw('count(*) as total'))
                ->groupBy('province_id')
                ->orderByDesc('total');
        }

        $applyFilters($regionQuery);

        // Untuk PDF ambil semua wilayah terfilter agar rincian lengkap; untuk web ambil Top 10
        $allRegions = $forPdf ? $regionQuery->get() : $regionQuery->limit(10)->get();
        $topRegions = $allRegions->take(10);

        if ($isProvinceSelected) {
            $tableQuery = Ticket::with(['province', 'cityOrRegency', 'category'])
                ->select('province_id', 'city_or_regency_id', 'category_id', DB::raw('count(*) as total'))
                ->groupBy('province_id', 'city_or_regency_id', 'category_id');
        } else {
            $tableQuery = Ticket::with(['province', 'category'])
                ->select('province_id', 'category_id', DB::raw('count(*) as total'))
                ->groupBy('province_id', 'category_id');
        }

        $applyFilters($tableQuery);

        $regionTarget = $forPdf ? $allRegions : $topRegions;
        $targetProvinceIds = $regionTarget->pluck('province_id')->unique();

        if ($isProvinceSelected) {
            $targetCityIds = $regionTarget->pluck('city_or_regency_id')->unique();
            if ($targetProvinceIds->isNotEmpty() && $targetCityIds->isNotEmpty()) {
                $tableQuery->whereIn('province_id', $targetProvinceIds)
                    ->whereIn('city_or_regency_id', $targetCityIds);
            }
        } else {
            if ($targetProvinceIds->isNotEmpty()) {
                $tableQuery->whereIn('province_id', $targetProvinceIds);
            }
        }

        $allProblems = $tableQuery->get();

        $palette = self::COLOR_PALETTE;
        $denomTotal = max(1, $totalTicketsAll);

        $chartData = $topRegions->values()->map(function ($item, $index) use ($palette, $isProvinceSelected, $denomTotal) {
            $provinceName = $item->province->province_name ?? '-';
            if ($isProvinceSelected) {
                $cityName = $item->cityOrRegency->city_or_regency_name ?? '-';
                $label = $provinceName . ' - ' . $cityName;
            } else {
                $label = $provinceName;
            }

            $total = (int) $item->total;

            return [
                'rank' => $index + 1,
                'label' => $label,
                'total' => $total,
                'percentage' => round(($total / $denomTotal) * 100, 1),
                'color' => $palette[$index % count($palette)],
            ];
        })->all();

        $tableData = $regionTarget->values()->map(function ($region, $index) use ($allProblems, $isProvinceSelected, $palette, $denomTotal) {
            $provinceName = $region->province->province_name ?? '-';
            if ($isProvinceSelected) {
                $regionProblems = $allProblems->where('province_id', $region->province_id)
                    ->where('city_or_regency_id', $region->city_or_regency_id)
                    ->sortByDesc('total');
                $city = $region->cityOrRegency->city_or_regency_name ?? '-';
                $label = $provinceName . ' - ' . $city;
            } else {
                $regionProblems = $allProblems->where('province_id', $region->province_id)
                    ->sortByDesc('total');
                $city = 'Semua Kota/Kabupaten';
                $label = $provinceName;
            }

            $regionTotal = (int) $region->total;
            $regionDenom = max(1, $regionTotal);

            $categoriesHtml = $regionProblems->map(function ($item) {
                $catName = $item->category->code ?? $item->category->category_name ?? 'Unknown';
                $color = $item->category->color ?? '#6c757d';
                return "<span class=\"badge\" style=\"background-color: {$color}; color: white; font-weight:bold; margin-right: 4px; margin-bottom: 4px;\">{$catName}: {$item->total}</span>";
            })->implode(' ');

            $categoriesList = $regionProblems->map(function ($item) use ($regionDenom) {
                $catTotal = (int) $item->total;
                return [
                    'name' => $item->category->category_name ?? ($item->category->code ?? 'Lainnya'),
                    'code' => $item->category->code ?? null,
                    'total' => $catTotal,
                    'percentage' => round(($catTotal / $regionDenom) * 100, 1),
                    'color' => $item->category->color ?: '#36A2EB',
                ];
            })->values()->all();

            return [
                'rank' => $index + 1,
                'label' => $label,
                'province' => $provinceName,
                'city' => $city,
                'total' => $regionTotal,
                'percentage' => round(($regionTotal / $denomTotal) * 100, 1),
                'color' => $palette[$index % count($palette)],
                'categories' => $categoriesList,
                'categories_html' => $categoriesHtml,
            ];
        })->all();

        $provinces = Province::orderBy('province_name')->get();
        $categories = Category::orderBy('category_name')->get();
        $years = Ticket::selectRaw('YEAR(created_at) as year')
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year');

        $result = [
            'chartData' => $chartData,
            'tableData' => $tableData,
            'provinces' => $provinces,
            'categories' => $categories,
            'years' => $years,
            'date' => $date,
            'month' => $month,
            'year' => $year,
            'provinceId' => $provinceId,
            'cityId' => $cityId,
            'categoryId' => $categoryId,
            'totalTicketsAll' => $totalTicketsAll,
        ];

        if ($forPdf) {
            // Rekap per Kategori
            $catSummaryQuery = Ticket::with('category')
                ->select('category_id', DB::raw('count(*) as total'))
                ->groupBy('category_id')
                ->orderByDesc('total');
            $applyFilters($catSummaryQuery);

            $categorySummary = $catSummaryQuery->get()->map(function ($row) use ($denomTotal) {
                $cnt = (int) $row->total;
                return [
                    'name' => $row->category->category_name ?? 'Tanpa Kategori',
                    'code' => $row->category->code ?? '-',
                    'color' => $row->category->color ?: '#36A2EB',
                    'total' => $cnt,
                    'percentage' => round(($cnt / $denomTotal) * 100, 1),
                ];
            })->all();

            // Rekap per Status
            $statusQuery = Ticket::select('status_id', DB::raw('count(*) as total'))
                ->groupBy('status_id');
            $applyFilters($statusQuery);
            $statusCounts = $statusQuery->pluck('total', 'status_id');

            $statusLabels = [
                1 => ['label' => 'Tertunda', 'color' => '#d97706'],
                2 => ['label' => 'Diterima', 'color' => '#2563eb'],
                3 => ['label' => 'Proses', 'color' => '#7c3aed'],
                4 => ['label' => 'Selesai', 'color' => '#16a34a'],
                5 => ['label' => 'Buka Kembali', 'color' => '#dc2626'],
            ];

            $statusSummary = [];
            foreach ($statusLabels as $sid => $meta) {
                $cnt = (int) ($statusCounts[$sid] ?? 0);
                $statusSummary[] = [
                    'label' => $meta['label'],
                    'color' => $meta['color'],
                    'total' => $cnt,
                    'percentage' => round(($cnt / $denomTotal) * 100, 1),
                ];
            }

            // Label filter yang aktif untuk header PDF
            if ($date !== '') {
                $periodeText = 'Harian — ' . Carbon::parse($date)->locale('id')->translatedFormat('d F Y');
            } else {
                $parts = [];
                if ($month && $month !== 'all') {
                    $parts[] = Carbon::createFromDate(2000, (int) $month, 1)->locale('id')->translatedFormat('F');
                }
                if ($year && $year !== 'all') {
                    $parts[] = 'Tahun ' . $year;
                }
                $periodeText = !empty($parts) ? implode(' ', $parts) : 'Semua Periode';
            }

            $selectedCategoryName = 'Semua Kategori';
            if ($categoryId && $categoryId !== 'all') {
                $catObj = $categories->firstWhere('id', (int) $categoryId);
                if ($catObj) {
                    $selectedCategoryName = $catObj->category_name;
                }
            }

            $selectedProvinceName = 'Semua Provinsi';
            if ($provinceId && $provinceId !== 'all') {
                $provObj = $provinces->firstWhere('id', (int) $provinceId);
                if ($provObj) {
                    $selectedProvinceName = $provObj->province_name;
                }
            }

            $result['categorySummary'] = $categorySummary;
            $result['statusSummary'] = $statusSummary;
            $result['summary'] = [
                'total_tickets' => $totalTicketsAll,
                'total_regions' => count($tableData),
                'total_categories' => count($categorySummary),
                'top_region_label' => $tableData[0]['label'] ?? '-',
                'top_region_total' => $tableData[0]['total'] ?? 0,
            ];
            $result['filterSummary'] = [
                'periode' => $periodeText,
                'kategori' => $selectedCategoryName,
                'provinsi' => $selectedProvinceName,
                'is_province_selected' => $isProvinceSelected,
            ];
        }

        return $result;
    }

    /**
     * Generate & download PDF detail Laporan Permasalahan Tiket sesuai filter aktif.
     */
    public function exportPdf(Request $request)
    {
        $data = $this->buildReportData($request, true);

        $pdf = Pdf::loadView('dashboard.partials.indexProblemPdf', $data)
            ->setPaper('a4', 'landscape');

        $suffix = $data['date'] !== ''
            ? $data['date']
            : (($data['year'] && $data['year'] !== 'all' ? $data['year'] : 'Semua')
                . ($data['month'] && $data['month'] !== 'all' ? '_' . str_pad((string) $data['month'], 2, '0', STR_PAD_LEFT) : ''));

        $fileName = 'Laporan_Permasalahan_Tiket_' . $suffix . '_' . now()->format('His') . '.pdf';

        return $pdf->download($fileName);
    }
}

