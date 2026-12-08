<!--begin::Wrapper-->
<div class="d-flex align-items-stretch justify-content-between flex-lg-grow-1">
    <!--begin::Navbar-->
    <div class="d-flex align-items-stretch" id="kt_header_nav">
        <!--begin::Menu wrapper-->
        <div class="header-menu align-items-stretch" data-kt-drawer="true" data-kt-drawer-name="header-menu"
            data-kt-drawer-activate="{default: true, lg: false}" data-kt-drawer-overlay="true"
            data-kt-drawer-width="{default:'200px', '300px': '250px'}" data-kt-drawer-direction="end"
            data-kt-drawer-toggle="#kt_header_menu_mobile_toggle" data-kt-place="true" data-kt-place-mode="prepend"
            data-kt-place-parent="{default: '#kt_body', lg: '#kt_header_nav'}">
            <!--begin::Menu-->
            <div class="menu menu-lg-rounded menu-column menu-lg-row menu-state-bg menu-title-gray-700 menu-state-title-primary menu-state-icon-primary menu-state-bullet-primary menu-arrow-gray-400 fw-bold my-5 my-lg-0 align-items-stretch"
                id="#kt_header_menu" data-kt-menu="true">
                <div class="d-none d-lg-flex align-items-center gap-2">
                    <span class="badge badge-light-primary fw-bolder px-3 py-2 fs-8" style="color: #002147; background: #eef4fc;">
                        <i class="bi bi-headset me-1 text-warning"></i> SIAK Dukcapil &bull; Layanan Helpdesk
                    </span>
                </div>
            </div>
            <!--end::Menu-->
        </div>
        <!--end::Menu wrapper-->
    </div>
    <!--end::Navbar-->
    <!--begin::Topbar-->
    <div class="d-flex align-items-stretch flex-shrink-0">
        <!--begin::Toolbar wrapper-->
        <div class="d-flex align-items-stretch flex-shrink-0">



            <!--begin::Notifications-->
            @php
                $authUser = auth()->user();
                $allRecentNotifs = $authUser->notifications()->latest()->take(25)->get();
                $unreadTotalCount = $authUser->unreadNotifications()->count();

                $generalNotifs = $allRecentNotifs->filter(function ($n) {
                    return !isset($n->data['type']) || $n->data['type'] !== 'comment';
                });
                $commentNotifs = $allRecentNotifs->filter(function ($n) {
                    return isset($n->data['type']) && $n->data['type'] === 'comment';
                });

                $persetujuanCount = $authUser->unreadNotifications->filter(function ($n) {
                    return !isset($n->data['type']) || $n->data['type'] !== 'comment';
                })->count();
                $komentarCount = $authUser->unreadNotifications->filter(function ($n) {
                    return isset($n->data['type']) && $n->data['type'] === 'comment';
                })->count();
            @endphp

            <div class="d-flex align-items-center ms-1 ms-lg-3" id="kt_topbar_notifications_wrapper">
                <!--begin::Menu- wrapper-->
                <div class="btn btn-icon btn-active-light-primary position-relative w-35px h-35px w-md-40px h-md-40px"
                    data-kt-menu-trigger="click" data-kt-menu-attach="parent" data-kt-menu-placement="bottom-end"
                    data-kt-menu-flip="bottom" title="Notifikasi">
                    <i class="bi bi-bell-fill fs-3 text-gray-700"></i>
                    <span id="notifBellBadge"
                        class="badge badge-circle badge-danger position-absolute top-0 end-0 translate-middle-y fs-9 fw-bolder {{ $unreadTotalCount > 0 ? '' : 'd-none' }}"
                        style="min-width: 19px; height: 19px; padding: 0 5px; line-height: 19px; margin-top: 6px; margin-right: -2px;">
                        {{ $unreadTotalCount > 99 ? '99+' : $unreadTotalCount }}
                    </span>
                </div>
                <!--begin::Menu Notifikasi-->
                <div class="menu menu-sub menu-sub-dropdown menu-column w-375px w-lg-425px shadow-lg border-0 rounded-3 overflow-hidden" data-kt-menu="true">
                    <!--begin::Heading-->
                    <div class="d-flex flex-column rounded-top" style="background: linear-gradient(135deg, #002147 0%, #003566 100%);">
                        <div class="d-flex align-items-center justify-content-between px-7 pt-6 pb-3">
                            <div>
                                <h3 class="text-white fw-bolder fs-5 mb-0">Notifikasi</h3>
                                <span id="notifHeaderSubtitle" class="text-white opacity-75 fs-8">
                                    {{ $unreadTotalCount > 0 ? $unreadTotalCount . ' notifikasi belum dibaca' : 'Semua notifikasi sudah dibaca' }}
                                </span>
                            </div>
                            <button type="button" id="btnMarkAllNotifRead"
                                data-url="{{ route('notifications.mark-all-as-read') }}"
                                class="btn btn-sm py-1 px-3 fw-bold fs-9 {{ $unreadTotalCount > 0 ? '' : 'd-none' }}"
                                style="background: rgba(255,255,255,0.14); color: #fff; border: 1px solid rgba(255,255,255,0.28);">
                                <i class="bi bi-check2-all me-1 text-warning"></i> Baca Semua
                            </button>
                        </div>

                        <ul class="nav nav-line-tabs nav-line-tabs-2x nav-stretch fw-bold px-7 border-0">
                            <li class="nav-item">
                                <a class="nav-link text-white opacity-75 opacity-state-100 pb-3 fs-7 active"
                                    data-bs-toggle="tab" href="#kt_topbar_notifications_1">
                                    Aktivitas &amp; Chat
                                    <span id="notifTabOtherBadge" class="badge badge-danger badge-sm ms-2 {{ $persetujuanCount > 0 ? '' : 'd-none' }}">{{ $persetujuanCount }}</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link text-white opacity-75 opacity-state-100 pb-3 fs-7"
                                    data-bs-toggle="tab" href="#kt_topbar_notifications_2">
                                    Komentar
                                    <span id="notifTabCommentBadge" class="badge badge-danger badge-sm ms-2 {{ $komentarCount > 0 ? '' : 'd-none' }}">{{ $komentarCount }}</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                    <!--end::Heading-->

                    <!--begin::Tab content-->
                    <div class="tab-content bg-white">
                        <!--begin::Tab panel 1 (Aktivitas & Chat)-->
                        <div class="tab-pane fade show active" id="kt_topbar_notifications_1" role="tabpanel">
                            <div id="notifGeneralListContainer" class="scroll-y mh-350px py-2 px-4">
                                @forelse ($generalNotifs as $notification)
                                    @php
                                        $isUnread = is_null($notification->read_at);
                                        $notifType = $notification->data['type'] ?? 'ticket';
                                        $notifUrl = $notification->data['Url'] ?? '#';
                                        $notifTitle = $notification->data['name'] ?? 'Notifikasi';
                                        $notifBody = $notification->data['body'] ?? '';
                                        $isLiveChat = $notifType === 'live_chat' || $notification->type === \App\Notifications\HelpdeskLiveChatNotification::class;
                                    @endphp
                                    <div class="notif-item d-flex align-items-start justify-content-between gap-3 p-3 rounded-2 mb-1 {{ $isUnread ? 'notif-unread' : 'notif-read' }}"
                                        data-notif-id="{{ $notification->id }}"
                                        data-notif-group="other"
                                        style="transition: background 0.15s ease; {{ $isUnread ? 'background:#f1f6ff; border-left: 3px solid #002147;' : 'background:#ffffff; opacity:0.78;' }}">
                                        <div class="d-flex align-items-start gap-3 flex-grow-1 min-w-0">
                                            <div class="symbol symbol-35px symbol-circle shrink-0 mt-1">
                                                <span class="symbol-label {{ $isLiveChat ? 'bg-light-warning text-warning' : 'bg-light-primary text-primary' }}">
                                                    <i class="bi {{ $isLiveChat ? 'bi-chat-dots-fill' : 'bi-ticket-detailed-fill' }} fs-5"></i>
                                                </span>
                                            </div>
                                            <div class="flex-grow-1 min-w-0">
                                                <form action="{{ route('notifications.mark-as-read', ['notification' => $notification->id]) }}"
                                                    method="POST" class="notification-form d-block">
                                                    @csrf
                                                    @method('PATCH')
                                                    <a href="{{ $notifUrl }}"
                                                        class="d-block text-decoration-none notification-link">
                                                        <div class="d-flex align-items-center gap-2">
                                                            <span class="fs-7 fw-bolder text-gray-900 text-hover-primary text-truncate">{{ $notifTitle }}</span>
                                                            @if ($isUnread)
                                                                <span class="notif-unread-dot bullet bullet-dot bg-primary h-7px w-7px shrink-0"></span>
                                                            @endif
                                                        </div>
                                                        <div class="text-gray-600 fs-8 mt-1 lh-sm" style="word-break: break-word;">
                                                            {{ $notifBody }}
                                                        </div>
                                                        <div class="text-muted fs-9 mt-1">
                                                            <i class="bi bi-clock me-1"></i>{{ $notification->created_at ? $notification->created_at->locale('id')->diffForHumans() : '' }}
                                                        </div>
                                                    </a>
                                                </form>
                                            </div>
                                        </div>
                                        @if ($isUnread)
                                            <button type="button"
                                                class="btn btn-icon btn-xs btn-light-primary shrink-0 btn-mark-notif-read"
                                                data-url="{{ route('notifications.mark-as-read', ['notification' => $notification->id]) }}"
                                                title="Tandai sudah dibaca"
                                                style="width: 26px; height: 26px;">
                                                <i class="bi bi-check2 fs-6"></i>
                                            </button>
                                        @endif
                                    </div>
                                @empty
                                    <div class="text-center py-10 px-4">
                                        <i class="bi bi-bell-slash fs-2x text-gray-400 d-block mb-2"></i>
                                        <div class="fw-bold text-gray-700 fs-7">Belum ada notifikasi</div>
                                        <div class="text-muted fs-8 mt-1">Notifikasi tiket &amp; chat Anda akan muncul di sini.</div>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                        <!--end::Tab panel 1-->

                        <!--begin::Tab panel 2 (Komentar)-->
                        <div class="tab-pane fade" id="kt_topbar_notifications_2" role="tabpanel">
                            <div class="scroll-y mh-350px py-2 px-4">
                                @forelse ($commentNotifs as $notification)
                                    @php
                                        $isUnread = is_null($notification->read_at);
                                        $notifUrl = $notification->data['Url'] ?? '#';
                                        $notifTitle = $notification->data['name'] ?? 'Komentar Baru';
                                        $notifBody = $notification->data['body'] ?? '';
                                    @endphp
                                    <div class="notif-item d-flex align-items-start justify-content-between gap-3 p-3 rounded-2 mb-1 {{ $isUnread ? 'notif-unread' : 'notif-read' }}"
                                        data-notif-id="{{ $notification->id }}"
                                        data-notif-group="comment"
                                        style="transition: background 0.15s ease; {{ $isUnread ? 'background:#f1f6ff; border-left: 3px solid #002147;' : 'background:#ffffff; opacity:0.78;' }}">
                                        <div class="d-flex align-items-start gap-3 flex-grow-1 min-w-0">
                                            <div class="symbol symbol-35px symbol-circle shrink-0 mt-1">
                                                <span class="symbol-label bg-light-info text-info">
                                                    <i class="bi bi-chat-left-text-fill fs-5"></i>
                                                </span>
                                            </div>
                                            <div class="flex-grow-1 min-w-0">
                                                <form action="{{ route('notifications.mark-as-read', ['notification' => $notification->id]) }}"
                                                    method="POST" class="notification-form d-block">
                                                    @csrf
                                                    @method('PATCH')
                                                    <a href="{{ $notifUrl }}"
                                                        class="d-block text-decoration-none notification-link">
                                                        <div class="d-flex align-items-center gap-2">
                                                            <span class="fs-7 fw-bolder text-gray-900 text-hover-primary text-truncate">{{ $notifTitle }}</span>
                                                            @if ($isUnread)
                                                                <span class="notif-unread-dot bullet bullet-dot bg-primary h-7px w-7px shrink-0"></span>
                                                            @endif
                                                        </div>
                                                        <div class="text-gray-600 fs-8 mt-1 lh-sm" style="word-break: break-word;">
                                                            {{ $notifBody }}
                                                        </div>
                                                        <div class="text-muted fs-9 mt-1">
                                                            <i class="bi bi-clock me-1"></i>{{ $notification->created_at ? $notification->created_at->locale('id')->diffForHumans() : '' }}
                                                        </div>
                                                    </a>
                                                </form>
                                            </div>
                                        </div>
                                        @if ($isUnread)
                                            <button type="button"
                                                class="btn btn-icon btn-xs btn-light-primary shrink-0 btn-mark-notif-read"
                                                data-url="{{ route('notifications.mark-as-read', ['notification' => $notification->id]) }}"
                                                title="Tandai sudah dibaca"
                                                style="width: 26px; height: 26px;">
                                                <i class="bi bi-check2 fs-6"></i>
                                            </button>
                                        @endif
                                    </div>
                                @empty
                                    <div class="text-center py-10 px-4">
                                        <i class="bi bi-chat-square-text fs-2x text-gray-400 d-block mb-2"></i>
                                        <div class="fw-bold text-gray-700 fs-7">Belum ada komentar baru</div>
                                        <div class="text-muted fs-8 mt-1">Notifikasi balasan komentar tiket akan muncul di sini.</div>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                        <!--end::Tab panel 2-->
                    </div>
                    <!--end::Tab content-->

                    <!--begin::Footer-->
                    <div id="notifFooterBar" class="py-3 px-6 text-center border-top bg-light {{ $unreadTotalCount > 0 ? '' : 'd-none' }}">
                        <button type="button" class="btn btn-sm btn-link text-primary fw-bolder text-decoration-none p-0 btn-mark-all-notif-footer"
                            data-url="{{ route('notifications.mark-all-as-read') }}">
                            <i class="bi bi-check2-all me-1"></i> Tandai Semua Sudah Dibaca
                        </button>
                    </div>
                    <!--end::Footer-->
                </div>
                <!--end::Menu-->
                <!--end::Menu wrapper-->
            </div>
            <!--end::Notifications-->

            <!--begin::User-->
            @php
                $navUser = Auth::user();
                $navUserRole = $navUser->getRoleNames()->first() ?? 'Pengguna';
                $navAvatarUrl = asset($navUser->photo ? $navUser->photo : 'template/dist/assets/media/avatars/blank.png');
            @endphp
            <div class="d-flex align-items-center ms-1 ms-lg-3" id="kt_header_user_menu_toggle">
                <!--begin::Menu wrapper-->
                <div class="cursor-pointer symbol symbol-35px symbol-md-40px symbol-circle" data-kt-menu-trigger="click"
                    data-kt-menu-attach="parent" data-kt-menu-placement="bottom-end" data-kt-menu-flip="bottom">
                    <img src="{{ $navAvatarUrl }}" alt="{{ $navUser->name }}"
                        style="object-fit: cover; border: 2px solid #e2e8f0;">
                </div>
                <!--begin::Menu-->
                <div class="menu menu-sub menu-sub-dropdown menu-column menu-rounded menu-gray-600 menu-state-bg-light-primary fw-bold py-4 fs-6 w-275px shadow-lg border-0"
                    data-kt-menu="true">
                    <!--begin::Menu item-->
                    <div class="menu-item px-3">
                        <div class="menu-content d-flex align-items-center px-3">
                            <!--begin::Avatar-->
                            <div class="symbol symbol-50px symbol-circle me-4">
                                <img src="{{ $navAvatarUrl }}" alt="{{ $navUser->name }}"
                                    style="object-fit: cover; border: 2px solid #e2e8f0;">
                            </div>
                            <!--end::Avatar-->
                            <!--begin::Username-->
                            <div class="d-flex flex-column min-w-0">
                                <div class="fw-bolder d-flex align-items-center fs-6 text-gray-900 text-truncate">
                                    {{ $navUser->name }}
                                </div>
                                <span class="badge badge-light-primary fw-bold fs-9 align-self-start my-1">{{ $navUserRole }}</span>
                                <span class="fw-semibold text-muted fs-8 text-truncate"
                                    style="max-width: 165px;"
                                    title="{{ $navUser->email }}">
                                    {{ $navUser->email }}
                                </span>
                            </div>
                            <!--end::Username-->
                        </div>
                    </div>
                    <!--end::Menu item-->
                    <!--begin::Menu separator-->
                    <div class="separator my-2"></div>
                    <!--end::Menu separator-->
                    <!--begin::Menu item-->
                    <div class="menu-item px-5">
                        <a href="{{ route('profile.edit') }}" class="menu-link px-5 d-flex align-items-center gap-2">
                            <i class="bi bi-person-circle fs-5 text-primary"></i>
                            <span>Profil Saya</span>
                        </a>
                    </div>
                    <!--end::Menu item-->
                    <!--begin::Menu item-->
                    <div class="menu-item px-5">
                        <a href="{{ route('logout') }}"
                            onclick="event.preventDefault(); document.getElementById('logout-form').submit();"
                            class="menu-link px-5 d-flex align-items-center gap-2 text-danger">
                            <i class="bi bi-box-arrow-right fs-5 text-danger"></i>
                            <span>Keluar</span>
                        </a>
                        <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                            @csrf
                        </form>
                    </div>
                    <!--end::Menu item-->
                </div>
                <!--end::Menu-->
                <!--end::Menu wrapper-->
            </div>
            <!--end::User -->
            <!--begin::Heaeder menu toggle-->
            <div class="d-flex align-items-center d-lg-none ms-2 me-n3" title="Show header menu">
                <div class="btn btn-icon btn-active-light-primary" id="kt_header_menu_mobile_toggle">
                    <!--begin::Svg Icon | path: icons/duotone/Text/Toggle-Right.svg-->
                    <span class="svg-icon svg-icon-1">
                        <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"
                            width="24px" height="24px" viewBox="0 0 24 24" version="1.1">
                            <g stroke="none" stroke-width="1" fill="none" fill-rule="evenodd">
                                <rect x="0" y="0" width="24" height="24" />
                                <path fill-rule="evenodd" clip-rule="evenodd"
                                    d="M22 11.5C22 12.3284 21.3284 13 20.5 13H3.5C2.6716 13 2 12.3284 2 11.5C2 10.6716 2.6716 10 3.5 10H20.5C21.3284 10 22 10.6716 22 11.5Z"
                                    fill="black" />
                                <path opacity="0.5" fill-rule="evenodd" clip-rule="evenodd"
                                    d="M14.5 20C15.3284 20 16 19.3284 16 18.5C16 17.6716 15.3284 17 14.5 17H3.5C2.6716 17 2 17.6716 2 18.5C2 19.3284 2.6716 20 3.5 20H14.5ZM8.5 6C9.3284 6 10 5.32843 10 4.5C10 3.67157 9.3284 3 8.5 3H3.5C2.6716 3 2 3.67157 2 4.5C2 5.32843 2.6716 6 3.5 6H8.5Z"
                                    fill="black" />
                            </g>
                        </svg>
                    </span>
                    <!--end::Svg Icon-->
                </div>
            </div>
            <!--end::Heaeder menu toggle-->
        </div>
        <!--end::Toolbar wrapper-->
    </div>
    <!--end::Topbar-->
