<!DOCTYPE html>
<html lang="en">

<head>
    <base href="">
    <meta charset="utf-8" />
    <title>@yield('title')</title>
    <meta name="description"
        content="Metronic admin dashboard live demo. Check out all the features of the admin panel. A large number of settings, additional services and widgets." />
    <meta name="keywords"
        content="Metronic, bootstrap, bootstrap 5, Angular 11, VueJs, React, Laravel, admin themes, web design, figma, web development, ree admin themes, bootstrap admin, bootstrap dashboard" />
    <link rel="canonical" href="Https://preview.keenthemes.com/metronic8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="shortcut icon" href="{{ asset('template/dist/assets/media/logos/logos.png') }}" />
    <!--begin::Fonts-->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Poppins:300,400,500,600,700" />
    <!--end::Fonts-->
    <!--begin::Global Stylesheets Bundle(used by all pages)-->
    <link href="{{ asset('template/dist/assets/plugins/global/plugins.bundle.css') }}" rel="stylesheet"
        type="text/css" />
    <link href="{{ asset('template/dist/assets/css/style.bundle.css') }}" rel="stylesheet" type="text/css" />
    <!--end::Global Stylesheets Bundle-->

    <link href="{{ asset('template/dist/assets/plugins/custom/datatables/datatables.bundle.css') }}" rel="stylesheet"
        type="text/css" />

    <!-- Include CKEditor script -->
    <script src="https://cdn.ckeditor.com/ckeditor5/23.0.0/classic/ckeditor.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="{{ asset('css/modern-siak-theme.css') }}" rel="stylesheet" type="text/css" />

    <!-- Dropzone CSS -->
    <style>
        .custom-dropzone {
            border: 2px dashed #007bff;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            position: relative;
        }

        .custom-dropzone .dz-message {
            pointer-events: none;
        }

        .preview {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 10px;
            justify-content: center;
        }

        .preview .image-container {
            position: relative;
            display: inline-block;
        }

        .preview img {
            max-width: 100px;
            max-height: 100px;
        }

        .remove-btn {
            position: absolute;
            top: 5px;
            right: 5px;
            background: red;
            color: white;
            border: none;
            border-radius: 50%;
            cursor: pointer;
            width: 20px;
            height: 20px;
            font-size: 12px;
            text-align: center;
        }

        .error-message {
            color: red;
            margin-top: 10px;
        }
    </style>

    {{-- Select Status Tiket --}}
    <style>
        .custom-select-wrapper {
            position: relative;
            display: inline-block;
        }

        .custom-select {
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            background: transparent url('data:image/svg+xml;utf8,<svg fill="none" height="20" viewBox="0 0 20 20" width="20" xmlns="http://www.w3.org/2000/svg"><path d="M5 7l5 5 5-5" stroke="%23000" stroke-width="2"/></svg>') no-repeat right;
            padding-right: 1.5rem;
            border: 1px solid #ccc;
            font-size: 1rem;
            margin-left: 10px;
            width: 10px;
            cursor: pointer;
        }

        .custom-select:focus {
            width: auto;
        }
    </style>
</head>

