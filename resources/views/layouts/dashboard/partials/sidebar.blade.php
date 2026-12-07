<style>
    .menu-sub.show {
        display: block;
    }
</style>

<style>
    /* Style untuk teks aktif */
    span.active {
        color: rgb(255, 0, 0);
        /* Warna teks hitam untuk item aktif */
    }

    /* Style untuk teks tidak aktif */
    span.inactive {
        color: #000;
        /* Warna teks biru untuk item tidak aktif */
    }
</style>

<div class="aside-menu flex-column-fluid">
    <!--begin::Aside Menu-->
    <div class="hover-scroll-overlay-y my-5 my-lg-5" id="kt_aside_menu_wrapper" data-kt-scroll="true"
        data-kt-scroll-activate="{default: false, lg: true}" data-kt-scroll-height="auto"
        data-kt-scroll-dependencies="#kt_aside_logo, #kt_aside_footer" data-kt-scroll-wrappers="#kt_aside_menu"
        data-kt-scroll-offset="0">
        <!--begin::Menu-->
        <div class="menu menu-column menu-title-gray-800 menu-state-title-primary menu-state-icon-primary menu-state-bullet-primary menu-arrow-gray-500"
            id="#kt_aside_menu" data-kt-menu="true">
            @can('View Dashboard Admin')
                <div class="menu-item">
                    <a class="menu-link {{ Request::is('admin.dashboard') ? 'active' : '' }}"
                        href="{{ route('admin.dashboard.index') }}">
                        <span class="menu-icon">
                            <!--begin::Svg Icon | path: icons/duotone/Design/PenAndRuller.svg-->
                            <span class="svg-icon svg-icon-2">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24px" height="24px" viewBox="0 0 24 24"
                                    version="1.1">
                                    <path
                                        d="M14,10c0,1.019-.308,1.964-.832,2.754l-3.168-3.168V5.101c2.282,.463,4,2.48,4,4.899Zm-6-4.899c-2.282,.463-4,2.48-4,4.899,0,2.761,2.239,5,5,5,1.019,0,1.964-.308,2.754-.832l-3.754-3.754V5.101Zm8,1.899h4v-2h-4v2Zm0,4h4v-2h-4v2Zm0,4h4v-2h-4v2Zm-3,4v2h5v2H6v-2h5v-2H0V4C0,2.346,1.346,1,3,1H21c1.654,0,3,1.346,3,3v15H13Zm-11-2H22V4c0-.551-.448-1-1-1H3c-.552,0-1,.449-1,1v13Z"
                                        fill="#000000" opacity="0.3" />
                                    <path
                                        d="M14,10c0,1.019-.308,1.964-.832,2.754l-3.168-3.168V5.101c2.282,.463,4,2.48,4,4.899Zm-6-4.899c-2.282,.463-4,2.48-4,4.899,0,2.761,2.239,5,5,5,1.019,0,1.964-.308,2.754-.832l-3.754-3.754V5.101Zm8,1.899h4v-2h-4v2Zm0,4h4v-2h-4v2Zm0,4h4v-2h-4v2Zm-3,4v2h5v2H6v-2h5v-2H0V4C0,2.346,1.346,1,3,1H21c1.654,0,3,1.346,3,3v15H13Zm-11-2H22V4c0-.551-.448-1-1-1H3c-.552,0-1,.449-1,1v13Z"
                                        fill="#000000" />
                                </svg>
                            </span>

                            <!--end::Svg Icon-->
                        </span>
                        <span class="menu-title" style="color: white">Dashboard</span>
                    </a>
                </div>
            @endcan
            @can('View Dashboard Helpdesk')
                <div class="menu-item">
                    <a class="menu-link {{ Request::is('helpdesk.dashboard.index') ? 'active' : '' }}"
                        href="{{ route('helpdesk.dashboard.index') }}">
                        <span class="menu-icon">
                            <!--begin::Svg Icon | path: icons/duotone/Design/PenAndRuller.svg-->
                            <span class="svg-icon svg-icon-2">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24px" height="24px" viewBox="0 0 24 24"
                                    version="1.1">
                                    <path
                                        d="M14,10c0,1.019-.308,1.964-.832,2.754l-3.168-3.168V5.101c2.282,.463,4,2.48,4,4.899Zm-6-4.899c-2.282,.463-4,2.48-4,4.899,0,2.761,2.239,5,5,5,1.019,0,1.964-.308,2.754-.832l-3.754-3.754V5.101Zm8,1.899h4v-2h-4v2Zm0,4h4v-2h-4v2Zm0,4h4v-2h-4v2Zm-3,4v2h5v2H6v-2h5v-2H0V4C0,2.346,1.346,1,3,1H21c1.654,0,3,1.346,3,3v15H13Zm-11-2H22V4c0-.551-.448-1-1-1H3c-.552,0-1,.449-1,1v13Z"
                                        fill="#000000" opacity="0.3" />
                                    <path
                                        d="M14,10c0,1.019-.308,1.964-.832,2.754l-3.168-3.168V5.101c2.282,.463,4,2.48,4,4.899Zm-6-4.899c-2.282,.463-4,2.48-4,4.899,0,2.761,2.239,5,5,5,1.019,0,1.964-.308,2.754-.832l-3.754-3.754V5.101Zm8,1.899h4v-2h-4v2Zm0,4h4v-2h-4v2Zm0,4h4v-2h-4v2Zm-3,4v2h5v2H6v-2h5v-2H0V4C0,2.346,1.346,1,3,1H21c1.654,0,3,1.346,3,3v15H13Zm-11-2H22V4c0-.551-.448-1-1-1H3c-.552,0-1,.449-1,1v13Z"
                                        fill="#000000" />
                                </svg>
                            </span>

                            <!--end::Svg Icon-->
                        </span>
                        <span class="menu-title" style="color: white">Dashboard</span>
                    </a>
                </div>
            @endcan
            @can('View Dashboard Koordinator')
                <div class="menu-item">
                    <a class="menu-link {{ Request::is('koordinator.dashboard.index') ? 'active' : '' }}"
                        href="{{ route('koordinator.dashboard.index') }}">
                        <span class="menu-icon">
                            <!--begin::Svg Icon | path: icons/duotone/Design/PenAndRuller.svg-->
                            <span class="svg-icon svg-icon-2">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24px" height="24px" viewBox="0 0 24 24"
                                    version="1.1">
                                    <path
                                        d="M14,10c0,1.019-.308,1.964-.832,2.754l-3.168-3.168V5.101c2.282,.463,4,2.48,4,4.899Zm-6-4.899c-2.282,.463-4,2.48-4,4.899,0,2.761,2.239,5,5,5,1.019,0,1.964-.308,2.754-.832l-3.754-3.754V5.101Zm8,1.899h4v-2h-4v2Zm0,4h4v-2h-4v2Zm0,4h4v-2h-4v2Zm-3,4v2h5v2H6v-2h5v-2H0V4C0,2.346,1.346,1,3,1H21c1.654,0,3,1.346,3,3v15H13Zm-11-2H22V4c0-.551-.448-1-1-1H3c-.552,0-1,.449-1,1v13Z"
                                        fill="#000000" opacity="0.3" />
                                    <path
                                        d="M14,10c0,1.019-.308,1.964-.832,2.754l-3.168-3.168V5.101c2.282,.463,4,2.48,4,4.899Zm-6-4.899c-2.282,.463-4,2.48-4,4.899,0,2.761,2.239,5,5,5,1.019,0,1.964-.308,2.754-.832l-3.754-3.754V5.101Zm8,1.899h4v-2h-4v2Zm0,4h4v-2h-4v2Zm0,4h4v-2h-4v2Zm-3,4v2h5v2H6v-2h5v-2H0V4C0,2.346,1.346,1,3,1H21c1.654,0,3,1.346,3,3v15H13Zm-11-2H22V4c0-.551-.448-1-1-1H3c-.552,0-1,.449-1,1v13Z"
                                        fill="#000000" />
                                </svg>
                            </span>

                            <!--end::Svg Icon-->
                        </span>
                        <span class="menu-title" style="color: white">Dashboard</span>
                    </a>
                </div>
            @endcan
            @can('View Dashboard Staff Subdit')
                <div class="menu-item">
                    <a class="menu-link {{ Request::is('staffSubdit.dashboard.index') ? 'active' : '' }}"
                        href="{{ route('staffSubdit.dashboard.index') }}">
                        <span class="menu-icon">
                            <!--begin::Svg Icon | path: icons/duotone/Design/PenAndRuller.svg-->
                            <span class="svg-icon svg-icon-2">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24px" height="24px" viewBox="0 0 24 24"
                                    version="1.1">
                                    <path
                                        d="M14,10c0,1.019-.308,1.964-.832,2.754l-3.168-3.168V5.101c2.282,.463,4,2.48,4,4.899Zm-6-4.899c-2.282,.463-4,2.48-4,4.899,0,2.761,2.239,5,5,5,1.019,0,1.964-.308,2.754-.832l-3.754-3.754V5.101Zm8,1.899h4v-2h-4v2Zm0,4h4v-2h-4v2Zm0,4h4v-2h-4v2Zm-3,4v2h5v2H6v-2h5v-2H0V4C0,2.346,1.346,1,3,1H21c1.654,0,3,1.346,3,3v15H13Zm-11-2H22V4c0-.551-.448-1-1-1H3c-.552,0-1,.449-1,1v13Z"
                                        fill="#000000" opacity="0.3" />
                                    <path
                                        d="M14,10c0,1.019-.308,1.964-.832,2.754l-3.168-3.168V5.101c2.282,.463,4,2.48,4,4.899Zm-6-4.899c-2.282,.463-4,2.48-4,4.899,0,2.761,2.239,5,5,5,1.019,0,1.964-.308,2.754-.832l-3.754-3.754V5.101Zm8,1.899h4v-2h-4v2Zm0,4h4v-2h-4v2Zm0,4h4v-2h-4v2Zm-3,4v2h5v2H6v-2h5v-2H0V4C0,2.346,1.346,1,3,1H21c1.654,0,3,1.346,3,3v15H13Zm-11-2H22V4c0-.551-.448-1-1-1H3c-.552,0-1,.449-1,1v13Z"
                                        fill="#000000" />
                                </svg>
                            </span>

                            <!--end::Svg Icon-->
                        </span>
                        <span class="menu-title" style="color: white">Dashboard</span>
                    </a>
                </div>
            @endcan
            @can('View Dashboard SIAK Dev')
                <div class="menu-item">
                    <a class="menu-link {{ Request::is('siakDev.dashboard.index') ? 'active' : '' }}"
                        href="{{ route('siakDev.dashboard.index') }}">
                        <span class="menu-icon">
                            <!--begin::Svg Icon | path: icons/duotone/Design/PenAndRuller.svg-->
                            <span class="svg-icon svg-icon-2">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24px" height="24px" viewBox="0 0 24 24"
                                    version="1.1">
                                    <path
                                        d="M14,10c0,1.019-.308,1.964-.832,2.754l-3.168-3.168V5.101c2.282,.463,4,2.48,4,4.899Zm-6-4.899c-2.282,.463-4,2.48-4,4.899,0,2.761,2.239,5,5,5,1.019,0,1.964-.308,2.754-.832l-3.754-3.754V5.101Zm8,1.899h4v-2h-4v2Zm0,4h4v-2h-4v2Zm0,4h4v-2h-4v2Zm-3,4v2h5v2H6v-2h5v-2H0V4C0,2.346,1.346,1,3,1H21c1.654,0,3,1.346,3,3v15H13Zm-11-2H22V4c0-.551-.448-1-1-1H3c-.552,0-1,.449-1,1v13Z"
                                        fill="#000000" opacity="0.3" />
                                    <path
                                        d="M14,10c0,1.019-.308,1.964-.832,2.754l-3.168-3.168V5.101c2.282,.463,4,2.48,4,4.899Zm-6-4.899c-2.282,.463-4,2.48-4,4.899,0,2.761,2.239,5,5,5,1.019,0,1.964-.308,2.754-.832l-3.754-3.754V5.101Zm8,1.899h4v-2h-4v2Zm0,4h4v-2h-4v2Zm0,4h4v-2h-4v2Zm-3,4v2h5v2H6v-2h5v-2H0V4C0,2.346,1.346,1,3,1H21c1.654,0,3,1.346,3,3v15H13Zm-11-2H22V4c0-.551-.448-1-1-1H3c-.552,0-1,.449-1,1v13Z"
                                        fill="#000000" />
                                </svg>
                            </span>

                            <!--end::Svg Icon-->
                        </span>
                        <span class="menu-title" style="color: white">Dashboard</span>
                    </a>
                </div>
            @endcan
            @can('View Dashboard Pejabat')
                <div class="menu-item">
                    <a class="menu-link {{ Request::is('pejabat.dashboard.index') ? 'active' : '' }}"
                        href="{{ route('pejabat.dashboard.index') }}">
                        <span class="menu-icon">
                            <!--begin::Svg Icon | path: icons/duotone/Design/PenAndRuller.svg-->
                            <span class="svg-icon svg-icon-2">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24px" height="24px" viewBox="0 0 24 24"
                                    version="1.1">
                                    <path
                                        d="M14,10c0,1.019-.308,1.964-.832,2.754l-3.168-3.168V5.101c2.282,.463,4,2.48,4,4.899Zm-6-4.899c-2.282,.463-4,2.48-4,4.899,0,2.761,2.239,5,5,5,1.019,0,1.964-.308,2.754-.832l-3.754-3.754V5.101Zm8,1.899h4v-2h-4v2Zm0,4h4v-2h-4v2Zm0,4h4v-2h-4v2Zm-3,4v2h5v2H6v-2h5v-2H0V4C0,2.346,1.346,1,3,1H21c1.654,0,3,1.346,3,3v15H13Zm-11-2H22V4c0-.551-.448-1-1-1H3c-.552,0-1,.449-1,1v13Z"
                                        fill="#000000" opacity="0.3" />
                                    <path
                                        d="M14,10c0,1.019-.308,1.964-.832,2.754l-3.168-3.168V5.101c2.282,.463,4,2.48,4,4.899Zm-6-4.899c-2.282,.463-4,2.48-4,4.899,0,2.761,2.239,5,5,5,1.019,0,1.964-.308,2.754-.832l-3.754-3.754V5.101Zm8,1.899h4v-2h-4v2Zm0,4h4v-2h-4v2Zm0,4h4v-2h-4v2Zm-3,4v2h5v2H6v-2h5v-2H0V4C0,2.346,1.346,1,3,1H21c1.654,0,3,1.346,3,3v15H13Zm-11-2H22V4c0-.551-.448-1-1-1H3c-.552,0-1,.449-1,1v13Z"
                                        fill="#000000" />
                                </svg>
                            </span>

                            <!--end::Svg Icon-->
                        </span>
                        <span class="menu-title" style="color: white">Dashboard</span>
                    </a>
                </div>
            @endcan
            @can('View Dashboard Teknisi Hardware')
                <div class="menu-item">
                    <a class="menu-link {{ Request::is('teknisiHardware.dashboard.index') ? 'active' : '' }}"
                        href="{{ route('teknisiHardware.dashboard.index') }}">
                        <span class="menu-icon">
                            <!--begin::Svg Icon | path: icons/duotone/Design/PenAndRuller.svg-->
                            <span class="svg-icon svg-icon-2">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24px" height="24px"
                                    viewBox="0 0 24 24" version="1.1">
                                    <path
                                        d="M14,10c0,1.019-.308,1.964-.832,2.754l-3.168-3.168V5.101c2.282,.463,4,2.48,4,4.899Zm-6-4.899c-2.282,.463-4,2.48-4,4.899,0,2.761,2.239,5,5,5,1.019,0,1.964-.308,2.754-.832l-3.754-3.754V5.101Zm8,1.899h4v-2h-4v2Zm0,4h4v-2h-4v2Zm0,4h4v-2h-4v2Zm-3,4v2h5v2H6v-2h5v-2H0V4C0,2.346,1.346,1,3,1H21c1.654,0,3,1.346,3,3v15H13Zm-11-2H22V4c0-.551-.448-1-1-1H3c-.552,0-1,.449-1,1v13Z"
                                        fill="#000000" opacity="0.3" />
                                    <path
                                        d="M14,10c0,1.019-.308,1.964-.832,2.754l-3.168-3.168V5.101c2.282,.463,4,2.48,4,4.899Zm-6-4.899c-2.282,.463-4,2.48-4,4.899,0,2.761,2.239,5,5,5,1.019,0,1.964-.308,2.754-.832l-3.754-3.754V5.101Zm8,1.899h4v-2h-4v2Zm0,4h4v-2h-4v2Zm0,4h4v-2h-4v2Zm-3,4v2h5v2H6v-2h5v-2H0V4C0,2.346,1.346,1,3,1H21c1.654,0,3,1.346,3,3v15H13Zm-11-2H22V4c0-.551-.448-1-1-1H3c-.552,0-1,.449-1,1v13Z"
                                        fill="#000000" />
                                </svg>
                            </span>

                            <!--end::Svg Icon-->
                        </span>
                        <span class="menu-title" style="color: white">Dashboard</span>
                    </a>
                </div>
            @endcan

            {{-- AI Assistant & Chat Langsung Helpdesk --}}
            @php
                $isHelpdeskOnly = Auth::check() && Auth::user()->hasRole('Helpdesk') && !Auth::user()->hasRole('Admin');
                $canUseChatbot = Auth::check() && Auth::user()->canUseChatbot();
                $assistantMenuOpen = request()->routeIs('faq.chat.*') || request()->routeIs('admin.faq.*') || request()->routeIs('helpdesk.chat.*');
                $liveChatUnreadCount = Auth::check() ? \App\Models\HelpdeskChat::countTotalUnreadForUser(Auth::user()) : 0;
            @endphp
            @hasanyrole('Admin|Helpdesk')
                <div data-kt-menu-trigger="click"
                    class="menu-item menu-accordion {{ $assistantMenuOpen ? 'menu-active show' : '' }}">
                    <span class="menu-link">
                        <span class="menu-icon">
                            <span class="svg-icon svg-icon-2">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
                                    <path opacity="0.3" d="M12 22C17.5228 22 22 17.5228 22 12C22 6.47715 17.5228 2 12 2C6.47715 2 2 6.47715 2 12C2 17.5228 6.47715 22 12 22Z" fill="currentColor"/>
                                    <path d="M19 10H18V7C18 4.79086 16.2091 3 14 3H10C7.79086 3 6 4.79086 6 7V10H5C4.44772 10 4 10.4477 4 11V15C4.44772 15.5523 4.44772 16 5 16H6V18C6 19.1046 6.89543 20 8 20H16C17.1046 20 18 19.1046 18 18V16H19C19.5523 16 20 15.5523 20 15V11C20 10.4477 19.5523 10 19 10ZM10 11C9.44772 11 9 10.5523 9 10C9 9.44772 9.44772 9 10 9C10.5523 9 11 9.44772 11 10C11 10.5523 10.5523 11 10 11ZM14 11C13.4477 11 13 10.5523 13 10C13 9.44772 13.4477 9 14 9C14.5523 9 15 9.44772 15 10C15 10.5523 14.5523 11 14 11Z" fill="currentColor"/>
                                </svg>
                            </span>
                        </span>
                        <span class="menu-title d-flex align-items-center justify-content-between w-100" style="color: white">
                            <span>{{ $canUseChatbot ? 'Chat Assistant' : 'Layanan Chat' }}</span>
                            @if($liveChatUnreadCount > 0)
                                <span class="badge badge-danger badge-sm ms-2">{{ $liveChatUnreadCount }}</span>
                            @endif
                        </span>
                        <span class="menu-arrow"></span>
                    </span>
                    <div class="menu-sub menu-sub-accordion menu-active-bg {{ $assistantMenuOpen ? 'show' : '' }}">
                        @if($canUseChatbot)
                            <div class="menu-item">
                                <a class="menu-link mt-3 {{ request()->routeIs('faq.chat.*') ? 'active' : '' }}"
                                    href="{{ route('faq.chat.index') }}">
                                    <span class="menu-bullet">
                                        <span class="bullet bullet-dot"></span>
                                    </span>
                                    <span class="menu-title">Chat Assistant</span>
                                </a>
                            </div>
                        @endif
                        <div class="menu-item">
                            <a class="menu-link {{ !$canUseChatbot ? 'mt-3' : '' }} {{ request()->routeIs('helpdesk.chat.*') ? 'active' : '' }}"
                                href="{{ route('helpdesk.chat.index') }}">
                                <span class="menu-bullet">
                                    <span class="bullet bullet-dot"></span>
                                </span>
                                <span class="menu-title d-flex align-items-center justify-content-between w-100">
                                    <span>Chat Langsung</span>
                                    @if($liveChatUnreadCount > 0)
                                        <span class="badge badge-danger badge-sm">{{ $liveChatUnreadCount }}</span>
                                    @endif
                                </span>
                            </a>
                        </div>
                        <div class="menu-item">
                            <a class="menu-link {{ request()->routeIs('admin.faq.index') ? 'active' : '' }}"
                                href="{{ route('admin.faq.index') }}">
                                <span class="menu-bullet">
                                    <span class="bullet bullet-dot"></span>
                                </span>
                                <span class="menu-title">Kelola FAQ</span>
                            </a>
                        </div>
                        <div class="menu-item">
                            <a class="menu-link mb-3 {{ request()->routeIs('admin.faq.analytics') ? 'active' : '' }}"
                                href="{{ route('admin.faq.analytics') }}">
                                <span class="menu-bullet">
                                    <span class="bullet bullet-dot"></span>
                                </span>
                                <span class="menu-title">Monitoring FAQ</span>
                            </a>
                        </div>
                    </div>
                </div>
            @else
                <div class="menu-item">
                    <a class="menu-link {{ request()->routeIs('helpdesk.chat.*') ? 'active' : '' }}"
                        href="{{ route('helpdesk.chat.index') }}">
                        <span class="menu-icon">
                            <i class="bi bi-chat-dots-fill fs-2 text-warning"></i>
                        </span>
                        <span class="menu-title d-flex align-items-center justify-content-between w-100" style="color: white">
                            <span>Riwayat Chat</span>
                            @if($liveChatUnreadCount > 0)
                                <span class="badge badge-danger badge-sm ms-2">{{ $liveChatUnreadCount }}</span>
                            @endif
                        </span>
                    </a>
                </div>
            @endhasanyrole

            @php
                $canMasterData = auth()->check() && auth()->user()->canAny([
                    'View Province',
                    'View City Or Regency',
                    'View User Management',
                    'View Category',
                    'View Priority',
                    'View Status',
                    'View Aset Perangkat',
                ]);
                $masterDataActive =
                    request()->routeIs('province.*') ||
                    request()->routeIs('cityOrRegency.*') ||
                    request()->routeIs('admin.user.*') ||
                    request()->routeIs('admin.role.*') ||
                    request()->routeIs('admin.permission.*') ||
                    request()->routeIs('category.*') ||
                    request()->routeIs('priority.*') ||
                    request()->routeIs('status.*') ||
                    request()->routeIs('teknisiHardware.deviceAssets.*');
            @endphp

            @if ($canMasterData)
                <div data-kt-menu-trigger="click"
                    class="menu-item menu-accordion {{ $masterDataActive ? 'here show' : '' }}">
                    <span class="menu-link">
                        <span class="menu-icon">
                            <span class="svg-icon svg-icon-2">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
                                    <path opacity="0.3" d="M21 6.5C21 8.433 16.9706 10 12 10C7.02944 10 3 8.433 3 6.5C3 4.567 7.02944 3 12 3C16.9706 3 21 4.567 21 6.5Z" fill="currentColor" />
                                    <path d="M21 12C21 13.933 16.9706 15.5 12 15.5C7.02944 15.5 3 13.933 3 12V6.5C3 8.433 7.02944 10 12 10C16.9706 10 21 8.433 21 6.5V12ZM21 17.5C21 19.433 16.9706 21 12 21C7.02944 21 3 19.433 3 17.5V12C3 13.933 7.02944 15.5 12 15.5C16.9706 15.5 21 13.933 21 12V17.5Z" fill="currentColor" />
                                </svg>
                            </span>
                        </span>
                        <span class="menu-title" style="color: white">Master Data</span>
                        <span class="menu-arrow"></span>
                    </span>
                    <div class="menu-sub menu-sub-accordion menu-active-bg {{ $masterDataActive ? 'show' : '' }}">
                        @can('View Province')
                            <div class="menu-item">
                                <a class="menu-link {{ request()->routeIs('province.*') ? 'active' : '' }}"
                                    href="{{ route('province.index') }}">
                                    <span class="menu-bullet">
                                        <span class="bullet bullet-dot"></span>
                                    </span>
                                    <span class="menu-title">Propinsi</span>
                                </a>
                            </div>
                        @endcan

                        @can('View City Or Regency')
                            <div class="menu-item">
                                <a class="menu-link {{ request()->routeIs('cityOrRegency.*') ? 'active' : '' }}"
                                    href="{{ route('cityOrRegency.index') }}">
                                    <span class="menu-bullet">
                                        <span class="bullet bullet-dot"></span>
                                    </span>
                                    <span class="menu-title">Kota/Kabupaten</span>
                                </a>
                            </div>
                        @endcan

                        @can('View User Management')
                            <div class="menu-item">
                                <a class="menu-link {{ request()->routeIs('admin.user.*') ? 'active' : '' }}"
                                    href="{{ route('admin.user.index') }}">
                                    <span class="menu-bullet">
                                        <span class="bullet bullet-dot"></span>
                                    </span>
                                    <span class="menu-title">Pengguna</span>
                                </a>
                            </div>
                            <div class="menu-item">
                                <a class="menu-link {{ request()->routeIs('admin.role.*') ? 'active' : '' }}"
                                    href="{{ route('admin.role.index') }}">
                                    <span class="menu-bullet">
                                        <span class="bullet bullet-dot"></span>
                                    </span>
                                    <span class="menu-title">Hak Akses</span>
                                </a>
                            </div>
                        @endcan

                        @can('View Category')
                            <div class="menu-item">
                                <a class="menu-link {{ request()->routeIs('category.*') ? 'active' : '' }}"
                                    href="{{ route('category.index') }}">
                                    <span class="menu-bullet">
                                        <span class="bullet bullet-dot"></span>
                                    </span>
                                    <span class="menu-title">Kategori</span>
                                </a>
                            </div>
                        @endcan

                        @can('View Priority')
                            <div class="menu-item">
                                <a class="menu-link {{ request()->routeIs('priority.*') ? 'active' : '' }}"
                                    href="{{ route('priority.index') }}">
                                    <span class="menu-bullet">
                                        <span class="bullet bullet-dot"></span>
                                    </span>
                                    <span class="menu-title">Prioritas</span>
                                </a>
                            </div>
                        @endcan

                        @can('View Status')
                            <div class="menu-item">
                                <a class="menu-link {{ request()->routeIs('status.*') ? 'active' : '' }}"
                                    href="{{ route('status.index') }}">
                                    <span class="menu-bullet">
                                        <span class="bullet bullet-dot"></span>
                                    </span>
                                    <span class="menu-title">Status</span>
                                </a>
                            </div>
                        @endcan

                        @can('View Aset Perangkat')
                            <div class="menu-item">
                                <a class="menu-link {{ request()->routeIs('teknisiHardware.deviceAssets.*') ? 'active' : '' }}"
                                    href="{{ route('teknisiHardware.deviceAssets.index') }}">
                                    <span class="menu-bullet">
                                        <span class="bullet bullet-dot"></span>
                                    </span>
                                    <span class="menu-title">Aset Perangkat</span>
                                </a>
                            </div>
                        @endcan
                    </div>
                </div>
            @endif

            @can('View Ticket')
                @role('Helpdesk')
                    @can('View Attendance')
                        <div class="menu-item">
                            <a class="{{ request()->routeIs('helpdesk.attendance.index') ? 'menu-link active' : 'menu-link' }}"
                                href="{{ route('helpdesk.attendance.index') }}">
                                <span class="menu-icon">
                                    <!--begin::Svg Icon | path: icons/duotone/Design/PenAndRuller.svg-->
                                    <span class="svg-icon svg-icon-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24px" height="24px"
                                            viewBox="0 0 24 24" version="1.1">
                                            <path
                                                d="M21,2h-3V0h-2V2H8V0h-2V2H3C1.346,2,0,3.346,0,5V24H24V5c0-1.654-1.346-3-3-3Zm1,20H2V10H22v12Zm0-14H2v-3c0-.551,.448-1,1-1H21c.552,0,1,.449,1,1v3Zm-12.914,11.414l-2.782-2.696,1.393-1.437,2.793,2.707,5.809-5.701,1.404,1.425-5.793,5.707c-.387,.387-.896,.58-1.407,.58s-1.025-.195-1.416-.585Z"
                                                fill="#000000" opacity="0.3" />
                                            <path
                                                d="M21,2h-3V0h-2V2H8V0h-2V2H3C1.346,2,0,3.346,0,5V24H24V5c0-1.654-1.346-3-3-3Zm1,20H2V10H22v12Zm0-14H2v-3c0-.551,.448-1,1-1H21c.552,0,1,.449,1,1v3Zm-12.914,11.414l-2.782-2.696,1.393-1.437,2.793,2.707,5.809-5.701,1.404,1.425-5.793,5.707c-.387,.387-.896,.58-1.407,.58s-1.025-.195-1.416-.585Z"
                                                fill="#000000" />
                                        </svg>
                                    </span>
                                    <!--end::Svg Icon-->
                                </span>
                                <span class="menu-title">Aktifitas</span>
                            </a>
                        </div>
                    @endcan

                    <div class="menu-item">
                        <a class="{{ request()->routeIs('helpdesk.ticket.*') || request()->routeIs('helpdesk.newTickets.*') ? 'menu-link active' : 'menu-link' }}"
                            href="{{ route('helpdesk.ticket.index') }}">
                            <span class="menu-icon">
                                <!--begin::Svg Icon | path: icons/duotone/Design/PenAndRuller.svg-->
                                <span class="svg-icon svg-icon-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24px" height="24px"
                                        viewBox="0 0 24 24" version="1.1">
                                        <path
                                            d="M18,0H14V1a2,2,0,0,1-4,0V0H6A3,3,0,0,0,3,3V24h7V23a2,2,0,0,1,4,0v1h7V3A3,3,0,0,0,18,0ZM15.874,22a4,4,0,0,0-7.748,0H5V17H8V15H5V3A1,1,0,0,1,6,2H8.126a4,4,0,0,0,7.748,0H18a1,1,0,0,1,1,1V15H16v2h3v5Z"
                                            fill="#000000" opacity="0.3" />
                                        <path
                                            d="M18,0H14V1a2,2,0,0,1-4,0V0H6A3,3,0,0,0,3,3V24h7V23a2,2,0,0,1,4,0v1h7V3A3,3,0,0,0,18,0ZM15.874,22a4,4,0,0,0-7.748,0H5V17H8V15H5V3A1,1,0,0,1,6,2H8.126a4,4,0,0,0,7.748,0H18a1,1,0,0,1,1,1V15H16v2h3v5Z"
                                            fill="#000000" />
                                    </svg>
                                </span>
                                <!--end::Svg Icon-->
                            </span>
                            <span class="menu-title">Tiket</span>
                        </a>
                    </div>
                @endrole

                @role('Admin')
                    <div class="menu-item">
                        <a class="{{ request()->routeIs('admin.ticket.*') ? 'menu-link active' : 'menu-link' }}"
                            href="{{ route('admin.ticket.index') }}">
                            <span class="menu-icon">
                                <!--begin::Svg Icon | path: icons/duotone/Design/PenAndRuller.svg-->
                                <span class="svg-icon svg-icon-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24px" height="24px"
                                        viewBox="0 0 24 24" version="1.1">
                                        <path
                                            d="M18,0H14V1a2,2,0,0,1-4,0V0H6A3,3,0,0,0,3,3V24h7V23a2,2,0,0,1,4,0v1h7V3A3,3,0,0,0,18,0ZM15.874,22a4,4,0,0,0-7.748,0H5V17H8V15H5V3A1,1,0,0,1,6,2H8.126a4,4,0,0,0,7.748,0H18a1,1,0,0,1,1,1V15H16v2h3v5Z"
                                            fill="#000000" opacity="0.3" />
                                        <path
                                            d="M18,0H14V1a2,2,0,0,1-4,0V0H6A3,3,0,0,0,3,3V24h7V23a2,2,0,0,1,4,0v1h7V3A3,3,0,0,0,18,0ZM15.874,22a4,4,0,0,0-7.748,0H5V17H8V15H5V3A1,1,0,0,1,6,2H8.126a4,4,0,0,0,7.748,0H18a1,1,0,0,1,1,1V15H16v2h3v5Z"
                                            fill="#000000" />
                                    </svg>
                                </span>
                                <!--end::Svg Icon-->
                            </span>
                            <span class="menu-title">Tiket</span>
                        </a>
                    </div>

                    <!-- <div class="menu-item">
                        <a class="{{ request()->routeIs('admin.activityLog.index') ? 'menu-link active' : 'menu-link' }}"
                            href="{{ route('admin.activityLog.index') }}">
                            <span class="menu-icon">
                                <span class="svg-icon svg-icon-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24px" height="24px"
                                        viewBox="0 0 24 24" version="1.1">
                                        <path d="M21 7H3a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h18a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2zm0 8H3V9h18v6z"
                                            fill="#000000" opacity="0.3" />
                                        <rect fill="#000000" x="5" y="11" width="8" height="2" rx="1" />
                                        <rect fill="#000000" opacity="0.5" x="15" y="11" width="4" height="2" rx="1" />
                                    </svg>
                                </span>
                            </span>
                            <span class="menu-title">Activity Log</span>
                        </a>
                    </div> -->

                    <div class="menu-item">
                        <a class="{{ request()->routeIs('admin.activityLog.shift') ? 'menu-link active' : 'menu-link' }}"
                            href="{{ route('admin.activityLog.shift') }}">
                            <span class="menu-icon">
                                <span class="svg-icon svg-icon-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24px" height="24px"
                                        viewBox="0 0 24 24" version="1.1">
                                        <circle fill="#000000" opacity="0.3" cx="12" cy="12" r="10" />
                                        <path d="M12 7v5l3 3" stroke="#000000" stroke-width="2"
                                            stroke-linecap="round" fill="none" />
                                    </svg>
                                </span>
                            </span>
                            <span class="menu-title">Monitoring Shift</span>
                        </a>
                    </div>
                @endrole

                @role('Koordinator')
                    <div class="menu-item">
                        <a class="{{ request()->routeIs('koordinator.ticket.index') ? 'menu-link active' : 'menu-link' }}"
                            href="{{ route('koordinator.ticket.index') }}">
                            <span class="menu-icon">
                                <!--begin::Svg Icon | path: icons/duotone/Design/PenAndRuller.svg-->
                                <span class="svg-icon svg-icon-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24px" height="24px"
                                        viewBox="0 0 24 24" version="1.1">
                                        <path
                                            d="M18,0H14V1a2,2,0,0,1-4,0V0H6A3,3,0,0,0,3,3V24h7V23a2,2,0,0,1,4,0v1h7V3A3,3,0,0,0,18,0ZM15.874,22a4,4,0,0,0-7.748,0H5V17H8V15H5V3A1,1,0,0,1,6,2H8.126a4,4,0,0,0,7.748,0H18a1,1,0,0,1,1,1V15H16v2h3v5Z"
                                            fill="#000000" opacity="0.3" />
                                        <path
                                            d="M18,0H14V1a2,2,0,0,1-4,0V0H6A3,3,0,0,0,3,3V24h7V23a2,2,0,0,1,4,0v1h7V3A3,3,0,0,0,18,0ZM15.874,22a4,4,0,0,0-7.748,0H5V17H8V15H5V3A1,1,0,0,1,6,2H8.126a4,4,0,0,0,7.748,0H18a1,1,0,0,1,1,1V15H16v2h3v5Z"
                                            fill="#000000" />
                                    </svg>
                                </span>
                                <!--end::Svg Icon-->
                            </span>
                            <span class="menu-title">Tiket</span>
                        </a>
                    </div>
                @endrole

                @role('Staff Subdit')
                    <div class="menu-item">
                        <a class="{{ request()->routeIs('staffSubdit.ticket.index') ? 'menu-link active' : 'menu-link' }}"
                            href="{{ route('staffSubdit.ticket.index') }}">
                            <span class="menu-icon">
                                <!--begin::Svg Icon | path: icons/duotone/Design/PenAndRuller.svg-->
                                <span class="svg-icon svg-icon-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24px" height="24px"
                                        viewBox="0 0 24 24" version="1.1">
                                        <path
                                            d="M18,0H14V1a2,2,0,0,1-4,0V0H6A3,3,0,0,0,3,3V24h7V23a2,2,0,0,1,4,0v1h7V3A3,3,0,0,0,18,0ZM15.874,22a4,4,0,0,0-7.748,0H5V17H8V15H5V3A1,1,0,0,1,6,2H8.126a4,4,0,0,0,7.748,0H18a1,1,0,0,1,1,1V15H16v2h3v5Z"
                                            fill="#000000" opacity="0.3" />
                                        <path
                                            d="M18,0H14V1a2,2,0,0,1-4,0V0H6A3,3,0,0,0,3,3V24h7V23a2,2,0,0,1,4,0v1h7V3A3,3,0,0,0,18,0ZM15.874,22a4,4,0,0,0-7.748,0H5V17H8V15H5V3A1,1,0,0,1,6,2H8.126a4,4,0,0,0,7.748,0H18a1,1,0,0,1,1,1V15H16v2h3v5Z"
                                            fill="#000000" />
                                    </svg>
                                </span>
                                <!--end::Svg Icon-->
                            </span>
                            <span class="menu-title">Tiket</span>
                        </a>
                    </div>
                @endrole

                @role('SIAK Dev')
                    <div class="menu-item">
                        <a class="{{ request()->routeIs('siakDev.ticket.index') ? 'menu-link active' : 'menu-link' }}"
                            href="{{ route('siakDev.ticket.index') }}">
                            <span class="menu-icon">
                                <!--begin::Svg Icon | path: icons/duotone/Design/PenAndRuller.svg-->
                                <span class="svg-icon svg-icon-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24px" height="24px"
                                        viewBox="0 0 24 24" version="1.1">
                                        <path
                                            d="M18,0H14V1a2,2,0,0,1-4,0V0H6A3,3,0,0,0,3,3V24h7V23a2,2,0,0,1,4,0v1h7V3A3,3,0,0,0,18,0ZM15.874,22a4,4,0,0,0-7.748,0H5V17H8V15H5V3A1,1,0,0,1,6,2H8.126a4,4,0,0,0,7.748,0H18a1,1,0,0,1,1,1V15H16v2h3v5Z"
                                            fill="#000000" opacity="0.3" />
                                        <path
                                            d="M18,0H14V1a2,2,0,0,1-4,0V0H6A3,3,0,0,0,3,3V24h7V23a2,2,0,0,1,4,0v1h7V3A3,3,0,0,0,18,0ZM15.874,22a4,4,0,0,0-7.748,0H5V17H8V15H5V3A1,1,0,0,1,6,2H8.126a4,4,0,0,0,7.748,0H18a1,1,0,0,1,1,1V15H16v2h3v5Z"
                                            fill="#000000" />
                                    </svg>
                                </span>
                                <!--end::Svg Icon-->
                            </span>
                            <span class="menu-title">Tiket</span>
                        </a>
                    </div>
                @endrole

                @role('Pejabat')
                    <div class="menu-item">
                        <a class="{{ request()->routeIs('pejabat.ticket.index') ? 'menu-link active' : 'menu-link' }}"
                            href="{{ route('pejabat.ticket.index') }}">
                            <span class="menu-icon">
                                <!--begin::Svg Icon | path: icons/duotone/Design/PenAndRuller.svg-->
                                <span class="svg-icon svg-icon-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24px" height="24px"
                                        viewBox="0 0 24 24" version="1.1">
                                        <path
                                            d="M18,0H14V1a2,2,0,0,1-4,0V0H6A3,3,0,0,0,3,3V24h7V23a2,2,0,0,1,4,0v1h7V3A3,3,0,0,0,18,0ZM15.874,22a4,4,0,0,0-7.748,0H5V17H8V15H5V3A1,1,0,0,1,6,2H8.126a4,4,0,0,0,7.748,0H18a1,1,0,0,1,1,1V15H16v2h3v5Z"
                                            fill="#000000" opacity="0.3" />
                                        <path
                                            d="M18,0H14V1a2,2,0,0,1-4,0V0H6A3,3,0,0,0,3,3V24h7V23a2,2,0,0,1,4,0v1h7V3A3,3,0,0,0,18,0ZM15.874,22a4,4,0,0,0-7.748,0H5V17H8V15H5V3A1,1,0,0,1,6,2H8.126a4,4,0,0,0,7.748,0H18a1,1,0,0,1,1,1V15H16v2h3v5Z"
                                            fill="#000000" />
                                    </svg>
                                </span>
                                <!--end::Svg Icon-->
                            </span>
                            <span class="menu-title">Tiket</span>
                        </a>
                    </div>
                @endrole
            @endcan

            @can('View Report')
                @hasrole(['Helpdesk', 'Admin'])
                    <div class="menu-item">
                        <a class="{{ request()->routeIs('helpdesk.report.index') ? 'menu-link active' : 'menu-link' }}"
                            href="{{ route('helpdesk.report.index') }}">
                            <span class="menu-icon">
                                <!--begin::Svg Icon | path: icons/duotone/Design/PenAndRuller.svg-->
                                <span class="svg-icon svg-icon-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24px" height="24px"
                                        viewBox="0 0 24 24" version="1.1">
                                        <path
                                            d="M21,2h-3V0h-2V2H8V0h-2V2H3C1.346,2,0,3.346,0,5V24H24V5c0-1.654-1.346-3-3-3Zm1,20H2V10H22v12Zm0-14H2v-3c0-.551,.448-1,1-1H21c.552,0,1,.449,1,1v3Zm-12.914,11.414l-2.782-2.696,1.393-1.437,2.793,2.707,5.809-5.701,1.404,1.425-5.793,5.707c-.387,.387-.896,.58-1.407,.58s-1.025-.195-1.416-.585Z"
                                            fill="#000000" opacity="0.3" />
                                        <path
                                            d="M21,2h-3V0h-2V2H8V0h-2V2H3C1.346,2,0,3.346,0,5V24H24V5c0-1.654-1.346-3-3-3Zm1,20H2V10H22v12Zm0-14H2v-3c0-.551,.448-1,1-1H21c.552,0,1,.449,1,1v3Zm-12.914,11.414l-2.782-2.696,1.393-1.437,2.793,2.707,5.809-5.701,1.404,1.425-5.793,5.707c-.387,.387-.896,.58-1.407,.58s-1.025-.195-1.416-.585Z"
                                            fill="#000000" />
                                    </svg>
                                </span>
                                <!--end::Svg Icon-->
                            </span>
                            <span class="menu-title">Laporan</span>
                        </a>
                    </div>
                @endhasrole
            @endcan

            @hasrole(['Helpdesk', 'Admin'])
                <div class="menu-item">
                    <a class="{{ request()->routeIs('helpdesk.solution.index') ? 'menu-link active' : 'menu-link' }}"
                        href="{{ route('helpdesk.solution.index') }}">
                        <span class="menu-icon">
                            <!--begin::Svg Icon | path: icons/duotone/Design/PenAndRuller.svg-->
                            <span class="svg-icon svg-icon-2">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24px" height="24px"
                                    viewBox="0 0 24 24" version="1.1">
                                    <path
                                        d="M21,2h-3V0h-2V2H8V0h-2V2H3C1.346,2,0,3.346,0,5V24H24V5c0-1.654-1.346-3-3-3Zm1,20H2V10H22v12Zm0-14H2v-3c0-.551,.448-1,1-1H21c.552,0,1,.449,1,1v3Zm-12.914,11.414l-2.782-2.696,1.393-1.437,2.793,2.707,5.809-5.701,1.404,1.425-5.793,5.707c-.387,.387-.896,.58-1.407,.58s-1.025-.195-1.416-.585Z"
                                        fill="#000000" opacity="0.3" />
                                    <path
                                        d="M21,2h-3V0h-2V2H8V0h-2V2H3C1.346,2,0,3.346,0,5V24H24V5c0-1.654-1.346-3-3-3Zm1,20H2V10H22v12Zm0-14H2v-3c0-.551,.448-1,1-1H21c.552,0,1,.449,1,1v3Zm-12.914,11.414l-2.782-2.696,1.393-1.437,2.793,2.707,5.809-5.701,1.404,1.425-5.793,5.707c-.387,.387-.896,.58-1.407,.58s-1.025-.195-1.416-.585Z"
                                        fill="#000000" />
                                </svg>
                            </span>
                            <!--end::Svg Icon-->
                        </span>
                        <span class="menu-title">Solusi Teknis</span>
                    </a>
                </div>
            @endhasrole


        </div>
        <!--end::Menu-->
    </div>
</div>