</div>
<!--end::Wrapper-->

@auth
<script>
    (function () {
        if (window.__siakNavbarChatPollerStarted) return;
        window.__siakNavbarChatPollerStarted = true;

        const pollUrl = @json(route('helpdesk.chat.unread'));
        const seenKey = 'siak_last_chat_notif_u{{ Auth::id() }}';
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @json(csrf_token());
        let initialized = false;

        function escHtml(str) {
            return String(str || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function syncChatNotifsIntoDropdown(items) {
            const listEl = document.getElementById('notifGeneralListContainer');
            if (!listEl || !Array.isArray(items) || items.length === 0) return;

            // Hapus placeholder kosong jika ada
            const emptyState = listEl.querySelector('.text-center.py-10');
            if (emptyState) emptyState.remove();

            items.slice().reverse().forEach(function (n) {
                if (!n || !n.id) return;
                if (listEl.querySelector('[data-notif-id="' + n.id + '"]')) return;

                const div = document.createElement('div');
                div.className = 'notif-item d-flex align-items-start justify-content-between gap-3 p-3 rounded-2 mb-1 notif-unread';
                div.setAttribute('data-notif-id', n.id);
                div.setAttribute('data-notif-group', 'other');
                div.setAttribute('style', 'transition: background 0.15s ease; background:#f1f6ff; border-left: 3px solid #002147;');
                div.innerHTML = `
                    <div class="d-flex align-items-start gap-3 flex-grow-1 min-w-0">
                        <div class="symbol symbol-35px symbol-circle shrink-0 mt-1">
                            <span class="symbol-label bg-light-warning text-warning">
                                <i class="bi bi-chat-dots-fill fs-5"></i>
                            </span>
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <form action="${escHtml(n.mark_read_url)}" method="POST" class="notification-form d-block">
                                <input type="hidden" name="_token" value="${escHtml(csrfToken)}">
                                <input type="hidden" name="_method" value="PATCH">
                                <a href="${escHtml(n.url)}" class="d-block text-decoration-none notification-link">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="fs-7 fw-bolder text-gray-900 text-hover-primary text-truncate">${escHtml(n.title)}</span>
                                        <span class="notif-unread-dot bullet bullet-dot bg-primary h-7px w-7px shrink-0"></span>
                                    </div>
                                    <div class="text-gray-600 fs-8 mt-1 lh-sm" style="word-break: break-word;">${escHtml(n.body)}</div>
                                    <div class="text-muted fs-9 mt-1"><i class="bi bi-clock me-1"></i>${escHtml(n.time_human || 'Baru saja')}</div>
                                </a>
                            </form>
                        </div>
                    </div>
                `;
                listEl.prepend(div);
            });
        }

        async function pollNavbarChatNotif() {
            if (document.visibilityState !== 'visible') return;
            try {
                const res = await fetch(pollUrl, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!res.ok) return;
                const data = await res.json();
                if (!data || !data.success) return;

                const totalNotif = parseInt(data.unread_notifications_count || 0, 10);
                const otherNotif = parseInt(data.unread_other_count || 0, 10);

                // 1. Update Lonceng Notifikasi & Tab Badge
                const badgeEl = document.getElementById('notifBellBadge');
                const tabOtherBadgeEl = document.getElementById('notifTabOtherBadge');
                const subEl = document.getElementById('notifHeaderSubtitle');
                const markAllBtn = document.getElementById('btnMarkAllNotifRead');

                if (badgeEl) {
                    if (totalNotif > 0) {
                        badgeEl.textContent = totalNotif > 99 ? '99+' : String(totalNotif);
                        badgeEl.classList.remove('d-none');
                    } else {
                        badgeEl.classList.add('d-none');
                    }
                }

                if (tabOtherBadgeEl) {
                    if (otherNotif > 0) {
                        tabOtherBadgeEl.textContent = String(otherNotif);
                        tabOtherBadgeEl.classList.remove('d-none');
                    } else {
                        tabOtherBadgeEl.classList.add('d-none');
                    }
                }

                if (subEl) {
                    subEl.textContent = totalNotif > 0
                        ? (totalNotif + ' notifikasi belum dibaca')
                        : 'Semua notifikasi sudah dibaca';
                }

                if (markAllBtn) {
                    markAllBtn.classList.toggle('d-none', totalNotif <= 0);
                }

                // 3. Sinkronkan item notifikasi chat terbaru ke dalam dropdown lonceng tanpa reload
                syncChatNotifsIntoDropdown(data.unread_chat_notifications || []);

                // 4. Tampilkan floating toast bila ada notifikasi chat baru
                const latest = data.latest_notification;
                if (latest && latest.id) {
                    const lastSeenId = sessionStorage.getItem(seenKey);
                    if (!initialized) {
                        if (!lastSeenId) {
                            sessionStorage.setItem(seenKey, latest.id);
                        }
                    } else if (lastSeenId !== latest.id) {
                        sessionStorage.setItem(seenKey, latest.id);
                        if (typeof window.siakToast === 'function') {
                            window.siakToast('info', latest.body || 'Ada pesan chat baru belum dibaca.', latest.title || 'Notifikasi Chat');
                        } else if (typeof toastr !== 'undefined') {
                            toastr.info(latest.body || 'Ada pesan chat baru belum dibaca.', latest.title || 'Notifikasi Chat');
                        }
                    }
                }
                initialized = true;
            } catch (e) {
                // ignore transient network errors
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            setTimeout(pollNavbarChatNotif, 1000);
            setInterval(pollNavbarChatNotif, 4000);
        });
    })();
</script>
@endauth