<body id="kt_body"
    class="header-fixed header-tablet-and-mobile-fixed toolbar-enabled toolbar-fixed toolbar-tablet-and-mobile-fixed aside-enabled aside-fixed"
    style="--kt-toolbar-height:55px;--kt-toolbar-height-tablet-and-mobile:55px">
    <!--begin::Main-->
    <!--begin::Root-->
    <div class="d-flex flex-column flex-root">
        <!--begin::Page-->
        <div class="page d-flex flex-row flex-column-fluid">
            <!--begin::Aside-->
            <div id="kt_aside" class="aside aside-dark aside-hoverable" data-kt-drawer="true"
                data-kt-drawer-name="aside" data-kt-drawer-activate="{default: true, lg: false}"
                data-kt-drawer-overlay="true" data-kt-drawer-width="{default:'200px', '300px': '250px'}"
                data-kt-drawer-direction="start" data-kt-drawer-toggle="#kt_aside_mobile_toggle">
                <!--begin::Brand-->
                <div class="aside-logo flex-column-auto" id="kt_aside_logo">
                    <!--begin::Logo-->
                    <a href="">
                        <img alt="Logo" src="{{ asset('template/dist/assets/media/logos/logo.png') }}"
                            class="h-30px logo" />
                    </a>
                    <!--end::Logo-->

                </div>
                <!--end::Brand-->
                <!--begin::Aside menu-->

                @include('layouts.dashboard.partials.sidebar')

                <!--end::Aside menu-->
            </div>
            <!--end::Aside-->
            <!--begin::Wrapper-->
            <div class="wrapper d-flex flex-column flex-row-fluid" id="kt_wrapper">
                <!--begin::Header-->
                <div id="kt_header" style="" class="header align-items-stretch">
                    <!--begin::Container-->
                    <div class="container-fluid d-flex align-items-stretch justify-content-between">
                        <!--begin::Mobile logo-->
                        <div class="d-flex align-items-center flex-grow-1 flex-lg-grow-0">
                            <a href="index.html" class="d-lg-none">
                                <img alt="Logo" src="{{ asset('template/dist/assets/media/logos/logos.png') }}"
                                    class="h-30px" />
                            </a>
                        </div>
                        <!--end::Mobile logo-->
                        @include('layouts.dashboard.partials.navbar')
                    </div>
                    <!--end::Container-->
                </div>
                <!--end::Header-->

                <!--begin::Content-->
                <div class="content d-flex flex-column flex-column-fluid" id="kt_content">
                    @yield('content')
                </div>
                <!--end::Content-->

                <!--Start Footer-->
                @include('layouts.dashboard.partials.footer')
                <!--end footer-->
            </div>
            <!--end::Wrapper-->
        </div>
        <!--end::Page-->
    </div>
    <!--end::Root-->

    <!--begin::Javascript-->
    <!--begin::Global Javascript Bundle(used by all pages)-->
    <script src="{{ asset('template/dist/assets/plugins/global/plugins.bundle.js') }}"></script>
    <script src="{{ asset('template/dist/assets/js/scripts.bundle.js') }}"></script>
    <!--end::Global Javascript Bundle-->
    <!--begin::Page Custom Javascript(used by this page)-->
    <script src="{{ asset('template/dist/assets/js/custom/widgets.js') }}"></script>
    <script src="{{ asset('template/dist/assets/js/custom/apps/chat/chat.js') }}"></script>
    <script src="{{ asset('template/dist/assets/js/custom/modals/create-app.js') }}"></script>
    <script src="{{ asset('template/dist/assets/js/custom/modals/upgrade-plan.js') }}"></script>
    <!--end::Page Custom Javascript-->
    <!--end::Javascript-->

    {{-- Javascript Listing --}}
    <script src="{{ asset('template/dist/assets/plugins/custom/datatables/datatables.bundle.js') }}"></script>
    <script src="{{ asset('template/dist/assets/js/custom/apps/customers/list/export.js') }}"></script>
    <script src="{{ asset('template/dist/assets/js/custom/apps/customers/list/list.js') }}"></script>
    <script src="{{ asset('template/dist/assets/js/custom/apps/customers/add.js') }}"></script>
    <script src="{{ asset('template/dist/assets/js/custom/widgets.js') }}"></script>
    <script src="{{ asset('template/dist/assets/js/custom/apps/chat/chat.js') }}"></script>
    <script src="{{ asset('template/dist/assets/js/custom/modals/create-app.js') }}"></script>
    <script src="{{ asset('template/dist/assets/js/custom/modals/upgrade-plan.js') }}"></script>

    {{-- Javascript Notifikasi --}}
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const csrfToken = '{{ csrf_token() }}';

            function updateNotifBadges(total, otherCount, commentCount) {
                const bellBadge = document.getElementById('notifBellBadge');
                const subtitle = document.getElementById('notifHeaderSubtitle');
                const btnAllTop = document.getElementById('btnMarkAllNotifRead');
                const footerBar = document.getElementById('notifFooterBar');
                const tabOtherBadge = document.getElementById('notifTabOtherBadge');
                const tabCommentBadge = document.getElementById('notifTabCommentBadge');

                if (bellBadge) {
                    bellBadge.textContent = total > 99 ? '99+' : String(total);
                    bellBadge.classList.toggle('d-none', total <= 0);
                }
                if (subtitle) {
                    subtitle.textContent = total > 0
                        ? `${total} notifikasi belum dibaca`
                        : 'Semua notifikasi sudah dibaca';
                }
                if (btnAllTop) btnAllTop.classList.toggle('d-none', total <= 0);
                if (footerBar) footerBar.classList.toggle('d-none', total <= 0);

                if (tabOtherBadge) {
                    tabOtherBadge.textContent = String(otherCount);
                    tabOtherBadge.classList.toggle('d-none', otherCount <= 0);
                }
                if (tabCommentBadge) {
                    tabCommentBadge.textContent = String(commentCount);
                    tabCommentBadge.classList.toggle('d-none', commentCount <= 0);
                }
            }

            function markItemReadVisual(itemEl) {
                if (!itemEl) return;
                itemEl.classList.remove('notif-unread');
                itemEl.classList.add('notif-read');
                itemEl.style.background = '#ffffff';
                itemEl.style.borderLeft = 'none';
                itemEl.style.opacity = '0.78';
                const dot = itemEl.querySelector('.notif-unread-dot');
                if (dot) dot.remove();
                const btn = itemEl.querySelector('.btn-mark-notif-read');
                if (btn) btn.remove();
            }

            // 1. Klik link notifikasi -> otomatis tandai dibaca lalu buka halaman tujuan
            document.querySelectorAll('.notification-link').forEach(function(link) {
                link.addEventListener('click', async function(event) {
                    event.preventDefault();
                    const form = this.closest('.notification-form');
                    const url = this.getAttribute('href');
                    const itemEl = this.closest('.notif-item');

                    if (form && itemEl && itemEl.classList.contains('notif-unread')) {
                        try {
                            await fetch(form.action, {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-TOKEN': csrfToken,
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'Accept': 'application/json',
                                    'Content-Type': 'application/x-www-form-urlencoded',
                                },
                                body: new URLSearchParams(new FormData(form)).toString()
                            });
                        } catch (e) {}
                    }

                    if (url && url !== '#') {
                        window.location.href = url;
                    }
                });
            });

            // 2. Klik tombol centang (tandai sudah dibaca satu per satu tanpa pindah halaman)
            document.querySelectorAll('.btn-mark-notif-read').forEach(function(btn) {
                btn.addEventListener('click', async function(event) {
                    event.preventDefault();
                    event.stopPropagation();
                    const url = this.getAttribute('data-url');
                    const itemEl = this.closest('.notif-item');
                    this.disabled = true;

                    try {
                        const res = await fetch(url, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': csrfToken,
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json',
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: '_method=PATCH'
                        });
                        const data = await res.json();
                        if (data.success) {
                            markItemReadVisual(itemEl);
                            updateNotifBadges(data.unread_total, data.unread_other, data.unread_comment);
                            return;
                        }
                    } catch (e) {}
                    this.disabled = false;
                });
            });

            // 3. Klik tombol "Baca Semua" / "Tandai Semua Sudah Dibaca"
            async function handleMarkAllRead(btn) {
                const url = btn.getAttribute('data-url');
                btn.disabled = true;
                try {
                    const res = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        }
                    });
                    const data = await res.json();
                    if (data.success) {
                        document.querySelectorAll('.notif-item.notif-unread').forEach(markItemReadVisual);
                        updateNotifBadges(0, 0, 0);
                        return;
                    }
                } catch (e) {}
                btn.disabled = false;
            }

            const btnAllTop = document.getElementById('btnMarkAllNotifRead');
            if (btnAllTop) {
                btnAllTop.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    handleMarkAllRead(this);
                });
            }
            document.querySelectorAll('.btn-mark-all-notif-footer').forEach(function(btn) {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    handleMarkAllRead(this);
                });
            });
        });
    </script>

    {{-- JavaScript Dropzone --}}
    <script>
        let uploadedFiles = [];
        let existingFiles = [];

        @if (isset($ticket) && $ticket->attachments)
            @php
                $attachments = explode(',', str_replace(['[', ']', '"'], '', $ticket->attachments));
            @endphp
            @foreach ($attachments as $attachment)
                // Menggunakan Storage::url untuk mendapatkan path yang benar dari file di storage
                existingFiles.push('{{ Storage::url($attachment) }}');
            @endforeach
        @endif

        let removedFiles = [];

        document.addEventListener('DOMContentLoaded', function() {
            const preview = document.querySelector('.preview');
            existingFiles.forEach(filePath => {
                const container = document.createElement('div');
                container.classList.add('image-container');

                const img = document.createElement('img');
                img.src = filePath; // URL file di storage
                img.addEventListener('click', (event) => {
                    event.stopPropagation();
                    removeExistingFile(event, filePath);
                });

                const removeBtn = document.createElement('button');
                removeBtn.textContent = 'x';
                removeBtn.classList.add('remove-btn');
                removeBtn.addEventListener('click', (event) => {
                    event.stopPropagation();
                    removeExistingFile(event, filePath);
                });

                container.appendChild(img);
                container.appendChild(removeBtn);
                preview.appendChild(container);
            });
            updateExistingFileList(); // Update the list on page load
        });

        document.getElementById('attachments').addEventListener('change', function(event) {
            const fileList = Array.from(event.target.files);
            const preview = document.querySelector('.preview');
            const errorMessage = document.getElementById('error-message');
            const maxFiles = 5;

            if (existingFiles.length + uploadedFiles.length + fileList.length > maxFiles) {
                errorMessage.textContent = `Anda hanya dapat mengunggah hingga ${maxFiles} file/foto.`;
                return;
            }

            errorMessage.textContent = ''; // Clear any existing error message

            fileList.forEach(file => {
                if (!uploadedFiles.includes(file) && !existingFiles.includes(file.name)) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const container = document.createElement('div');
                        container.classList.add('image-container');

                        const img = document.createElement('img');
                        img.src = e.target.result;
                        img.addEventListener('click', (event) => {
                            event.stopPropagation();
                            container.remove();
                            uploadedFiles.splice(uploadedFiles.indexOf(file), 1);
                            updateFileList();
                        });

                        const removeBtn = document.createElement('button');
                        removeBtn.textContent = 'x';
                        removeBtn.classList.add('remove-btn');
                        removeBtn.addEventListener('click', (event) => {
                            event.stopPropagation();
                            container.remove();
                            uploadedFiles.splice(uploadedFiles.indexOf(file), 1);
                            updateFileList();
                        });

                        container.appendChild(img);
                        container.appendChild(removeBtn);
                        preview.appendChild(container);
                    };

                    if (file.type.startsWith('image/')) {
                        reader.readAsDataURL(file); // Read file as Data URL for image preview
                    }

                    uploadedFiles.push(file);
                    updateFileList(); // Update file list after adding each file
                }
            });
        });

        function uploadFile(event) {
            if (!event.target.closest('.image-container')) {
                document.getElementById('attachments').click();
            }
        }

        function updateFileList() {
            const dataTransfer = new DataTransfer();
            uploadedFiles.forEach(file => dataTransfer.items.add(file));
            document.getElementById('attachments').files = dataTransfer.files;
        }

        function updateExistingFileList() {
            // Update input value for remaining attachments
            document.getElementById('remaining_attachments').value = existingFiles.join(',');
        }

        function removeExistingFile(event, filePath) {
            event.stopPropagation();
            const imgElement = document.querySelector(`img[src="${filePath}"]`);
            if (imgElement && imgElement.parentElement) {
                // Filter out the removed file from existing files
                existingFiles = existingFiles.filter(file => file !== filePath);
                removedFiles.push(filePath.replace('{{ Storage::url('') }}', '')); // Remove Storage prefix

                imgElement.parentElement.remove();
                document.getElementById('removed_attachments').value = removedFiles.join(',');

                updateExistingFileList(); // Update remaining files list
            } else {
                console.error('File not found:', filePath);
            }
        }
    </script>


    {{-- DataTables --}}
    <script>
        $(document).ready(function() {
            // Ambil nilai lengthMenu dan halaman terakhir dari localStorage
            var selectedLength = localStorage.getItem('selectedLength') ||
                5; // Default ke 5 jika tidak ada nilai di localStorage
            var lastPage = localStorage.getItem('lastPage') ||
                0; // Default ke 0 jika tidak ada nilai di localStorage (halaman pertama)

            // Inisialisasi DataTable
            var table = $("#kt_datatable_example_1").DataTable({
                "language": {
                    "lengthMenu": "Show _MENU_",
                    "emptyTable": "Tidak ada data yang ditampilkan. Silakan gunakan filter untuk mencari data."
                },
                "dom": "<'row'" +
                    "<'col-sm-6 d-flex align-items-center justify-content-start'l>" +
                    "<'col-sm-6 d-flex align-items-center justify-content-end'f>" +
                    ">" +
                    "<'table-responsive'tr>" +
                    "<'row'" +
                    "<'col-sm-12 col-md-5 d-flex align-items-center justify-content-center justify-content-md-start'i>" +
                    "<'col-sm-12 col-md-7 d-flex align-items-center justify-content-center justify-content-md-end'p>" +
                    ">",
                "pageLength": parseInt(
                    selectedLength), // Atur panjang halaman sesuai dengan nilai yang tersimpan
                "lengthMenu": [5, 10, 25, 50, 100], // Pilihan jumlah data yang ditampilkan
                "order": [
                    [3, 'desc']
                ], // Urutkan berdasarkan prioritas
                "columnDefs": [{
                    "targets": 3, // Kolom prioritas
                    "orderData": [3],
                    "type": "num"
                }],
                "displayStart": parseInt(lastPage) *
                    selectedLength // Memulai dari halaman terakhir yang tersimpan
            });

            // Simpan nilai pageLength ke localStorage setiap kali berubah
            $('#kt_datatable_example_1').on('length.dt', function(e, settings, len) {
                localStorage.setItem('selectedLength', len);
            });

            // Simpan halaman terakhir yang diakses ke localStorage setiap kali pagination berubah
            $('#kt_datatable_example_1').on('page.dt', function() {
                var info = table.page.info();
                localStorage.setItem('lastPage', info.page);
            });

            // Custom search input
            $('#tableSearch').on('keyup', function() {
                table.search(this.value).draw(); // Pencarian otomatis saat mengetik
            });
        });
    </script>

    {{-- Modern Global Floating Toast Container & Engine --}}
    <div id="siakToastContainer" aria-live="polite" aria-atomic="true"></div>

    <script>
        (function() {
            const icons = {
                success: 'bi-check-circle-fill',
                error: 'bi-x-circle-fill',
                warning: 'bi-exclamation-triangle-fill',
                info: 'bi-info-circle-fill'
            };

            const defaultTitles = {
                success: 'Berhasil',
                error: 'Terjadi Kesalahan',
                warning: 'Perhatian',
                info: 'Informasi'
            };

            function escapeHtml(text) {
                const div = document.createElement('div');
                div.textContent = text;
                return div.innerHTML;
            }

            window.siakToast = function(type, message, title, duration) {
                if (!message) return;
                const container = document.getElementById('siakToastContainer');
                if (!container) return;

                const normalizedType = ['success', 'error', 'warning', 'info'].includes(type) ? type : 'info';
                const ms = typeof duration === 'number' ? duration : 4800;
                const toastTitle = title || defaultTitles[normalizedType];

                const toast = document.createElement('div');
                toast.className = `siak-toast siak-toast-${normalizedType}`;
                toast.setAttribute('role', 'alert');
                toast.innerHTML = `
                    <div class="siak-toast-body">
                        <div class="siak-toast-icon">
                            <i class="bi ${icons[normalizedType]}"></i>
                        </div>
                        <div class="siak-toast-content">
                            <div class="siak-toast-title">${escapeHtml(toastTitle)}</div>
                            <div class="siak-toast-message">${escapeHtml(String(message))}</div>
                        </div>
                        <button type="button" class="siak-toast-close" aria-label="Tutup">
                            <i class="bi bi-x-lg fs-7"></i>
                        </button>
                    </div>
                    <div class="siak-toast-progress">
                        <div class="siak-toast-progress-bar" style="animation-duration: ${ms}ms;"></div>
                    </div>
                `;

                container.appendChild(toast);

                let remaining = ms;
                let startTime = Date.now();
                let timerId = null;

                function removeToast() {
                    if (toast.classList.contains('hiding')) return;
                    toast.classList.remove('show');
                    toast.classList.add('hiding');
                    setTimeout(() => toast.remove(), 350);
                }

                function startTimer() {
                    startTime = Date.now();
                    timerId = setTimeout(removeToast, remaining);
                }

                toast.addEventListener('mouseenter', () => {
                    if (timerId) {
                        clearTimeout(timerId);
                        remaining -= (Date.now() - startTime);
                    }
                });

                toast.addEventListener('mouseleave', () => {
                    if (remaining > 0) startTimer();
                });

                toast.querySelector('.siak-toast-close').addEventListener('click', () => {
                    if (timerId) clearTimeout(timerId);
                    removeToast();
                });

                requestAnimationFrame(() => {
                    toast.classList.add('show');
                    startTimer();
                });
            };

            // Arahkan panggilan legacy toastr.* ke Modern SIAK Floating Toast
            window.toastr = {
                success: (msg, title) => window.siakToast('success', msg, title),
                error: (msg, title) => window.siakToast('error', msg, title),
                warning: (msg, title) => window.siakToast('warning', msg, title),
                info: (msg, title) => window.siakToast('info', msg, title),
                options: {}
            };

            window.siakConfirm = function(options) {
                const opts = Object.assign({
                    title: 'Konfirmasi',
                    text: 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
                    icon: 'question',
                    confirmText: 'Ya, Lanjutkan',
                    cancelText: 'Batal',
                    danger: false
                }, options || {});

                if (typeof Swal !== 'undefined') {
                    return Swal.fire({
                        title: opts.title,
                        text: opts.text,
                        icon: opts.icon,
                        showCancelButton: true,
                        confirmButtonText: opts.confirmText,
                        cancelButtonText: opts.cancelText,
                        reverseButtons: true,
                        customClass: opts.danger ? { confirmButton: 'btn btn-danger fw-bold px-6' } : {}
                    }).then(result => !!result.isConfirmed);
                }

                return Promise.resolve(window.confirm(opts.text));
            };

            document.addEventListener('DOMContentLoaded', function() {
                const flashes = [];
                @if (session('success'))
                    flashes.push({ type: 'success', message: @json(session('success')) });
                @endif
                @if (session('error'))
                    flashes.push({ type: 'error', message: @json(session('error')) });
                @endif
                @if (session('warning'))
                    flashes.push({ type: 'warning', message: @json(session('warning')) });
                @endif
                @if (session('info'))
                    flashes.push({ type: 'info', message: @json(session('info')) });
                @endif
                @if (session('status'))
                    @php
                        $statusMap = [
                            'profile-updated' => 'Profil Anda berhasil diperbarui.',
                            'password-updated' => 'Kata sandi Anda berhasil diperbarui.',
                            'verification-link-sent' => 'Tautan verifikasi baru telah dikirim ke email Anda.',
                        ];
                        $statusMsg = $statusMap[session('status')] ?? session('status');
                    @endphp
                    flashes.push({ type: 'success', message: @json($statusMsg) });
                @endif
                @if ($errors->any())
                    flashes.push({ type: 'error', title: 'Validasi Gagal', message: @json($errors->first()) });
                @endif

                if (flashes.length > 0) {
                    flashes.forEach(function(item, idx) {
                        setTimeout(() => window.siakToast(item.type, item.message, item.title), idx * 140);

                        // Sembunyikan inline alert duplikat jika pesan flash yang sama sudah dirender di halaman
                        document.querySelectorAll('#kt_content .alert').forEach(function(el) {
                            const text = (el.textContent || '').trim();
                            if (text && item.message && text.includes(String(item.message).trim())) {
                                el.style.display = 'none';
                            }
                        });
                    });
                }
            });
        })();
    </script>

    @php
        $hideFaqFloatingWidget = request()->routeIs('faq.chat.*')
            || request()->routeIs('helpdesk.chat.*')
            || !Auth::check()
            || !Auth::user()->canUseChatbot();
    @endphp
    @if(!$hideFaqFloatingWidget)
        @include('layouts.dashboard.partials.faq_floating_widget')
    @endif
    @yield('scripts')

</body>

</html>
