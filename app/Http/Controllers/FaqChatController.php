<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\FaqChatLog;
use App\Models\FaqHandover;
use App\Services\FaqChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class FaqChatController extends Controller
{
    protected FaqChatService $faqService;

    public function __construct(FaqChatService $faqService)
    {
        $this->faqService = $faqService;

        $this->middleware(function (Request $request, $next) {
            $user = Auth::user();
            if ($user && !$user->canUseChatbot()) {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'message' => 'Akses Chatbot sedang dinonaktifkan untuk peran Anda.',
                    ], 403);
                }

                if ($user->hasRole('Helpdesk') && !$user->hasRole('Admin')) {
                    return redirect()->route('helpdesk.chat.index');
                }

                return redirect('/')->with('error', 'Akses Chatbot sedang dinonaktifkan untuk peran Anda.');
            }

            return $next($request);
        });
    }

    /**
     * Display the interactive FAQ Chat Assistant page with categorized templates.
     */
    public function index()
    {
        $allFaqs = Faq::where('is_active', true)
            ->orderBy('category')
            ->orderBy('question')
            ->get();

        $categories = $allFaqs->groupBy('category');
        $popularFaqs = $allFaqs->take(5);

        return view('dashboard.faq.chat', compact('categories', 'popularFaqs', 'allFaqs'));
    }

    /**
     * Pastikan session_id terisolasi per user agar riwayat chat antar akun tidak bercampur.
     */
    protected function resolveUserSessionId(?string $sessionId, ?int $userId, bool $lookupLatest = false): string
    {
        $sessionId = trim((string) $sessionId);

        if ($sessionId !== '' && $userId !== null) {
            $ownedByOther = FaqChatLog::where('session_id', $sessionId)
                ->whereNotNull('user_id')
                ->where('user_id', '!=', $userId)
                ->exists();

            if ($ownedByOther) {
                $sessionId = '';
            }
        }

        if ($sessionId === '' && $lookupLatest && $userId !== null) {
            $latestLog = FaqChatLog::where('user_id', $userId)
                ->where('created_at', '>=', now()->subHours(24))
                ->latest('id')
                ->first();

            if ($latestLog) {
                $sharedWithOther = FaqChatLog::where('session_id', $latestLog->session_id)
                    ->whereNotNull('user_id')
                    ->where('user_id', '!=', $userId)
                    ->exists();
                if (!$sharedWithOther) {
                    $sessionId = $latestLog->session_id;
                }
            }
        }

        if ($sessionId === '') {
            $prefix = $userId !== null ? 'sess_u' . $userId : 'sess_g';
            $sessionId = $prefix . '_' . Str::random(8) . '_' . time();
        }

        return $sessionId;
    }

    /**
     * Retrieve conversation history for active session or logged-in user.
     */
    public function history(Request $request): JsonResponse
    {
        $userId = Auth::id();
        $sessionId = $this->resolveUserSessionId($request->query('session_id'), $userId, true);

        $logs = FaqChatLog::with('faq')
            ->where('session_id', $sessionId)
            ->when($userId !== null, fn ($q) => $q->where('user_id', $userId))
            ->where('question', 'not like', 'action:%')
            ->where('question', 'not like', 'feedback:%')
            ->orderBy('id', 'asc')
            ->get();

        $sessionHandover = FaqHandover::where('session_id', $sessionId)
            ->when($userId !== null, fn ($q) => $q->where('user_id', $userId), fn ($q) => $q->whereNull('user_id'))
            ->latest('id')
            ->first();
        $isNonHelpdesk = $this->faqService->isNonHelpdeskUser($userId);

        $history = [];
        foreach ($logs as $log) {
            if (!empty($log->question)) {
                $history[] = [
                    'role' => 'user',
                    'message' => $log->question,
                    'time' => $log->created_at ? $log->created_at->format('H:i') : null,
                ];
            }

            $botAnswer = $log->faq ? $log->faq->answer : $log->ai_response;
            if (!empty($botAnswer)) {
                $handoverOptions = null;
                if (
                    $sessionHandover !== null &&
                    !$this->faqService->hasAssignedLiveChat($sessionId, $userId) &&
                    (!empty($log->escalation_action) || ($log->faq_id === null && !$log->is_answer_found))
                ) {
                    $builtOptions = $this->faqService->buildHandoverOptions(
                        $sessionHandover->reference_code,
                        $sessionId,
                        (string) $log->question,
                        $isNonHelpdesk,
                        $isNonHelpdesk ? 'no_faq_non_helpdesk' : 'ai_off',
                        $sessionHandover->id
                    );
                    $handoverOptions = !empty($builtOptions['show']) ? $builtOptions : null;
                }

                $history[] = [
                    'role' => 'bot',
                    'source' => !empty($log->escalation_action) ? 'helpdesk_standby' : $log->source,
                    'message' => $botAnswer,
                    'faq' => $log->faq ? [
                        'id' => $log->faq->id,
                        'question' => $log->faq->question,
                        'category' => $log->faq->category,
                        'document_url' => $log->faq->document_url,
                        'document_name' => $log->faq->document_name,
                    ] : null,
                    'handover_options' => $handoverOptions,
                    'feedback_status' => $log->feedback_status,
                    'is_multi_turn' => true,
                    'time' => $log->created_at ? $log->created_at->format('H:i') : null,
                ];
            }
        }

        return response()->json([
            'success' => true,
            'session_id' => $sessionId,
            'messages' => $history,
        ]);
    }

    /**
     * Handle chat question or template selection from user.
     */
    public function ask(Request $request): JsonResponse
    {
        $request->validate([
            'message' => 'nullable|string',
            'faq_id' => 'nullable|integer',
            'session_id' => 'nullable|string',
        ]);

        $userId = Auth::id();
        $sessionId = $this->resolveUserSessionId($request->input('session_id'), $userId, false);
        $faqId = $request->input('faq_id') ? (int) $request->input('faq_id') : null;
        $message = (string) $request->input('message', '');

        $result = $this->faqService->askQuestion($userId, $sessionId, $message, $faqId);

        return response()->json([
            'success' => true,
            'data' => $result,
        ]);
    }

    /**
     * Submit feedback (helped or not_helped) for a question.
     */
    public function feedback(Request $request): JsonResponse
    {
        $request->validate([
            'session_id' => 'required|string',
            'status' => 'required|in:helped,not_helped',
            'faq_id' => 'nullable|integer',
        ]);

        $this->faqService->updateFeedback(
            $request->input('session_id'),
            $request->input('faq_id'),
            $request->input('status')
        );

        return response()->json([
            'success' => true,
            'message' => 'Terima kasih atas umpan balik Anda!',
        ]);
    }

    /**
     * Track user escalation action (create_ticket or contact_admin).
     */
    public function action(Request $request): JsonResponse
    {
        $request->validate([
            'session_id' => 'required|string',
            'action' => 'required|in:create_ticket,contact_admin',
        ]);

        $this->faqService->trackEscalation(
            $request->input('session_id'),
            $request->input('action')
        );

        return response()->json([
            'success' => true,
            'message' => 'Aktivitas berhasil dicatat',
        ]);
    }

    /**
     * Reset chat session for interactive conversation.
     */
    public function reset(Request $request): JsonResponse
    {
        $userId = Auth::id();
        $prefix = $userId !== null ? 'sess_u' . $userId : 'sess_g';
        $newSessionId = $prefix . '_' . Str::random(8) . '_' . time();
        return response()->json([
            'success' => true,
            'session_id' => $newSessionId,
            'message' => 'Sesi percakapan baru berhasil dibuat.',
        ]);
    }

    /**
     * Get popular active FAQs for sidebar or chip suggestions.
     */
    public function popular(): JsonResponse
    {
        $faqs = Faq::where('is_active', true)->latest()->take(5)->get();
        return response()->json([
            'success' => true,
            'data' => $faqs,
        ]);
    }

    /**
     * Get detail of a specific FAQ item.
     */
    public function show(int $id): JsonResponse
    {
        $faq = Faq::where('is_active', true)->findOrFail($id);
        return response()->json([
            'success' => true,
            'data' => $faq,
        ]);
    }
}
