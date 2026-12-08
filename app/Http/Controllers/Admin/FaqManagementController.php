<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\FaqChatLog;
use App\Models\FaqHandover;
use App\Models\FaqUnansweredQuestion;
use App\Models\HelpdeskChat;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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

        // Tab 3: Riwayat Percakapan User (dikelompokkan per user_id + session_id dengan penanda keluhan)
        $allChatLogs = FaqChatLog::with(['user.roles', 'faq'])
            ->where('question', 'not like', 'action:%')
            ->where('question', 'not like', 'feedback:%')
            ->orderBy('id', 'asc')
            ->get();

        $allHandovers = FaqHandover::with('user.roles')->orderByDesc('id')->get();
        $handoversByUserSession = [];
        foreach ($allHandovers as $h) {
            $key = $h->session_id . '|' . ($h->user_id ?? 0);
            if (!isset($handoversByUserSession[$key])) {
                $handoversByUserSession[$key] = $h;
            }
        }

        $allLiveChats = HelpdeskChat::with(['user.roles', 'helpdesk', 'messages'])->orderByDesc('id')->get();
        $liveChatsByUserSession = [];
        $liveChatsByHandoverId = [];
        foreach ($allLiveChats as $lc) {
            if (!empty($lc->chatbot_session_id)) {
                $k = $lc->chatbot_session_id . '|' . ($lc->user_id ?? 0);
                if (!isset($liveChatsByUserSession[$k])) {
                    $liveChatsByUserSession[$k] = $lc;
                }
            }
            if ($lc->handover_id && !isset($liveChatsByHandoverId[$lc->handover_id])) {
                $liveChatsByHandoverId[$lc->handover_id] = $lc;
            }
        }

        $groupedLogs = $allChatLogs->groupBy(fn ($log) => $log->session_id . '|' . ($log->user_id ?? 0));
        $conversationLogs = collect();
        $consumedHandoverIds = [];
        $consumedLiveChatIds = [];

        foreach ($groupedLogs as $groupKey => $sessionLogs) {
            $firstLog = $sessionLogs->first();
            $lastLog = $sessionLogs->last();
            $uid = $firstLog->user_id ? (int) $firstLog->user_id : null;
            $user = $sessionLogs->pluck('user')->filter()->first();

            $handover = $handoversByUserSession[$groupKey] ?? null;
            if ($handover) {
                $consumedHandoverIds[] = $handover->id;
            }

            $liveChat = $liveChatsByUserSession[$groupKey]
                ?? ($handover && isset($liveChatsByHandoverId[$handover->id]) ? $liveChatsByHandoverId[$handover->id] : null);
            if ($liveChat) {
                $consumedLiveChatIds[] = $liveChat->id;
            }

            $hasEscalationAction = $sessionLogs->contains(fn ($l) => !empty($l->escalation_action));
            $hasComplaint = ($handover !== null) || ($liveChat !== null) || $hasEscalationAction;

            $bubbleCount = 0;
            foreach ($sessionLogs as $l) {
                if (!empty($l->question)) {
                    $bubbleCount++;
                }
                if (!empty($l->faq?->answer) || !empty($l->ai_response)) {
                    $bubbleCount++;
                }
            }
            if ($liveChat) {
                $bubbleCount += $liveChat->messages->count();
            }

            $markerType = $liveChat ? 'live_chat' : ($hasComplaint ? 'complaint' : 'regular');
            $markerLabel = $liveChat
                ? 'Keluhan • Live Chat Helpdesk'
                : ($handover ? 'Keluhan • Pengalihan Petugas' : ($hasEscalationAction ? 'Keluhan • Eskalasi' : 'Obrolan Biasa'));

            $logCode = $handover ? $handover->reference_code : $this->makeLogCode($uid, $firstLog->session_id);
            $lastAt = $lastLog->created_at ?: $firstLog->created_at;
            if ($liveChat && $liveChat->last_message_at && (!$lastAt || $liveChat->last_message_at->gt($lastAt))) {
                $lastAt = $liveChat->last_message_at;
            }

            $userRole = $user ? ($user->getRoleNames()->first() ?? 'Pengguna') : 'Tamu';

            $conversationLogs->push((object) [
                'session_id' => $firstLog->session_id,
                'user_id' => $uid ?? 0,
                'user_name' => $user ? $user->name : ($handover?->user?->name ?? 'Tamu / Umum'),
                'user_role' => $userRole,
                'user_email' => $user ? ($user->email ?: ($user->nik ?: '-')) : 'Sesi Tamu',
                'user_phone' => $user ? $user->no_hp : null,
                'log_code' => $logCode,
                'has_complaint' => $hasComplaint,
                'has_handover' => $handover !== null,
                'handover_id' => $handover?->id,
                'reference_code' => $handover?->reference_code,
                'has_live_chat' => $liveChat !== null,
                'live_chat_id' => $liveChat?->id,
                'live_chat_code' => $liveChat?->chat_code,
                'live_chat_helpdesk_name' => $liveChat?->helpdesk?->name,
                'marker_type' => $markerType,
                'marker_label' => $markerLabel,
                'last_question' => ($handover && !empty($handover->last_question)) ? $handover->last_question : $lastLog->question,
                'message_count' => $bubbleCount,
                'last_activity_at' => $lastAt,
            ]);
        }

        // Sertakan data pengalihan yang belum punya log chat agar tetap terlacak
        foreach ($allHandovers as $h) {
            if (in_array($h->id, $consumedHandoverIds, true)) {
                continue;
            }
            $uid = $h->user_id ? (int) $h->user_id : null;
            $liveChat = $liveChatsByHandoverId[$h->id] ?? null;
            if ($liveChat) {
                $consumedLiveChatIds[] = $liveChat->id;
            }
            $userRole = $h->user ? ($h->user->getRoleNames()->first() ?? 'Pengguna') : 'Tamu';
            $bubbleCount = max(1, (int) $h->message_count) + ($liveChat ? $liveChat->messages->count() : 0);

            $conversationLogs->push((object) [
                'session_id' => $h->session_id,
                'user_id' => $uid ?? 0,
                'user_name' => $h->user ? $h->user->name : 'Tamu / Umum',
                'user_role' => $userRole,
                'user_email' => $h->user ? ($h->user->email ?: ($h->user->nik ?: '-')) : 'Sesi Tamu',
                'user_phone' => $h->user ? $h->user->no_hp : null,
                'log_code' => $h->reference_code,
                'has_complaint' => true,
                'has_handover' => true,
                'handover_id' => $h->id,
                'reference_code' => $h->reference_code,
                'has_live_chat' => $liveChat !== null,
                'live_chat_id' => $liveChat?->id,
                'live_chat_code' => $liveChat?->chat_code,
                'live_chat_helpdesk_name' => $liveChat?->helpdesk?->name,
                'marker_type' => $liveChat ? 'live_chat' : 'complaint',
                'marker_label' => $liveChat ? 'Keluhan • Live Chat Helpdesk' : 'Keluhan • Pengalihan Petugas',
                'last_question' => $h->last_question ?: 'Permintaan terhubung ke petugas Helpdesk',
                'message_count' => $bubbleCount,
                'last_activity_at' => $h->updated_at ?: $h->created_at,
            ]);
        }

        // Sertakan ruang Live Chat mandiri (bila user memulai langsung tanpa lewat bot terlebih dahulu)
        foreach ($allLiveChats as $lc) {
            if (in_array($lc->id, $consumedLiveChatIds, true)) {
                continue;
            }
            $user = $lc->user;
            $userRole = $user ? ($user->getRoleNames()->first() ?? 'Pengguna') : 'Pengguna';
            $lastMsg = $lc->messages->last();

            $conversationLogs->push((object) [
                'session_id' => $lc->chatbot_session_id ?: ('live_chat_' . $lc->id),
                'user_id' => $lc->user_id,
                'user_name' => $user ? $user->name : 'Pengguna',
                'user_role' => $userRole,
                'user_email' => $user ? ($user->email ?: ($user->nik ?: '-')) : '-',
                'user_phone' => $user ? $user->no_hp : null,
                'log_code' => $lc->chat_code,
                'has_complaint' => true,
                'has_handover' => $lc->handover_id !== null,
                'handover_id' => $lc->handover_id,
                'reference_code' => $lc->chat_code,
                'has_live_chat' => true,
                'live_chat_id' => $lc->id,
                'live_chat_code' => $lc->chat_code,
                'live_chat_helpdesk_name' => $lc->helpdesk?->name,
                'marker_type' => 'live_chat',
                'marker_label' => 'Keluhan • Live Chat Helpdesk',
                'last_question' => $lc->initial_question ?: ($lastMsg?->message ?? 'Percakapan langsung ke Helpdesk'),
                'message_count' => $lc->messages->count(),
                'last_activity_at' => $lc->last_message_at ?: $lc->updated_at,
            ]);
        }

        // Urutkan murni kronologis dari aktivitas terbaru
        $conversationLogs = $conversationLogs->sort(function ($a, $b) {
            $timeA = $a->last_activity_at ? $a->last_activity_at->timestamp : 0;
            $timeB = $b->last_activity_at ? $b->last_activity_at->timestamp : 0;
            return $timeB <=> $timeA;
        })->values();

        $chatUsers = $conversationLogs
            ->map(fn ($c) => ['id' => $c->user_id, 'name' => $c->user_name, 'role' => $c->user_role])
            ->unique('id')
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $complaintLogsCount = $conversationLogs->where('has_complaint', true)->count();

        return view('dashboard.admin.faq.index', compact(
            'faqs',
            'categories',
            'categoryMap',
            'modules',
            'nextCodes',
            'unansweredCount',
            'unansweredQuestions',
            'conversationLogs',
            'chatUsers',
            'complaintLogsCount',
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
        $docData = $this->handleDocumentUpload($request);

        Faq::create($data + $docData + [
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
        $docData = $this->handleDocumentUpload($request, $faq);

        // ID mengikuti modul: bila modul berubah, buat ID baru di modul tujuan.
        if ($faq->faq_code === null || $faq->module !== $data['module']) {
            $data['faq_code'] = Faq::generateCode($data['module']);
        }

        $faq->update($data + $docData + [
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
        if (!empty($faq->document_path) && Storage::disk('public')->exists($faq->document_path)) {
            Storage::disk('public')->delete($faq->document_path);
        }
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
        $docData = $this->handleDocumentUpload($request);

        Faq::create($data + $docData + [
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

        if (in_array($request->input('return_tab'), ['unanswered', 'queue'], true)) {
            return redirect()->route('admin.faq.index', ['tab' => 'unanswered'])->with('success', 'Pertanyaan berhasil diubah menjadi Solusi FAQ resmi!');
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

        return redirect()->route('admin.faq.index', ['tab' => 'unanswered'])->with('success', 'Pertanyaan berhasil dihapus dari antrean.');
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
            'document_pdf' => 'nullable|file|mimes:pdf|max:10240',
            'remove_document' => 'nullable|boolean',
        ], [
            'document_pdf.mimes' => 'Dokumen pendukung FAQ harus berupa file PDF (.pdf).',
            'document_pdf.max' => 'Ukuran dokumen PDF maksimal 10 MB.',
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
     * Simpan, ganti, atau hapus lampiran dokumen PDF untuk FAQ.
     */
    private function handleDocumentUpload(Request $request, ?Faq $existing = null): array
    {
        if ($request->hasFile('document_pdf')) {
            if ($existing && !empty($existing->document_path) && Storage::disk('public')->exists($existing->document_path)) {
                Storage::disk('public')->delete($existing->document_path);
            }

            $file = $request->file('document_pdf');
            $originalName = $file->getClientOriginalName();
            $baseName = Str::slug(pathinfo($originalName, PATHINFO_FILENAME)) ?: 'dokumen-faq';
            $storedName = date('Ymd_His') . '_' . Str::random(6) . '_' . Str::limit($baseName, 60, '') . '.pdf';
            $storedPath = Storage::disk('public')->putFileAs('faq_documents', $file, $storedName);

            return [
                'document_path' => $storedPath,
                'document_name' => $originalName,
            ];
        }

        if ($existing && $request->boolean('remove_document')) {
            if (!empty($existing->document_path) && Storage::disk('public')->exists($existing->document_path)) {
                Storage::disk('public')->delete($existing->document_path);
            }

            return [
                'document_path' => null,
                'document_name' => null,
            ];
        }

        return [];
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
     * Redirect shortcut to Log Percakapan & Pengalihan tab.
     */
    public function handovers(Request $request)
    {
        return redirect()->route('admin.faq.index', ['tab' => 'logs']);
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
     * Get full conversation thread for a handover (isolated per user_id + session_id).
     */
    public function getHandoverConversation(int $id)
    {
        $handover = FaqHandover::with(['user', 'resolver'])->findOrFail($id);
        $userId = $handover->user_id ? (int) $handover->user_id : null;

        return response()->json($this->buildConversationPayload($handover->session_id, $userId, $handover));
    }

    /**
     * Get full conversation thread by session_id & user_id (regular or handover logs).
     */
    public function getConversationDetail(Request $request)
    {
        $request->validate([
            'session_id' => 'required|string|max:120',
            'user_id' => 'nullable|integer',
            'handover_id' => 'nullable|integer',
        ]);

        $handover = $request->filled('handover_id')
            ? FaqHandover::with(['user', 'resolver'])->find((int) $request->input('handover_id'))
            : null;

        if ($handover) {
            $userId = $handover->user_id ? (int) $handover->user_id : null;
            return response()->json($this->buildConversationPayload($handover->session_id, $userId, $handover));
        }

        $rawUserId = (int) $request->input('user_id', 0);
        $userId = $rawUserId > 0 ? $rawUserId : null;
        $sessionId = (string) $request->input('session_id');

        $matchedHandover = FaqHandover::where('session_id', $sessionId)
            ->when($userId !== null, fn ($q) => $q->where('user_id', $userId), fn ($q) => $q->whereNull('user_id'))
            ->latest('id')
            ->first();

        return response()->json($this->buildConversationPayload($sessionId, $userId, $matchedHandover));
    }

    /**
     * Susun kode log ringkas & konsisten per user + session.
     */
    private function makeLogCode(?int $userId, string $sessionId): string
    {
        $suffix = strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $sessionId), -5));
        $uidTag = $userId ? 'U' . $userId : 'G';
        return 'LOG-' . $uidTag . '-' . ($suffix ?: '00000');
    }

    /**
     * Bangun payload percakapan terisolasi per user_id dan session_id (termasuk live chat Helpdesk jika ada).
     */
    private function buildConversationPayload(string $sessionId, ?int $userId, ?FaqHandover $handover = null): array
    {
        $logs = FaqChatLog::with(['user.roles', 'faq'])
            ->where('session_id', $sessionId)
            ->when($userId !== null, fn ($q) => $q->where('user_id', $userId), fn ($q) => $q->whereNull('user_id'))
            ->where('question', 'not like', 'action:%')
            ->where('question', 'not like', 'feedback:%')
            ->orderBy('id', 'asc')
            ->get();

        $liveChat = HelpdeskChat::with(['helpdesk', 'messages.sender.roles'])
            ->when($userId !== null, fn ($q) => $q->where('user_id', $userId))
            ->where(function ($q) use ($sessionId, $handover) {
                $q->where('chatbot_session_id', $sessionId);
                if ($handover) {
                    $q->orWhere('handover_id', $handover->id);
                }
            })
            ->latest('id')
            ->first();

        $user = $handover?->user ?: ($userId ? User::with('roles')->find($userId) : $logs->pluck('user')->filter()->first());
        $userName = $user ? $user->name : 'Tamu / Umum';
        $userRole = $user ? ($user->getRoleNames()->first() ?? 'Pengguna') : 'Tamu';
        $userEmail = $user ? ($user->email ?: ($user->nik ?: '-')) : 'Sesi Tamu';

        $messages = [];
        foreach ($logs as $log) {
            if (!empty($log->question)) {
                $messages[] = [
                    'sender' => 'user',
                    'sender_name' => $log->user ? $log->user->name : $userName,
                    'message' => $log->question,
                    'timestamp' => $log->created_at ? $log->created_at->format('d/m/Y H:i') : '',
                ];
            }

            $botAnswer = $log->faq ? $log->faq->answer : $log->ai_response;
            if (!empty($botAnswer)) {
                $messages[] = [
                    'sender' => 'bot',
                    'sender_name' => $log->faq ? 'Asisten (FAQ Resmi)' : 'Asisten Layanan',
                    'message' => $botAnswer,
                    'timestamp' => $log->created_at ? $log->created_at->format('d/m/Y H:i') : '',
                ];
            }
        }

        $liveMessages = [];
        if ($liveChat) {
            foreach ($liveChat->messages as $lm) {
                $lmRole = $lm->sender ? ($lm->sender->getRoleNames()->first() ?? 'Pengguna') : 'Pengguna';
                $liveMessages[] = [
                    'sender_id' => (int) $lm->sender_id,
                    'is_user_asker' => (int) $lm->sender_id === (int) $liveChat->user_id,
                    'sender_name' => $lm->sender ? $lm->sender->name : 'Pengguna',
                    'sender_role' => $lmRole,
                    'message' => $lm->message,
                    'timestamp' => $lm->created_at ? $lm->created_at->format('d/m/Y H:i') : '',
                ];
            }
        }

        $hasEscalationAction = $logs->contains(fn ($l) => !empty($l->escalation_action));
        $hasComplaint = ($handover !== null) || ($liveChat !== null) || $hasEscalationAction;
        $markerLabel = $liveChat
            ? 'Keluhan • Live Chat Helpdesk' . ($liveChat->helpdesk ? ' (' . $liveChat->helpdesk->name . ')' : '')
            : ($handover ? 'Keluhan • Pengalihan Petugas' : ($hasEscalationAction ? 'Keluhan • Eskalasi' : 'Obrolan Biasa'));

        $firstAt = $logs->first()?->created_at ?: $handover?->created_at ?: $liveChat?->created_at;

        return [
            'success' => true,
            'handover' => [
                'id' => $handover?->id,
                'reference_code' => $handover?->reference_code,
                'log_code' => $handover ? $handover->reference_code : ($liveChat ? $liveChat->chat_code : $this->makeLogCode($userId, $sessionId)),
                'session_id' => $sessionId,
                'last_question' => $handover?->last_question ?: ($logs->last()?->question ?? ($liveChat?->initial_question ?? '-')),
                'has_complaint' => $hasComplaint,
                'marker_label' => $markerLabel,
                'live_chat_id' => $liveChat?->id,
                'live_chat_code' => $liveChat?->chat_code,
                'live_chat_url' => $liveChat ? route('helpdesk.chat.index', ['chat_id' => $liveChat->id]) : null,
                'live_chat_helpdesk_name' => $liveChat?->helpdesk?->name,
                'created_at' => $firstAt ? $firstAt->format('d/m/Y H:i') : '-',
                'user_id' => $userId ?? 0,
                'user_name' => $userName,
                'user_role' => $userRole,
                'user_email' => $userEmail,
                'user_phone' => $user?->no_hp,
                'message_count' => count($messages) + count($liveMessages),
            ],
            'messages' => $messages,
            'live_messages' => $liveMessages,
        ];
    }
}
