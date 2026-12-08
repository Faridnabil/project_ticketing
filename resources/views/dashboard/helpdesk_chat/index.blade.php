@extends('layouts.dashboard.app')

@php
    $isHelpdeskOrAdmin = $user->hasRole('Helpdesk') || $user->hasRole('Admin');
    $pageHeading = $isHelpdeskOrAdmin ? 'Chat Langsung Helpdesk' : 'Riwayat Chat';
    $pageSubHeading = $isHelpdeskOrAdmin
        ? 'Komunikasi Langsung Pengguna & Petugas Helpdesk dalam Aplikasi'
        : 'Riwayat Percakapan & Komunikasi Langsung dengan Petugas Helpdesk';
@endphp

@section('title')
    {{ $pageHeading }} | SIAK Dukcapil
@endsection

@section('content')
<style>
    .live-chat-inbox-item {
        width: 100%;
        max-width: 100%;
        overflow: hidden;
        box-sizing: border-box;
        transition: all 0.16s ease;
    }
    .live-chat-inbox-content {
        min-width: 0 !important;
        max-width: 100%;
        overflow: hidden;
        flex: 1 1 0%;
    }
    .live-chat-preview-text {
        display: block;
        width: 100%;
        max-width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
</style>
<div class="toolbar" id="kt_toolbar">
    <div id="kt_toolbar_container" class="container-fluid d-flex flex-stack flex-wrap gap-2">
        <div class="page-title d-flex align-items-center me-3 flex-wrap mb-2 mb-lg-0 lh-1">
            <h1 class="d-flex align-items-center text-dark fw-bolder my-1 fs-3">
                {{ $pageHeading }}
                <span class="h-20px border-gray-200 border-start ms-3 mx-2"></span>
                <small class="text-muted fs-7 fw-bold my-1 ms-1">{{ $pageSubHeading }}</small>
            </h1>
        </div>
        <div class="d-flex align-items-center gap-2">
            @if($user->hasRole('Admin'))
                <a href="{{ route('faq.chat.index') }}" class="btn btn-sm btn-light-primary fw-bold">
                    <i class="bi bi-robot me-1"></i> Kembali ke Chat Assistant
                </a>
            @endif
        </div>
    </div>
</div>

<div class="post d-flex flex-column-fluid" id="kt_post">
    <div id="kt_content_container" class="container-fluid">
        <div class="row g-5" style="min-height: calc(100vh - 210px);">
            <!-- ==================== KIRI: DAFTAR PERCAKAPAN / INBOX ==================== -->
            <div class="col-lg-4 d-flex flex-column">
                <div class="card card-flush shadow-sm h-100 border">
                    <div class="card-header pt-5 pb-3 border-bottom">
                        <div class="d-flex align-items-center justify-content-between w-100 mb-3">
                            <div>
                                <h3 class="card-title fw-bolder text-dark fs-5 m-0">
                                    {{ $user->hasRole('Helpdesk') ? 'Kotak Masuk Pertanyaan User' : 'Riwayat Chat ke Helpdesk' }}
                                </h3>
                                <span class="text-muted fs-8">
                                    {{ $chats->count() }} percakapan tercatat
                                </span>
                            </div>
                            <span class="badge badge-light-info fw-bold fs-9">
                                {{ $standbyInfo['shift'] }}
                            </span>
                        </div>
                        <div class="position-relative w-100">
                            <i class="bi bi-search position-absolute top-50 translate-middle-y ms-3 text-muted"></i>
                            <input type="text" id="searchLiveChatInbox" class="form-control form-control-sm form-control-solid ps-9 fs-7" placeholder="Cari nama user, helpdesk, kode HO-...">
                        </div>
                    </div>

                    <div class="card-body p-3" style="max-height: 620px; overflow-y: auto;">
                        @forelse($chats as $chatItem)
                            @php
                                $isCurrentActive = $activeChat && (int) $activeChat->id === (int) $chatItem->id;
                                $isSenderViewer = (int) $chatItem->user_id === (int) $user->id;
                                $partner = $isSenderViewer ? $chatItem->helpdesk : $chatItem->user;
                                $partnerName = $partner ? $partner->name : ($isSenderViewer ? 'Menunggu Helpdesk Standby' : 'Pengguna');
                                $partnerRole = $partner ? ($partner->getRoleNames()->first() ?? 'Pengguna') : ($isSenderViewer ? 'Antrean Shift' : 'Pengguna');
                                $refBadge = $chatItem->handover ? $chatItem->handover->reference_code : $chatItem->chat_code;
                                $claimedHandlerName = $chatItem->helpdesk?->name;
                                $previewText = $chatItem->latestMessage
                                    ? $chatItem->latestMessage->message
                                    : ($chatItem->initial_question ?: 'Percakapan dimulai');
                                $searchCorpus = strtolower($partnerName . ' ' . $partnerRole . ' ' . ($claimedHandlerName ?? '') . ' ' . $refBadge . ' ' . $chatItem->chat_code . ' ' . $previewText);
                            @endphp
                            <a href="{{ route('helpdesk.chat.index', ['chat_id' => $chatItem->id]) }}"
                               class="live-chat-inbox-item d-flex align-items-start gap-3 p-3 rounded-3 mb-2 text-decoration-none border {{ $isCurrentActive ? 'bg-light-primary border-primary' : 'bg-white border-gray-200 bg-hover-light' }}"
                               data-chat-id="{{ $chatItem->id }}"
                               data-messages-url="{{ route('helpdesk.chat.messages', $chatItem->id) }}"
                               data-search="{{ e($searchCorpus) }}">
                                <div class="symbol symbol-40px symbol-circle flex-shrink-0">
                                    <span class="symbol-label {{ $isCurrentActive ? 'bg-primary text-white' : 'bg-light-primary text-primary' }} fw-bolder fs-6">
                                        {{ strtoupper(substr($partnerName, 0, 1)) }}
                                    </span>
                                </div>
                                <div class="live-chat-inbox-content">
                                    <div class="d-flex align-items-center justify-content-between gap-2 mb-1" style="min-width:0;">
                                        <span class="fw-bolder text-gray-900 fs-7 text-truncate" style="min-width:0;">{{ $partnerName }}</span>
                                        <span class="text-muted fs-9 text-nowrap flex-shrink-0">
                                            {{ $chatItem->last_message_at ? $chatItem->last_message_at->diffForHumans(null, true) : '' }}
                                        </span>
                                    </div>
                                    <div class="d-flex align-items-center gap-1 flex-wrap mb-1">
                                        <span class="badge badge-light-secondary text-gray-700 fw-bold fs-9 py-0 px-2">{{ $partnerRole }}</span>
                                        <span class="badge badge-light-warning text-warning font-monospace fw-bold fs-9 py-0 px-2">{{ $refBadge }}</span>
                                        @if($chatItem->isClosed())
                                            <span class="badge badge-light-dark text-gray-700 fw-bold fs-9 py-0 px-2 inbox-closed-badge">Selesai</span>
                                        @else
                                            <span class="badge badge-light-dark text-gray-700 fw-bold fs-9 py-0 px-2 inbox-closed-badge d-none">Selesai</span>
                                            @if(!$claimedHandlerName)
                                                <span class="badge badge-light-danger text-danger fw-bold fs-9 py-0 px-2">Belum Ditangani</span>
                                            @elseif(!$isSenderViewer)
                                                <span class="badge badge-light-success text-success fw-bold fs-9 py-0 px-2">Oleh: {{ $claimedHandlerName }}</span>
                                            @endif
                                        @endif
                                        <span class="badge badge-danger text-white fw-bold fs-9 py-0 px-2 ms-auto inbox-unread-badge {{ $chatItem->unread_count > 0 ? '' : 'd-none' }}">
                                            {{ $chatItem->unread_count }} baru
                                        </span>
                                    </div>
                                    <div class="text-muted fs-8 live-chat-preview-text" title="{{ e(preg_replace('/\s+/', ' ', $previewText)) }}">
                                        {{ Str::limit(preg_replace('/\s+/', ' ', $previewText), 55) }}
                                    </div>
                                </div>
                            </a>
                        @empty
                            <div class="text-center py-12 px-4 text-muted">
                                <i class="bi bi-chat-square-dots fs-2x text-muted d-block mb-3"></i>
                                <div class="fw-bold text-dark fs-6">Belum Ada Percakapan Langsung</div>
                                <div class="fs-8 mt-1">
                                    @if($user->hasRole('Helpdesk'))
                                        Pertanyaan pengguna yang diarahkan dari Chatbot ke Anda akan otomatis masuk di sini.
                                    @else
                                        Jika pertanyaan Anda di Chatbot belum tersedia, Anda dapat memilih tombol <strong>Chat Langsung di Aplikasi</strong> untuk terhubung dengan Helpdesk.
                                    @endif
                                </div>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- ==================== KANAN: RUANG CHAT AKTIF ==================== -->
            <div class="col-lg-8 d-flex flex-column">
                <div class="card card-flush shadow-sm h-100 border">
                    @if($activeChat)
                        @php
                            $askerUser = $activeChat->user;
                            $askerRole = $askerUser ? ($askerUser->getRoleNames()->first() ?? 'Pengguna') : 'Pengguna';
                            $assignedHelpdesk = $activeChat->helpdesk;
                            $isViewerHelpdeskOrAdmin = $user->hasRole('Helpdesk') || $user->hasRole('Admin');
                            $headerTitleName = ((int) $activeChat->user_id === (int) $user->id)
                                ? ($assignedHelpdesk ? $assignedHelpdesk->name : 'Petugas Helpdesk Bertugas')
                                : ($askerUser ? $askerUser->name : 'Pengguna');
                            $headerSubRole = ((int) $activeChat->user_id === (int) $user->id)
                                ? 'Petugas Helpdesk'
                                : $askerRole;
                            $headerRefCode = $activeChat->handover ? $activeChat->handover->reference_code : $activeChat->chat_code;
                            $helpdeskWaDigits = $assignedHelpdesk ? \App\Models\User::normalizeWhatsappDigits($assignedHelpdesk->no_hp) : null;
                            $isChatClosed = $activeChat->isClosed();
                            $canEndChat = !$isChatClosed && $isViewerHelpdeskOrAdmin && (
                                $user->hasRole('Admin')
                                || $activeChat->helpdesk_user_id === null
                                || (int) $activeChat->helpdesk_user_id === (int) $user->id
                            );
                        @endphp

                        <!-- Header Ruang Chat -->
                        <div class="card-header py-4 px-6 border-bottom bg-white d-flex align-items-center justify-content-between flex-wrap gap-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="symbol symbol-45px symbol-circle">
                                    <span id="liveChatHeaderInitial" class="symbol-label text-white fw-bolder fs-5" style="background:#002147;">
                                        {{ strtoupper(substr($headerTitleName, 0, 1)) }}
                                    </span>
                                </div>
                                <div>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <h3 id="liveChatHeaderTitle" class="fw-bolder text-dark fs-5 m-0">{{ $headerTitleName }}</h3>
                                        <span id="liveChatHeaderSubRole" class="badge badge-light-primary fs-9 fw-bold">{{ $headerSubRole }}</span>
                                        <span id="liveChatHeaderRefCode" class="badge badge-light-warning text-warning font-monospace fw-bolder fs-9">
                                            {{ $headerRefCode }}
                                        </span>
                                        <span id="liveChatHandlerBadge" class="badge {{ $assignedHelpdesk ? 'badge-light-success text-success' : 'badge-light-danger text-danger' }} fw-bolder fs-9">
                                            {{ $assignedHelpdesk ? 'Ditangani: ' . $assignedHelpdesk->name : 'Belum Ditangani (Antrean Shift)' }}
                                        </span>
                                        <span id="liveChatClosedBadge" class="badge badge-light-dark text-gray-800 fw-bolder fs-9 {{ $isChatClosed ? '' : 'd-none' }}">
                                            <i class="bi bi-lock-fill me-1"></i> Chat Berakhir
                                        </span>
                                    </div>
                                    <div id="liveChatHeaderMeta" class="text-muted fs-8 mt-1">
                                        Penanya: <strong class="text-gray-800">{{ $askerUser?->name ?? '-' }}</strong> ({{ $askerRole }})
                                        @if($assignedHelpdesk)
                                            &bull; Helpdesk: <strong class="text-gray-800">{{ $assignedHelpdesk->name }}</strong>
                                        @endif
                                        @if($activeChat->shift_label)
                                            &bull; {{ $activeChat->shift_label }}
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div id="liveChatActionsGroup" class="d-flex align-items-center gap-2 flex-wrap">
                                @if(!$assignedHelpdesk && !$isChatClosed && $user->hasRole('Helpdesk'))
                                    <button type="button" id="btnClaimLiveChat" class="btn btn-sm btn-success fw-bold fs-8">
                                        <i class="bi bi-hand-index-thumb-fill me-1"></i> Tangani Keluhan Ini
                                    </button>
                                @endif
                                @if($canEndChat)
                                    <button type="button" id="btnEndLiveChat" class="btn btn-sm btn-light-danger fw-bold fs-8">
                                        <i class="bi bi-x-circle-fill me-1"></i> Akhiri Chat
                                    </button>
                                @endif
                                @if($helpdeskWaDigits && !$isChatClosed && (int) $activeChat->user_id === (int) $user->id)
                                    <a href="https://wa.me/{{ $helpdeskWaDigits }}?text={{ rawurlencode('Halo ' . $assignedHelpdesk->name . ', saya ingin melanjutkan percakapan dengan kode rujukan ' . $headerRefCode) }}"
                                       target="_blank"
                                       class="btn btn-sm btn-light-success fw-bold fs-8">
                                        <i class="bi bi-whatsapp me-1"></i> Lanjut via WA
                                    </a>
                                @endif
                                @if($chatbotContextLogs->isNotEmpty() || !empty($activeChat->initial_question))
                                    <button type="button" class="btn btn-sm btn-light-info fw-bold fs-8" data-bs-toggle="collapse" data-bs-target="#collapseChatbotContext" aria-expanded="false">
                                        <i class="bi bi-journal-text me-1"></i> Konteks Chatbot ({{ $chatbotContextLogs->count() }})
                                    </button>
                                @endif
                            </div>
                        </div>

                        <!-- Panel Konteks Pertanyaan & Riwayat Chatbot Sebelumnya (Collapsible) -->
                        <div class="collapse border-bottom bg-light-warning" id="collapseChatbotContext">
                            <div class="p-4" id="liveChatContextBody">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="fw-bolder text-dark fs-8">
                                        <i class="bi bi-robot text-warning me-1"></i>
                                        Konteks Pertanyaan &amp; Percakapan Sebelumnya di Chatbot (Rujukan: <code>{{ $headerRefCode }}</code>)
                                    </span>
                                    <span class="text-muted fs-9">Sesi: <code>{{ $activeChat->chatbot_session_id }}</code></span>
                                </div>
                                @if(!empty($activeChat->initial_question))
                                    <div class="bg-white border rounded p-3 mb-2 fs-8">
                                        <span class="text-muted fw-bold d-block mb-1">Pertanyaan Terakhir dari Chatbot:</span>
                                        <span class="text-dark fw-semibold">{{ $activeChat->initial_question }}</span>
                                    </div>
                                @endif
                                @if($chatbotContextLogs->isNotEmpty())
                                    <div class="bg-white border rounded p-3" style="max-height: 200px; overflow-y: auto;">
                                        @foreach($chatbotContextLogs as $cLog)
                                            @php
                                                $botTxt = $cLog->faq ? $cLog->faq->answer : $cLog->ai_response;
                                            @endphp
                                            <div class="mb-2 pb-2 border-bottom border-dashed">
                                                <div class="fs-8 fw-bold text-primary">
                                                    <i class="bi bi-person-fill me-1"></i> {{ $askerUser?->name ?? 'Pengguna' }}:
                                                    <span class="text-dark fw-normal">{{ $cLog->question }}</span>
                                                </div>
                                                @if(!empty($botTxt))
                                                    <div class="fs-8 text-muted mt-1">
                                                        <i class="bi bi-robot me-1"></i> Chatbot: {{ Str::limit(strip_tags($botTxt), 220) }}
                                                    </div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Area Pesan Real-time -->
                        <div class="card-body p-5 d-flex flex-column gap-3" id="liveChatMessagesBox" style="height: 440px; overflow-y: auto; background: #f8fafc;">
                            @foreach($activeMessages as $msg)
                                @php
                                    $isMine = (int) $msg->sender_id === (int) $user->id;
                                    $senderRole = $msg->sender ? ($msg->sender->getRoleNames()->first() ?? 'Pengguna') : 'Pengguna';
                                @endphp
                                <div class="live-msg-row d-flex {{ $isMine ? 'justify-content-end' : 'justify-content-start' }}" data-msg-id="{{ $msg->id }}">
                                    <div class="d-flex flex-column {{ $isMine ? 'align-items-end' : 'align-items-start' }}" style="max-width: 78%;">
                                        <div class="fs-9 text-muted mb-1 px-1">
                                            <strong class="{{ $isMine ? 'text-primary' : 'text-gray-800' }}">{{ $msg->sender?->name ?? 'Pengguna' }}</strong>
                                            ({{ $senderRole }}) &bull; {{ $msg->created_at ? $msg->created_at->format('d/m/Y H:i') : '' }}
                                        </div>
                                        <div class="px-4 py-3 rounded-4 fs-7 lh-base shadow-xs {{ $isMine ? 'text-white' : 'bg-white border text-gray-800' }}"
                                             style="{{ $isMine ? 'background:#002147; border-bottom-right-radius:4px !important;' : 'border-bottom-left-radius:4px !important;' }} white-space: pre-wrap; word-break: break-word;">{{ $msg->message }}</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <!-- Form Kirim Pesan / Banner Chat Berakhir -->
                        <div class="card-footer py-3 px-5 bg-white border-top">
                            <form id="liveChatSendForm" class="d-flex align-items-end gap-2 {{ $isChatClosed ? 'd-none' : '' }}">
                                @csrf
                                <textarea id="liveChatMessageInput" rows="2" class="form-control form-control-solid fs-7" placeholder="Ketik balasan pesan di sini... (Enter untuk kirim, Shift+Enter baris baru)" style="resize: none;" {{ $isChatClosed ? 'disabled' : '' }}></textarea>
                                <button type="submit" id="liveChatSendBtn" class="btn btn-primary fw-bold px-5 py-3 text-nowrap" style="background:#002147; border:none;" {{ $isChatClosed ? 'disabled' : '' }}>
                                    <i class="bi bi-send-fill text-warning me-1"></i> Kirim
                                </button>
                            </form>

                            <div id="liveChatClosedBanner" class="alert alert-secondary d-flex align-items-center justify-content-between flex-wrap gap-3 mb-0 py-3 px-4 {{ $isChatClosed ? '' : 'd-none' }}">
                                <div class="d-flex align-items-center gap-3">
                                    <i class="bi bi-lock-fill fs-3 text-gray-600"></i>
                                    <div>
                                        <div class="fw-bolder text-gray-800 fs-7">Percakapan Ini Telah Berakhir</div>
                                        <div class="text-muted fs-8" id="liveChatClosedMeta">
                                            Diakhiri oleh {{ $activeChat->closedBy?->name ?? 'Helpdesk' }}{{ $activeChat->closed_at ? ' pada ' . $activeChat->closed_at->format('d/m/Y H:i') . ' WIB' : '' }} &bull; Anda tidak dapat mengirim pesan lagi di chat ini.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="card-body d-flex flex-column align-items-center justify-content-center text-center py-15">
                            <div class="symbol symbol-70px symbol-circle mb-4 bg-light-primary text-primary d-flex align-items-center justify-content-center">
                                <i class="bi bi-chat-left-heart-fill fs-2x text-primary"></i>
                            </div>
                            <h3 class="fw-bolder text-dark fs-4 mb-2">{{ $isHelpdeskOrAdmin ? 'Ruang Chat Langsung Helpdesk' : 'Riwayat Chat' }}</h3>
                            <p class="text-muted fs-7 mw-450px mb-0">
                                @if($user->hasRole('Helpdesk'))
                                    Belum ada percakapan langsung yang masuk saat ini. Ketika pengguna selain Helpdesk tidak menemukan jawaban di Chatbot dan memilih chat langsung di aplikasi, pesannya akan langsung tampil di sini.
                                @else
                                    Pilih percakapan di sebelah kiri untuk melihat atau melanjutkan obrolan Anda dengan petugas Helpdesk. Percakapan baru dimulai melalui menu <strong>Chat Assistant</strong> saat kendala Anda dialihkan ke Helpdesk.
                                @endif
                            </p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    (function() {
        // Filter inbox kiri
        const inboxSearch = document.getElementById('searchLiveChatInbox');
        if (inboxSearch) {
            inboxSearch.addEventListener('input', function() {
                const q = this.value.toLowerCase().trim();
                document.querySelectorAll('.live-chat-inbox-item').forEach(el => {
                    const corpus = el.getAttribute('data-search') || '';
                    el.style.display = (!q || corpus.includes(q)) ? 'flex' : 'none';
                });
            });
        }

        @if($activeChat)
        let activeChatId = {{ (int) $activeChat->id }};
        let activeUrls = {
            messages: "{{ route('helpdesk.chat.messages', $activeChat->id) }}",
            send: "{{ route('helpdesk.chat.send', $activeChat->id) }}",
            claim: "{{ route('helpdesk.chat.claim', $activeChat->id) }}",
            close: "{{ route('helpdesk.chat.close', $activeChat->id) }}"
        };
        let isChatClosed = {{ $activeChat->isClosed() ? 'true' : 'false' }};
        let isSwitchingRoom = false;

        const msgBox = document.getElementById('liveChatMessagesBox');
        const sendForm = document.getElementById('liveChatSendForm');
        const msgInput = document.getElementById('liveChatMessageInput');
        const sendBtn = document.getElementById('liveChatSendBtn');
        const closedBanner = document.getElementById('liveChatClosedBanner');
        const closedMeta = document.getElementById('liveChatClosedMeta');

        function applyClosedState(closedByName, closedAt) {
            isChatClosed = true;
            if (sendForm) sendForm.classList.add('d-none');
            if (msgInput) msgInput.disabled = true;
            if (sendBtn) sendBtn.disabled = true;
            if (closedBanner) closedBanner.classList.remove('d-none');
            const closedBadge = document.getElementById('liveChatClosedBadge');
            if (closedBadge) closedBadge.classList.remove('d-none');
            document.getElementById('btnEndLiveChat')?.remove();
            document.getElementById('btnClaimLiveChat')?.remove();
            if (closedMeta && (closedByName || closedAt)) {
                const byText = closedByName ? closedByName : 'Helpdesk';
                const atText = closedAt ? ` pada ${closedAt} WIB` : '';
                closedMeta.textContent = `Diakhiri oleh ${byText}${atText} • Anda tidak dapat mengirim pesan lagi di chat ini.`;
            }
            const activeInboxClosedBadge = document.querySelector(`.live-chat-inbox-item[data-chat-id="${activeChatId}"] .inbox-closed-badge`);
            if (activeInboxClosedBadge) {
                activeInboxClosedBadge.classList.remove('d-none');
            }
        }

        function applyOpenState() {
            isChatClosed = false;
            if (sendForm) sendForm.classList.remove('d-none');
            if (msgInput) msgInput.disabled = false;
            if (sendBtn) sendBtn.disabled = false;
            if (closedBanner) closedBanner.classList.add('d-none');
            const closedBadge = document.getElementById('liveChatClosedBadge');
            if (closedBadge) closedBadge.classList.add('d-none');
        }

        function escapeLiveHtml(text) {
            const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
            return (text || '').toString().replace(/[&<>"']/g, m => map[m]);
        }

        function scrollMessagesBottom() {
            if (msgBox) msgBox.scrollTop = msgBox.scrollHeight;
        }
        scrollMessagesBottom();

        function getLastMessageId() {
            if (!msgBox) return 0;
            const rows = msgBox.querySelectorAll('.live-msg-row');
            if (!rows.length) return 0;
            return parseInt(rows[rows.length - 1].getAttribute('data-msg-id') || '0', 10) || 0;
        }

        function appendLiveMessage(msg) {
            if (!msgBox || msgBox.querySelector(`.live-msg-row[data-msg-id="${msg.id}"]`)) {
                return;
            }
            const isMine = !!msg.is_mine;
            const row = document.createElement('div');
            row.className = `live-msg-row d-flex ${isMine ? 'justify-content-end' : 'justify-content-start'}`;
            row.setAttribute('data-msg-id', msg.id);
            row.innerHTML = `
                <div class="d-flex flex-column ${isMine ? 'align-items-end' : 'align-items-start'}" style="max-width: 78%;">
                    <div class="fs-9 text-muted mb-1 px-1">
                        <strong class="${isMine ? 'text-primary' : 'text-gray-800'}">${escapeLiveHtml(msg.sender_name)}</strong>
                        (${escapeLiveHtml(msg.sender_role)}) &bull; ${escapeLiveHtml(msg.time)}
                    </div>
                    <div class="px-4 py-3 rounded-4 fs-7 lh-base shadow-xs ${isMine ? 'text-white' : 'bg-white border text-gray-800'}"
                         style="${isMine ? 'background:#002147; border-bottom-right-radius:4px !important;' : 'border-bottom-left-radius:4px !important;'} white-space: pre-wrap; word-break: break-word;">${escapeLiveHtml(msg.message)}</div>
                </div>
            `;
            msgBox.appendChild(row);
            scrollMessagesBottom();
        }

        function renderChatDetail(detail, data) {
            if (!detail) return;
            activeChatId = detail.id;
            activeUrls = detail.urls;

            const hInitial = document.getElementById('liveChatHeaderInitial');
            const hTitle = document.getElementById('liveChatHeaderTitle');
            const hSubRole = document.getElementById('liveChatHeaderSubRole');
            const hRef = document.getElementById('liveChatHeaderRefCode');
            const hHandler = document.getElementById('liveChatHandlerBadge');
            const hMeta = document.getElementById('liveChatHeaderMeta');
            const hActions = document.getElementById('liveChatActionsGroup');
            const ctxBody = document.getElementById('liveChatContextBody');
            const ctxCollapse = document.getElementById('collapseChatbotContext');

            if (hInitial) hInitial.textContent = detail.header_initial || 'U';
            if (hTitle) hTitle.textContent = detail.header_title || 'Pengguna';
            if (hSubRole) hSubRole.textContent = detail.header_sub_role || 'Pengguna';
            if (hRef) hRef.textContent = detail.reference_code || detail.chat_code;
            if (hHandler) {
                hHandler.textContent = detail.helpdesk_name
                    ? `Ditangani: ${detail.helpdesk_name}`
                    : 'Belum Ditangani (Antrean Shift)';
                hHandler.className = detail.helpdesk_name
                    ? 'badge badge-light-success text-success fw-bolder fs-9'
                    : 'badge badge-light-danger text-danger fw-bolder fs-9';
            }

            if (hMeta) {
                let metaHtml = `Penanya: <strong class="text-gray-800">${escapeLiveHtml(detail.asker_name)}</strong> (${escapeLiveHtml(detail.asker_role)})`;
                if (detail.helpdesk_name) metaHtml += ` &bull; Helpdesk: <strong class="text-gray-800">${escapeLiveHtml(detail.helpdesk_name)}</strong>`;
                if (detail.shift_label) metaHtml += ` &bull; ${escapeLiveHtml(detail.shift_label)}`;
                hMeta.innerHTML = metaHtml;
            }

            if (hActions) {
                let actHtml = '';
                if (detail.can_claim) {
                    actHtml += `<button type="button" id="btnClaimLiveChat" class="btn btn-sm btn-success fw-bold fs-8"><i class="bi bi-hand-index-thumb-fill me-1"></i> Tangani Keluhan Ini</button>`;
                }
                if (detail.can_end) {
                    actHtml += `<button type="button" id="btnEndLiveChat" class="btn btn-sm btn-light-danger fw-bold fs-8"><i class="bi bi-x-circle-fill me-1"></i> Akhiri Chat</button>`;
                }
                if (detail.wa_link) {
                    actHtml += `<a href="${escapeLiveHtml(detail.wa_link)}" target="_blank" class="btn btn-sm btn-light-success fw-bold fs-8"><i class="bi bi-whatsapp me-1"></i> Lanjut via WA</a>`;
                }
                const logs = Array.isArray(detail.chatbot_logs) ? detail.chatbot_logs : [];
                if (logs.length > 0 || detail.initial_question) {
                    actHtml += `<button type="button" class="btn btn-sm btn-light-info fw-bold fs-8" data-bs-toggle="collapse" data-bs-target="#collapseChatbotContext" aria-expanded="false"><i class="bi bi-journal-text me-1"></i> Konteks Chatbot (${logs.length})</button>`;
                }
                hActions.innerHTML = actHtml;
            }

            if (ctxCollapse) ctxCollapse.classList.remove('show');
            if (ctxBody) {
                const logs = Array.isArray(detail.chatbot_logs) ? detail.chatbot_logs : [];
                let ctxHtml = `
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="fw-bolder text-dark fs-8">
                            <i class="bi bi-robot text-warning me-1"></i>
                            Konteks Pertanyaan &amp; Percakapan Sebelumnya di Chatbot (Rujukan: <code>${escapeLiveHtml(detail.reference_code)}</code>)
                        </span>
                        <span class="text-muted fs-9">Sesi: <code>${escapeLiveHtml(detail.chatbot_session_id || '-')}</code></span>
                    </div>
                `;
                if (detail.initial_question) {
                    ctxHtml += `
                        <div class="bg-white border rounded p-3 mb-2 fs-8">
                            <span class="text-muted fw-bold d-block mb-1">Pertanyaan Terakhir dari Chatbot:</span>
                            <span class="text-dark fw-semibold">${escapeLiveHtml(detail.initial_question)}</span>
                        </div>
                    `;
                }
                if (logs.length > 0) {
                    ctxHtml += `<div class="bg-white border rounded p-3" style="max-height: 200px; overflow-y: auto;">`;
                    logs.forEach(cLog => {
                        ctxHtml += `
                            <div class="mb-2 pb-2 border-bottom border-dashed">
                                <div class="fs-8 fw-bold text-primary">
                                    <i class="bi bi-person-fill me-1"></i> ${escapeLiveHtml(detail.asker_name)}:
                                    <span class="text-dark fw-normal">${escapeLiveHtml(cLog.question)}</span>
                                </div>
                                ${cLog.answer ? `<div class="fs-8 text-muted mt-1"><i class="bi bi-robot me-1"></i> Chatbot: ${escapeLiveHtml(cLog.answer)}</div>` : ''}
                            </div>
                        `;
                    });
                    ctxHtml += `</div>`;
                }
                ctxBody.innerHTML = ctxHtml;
            }

            if (msgBox) {
                msgBox.innerHTML = '';
                if (Array.isArray(data.messages)) {
                    data.messages.forEach(appendLiveMessage);
                }
            }

            if (data.is_closed) {
                applyClosedState(data.closed_by_name, data.closed_at);
            } else {
                applyOpenState();
            }
        }

        function updateInboxSummary(summary) {
            if (!Array.isArray(summary)) return;
            summary.forEach(item => {
                const badge = document.querySelector(`.live-chat-inbox-item[data-chat-id="${item.id}"] .inbox-unread-badge`);
                if (badge) {
                    badge.textContent = `${item.unread_count} baru`;
                    badge.classList.toggle('d-none', item.unread_count <= 0);
                }
                const closedInboxBadge = document.querySelector(`.live-chat-inbox-item[data-chat-id="${item.id}"] .inbox-closed-badge`);
                if (closedInboxBadge && item.is_closed) {
                    closedInboxBadge.classList.remove('d-none');
                }
            });
        }

        // Switch contact preview via AJAX tanpa refresh halaman
        document.querySelectorAll('.live-chat-inbox-item').forEach(item => {
            item.addEventListener('click', async function(e) {
                e.preventDefault();
                const targetId = parseInt(this.getAttribute('data-chat-id') || '0', 10);
                const targetUrl = this.getAttribute('data-messages-url');
                if (!targetId || !targetUrl || targetId === activeChatId || isSwitchingRoom) return;

                isSwitchingRoom = true;
                document.querySelectorAll('.live-chat-inbox-item').forEach(el => {
                    el.classList.remove('bg-light-primary', 'border-primary');
                    el.classList.add('bg-white', 'border-gray-200');
                    const sym = el.querySelector('.symbol-label');
                    if (sym) {
                        sym.classList.remove('bg-primary', 'text-white');
                        sym.classList.add('bg-light-primary', 'text-primary');
                    }
                });

                this.classList.add('bg-light-primary', 'border-primary');
                this.classList.remove('bg-white', 'border-gray-200');
                const activeSym = this.querySelector('.symbol-label');
                if (activeSym) {
                    activeSym.classList.add('bg-primary', 'text-white');
                    activeSym.classList.remove('bg-light-primary', 'text-primary');
                }
                const unreadBadge = this.querySelector('.inbox-unread-badge');
                if (unreadBadge) unreadBadge.classList.add('d-none');

                if (window.history && window.history.replaceState) {
                    window.history.replaceState(null, '', this.href);
                }

                if (msgBox) {
                    msgBox.innerHTML = '<div class="text-center py-10 text-muted fs-8"><span class="spinner-border spinner-border-sm me-2 text-primary"></span>Memuat percakapan...</div>';
                }

                try {
                    const res = await fetch(`${targetUrl}?include_meta=1`, {
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await res.json();
                    if (data.success && data.chat_detail) {
                        renderChatDetail(data.chat_detail, data);
                        updateInboxSummary(data.inbox_summary);
                    }
                } catch (err) {
                    if (msgBox) {
                        msgBox.innerHTML = '<div class="alert alert-danger fs-8">Gagal memuat percakapan.</div>';
                    }
                } finally {
                    isSwitchingRoom = false;
                }
            });
        });

        async function pollMessages() {
            if (isSwitchingRoom) return;
            try {
                const afterId = getLastMessageId();
                const res = await fetch(`${activeUrls.messages}?after_id=${afterId}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (data.success && Array.isArray(data.messages)) {
                    data.messages.forEach(appendLiveMessage);
                }
                if (data.success && data.is_closed && !isChatClosed) {
                    applyClosedState(data.closed_by_name, data.closed_at);
                }
                updateInboxSummary(data.inbox_summary);
            } catch (e) {}
        }

        setInterval(pollMessages, 3000);

        document.addEventListener('click', async function(e) {
            const btnClaim = e.target.closest('#btnClaimLiveChat');
            if (btnClaim) {
                btnClaim.disabled = true;
                btnClaim.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Mengambil...';
                try {
                    const res = await fetch(activeUrls.claim, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        }
                    });
                    const data = await res.json();
                    if (data.success) {
                        btnClaim.remove();
                        const hBadge = document.getElementById('liveChatHandlerBadge');
                        if (hBadge) {
                            hBadge.textContent = 'Ditangani: ' + data.helpdesk_name;
                            hBadge.className = 'badge badge-light-success text-success fw-bolder fs-9';
                        }
                        return;
                    }
                    if (data.is_closed) {
                        applyClosedState(null, null);
                        return;
                    }
                    if (typeof window.siakToast === 'function') {
                        window.siakToast('error', data.message || 'Gagal mengambil keluhan.');
                    }
                } catch (err) {
                    if (typeof window.siakToast === 'function') {
                        window.siakToast('error', 'Koneksi bermasalah. Silakan coba lagi.');
                    }
                }
                btnClaim.disabled = false;
                btnClaim.innerHTML = '<i class="bi bi-hand-index-thumb-fill me-1"></i> Tangani Keluhan Ini';
                return;
            }

            const btnEndChat = e.target.closest('#btnEndLiveChat');
            if (btnEndChat) {
                let confirmed = false;
                if (typeof Swal !== 'undefined') {
                    const result = await Swal.fire({
                        title: 'Akhiri Percakapan?',
                        text: 'Setelah diakhiri, percakapan ini akan ditutup dan tidak bisa mengirim pesan lagi.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Ya, Akhiri Chat',
                        cancelButtonText: 'Batal',
                        confirmButtonColor: '#d33',
                    });
                    confirmed = !!result.isConfirmed;
                } else {
                    confirmed = window.confirm('Akhiri percakapan ini? Setelah diakhiri, tidak bisa mengirim pesan lagi di chat ini.');
                }

                if (!confirmed) return;

                btnEndChat.disabled = true;
                btnEndChat.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Mengakhiri...';
                try {
                    const res = await fetch(activeUrls.close, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        }
                    });
                    const data = await res.json();
                    if (data.success) {
                        const hBadge = document.getElementById('liveChatHandlerBadge');
                        if (data.helpdesk_name && hBadge) {
                            hBadge.textContent = 'Ditangani: ' + data.helpdesk_name;
                            hBadge.className = 'badge badge-light-success text-success fw-bolder fs-9';
                        }
                        if (data.closing_message) {
                            appendLiveMessage(data.closing_message);
                        }
                        applyClosedState(data.closed_by_name, data.closed_at);
                        if (typeof window.siakToast === 'function') {
                            window.siakToast('success', 'Percakapan telah berhasil diakhiri.');
                        }
                        return;
                    }
                    if (typeof window.siakToast === 'function') {
                        window.siakToast('error', data.message || 'Gagal mengakhiri percakapan.');
                    }
                } catch (err) {
                    if (typeof window.siakToast === 'function') {
                        window.siakToast('error', 'Koneksi bermasalah saat mengakhiri percakapan.');
                    }
                }
                btnEndChat.disabled = false;
                btnEndChat.innerHTML = '<i class="bi bi-x-circle-fill me-1"></i> Akhiri Chat';
            }
        });

        if (msgInput && sendForm) {
            msgInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    sendForm.dispatchEvent(new Event('submit'));
                }
            });

            sendForm.addEventListener('submit', async function(e) {
                e.preventDefault();
                if (isChatClosed) return;
                const text = msgInput.value.trim();
                if (!text) return;

                sendBtn.disabled = true;
                msgInput.disabled = true;
                try {
                    const res = await fetch(activeUrls.send, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({ message: text })
                    });
                    const data = await res.json();
                    if (data.success && data.message) {
                        msgInput.value = '';
                        appendLiveMessage(data.message);
                    } else if (data.is_closed) {
                        applyClosedState(data.closed_by_name, data.closed_at);
                        if (typeof window.siakToast === 'function') {
                            window.siakToast('warning', data.message || 'Percakapan ini telah berakhir.');
                        }
                    } else {
                        if (typeof window.siakToast === 'function') {
                            window.siakToast('error', data.message || 'Pesan gagal dikirim.');
                        }
                    }
                } catch (err) {
                    if (typeof window.siakToast === 'function') {
                        window.siakToast('error', 'Koneksi bermasalah saat mengirim pesan.');
                    }
                } finally {
                    if (!isChatClosed) {
                        sendBtn.disabled = false;
                        msgInput.disabled = false;
                        msgInput.focus();
                    }
                }
            });
        }
        @endif
    })();
</script>
@endsection

