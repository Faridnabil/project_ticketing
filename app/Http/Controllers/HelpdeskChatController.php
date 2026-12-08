<?php

namespace App\Http\Controllers;

use App\Models\FaqChatLog;
use App\Models\FaqHandover;
use App\Models\HelpdeskChat;
use App\Models\HelpdeskChatMessage;
use App\Models\User;
use App\Notifications\HelpdeskLiveChatNotification;
use App\Services\FaqChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class HelpdeskChatController extends Controller
{
    protected FaqChatService $faqService;

    public function __construct(FaqChatService $faqService)
    {
        $this->faqService = $faqService;
    }

    /**
     * Halaman Live Chat langsung antara pengguna (non-Helpdesk/Admin) dan Helpdesk yang bertugas.
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        $chats = HelpdeskChat::with(['user.roles', 'helpdesk', 'closedBy', 'handover', 'latestMessage.sender'])
            ->visibleTo($user)
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->get()
            ->map(function ($chat) use ($user) {
                $chat->unread_count = HelpdeskChatMessage::where('helpdesk_chat_id', $chat->id)
                    ->where('sender_id', '!=', $user->id)
                    ->where('is_read', false)
                    ->count();
                return $chat;
            });

        $requestedChatId = (int) $request->query('chat_id', 0);
        $activeChat = $requestedChatId > 0
            ? $chats->firstWhere('id', $requestedChatId)
            : $chats->first();

        if ($requestedChatId > 0 && !$activeChat) {
            $candidate = HelpdeskChat::with(['user.roles', 'helpdesk', 'closedBy', 'handover'])->find($requestedChatId);
            if ($candidate && $candidate->canAccess($user)) {
                $activeChat = $candidate;
            }
        }

        $activeMessages = collect();
        $chatbotContextLogs = collect();

        if ($activeChat) {
            // Tandai pesan masuk & notifikasi lonceng chat ini sudah dibaca saat ruang chat dibuka
            HelpdeskChatMessage::where('helpdesk_chat_id', $activeChat->id)
                ->where('sender_id', '!=', $user->id)
                ->where('is_read', false)
                ->update(['is_read' => true]);

            $this->markChatNotificationsRead($activeChat->id, $user->id);

            $chats->each(function ($c) use ($activeChat) {
                if ((int) $c->id === (int) $activeChat->id) {
                    $c->unread_count = 0;
                }
            });

            $activeMessages = HelpdeskChatMessage::with('sender.roles')
                ->where('helpdesk_chat_id', $activeChat->id)
                ->orderBy('id', 'asc')
                ->get();

            if (!empty($activeChat->chatbot_session_id)) {
                $chatbotContextLogs = FaqChatLog::with('faq')
                    ->where('session_id', $activeChat->chatbot_session_id)
                    ->where('user_id', $activeChat->user_id)
                    ->where('question', 'not like', 'action:%')
                    ->where('question', 'not like', 'feedback:%')
                    ->orderBy('id', 'asc')
                    ->get();
            }
        }

        $standbyInfo = $this->faqService->getStandbyHelpdeskContacts();

        return view('dashboard.helpdesk_chat.index', compact(
            'chats',
            'activeChat',
            'activeMessages',
            'chatbotContextLogs',
            'standbyInfo',
            'user'
        ));
    }

    /**
     * Memulai atau membuka ruang chat langsung dengan petugas Helpdesk dari Chatbot / halaman Live Chat.
     */
    public function start(Request $request): JsonResponse
    {
        $request->validate([
            'helpdesk_user_id' => 'nullable|integer|exists:users,id',
            'chatbot_session_id' => 'nullable|string|max:120',
            'handover_id' => 'nullable|integer|exists:faq_handovers,id',
            'question' => 'nullable|string|max:2000',
        ]);

        $user = Auth::user();
        $question = trim((string) $request->input('question', ''));
        $chatbotSessionId = trim((string) $request->input('chatbot_session_id', ''));
        $requestedHelpdeskId = $request->filled('helpdesk_user_id') ? (int) $request->input('helpdesk_user_id') : null;

        // Target petugas spesifik hanya jika dipilih secara eksplisit; default NULL agar masuk ke antrean seluruh Helpdesk standby
        $helpdeskUser = null;
        if ($requestedHelpdeskId) {
            $candidate = User::with('roles')->find($requestedHelpdeskId);
            if ($candidate && $candidate->hasRole('Helpdesk')) {
                $helpdeskUser = $candidate;
            }
        }

        $standbyInfo = $this->faqService->getStandbyHelpdeskContacts();
        $helpdeskUserId = $helpdeskUser?->id;

        // Kaitkan dengan FaqHandover agar tracking keluhan & kode rujukan HO-xxxx selalu konsisten
        $handover = null;
        if ($request->filled('handover_id')) {
            $candidateHandover = FaqHandover::find((int) $request->input('handover_id'));
            if ($candidateHandover && (int) $candidateHandover->user_id === (int) $user->id) {
                $handover = $candidateHandover;
            }
        }

        $effectiveSessionId = $chatbotSessionId !== ''
            ? $chatbotSessionId
            : ('live_u' . $user->id . '_' . time());

        if (!$handover) {
            $handover = FaqHandover::recordHandover(
                $effectiveSessionId,
                $user->id,
                $question !== '' ? $question : 'Memulai percakapan langsung dengan Helpdesk di aplikasi'
            );
        }

        // Cari ruang chat yang masih aktif (belum berakhir) untuk user + sesi chatbot yang sama
        $existingChat = null;
        if ($chatbotSessionId !== '') {
            $existingChat = HelpdeskChat::where('user_id', $user->id)
                ->where('chatbot_session_id', $chatbotSessionId)
                ->where('status', 'open')
                ->whereNull('closed_at')
                ->when($helpdeskUserId !== null, fn ($q) => $q->where('helpdesk_user_id', $helpdeskUserId))
                ->latest('id')
                ->first();
        }

        if ($existingChat) {
            if ($question !== '' && $existingChat->initial_question !== $question) {
                $alreadySent = HelpdeskChatMessage::where('helpdesk_chat_id', $existingChat->id)
                    ->where('sender_id', $user->id)
                    ->where('message', 'like', '%' . mb_substr($question, 0, 80) . '%')
                    ->exists();

                if (!$alreadySent) {
                    HelpdeskChatMessage::create([
                        'helpdesk_chat_id' => $existingChat->id,
                        'sender_id' => $user->id,
                        'message' => "Pertanyaan lanjutan dari Chatbot:\n\"{$question}\"",
                        'is_read' => false,
                    ]);
                    $existingChat->update([
                        'initial_question' => $question,
                        'last_message_at' => now(),
                    ]);
                    $this->notifyRecipientOfNewMessage($existingChat, $user, "Pertanyaan lanjutan dari Chatbot: {$question}");
                }
            }

            return response()->json([
                'success' => true,
                'chat_id' => $existingChat->id,
                'chat_code' => $existingChat->chat_code,
                'reference_code' => $handover->reference_code,
                'redirect_url' => route('helpdesk.chat.index', ['chat_id' => $existingChat->id]),
            ]);
        }

        $chat = HelpdeskChat::create([
            'chat_code' => HelpdeskChat::generateChatCode(),
            'user_id' => $user->id,
            'helpdesk_user_id' => $helpdeskUserId,
            'handover_id' => $handover->id,
            'chatbot_session_id' => $effectiveSessionId,
            'initial_question' => $question !== '' ? $question : $handover->last_question,
            'shift_label' => $standbyInfo['shift_label'] ?? null,
            'status' => 'open',
            'last_message_at' => now(),
        ]);

        $officerGreeting = $helpdeskUser ? $helpdeskUser->name : 'Petugas Helpdesk';
        $openingText = $question !== ''
            ? "Halo {$officerGreeting}, saya membutuhkan bantuan langsung terkait pertanyaan saya di Chatbot:\n\n\"{$question}\"\n\n(Kode Rujukan: {$handover->reference_code})"
            : "Halo {$officerGreeting}, saya ingin berkonsultasi langsung terkait kendala layanan.\n(Kode Rujukan: {$handover->reference_code})";

        HelpdeskChatMessage::create([
            'helpdesk_chat_id' => $chat->id,
            'sender_id' => $user->id,
            'message' => $openingText,
            'is_read' => false,
        ]);

        // Kirim notifikasi ke masing-masing Helpdesk yang sedang standby di shift ini
        $this->notifyStandbyHelpdesks($chat, $user, $handover->reference_code, $standbyInfo);

        return response()->json([
            'success' => true,
            'chat_id' => $chat->id,
            'chat_code' => $chat->chat_code,
            'reference_code' => $handover->reference_code,
            'status' => $chat->helpdesk_user_id ? 'assigned' : 'waiting',
            'helpdesk_name' => $chat->helpdesk?->name,
            'poll_url' => route('helpdesk.chat.messages', $chat->id) . '?peek=1',
            'redirect_url' => route('helpdesk.chat.index', ['chat_id' => $chat->id]),
        ]);
    }

    /**
     * Klaim / ambil keluhan oleh seorang petugas Helpdesk agar jelas penanggung jawabnya.
     */
    public function claim(Request $request, HelpdeskChat $chat): JsonResponse
    {
        $user = Auth::user();
        if (!$user->hasRole('Helpdesk') && !$user->hasRole('Admin')) {
            return response()->json(['success' => false, 'message' => 'Hanya petugas Helpdesk yang dapat mengambil keluhan.'], 403);
        }

        if ((int) $chat->user_id === (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda adalah penanya pada percakapan ini. Tunggu petugas Helpdesk lain mengambil keluhan.',
            ], 422);
        }

        if ($chat->isClosed()) {
            return response()->json([
                'success' => false,
                'is_closed' => true,
                'message' => 'Percakapan ini telah berakhir.',
            ], 422);
        }

        if ($chat->helpdesk_user_id !== null && (int) $chat->helpdesk_user_id !== (int) $user->id) {
            $ownerName = $chat->helpdesk ? $chat->helpdesk->name : 'petugas Helpdesk lain';
            return response()->json([
                'success' => false,
                'message' => "Keluhan ini sudah ditangani oleh {$ownerName}.",
            ], 409);
        }

        $wasUnclaimed = $chat->helpdesk_user_id === null;
        $chat->helpdesk_user_id = $user->id;
        $chat->save();

        $this->clearOtherHelpdeskNotifications($chat->id, $user->id);
        if ($wasUnclaimed) {
            $this->notifyAskerWhenClaimed($chat, $user);
        }

        return response()->json([
            'success' => true,
            'helpdesk_user_id' => (int) $user->id,
            'helpdesk_name' => $user->name,
            'message' => "Keluhan berhasil Anda tangani ({$user->name}).",
        ]);
    }

    /**
     * Akhiri sesi percakapan oleh petugas Helpdesk/Admin sehingga chat ditutup dan tidak bisa dikirimi pesan lagi.
     */
    public function close(Request $request, HelpdeskChat $chat): JsonResponse
    {
        $user = Auth::user();
        if (!$user->hasRole('Helpdesk') && !$user->hasRole('Admin')) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya petugas Helpdesk yang dapat mengakhiri percakapan.',
            ], 403);
        }

        if ($chat->isClosed()) {
            $chat->loadMissing('closedBy');
            return response()->json([
                'success' => true,
                'is_closed' => true,
                'status' => 'closed',
                'closed_at' => $chat->closed_at ? $chat->closed_at->format('d/m/Y H:i') : null,
                'closed_by_name' => $chat->closedBy?->name ?? 'Helpdesk',
                'message' => 'Percakapan ini sudah berakhir.',
            ]);
        }

        $previousHelpdeskId = $chat->helpdesk_user_id ? (int) $chat->helpdesk_user_id : null;
        if ($chat->helpdesk_user_id === null && $user->hasRole('Helpdesk') && (int) $chat->user_id !== (int) $user->id) {
            $chat->helpdesk_user_id = $user->id;
        }

        $chat->status = 'closed';
        $chat->closed_at = now();
        $chat->closed_by = $user->id;
        $chat->last_message_at = now();
        $chat->save();

        // Sinkronkan status handover terkait menjadi 'selesai' jika masih 'belum'
        if ($chat->handover && $chat->handover->status === 'belum') {
            $chat->handover->update([
                'status' => 'selesai',
                'resolved_at' => now(),
                'resolved_by' => $user->id,
            ]);
        }

        // Kirim pesan penutup agar tercatat di riwayat percakapan
        $closingMsg = HelpdeskChatMessage::create([
            'helpdesk_chat_id' => $chat->id,
            'sender_id' => $user->id,
            'message' => "Sesi percakapan ini telah diakhiri oleh {$user->name}. Terima kasih telah menghubungi layanan Helpdesk.",
            'is_read' => false,
        ]);

        $this->clearOtherHelpdeskNotifications($chat->id, $user->id);
        $this->markChatNotificationsRead($chat->id, $user->id);

        // Kirim notifikasi pengakhiran chat ke penanya, petugas yang menangani, dan helpdesk lain
        $this->notifyChatClosed($chat, $user, $previousHelpdeskId);

        $senderRole = $user->getRoleNames()->first() ?? 'Helpdesk';

        return response()->json([
            'success' => true,
            'is_closed' => true,
            'status' => 'closed',
            'helpdesk_user_id' => $chat->helpdesk_user_id,
            'helpdesk_name' => $chat->helpdesk?->name,
            'closed_at' => $chat->closed_at->format('d/m/Y H:i'),
            'closed_by_name' => $user->name,
            'closing_message' => [
                'id' => $closingMsg->id,
                'sender_id' => (int) $user->id,
                'sender_name' => $user->name,
                'sender_role' => $senderRole,
                'is_mine' => true,
                'message' => $closingMsg->message,
                'is_read' => false,
                'time' => $closingMsg->created_at ? $closingMsg->created_at->format('d/m/Y H:i') : date('d/m/Y H:i'),
            ],
            'message' => 'Percakapan berhasil diakhiri.',
        ]);
    }

    /**
     * Ambil pesan dalam ruang chat dan tandai pesan masuk telah dibaca.
     */
    public function fetchMessages(Request $request, HelpdeskChat $chat): JsonResponse
    {
        $user = Auth::user();
        if (!$chat->canAccess($user)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        if (!$request->boolean('peek')) {
            HelpdeskChatMessage::where('helpdesk_chat_id', $chat->id)
                ->where('sender_id', '!=', $user->id)
                ->where('is_read', false)
                ->update(['is_read' => true]);

            $this->markChatNotificationsRead($chat->id, $user->id);
        }

        $afterId = (int) $request->query('after_id', 0);

        $messages = HelpdeskChatMessage::with('sender.roles')
            ->where('helpdesk_chat_id', $chat->id)
            ->when($afterId > 0, fn ($q) => $q->where('id', '>', $afterId))
            ->orderBy('id', 'asc')
            ->get()
            ->map(function ($msg) use ($user) {
                $senderRole = $msg->sender ? ($msg->sender->getRoleNames()->first() ?? 'Pengguna') : 'Pengguna';
                return [
                    'id' => $msg->id,
                    'sender_id' => (int) $msg->sender_id,
                    'sender_name' => $msg->sender ? $msg->sender->name : 'Pengguna',
                    'sender_role' => $senderRole,
                    'is_mine' => (int) $msg->sender_id === (int) $user->id,
                    'message' => $msg->message,
                    'is_read' => (bool) $msg->is_read,
                    'time' => $msg->created_at ? $msg->created_at->format('d/m/Y H:i') : '',
                ];
            })
            ->values();

        $inboxSummary = HelpdeskChat::visibleTo($user)
            ->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'is_closed' => $c->isClosed(),
                'unread_count' => HelpdeskChatMessage::where('helpdesk_chat_id', $c->id)
                    ->where('sender_id', '!=', $user->id)
                    ->where('is_read', false)
                    ->count(),
            ])
            ->values();

        $chat->loadMissing(['user.roles', 'helpdesk', 'handover', 'closedBy']);

        $chatDetail = null;
        if ($request->boolean('include_meta')) {
            $askerUser = $chat->user;
            $askerRole = $askerUser ? ($askerUser->getRoleNames()->first() ?? 'Pengguna') : 'Pengguna';
            $assignedHelpdesk = $chat->helpdesk;
            $isViewerHelpdeskOrAdmin = $user->hasRole('Helpdesk') || $user->hasRole('Admin');
            $isAskerViewer = (int) $chat->user_id === (int) $user->id;
            $headerTitleName = $isAskerViewer
                ? ($assignedHelpdesk ? $assignedHelpdesk->name : 'Menunggu Helpdesk Standby')
                : ($askerUser ? $askerUser->name : 'Pengguna');
            $headerSubRole = $isAskerViewer ? 'Petugas Helpdesk' : $askerRole;
            $headerRefCode = $chat->handover ? $chat->handover->reference_code : $chat->chat_code;
            $helpdeskWaDigits = $assignedHelpdesk ? User::normalizeWhatsappDigits($assignedHelpdesk->no_hp) : null;

            $chatbotLogs = [];
            if (!empty($chat->chatbot_session_id)) {
                $chatbotLogs = FaqChatLog::with('faq')
                    ->where('session_id', $chat->chatbot_session_id)
                    ->where('user_id', $chat->user_id)
                    ->where('question', 'not like', 'action:%')
                    ->where('question', 'not like', 'feedback:%')
                    ->orderBy('id', 'asc')
                    ->get()
                    ->map(fn ($cLog) => [
                        'question' => $cLog->question,
                        'answer' => \Illuminate\Support\Str::limit(strip_tags((string) ($cLog->faq ? $cLog->faq->answer : $cLog->ai_response)), 220),
                    ])
                    ->values()
                    ->all();
            }

            $chatDetail = [
                'id' => $chat->id,
                'chat_code' => $chat->chat_code,
                'reference_code' => $headerRefCode,
                'header_title' => $headerTitleName,
                'header_initial' => strtoupper(substr($headerTitleName, 0, 1)),
                'header_sub_role' => $headerSubRole,
                'asker_name' => $askerUser?->name ?? '-',
                'asker_role' => $askerRole,
                'helpdesk_user_id' => $chat->helpdesk_user_id,
                'helpdesk_name' => $assignedHelpdesk?->name,
                'shift_label' => $chat->shift_label,
                'initial_question' => $chat->initial_question,
                'chatbot_session_id' => $chat->chatbot_session_id,
                'can_claim' => !$assignedHelpdesk && !$chat->isClosed() && $user->hasRole('Helpdesk') && !$isAskerViewer,
                'can_end' => !$chat->isClosed() && $isViewerHelpdeskOrAdmin,
                'wa_link' => ($helpdeskWaDigits && !$chat->isClosed() && $isAskerViewer)
                    ? ('https://wa.me/' . $helpdeskWaDigits . '?text=' . rawurlencode('Halo ' . $assignedHelpdesk->name . ', saya ingin melanjutkan percakapan dengan kode rujukan ' . $headerRefCode))
                    : null,
                'chatbot_logs' => $chatbotLogs,
                'urls' => [
                    'messages' => route('helpdesk.chat.messages', $chat->id),
                    'send' => route('helpdesk.chat.send', $chat->id),
                    'claim' => route('helpdesk.chat.claim', $chat->id),
                    'close' => route('helpdesk.chat.close', $chat->id),
                ],
            ];
        }

        return response()->json([
            'success' => true,
            'helpdesk_user_id' => $chat->helpdesk_user_id,
            'helpdesk_name' => $chat->helpdesk?->name,
            'is_closed' => $chat->isClosed(),
            'status' => $chat->isClosed() ? 'closed' : 'open',
            'closed_at' => $chat->closed_at ? $chat->closed_at->format('d/m/Y H:i') : null,
            'closed_by_name' => $chat->closedBy?->name,
            'chat_detail' => $chatDetail,
            'messages' => $messages,
            'inbox_summary' => $inboxSummary,
            'total_unread' => HelpdeskChat::countTotalUnreadForUser($user),
        ]);
    }

    /**
     * Kirim pesan baru di ruang Live Chat Helpdesk.
     */
    public function sendMessage(Request $request, HelpdeskChat $chat): JsonResponse
    {
        $user = Auth::user();
        if (!$chat->canAccess($user)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        if ($chat->isClosed()) {
            return response()->json([
                'success' => false,
                'is_closed' => true,
                'message' => 'Percakapan ini telah berakhir. Anda tidak dapat mengirim pesan lagi di chat ini.',
            ], 422);
        }

        $isAsker = (int) $chat->user_id === (int) $user->id;

        if (!$isAsker && $chat->helpdesk_user_id !== null && (int) $chat->helpdesk_user_id !== (int) $user->id && $user->hasRole('Helpdesk') && !$user->hasRole('Admin')) {
            $ownerName = $chat->helpdesk ? $chat->helpdesk->name : 'petugas Helpdesk lain';
            return response()->json([
                'success' => false,
                'message' => "Keluhan ini sedang ditangani oleh {$ownerName}.",
            ], 403);
        }

        $request->validate([
            'message' => 'required|string|max:3000',
        ]);

        // Jika chat masih terbuka (belum ada yang ambil) dan petugas Helpdesk lain membalasnya, otomatis klaim penanganan
        if (!$isAsker && $chat->helpdesk_user_id === null && $user->hasRole('Helpdesk')) {
            $chat->helpdesk_user_id = $user->id;
            $this->clearOtherHelpdeskNotifications($chat->id, $user->id);
            $this->notifyAskerWhenClaimed($chat, $user);
        }

        $msg = HelpdeskChatMessage::create([
            'helpdesk_chat_id' => $chat->id,
            'sender_id' => $user->id,
            'message' => trim((string) $request->input('message')),
            'is_read' => false,
        ]);

        $chat->last_message_at = now();
        $chat->save();

        // Kirim notifikasi pengingat pesan belum dibaca di navbar ke pihak penerima (hanya ke Helpdesk yang sudah mengambil atau ke penanya)
        $this->notifyRecipientOfNewMessage($chat, $user, $msg->message);

        $senderRole = $user->getRoleNames()->first() ?? 'Pengguna';

        return response()->json([
            'success' => true,
            'helpdesk_user_id' => $chat->helpdesk_user_id,
            'helpdesk_name' => $chat->helpdesk?->name,
            'message' => [
                'id' => $msg->id,
                'sender_id' => (int) $user->id,
                'sender_name' => $user->name,
                'sender_role' => $senderRole,
                'is_mine' => true,
                'message' => $msg->message,
                'is_read' => false,
                'time' => $msg->created_at ? $msg->created_at->format('d/m/Y H:i') : date('d/m/Y H:i'),
            ],
        ]);
    }

    /**
     * Hitung total pesan Live Chat yang belum dibaca oleh user saat ini.
     */
    public function unreadCount(): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json([
                'success' => true,
                'unread_count' => 0,
                'unread_notifications_count' => 0,
                'unread_other_count' => 0,
                'first_unread_chat_url' => route('helpdesk.chat.index'),
                'latest_notification' => null,
                'unread_chat_notifications' => [],
            ]);
        }

        $unreadChatCount = HelpdeskChat::countTotalUnreadForUser($user);
        $unreadAll = $user->unreadNotifications()->latest()->get();
        $unreadNotifCount = $unreadAll->count();
        $unreadOtherCount = $unreadAll->filter(fn ($n) => !isset($n->data['type']) || $n->data['type'] !== 'comment')->count();

        $unreadChatNotifs = $unreadAll
            ->filter(fn ($n) => $n->type === HelpdeskLiveChatNotification::class)
            ->take(10)
            ->map(fn ($n) => [
                'id' => $n->id,
                'chat_id' => $n->data['chat_id'] ?? null,
                'title' => $n->data['name'] ?? 'Notifikasi Chat',
                'body' => $n->data['body'] ?? '',
                'url' => $n->data['Url'] ?? route('helpdesk.chat.index'),
                'mark_read_url' => route('notifications.mark-as-read', ['notification' => $n->id]),
                'time_human' => $n->created_at ? $n->created_at->locale('id')->diffForHumans() : 'Baru saja',
            ])
            ->values();

        $latestNotif = $unreadChatNotifs->first();
        $firstUnreadChatUrl = $latestNotif['url'] ?? route('helpdesk.chat.index');

        return response()->json([
            'success' => true,
            'unread_count' => $unreadChatCount,
            'unread_notifications_count' => $unreadNotifCount,
            'unread_other_count' => $unreadOtherCount,
            'first_unread_chat_url' => $firstUnreadChatUrl,
            'latest_notification' => $latestNotif,
            'unread_chat_notifications' => $unreadChatNotifs,
        ]);
    }

    /**
     * Kirim notifikasi lonceng aplikasi ke masing-masing Helpdesk yang sedang standby di shift saat ini.
     */
    private function notifyStandbyHelpdesks(HelpdeskChat $chat, User $sender, string $refCode, array $standbyInfo): void
    {
        $senderRole = $sender->getRoleNames()->first() ?? 'Pengguna';
        $snippet = Str::limit(preg_replace('/\s+/', ' ', (string) ($chat->initial_question ?: 'Membutuhkan bantuan langsung Helpdesk')), 110);

        $recipients = collect();
        if ($chat->helpdesk_user_id !== null) {
            $specific = User::find($chat->helpdesk_user_id);
            if ($specific) {
                $recipients->push($specific);
            }
        } else {
            $standbyIds = collect($standbyInfo['standby_officers'] ?? [])
                ->pluck('user_id')
                ->filter()
                ->unique()
                ->values();

            if ($standbyIds->isNotEmpty()) {
                $recipients = User::whereIn('id', $standbyIds)->get();
            } else {
                $recipients = User::role('Helpdesk')->get();
            }
        }

        foreach ($recipients as $recipient) {
            if ((int) $recipient->id === (int) $sender->id) {
                continue;
            }
            $recipient->notify(new HelpdeskLiveChatNotification(
                $sender->name,
                $senderRole,
                $refCode,
                $snippet,
                $chat->id
            ));
        }
    }

    /**
     * Kirim notifikasi ke user penanya saat keluhannya sudah di-ACC / diambil oleh Helpdesk tertentu.
     */
    private function notifyAskerWhenClaimed(HelpdeskChat $chat, User $helpdeskOfficer): void
    {
        if ((int) $chat->user_id === (int) $helpdeskOfficer->id) {
            return;
        }
        $asker = User::find($chat->user_id);
        if (!$asker) {
            return;
        }

        $refCode = $chat->handover?->reference_code ?: $chat->chat_code;
        $asker->notify(new HelpdeskLiveChatNotification(
            $helpdeskOfficer->name,
            'Helpdesk',
            $refCode,
            "Keluhan Anda sudah ditangani oleh {$helpdeskOfficer->name}. Klik untuk lanjut di Chat Langsung.",
            $chat->id,
            "Keluhan Ditangani ({$refCode}) - {$helpdeskOfficer->name}"
        ));
    }

    /**
     * Kirim notifikasi pengingat pesan belum dibaca ke pihak lawan bicara:
     * - Jika pengirim adalah penanya: HANYA dikirim ke Helpdesk yang sudah mengambil pengaduan (helpdesk_user_id).
     * - Jika pengirim adalah Helpdesk/Admin: dikirim ke penanya (user_id).
     */
    private function notifyRecipientOfNewMessage(HelpdeskChat $chat, User $sender, string $messageText): void
    {
        $recipientId = null;
        if ((int) $sender->id === (int) $chat->user_id) {
            if ($chat->helpdesk_user_id !== null && (int) $chat->helpdesk_user_id !== (int) $sender->id) {
                $recipientId = (int) $chat->helpdesk_user_id;
            }
        } else {
            if ((int) $chat->user_id !== (int) $sender->id) {
                $recipientId = (int) $chat->user_id;
            }
        }

        if ($recipientId === null) {
            return;
        }

        $recipient = User::find($recipientId);
        if (!$recipient) {
            return;
        }

        $unreadInChat = HelpdeskChatMessage::where('helpdesk_chat_id', $chat->id)
            ->where('sender_id', '!=', $recipient->id)
            ->where('is_read', false)
            ->count();
        $unreadLabelCount = max(1, $unreadInChat);

        // Ganti notifikasi pesan belum dibaca sebelumnya pada room chat yang sama agar navbar tetap ringkas
        $this->markChatNotificationsRead($chat->id, $recipient->id);

        $refCode = $chat->handover?->reference_code ?: $chat->chat_code;
        $senderRole = $sender->getRoleNames()->first() ?? 'Pengguna';
        $snippet = Str::limit(preg_replace('/\s+/', ' ', trim($messageText)), 110);

        $recipient->notify(new HelpdeskLiveChatNotification(
            $sender->name,
            $senderRole,
            $refCode,
            $snippet,
            $chat->id,
            "{$unreadLabelCount} Pesan Belum Dibaca ({$refCode}) - {$sender->name}"
        ));
    }

    /**
     * Kirim notifikasi saat percakapan diakhiri ke:
     * - Penanya (jika bukan yang mengakhiri)
     * - Helpdesk yang sebelumnya menangani (jika diakhiri oleh Helpdesk lain/Admin)
     * - Helpdesk lain yang standby agar tahu pengaduan sudah selesai/diakhiri
     */
    private function notifyChatClosed(HelpdeskChat $chat, User $closer, ?int $previousHelpdeskId): void
    {
        $chat->loadMissing(['user', 'handover']);
        $refCode = $chat->handover?->reference_code ?: $chat->chat_code;
        $closerRole = $closer->getRoleNames()->first() ?? 'Helpdesk';
        $askerName = $chat->user?->name ?? 'Pengguna';
        $notifiedIds = [(int) $closer->id];

        // 1. Notifikasi ke penanya
        if ($chat->user_id && !in_array((int) $chat->user_id, $notifiedIds, true)) {
            $asker = User::find($chat->user_id);
            if ($asker) {
                $asker->notify(new HelpdeskLiveChatNotification(
                    $closer->name,
                    $closerRole,
                    $refCode,
                    "Sesi percakapan Anda telah diakhiri oleh {$closer->name} ({$closerRole}).",
                    $chat->id,
                    "Chat Diakhiri ({$refCode}) - {$closer->name}"
                ));
                $notifiedIds[] = (int) $asker->id;
            }
        }

        // 2. Notifikasi ke Helpdesk yang sebelumnya menangani (bila diakhiri oleh Helpdesk lain/Admin)
        if ($previousHelpdeskId !== null && !in_array($previousHelpdeskId, $notifiedIds, true)) {
            $prevHelpdesk = User::find($previousHelpdeskId);
            if ($prevHelpdesk) {
                $prevHelpdesk->notify(new HelpdeskLiveChatNotification(
                    $closer->name,
                    $closerRole,
                    $refCode,
                    "Percakapan dengan {$askerName} yang Anda tangani telah diakhiri oleh {$closer->name} ({$closerRole}).",
                    $chat->id,
                    "Chat Diakhiri oleh {$closer->name} ({$refCode})"
                ));
                $notifiedIds[] = (int) $prevHelpdesk->id;
            }
        }

        // 3. Notifikasi ke Helpdesk lain yang standby agar mengetahui pengaduan telah berakhir
        $standbyInfo = $this->faqService->getStandbyHelpdeskContacts();
        $standbyIds = collect($standbyInfo['standby_officers'] ?? [])
            ->pluck('user_id')
            ->filter()
            ->unique()
            ->values();

        $otherHelpdesks = $standbyIds->isNotEmpty()
            ? User::whereIn('id', $standbyIds)->get()
            : User::role('Helpdesk')->get();

        foreach ($otherHelpdesks as $hd) {
            if (in_array((int) $hd->id, $notifiedIds, true)) {
                continue;
            }
            $hd->notify(new HelpdeskLiveChatNotification(
                $closer->name,
                $closerRole,
                $refCode,
                "Pengaduan dari {$askerName} telah diselesaikan & diakhiri oleh {$closer->name}.",
                $chat->id,
                "Chat Diakhiri ({$refCode}) - {$closer->name}"
            ));
            $notifiedIds[] = (int) $hd->id;
        }
    }

    /**
     * Tandai notifikasi lonceng milik seorang user untuk room chat tertentu sebagai terbaca.
     */
    private function markChatNotificationsRead(int $chatId, int $userId): void
    {
        DB::table('notifications')
            ->where('type', HelpdeskLiveChatNotification::class)
            ->where('notifiable_id', $userId)
            ->whereNull('read_at')
            ->where('data', 'like', '%"chat_id":' . $chatId . '%')
            ->update(['read_at' => now()]);
    }

    /**
     * Tandai notifikasi lonceng milik Helpdesk lain sebagai terbaca saat keluhan sudah diambil oleh seorang petugas.
     */
    private function clearOtherHelpdeskNotifications(int $chatId, int $claimedByUserId): void
    {
        DB::table('notifications')
            ->where('type', HelpdeskLiveChatNotification::class)
            ->where('notifiable_id', '!=', $claimedByUserId)
            ->whereNull('read_at')
            ->where('data', 'like', '%"chat_id":' . $chatId . '%')
            ->update(['read_at' => now()]);
    }
}

