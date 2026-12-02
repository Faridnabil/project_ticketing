<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\FaqChatLog;
use App\Models\FaqHandover;
use App\Models\FaqUnansweredQuestion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class FaqManagementController extends Controller
{
    /**
     * Header kolom pada ChatBot-template.xlsx (mulai dari kolom B, baris 2).
     */
    private const EXCEL_HEADERS = [
        'ID',
        'Kode Singkatan',
        'Kategori',
        'Pengguna Chatbot',
        'Pertanyaan Utama',
        'Variasi Pertanyaan',
        'Jawaban Chatbot',
    ];

    private const EXCEL_WIDTHS = ['B' => 12, 'C' => 17.4, 'D' => 26, 'E' => 24, 'F' => 62, 'G' => 52, 'H' => 120];

    /**
     * Display a listing of FAQ templates.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $category = $request->input('category');

        $query = Faq::with('creator')
            ->orderByRaw('module IS NULL')
            ->orderBy('module')
            ->orderBy('faq_code')
            ->orderBy('id');

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('question', 'like', "%{$search}%")
                  ->orWhere('variations', 'like', "%{$search}%")
                  ->orWhere('answer', 'like', "%{$search}%")
                  ->orWhere('keywords', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%")
                  ->orWhere('faq_code', 'like', "%{$search}%");
            });
        }

        if (!empty($category)) {
            $query->where('category', $category);
        }

        $faqs = $query->get();

        $modules = $this->availableModules();
        $categoryMap = Faq::CATEGORY_MAP;
        $categories = collect(array_values($categoryMap))
            ->merge(Faq::distinct()->pluck('category')->filter())
            ->unique()
            ->values();

        // Preview ID otomatis berikutnya per modul (IKD-022, SIAK-019, ...)
        $nextCodes = [];
        foreach ($modules as $module) {
            $nextCodes[$module] = Faq::generateCode($module);
        }

        // Get unanswered questions count and list for template suggestion tab
        $unansweredCount = FaqUnansweredQuestion::where('status', 'pending')->count();
        $unansweredQuestions = FaqUnansweredQuestion::where('status', 'pending')
            ->orderBy('occurrence_count', 'desc')
            ->latest('updated_at')
            ->get();

        // Attach related users who asked each unanswered question
        $unansweredQuestionTexts = $unansweredQuestions->pluck('question')->toArray();
        $chatLogsForUnanswered = FaqChatLog::whereIn('question', $unansweredQuestionTexts)
            ->with('user')
            ->latest('id')
            ->get()
            ->groupBy('question');

        foreach ($unansweredQuestions as $item) {
            $relatedLogs = $chatLogsForUnanswered->get($item->question, collect());
            $item->related_users = $relatedLogs->pluck('user')->filter()->unique('id')->values();
            $item->last_user = $relatedLogs->first() ? $relatedLogs->first()->user : null;
            $item->last_asked_at = $relatedLogs->first() ? $relatedLogs->first()->created_at : $item->updated_at;
        }

        // Handover to WhatsApp query for Tab
        $handoverSearch = $request->input('handover_search');
        $handoverStatus = $request->input('handover_status');

        $handoverQuery = FaqHandover::with('user')->orderBy('created_at', 'desc');
        if (!empty($handoverSearch)) {
            $handoverQuery->where(function($q) use ($handoverSearch) {
                $q->where('reference_code', 'like', "%{$handoverSearch}%")
                  ->orWhere('last_question', 'like', "%{$handoverSearch}%");
            });
        }
        if (!empty($handoverStatus) && in_array($handoverStatus, ['belum', 'selesai'])) {
            $handoverQuery->where('status', $handoverStatus);
        }
        $handovers = $handoverQuery->get();
        $pendingHandoverCount = FaqHandover::where('status', 'belum')->count();
        $pendingQueueCount = $unansweredCount + $pendingHandoverCount;

        // Gabungkan Antrean Pertanyaan Baru & Pengalihan ke Petugas dalam 1 daftar terpadu
        $queueItems = collect();

        foreach ($handovers as $h) {
            $queueItems->push((object) [
                'type' => 'handover',
                'id' => $h->id,
                'status' => $h->status === 'selesai' ? 'selesai' : 'belum',
                'reference_code' => $h->reference_code,
                'session_id' => $h->session_id,
                'message_count' => $h->message_count,
                'question' => $h->last_question ?: 'Permintaan terhubung ke operator WhatsApp',
                'draft_answer' => null,
                'occurrence_count' => null,
                'user_name' => $h->user ? $h->user->name : 'Tamu / Umum',
                'all_users' => $h->user ? $h->user->name : 'Tamu / Umum',
                'extra_users_count' => 0,
                'timestamp' => $h->created_at,
                'sort_rank' => $h->status === 'selesai' ? 1 : 0,
                'raw' => $h,
            ]);
        }

        foreach ($unansweredQuestions as $item) {
            $primaryUser = $item->last_user ?: ($item->related_users->first() ?? null);
            $primaryUserName = $primaryUser ? $primaryUser->name : 'Pengguna Portal';
            $allUserNames = ($item->related_users && count($item->related_users) > 0)
                ? collect($item->related_users)->pluck('name')->implode(', ')
                : $primaryUserName;

            $queueItems->push((object) [
                'type' => 'unanswered',
                'id' => $item->id,
                'status' => 'belum',
                'reference_code' => null,
                'session_id' => null,
                'message_count' => null,
                'question' => $item->question,
                'draft_answer' => $item->ai_draft_answer,
                'occurrence_count' => (int) $item->occurrence_count,
                'user_name' => $primaryUserName,
                'all_users' => $allUserNames,
                'extra_users_count' => max(0, count($item->related_users ?? []) - 1),
                'timestamp' => $item->last_asked_at ?: ($item->updated_at ?: $item->created_at),
                'sort_rank' => 0,
                'raw' => $item,
            ]);
        }

        $queueItems = $queueItems->sort(function ($a, $b) {
            if ($a->sort_rank !== $b->sort_rank) {
                return $a->sort_rank <=> $b->sort_rank;
            }
            $timeA = $a->timestamp ? $a->timestamp->timestamp : 0;
            $timeB = $b->timestamp ? $b->timestamp->timestamp : 0;
            return $timeB <=> $timeA;
        })->values();

        return view('dashboard.admin.faq.index', compact(
            'faqs',
            'categories',
            'categoryMap',
            'modules',
            'nextCodes',
            'unansweredCount',
            'unansweredQuestions',
            'handovers',
            'pendingHandoverCount',
            'pendingQueueCount',
            'queueItems',
            'search',
            'category'
        ));
    }

    /**
     * Store a newly created FAQ in storage.
     */
    public function store(Request $request)
    {
        $data = $this->validatedPayload($request);

        Faq::create($data + [
            'faq_code' => Faq::generateCode($data['module']),
            'is_active' => $request->has('is_active') ? (bool) $request->input('is_active') : true,
            'created_by' => Auth::id(),
        ]);

        return redirect()->route('admin.faq.index')->with('success', 'Template FAQ berhasil ditambahkan.');
    }

    /**
     * Update the specified FAQ in storage.
     */
    public function update(Request $request, int $id)
    {
        $faq = Faq::findOrFail($id);
        $data = $this->validatedPayload($request);

        // ID mengikuti modul: bila modul berubah, buat ID baru di modul tujuan.
        if ($faq->faq_code === null || $faq->module !== $data['module']) {
            $data['faq_code'] = Faq::generateCode($data['module']);
        }

        $faq->update($data + [
            'is_active' => $request->has('is_active') ? (bool) $request->input('is_active') : false,
        ]);

        return redirect()->route('admin.faq.index')->with('success', 'Template FAQ berhasil diperbarui.');
    }

    /**
     * Toggle the active status of an FAQ item.
     */
    public function toggleActive(int $id)
    {
        $faq = Faq::findOrFail($id);
        $faq->is_active = !$faq->is_active;
        $faq->save();

        $statusText = $faq->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return redirect()->back()->with('success', "FAQ berhasil {$statusText}.");
    }

    /**
     * Remove the specified FAQ from storage.
     */
    public function destroy(int $id)
    {
        $faq = Faq::findOrFail($id);
        $faq->delete();

        return redirect()->route('admin.faq.index')->with('success', 'Template FAQ berhasil dihapus.');
    }

    /**
     * Convert an unanswered / AI question into a formal FAQ template.
     */
    public function convertUnanswered(Request $request)
    {
        $request->validate([
            'unanswered_id' => 'nullable|integer',
            'chat_log_id' => 'nullable|integer',
        ]);
        $data = $this->validatedPayload($request);

        Faq::create($data + [
            'faq_code' => Faq::generateCode($data['module']),
            'is_active' => true,
            'created_by' => Auth::id(),
        ]);

        $chatLogId = $request->input('chat_log_id');
        if ($chatLogId) {
            $log = FaqChatLog::find($chatLogId);
            if ($log) {
                $log->update(['is_reviewed' => true, 'reviewed_at' => now()]);
            }
        }

        $unansweredId = $request->input('unanswered_id');
        if ($unansweredId) {
            $unanswered = FaqUnansweredQuestion::find($unansweredId);
            if ($unanswered) {
                $unanswered->update(['status' => 'converted']);
            }
        }
        FaqUnansweredQuestion::where('question', $request->input('question'))->update(['status' => 'converted']);

        if ($request->input('return_tab') === 'queue') {
            return redirect()->route('admin.faq.index', ['tab' => 'queue'])->with('success', 'Pertanyaan berhasil diubah menjadi Solusi FAQ resmi!');
        }

        return redirect()->back()->with('success', 'Pertanyaan berhasil diubah menjadi Solusi FAQ resmi!');
    }

    /**
     * Delete an unanswered question from the queue.
     */
    public function deleteUnanswered(int $id)
    {
        $unanswered = FaqUnansweredQuestion::findOrFail($id);
        $unanswered->delete();

        return redirect()->route('admin.faq.index', ['tab' => 'queue'])->with('success', 'Pertanyaan berhasil dihapus dari antrean.');
    }

    // ==================================================================
    //  EXCEL: TEMPLATE, EXPORT & IMPORT  (format = ChatBot-template.xlsx)
    // ==================================================================

    /**
     * Unduh template kosong dengan format ChatBot-template.xlsx
     * (1 sheet per modul: IKD, SIAK; header di baris 2 mulai kolom B).
     */
    public function downloadTemplate(Request $request)
    {
        $samples = [
            'IKD' => [
                ['IKD-001', 'IKD', 'IKD', Faq::DEFAULT_AUDIENCE, 'Apa yang perlu saya jelaskan kepada pemohon tentang IKD?', 'definisi IKD untuk pemohon; KTP digital itu apa', 'Jelaskan bahwa IKD adalah representasi digital identitas kependudukan pada ponsel, termasuk dalam bentuk foto atau kode QR.'],
                ['IKD-002', 'RGL', 'Regulasi', Faq::DEFAULT_AUDIENCE, 'Bagaimana menjawab pertanyaan tentang biaya aktivasi IKD?', 'aktivasi berbayar; pungutan IKD', 'Informasi resmi aplikasi memperingatkan agar waspada terhadap permintaan biaya tambahan. Jika ada pungutan, minta pemohon mengonfirmasi langsung kepada Dukcapil melalui kanal resmi.'],
            ],
            'SIAK' => [
                ['SIAK-001', 'INFO', 'Informasi', Faq::DEFAULT_AUDIENCE, 'Apa itu SIAK Terpusat?', 'SIAK itu apa?; SIAK Terpusat digunakan untuk apa?', 'SIAK Terpusat adalah sistem yang digunakan dalam layanan administrasi kependudukan. Penggunaan menu dan prosesnya mengikuti hak akses serta SOP instansi.'],
                ['SIAK-002', 'AST', 'Aplikasi SIAK Terpusat', Faq::DEFAULT_AUDIENCE, 'Apa yang dilakukan jika SIAK berjalan lambat?', 'SIAK lemot; loading lama; proses lambat', 'Periksa apakah jaringan kantor berjalan normal. Catat menu yang lambat, waktu kejadian, dan apakah kendala dialami operator lain. Jika berlanjut, laporkan ke helpdesk.'],
            ],
        ];

        // Contoh ID memakai nomor berikutnya yang masih kosong per modul,
        // sehingga template yang diimpor tidak menimpa FAQ yang sudah ada.
        foreach ($samples as $module => $rows) {
            $next = (int) substr(Faq::generateCode($module), strlen($module) + 1);
            foreach ($rows as $i => $row) {
                $samples[$module][$i][0] = sprintf('%s-%03d', $module, $next + $i);
            }
        }

        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);

        foreach ($samples as $module => $rows) {
            $sheet = $spreadsheet->createSheet();
            $sheet->setTitle($module);
            $this->fillModuleSheet($sheet, $rows);
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $this->streamSpreadsheet($spreadsheet, 'ChatBot-template.xlsx');
    }

    /**
     * Ekspor seluruh FAQ ke Excel dengan format yang sama persis dengan template.
     */
    public function export(Request $request)
    {
        $faqs = Faq::orderBy('module')->orderBy('faq_code')->orderBy('id')->get();

        $byModule = [];
        foreach ($this->availableModules() as $module) {
            $byModule[$module] = [];
        }
        foreach ($faqs as $faq) {
            $module = $faq->module ?: 'SIAK';
            $byModule[$module][] = [
                $faq->faq_code,
                $faq->category_code,
                $faq->category,
                $faq->audience ?: Faq::DEFAULT_AUDIENCE,
                $faq->question,
                implode('; ', $faq->variationList()),
                $faq->answer,
            ];
        }

        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);

        foreach ($byModule as $module => $rows) {
            $sheet = $spreadsheet->createSheet();
            $sheet->setTitle(mb_substr($module, 0, 31));
            $this->fillModuleSheet($sheet, $rows);
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $this->streamSpreadsheet($spreadsheet, 'ChatBot-export-' . now()->format('Ymd-His') . '.xlsx');
    }

    /**
     * Import FAQs from uploaded Excel file (format ChatBot-template.xlsx).
     * - Tiap sheet = 1 modul (IKD, SIAK, dst.)
     * - ID kosong  => dibuatkan otomatis per modul (SIAK-019, ...)
     * - ID sudah ada => data diperbarui (tidak menggandakan)
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv,txt',
        ]);

        $file = $request->file('file');

        try {
            $spreadsheet = IOFactory::load($file->getRealPath());
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal membaca berkas: ' . $e->getMessage());
        }

        $created = 0;
        $updated = 0;
        $failed = 0;
        $sheetsRead = 0;
        $perModule = [];

        DB::beginTransaction();
        try {
            foreach ($spreadsheet->getWorksheetIterator() as $sheet) {
                $rows = $sheet->toArray(null, true, true, false);

                [$headerRow, $map] = $this->detectHeader($rows);
                if ($headerRow === null) {
                    continue; // sheet panduan / bukan data FAQ
                }
                $sheetsRead++;

                $sheetModule = Faq::normalizeModule($sheet->getTitle());
                $isGenericSheet = (bool) preg_match('/^(WORKSHEET|SHEET\d*|LEMBAR\d*|TEMPLATEFAQ|TEMPLATE)$/', $sheetModule);
                if ($isGenericSheet) {
                    $sheetModule = 'SIAK';
                }

                for ($i = $headerRow + 1; $i < count($rows); $i++) {
                    $row = $rows[$i];
                    $cell = fn (string $key) => isset($map[$key]) ? trim((string) ($row[$map[$key]] ?? '')) : null;

                    if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                        continue; // baris kosong
                    }

                    $code = $cell('id');
                    $question = (string) $cell('question');
                    $answer = (string) $cell('answer');

                    if ($question === '' || $answer === '') {
                        $failed++;
                        continue;
                    }

                    [$categoryCode, $categoryName] = Faq::resolveCategory($cell('category_code'), $cell('category'));

                    $module = $sheetModule;
                    if ($code !== null && $code !== '' && preg_match('/^([A-Za-z0-9]+)-(\d+)$/', $code, $m)) {
                        $module = Faq::normalizeModule($m[1]);
                        $code = $module . '-' . $m[2];
                    } else {
                        $code = null;
                        if ($isGenericSheet && ($categoryCode === 'IKD' || mb_strtoupper($categoryName) === 'IKD')) {
                            $module = 'IKD';
                        }
                    }

                    $payload = [
                        'module' => $module,
                        'category_code' => $categoryCode,
                        'category' => $categoryName,
                        'question' => $question,
                        'answer' => $answer,
                    ];

                    $audience = $cell('audience');
                    $payload['audience'] = $audience !== null && $audience !== '' ? $audience : Faq::DEFAULT_AUDIENCE;

                    if (isset($map['variations'])) {
                        $payload['variations'] = implode('; ', Faq::splitVariations($cell('variations'))) ?: null;
                    }
                    if (isset($map['keywords'])) {
                        $payload['keywords'] = $cell('keywords') ?: null;
                    }

                    $existing = $code ? Faq::where('faq_code', $code)->first() : null;

                    if ($existing) {
                        $existing->update($payload);
                        $updated++;
                    } else {
                        Faq::create($payload + [
                            'faq_code' => $code ?: Faq::generateCode($module),
                            'is_active' => true,
                            'created_by' => Auth::id(),
                        ]);
                        $created++;
                    }

                    $perModule[$module] = ($perModule[$module] ?? 0) + 1;
                }
            }

            if ($sheetsRead === 0) {
                DB::rollBack();
                return redirect()->back()->with('error', 'Format berkas tidak dikenali. Gunakan format ChatBot-template.xlsx (header: ID, Kode Singkatan, Kategori, Pengguna Chatbot, Pertanyaan Utama, Variasi Pertanyaan, Jawaban Chatbot).');
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal mengimpor data: ' . $e->getMessage());
        }

        $detail = collect($perModule)->map(fn ($n, $m) => "{$m}: {$n}")->implode(', ');
        $msg = "Impor selesai: {$created} FAQ baru, {$updated} diperbarui" . ($detail ? " ({$detail})" : '') . '.';
        if ($failed > 0) {
            $msg .= " {$failed} baris dilewati karena pertanyaan/jawaban kosong.";
        }

        return redirect()->route('admin.faq.index')->with('success', $msg);
    }

    // ==================================================================
    //  HELPERS
    // ==================================================================

    /**
     * Validasi & normalisasi input form (tambah / ubah / konversi).
     */
    private function validatedPayload(Request $request): array
    {
        $request->validate([
            'module' => 'nullable|string|max:50',
            'category_code' => 'nullable|string|max:20',
            'category' => 'nullable|string|max:100',
            'audience' => 'nullable|string|max:100',
            'question' => 'required|string',
            'variations' => 'nullable|string',
            'answer' => 'required|string',
            'keywords' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);

        [$categoryCode, $categoryName] = Faq::resolveCategory(
            $request->input('category_code'),
            $request->input('category')
        );

        $variations = implode('; ', Faq::splitVariations($request->input('variations')));

        return [
            'module' => Faq::normalizeModule($request->input('module')),
            'category_code' => $categoryCode,
            'category' => $categoryName,
            'audience' => trim((string) $request->input('audience')) ?: Faq::DEFAULT_AUDIENCE,
            'question' => $request->input('question'),
            'variations' => $variations !== '' ? $variations : null,
            'answer' => $request->input('answer'),
            'keywords' => $request->input('keywords'),
        ];
    }

    /**
     * Modul yang tersedia: IKD, SIAK + modul lain yang sudah ada di database.
     */
    private function availableModules(): array
    {
        $fromDb = Faq::whereNotNull('module')->distinct()->pluck('module')->all();

        return array_values(array_unique(array_merge(Faq::DEFAULT_MODULES, $fromDb)));
    }

    /**
     * Deteksi baris header & peta kolom pada sheet.
     *
     * @return array{0: int|null, 1: array<string,int>}
     */
    private function detectHeader(array $rows): array
    {
        $aliases = [
            'id' => ['id', 'id faq', 'kode faq'],
            'category_code' => ['kode singkatan', 'kode'],
            'category' => ['kategori', 'category'],
            'audience' => ['pengguna chatbot', 'pengguna'],
            'question' => ['pertanyaan utama', 'pertanyaan', 'question'],
            'variations' => ['variasi pertanyaan', 'variasi'],
            'answer' => ['jawaban chatbot', 'jawaban solusi', 'jawaban', 'answer'],
            'keywords' => ['kata kunci', 'keywords', 'keyword'],
        ];

        $limit = min(count($rows), 15);
        for ($r = 0; $r < $limit; $r++) {
            $map = [];
            foreach ($rows[$r] as $colIdx => $value) {
                $label = mb_strtolower(trim((string) $value));
                if ($label === '') {
                    continue;
                }
                foreach ($aliases as $key => $names) {
                    if (!isset($map[$key]) && in_array($label, $names, true)) {
                        $map[$key] = $colIdx;
                        break;
                    }
                }
            }

            if (isset($map['question'], $map['answer'])) {
                return [$r, $map];
            }
        }

        return [null, []];
    }

    /**
     * Tulis header + data ke sheet dengan tata letak ChatBot-template.xlsx:
     * baris 1 kosong, header baris 2 (kolom B-H), data mulai baris 3, panel beku di bawah header.
     */
    private function fillModuleSheet($sheet, array $rows): void
    {
        $sheet->fromArray(self::EXCEL_HEADERS, null, 'B2');

        $border = [
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']],
            ],
        ];

        $sheet->getStyle('B2:H2')->applyFromArray($border + [
            'font' => ['name' => 'Arial', 'bold' => true, 'size' => 13],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '00FFFF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        if (!empty($rows)) {
            foreach ($rows as $i => $row) {
                $sheet->fromArray(array_map(fn ($v) => $v === null ? '' : (string) $v, array_values($row)), null, 'B' . ($i + 3));
            }

            $last = count($rows) + 2;
            $sheet->getStyle("B3:H{$last}")->applyFromArray($border + [
                'font' => ['name' => 'Arial', 'size' => 10],
                'alignment' => ['vertical' => Alignment::VERTICAL_TOP, 'wrapText' => true],
            ]);
        }

        foreach (self::EXCEL_WIDTHS as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $sheet->freezePane('A3');
    }

    private function streamSpreadsheet(Spreadsheet $spreadsheet, string $filename)
    {
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /**
     * Standalone page: Pengalihan ke Petugas (WhatsApp).
     */
    public function handovers(Request $request)
    {
        return redirect()->route('admin.faq.index', ['tab' => 'handovers']);
    }

    /**
     * Toggle handover status between 'belum' and 'selesai'.
     */
    public function toggleHandoverStatus(Request $request, int $id)
    {
        $handover = FaqHandover::findOrFail($id);

        if ($handover->status === 'belum') {
            $handover->status = 'selesai';
            $handover->resolved_at = now();
            $handover->resolved_by = Auth::id();
        } else {
            $handover->status = 'belum';
            $handover->resolved_at = null;
            $handover->resolved_by = null;
        }

        $handover->save();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'status' => $handover->status,
                'status_label' => $handover->status === 'belum' ? 'belum' : 'selesai',
                'button_label' => $handover->status === 'belum' ? 'Tandai selesai' : 'Buka kembali',
                'pending_count' => FaqHandover::where('status', 'belum')->count(),
                'message' => 'Status pengalihan berhasil diperbarui.'
            ]);
        }

        return back()->with('success', 'Status pengalihan berhasil diperbarui.');
    }

    /**
     * Get full conversation thread for a handover.
     */
    public function getHandoverConversation(int $id)
    {
        $handover = FaqHandover::with(['user', 'resolver'])->findOrFail($id);

        $logs = FaqChatLog::where('session_id', $handover->session_id)
            ->where(function ($q) {
                $q->whereNull('escalation_action')
                  ->orWhere('escalation_action', '!=', 'create_ticket');
            })
            ->orderBy('id', 'asc')
            ->get();

        $messages = [];
        foreach ($logs as $log) {
            // User query
            if (!empty($log->question) && !str_starts_with($log->question, 'action:')) {
                $messages[] = [
                    'sender' => 'user',
                    'sender_name' => $handover->user ? $handover->user->name : 'Pengguna',
                    'message' => $log->question,
                    'timestamp' => $log->created_at ? $log->created_at->format('d/m/Y H:i') : '',
                ];
            }

            // AI response
            if (!empty($log->ai_response)) {
                $messages[] = [
                    'sender' => 'bot',
                    'sender_name' => 'Asisten Chatbot',
                    'message' => $log->ai_response,
                    'timestamp' => $log->created_at ? $log->created_at->format('d/m/Y H:i') : '',
                ];
            }
        }

        return response()->json([
            'success' => true,
            'handover' => [
                'id' => $handover->id,
                'reference_code' => $handover->reference_code,
                'session_id' => $handover->session_id,
                'last_question' => $handover->last_question,
                'status' => $handover->status,
                'created_at' => $handover->created_at ? $handover->created_at->format('d/m/Y H:i') : '',
                'user_name' => $handover->user ? $handover->user->name : 'Tamu / Umum',
                'message_count' => count($messages),
            ],
            'messages' => $messages,
        ]);
    }
}
