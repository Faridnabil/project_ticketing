@extends('layouts.dashboard.app')

@section('title')
    Profil Saya | SIAK Dukcapil
@endsection

@section('content')
    @php
        $userRole = $user->getRoleNames()->first() ?? 'Pengguna';
        $avatarUrl = asset($user->photo ? $user->photo : 'template/dist/assets/media/avatars/blank.png');
        $isEmailVerified = $user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail ? $user->hasVerifiedEmail() : true;
    @endphp

    <!--begin::Toolbar-->
    <div class="toolbar" id="kt_toolbar">
        <div id="kt_toolbar_container" class="container-fluid d-flex flex-stack">
            <div data-kt-place="true" data-kt-place-mode="prepend"
                data-kt-place-parent="{default: '#kt_content_container', 'lg': '#kt_toolbar_container'}"
                class="page-title d-flex align-items-center me-3 flex-wrap mb-5 mb-lg-0 lh-1">
                <h1 class="d-flex align-items-center text-dark fw-bolder my-1 fs-3">
                    Profil Saya
                    <span class="h-20px border-gray-200 border-start ms-3 mx-2"></span>
                    <small class="text-muted fs-7 fw-bold my-1 ms-1">Pengaturan Akun, Foto &amp; Keamanan</small>
                </h1>
            </div>
        </div>
    </div>
    <!--end::Toolbar-->

    <!--begin::Post-->
    <div class="post d-flex flex-column-fluid" id="kt_post">
        <div id="kt_content_container" class="container-fluid">
            <!--begin::Profile Hero Header Card-->
            <div class="card border-0 shadow-sm mb-6 overflow-hidden">
                <div style="height: 110px; background: linear-gradient(135deg, #002147 0%, #003566 60%, #0a4d8c 100%); position: relative;">
                    <div style="position:absolute; inset:0; background-image: radial-gradient(circle at 85% 30%, rgba(197,160,89,0.28), transparent 50%);"></div>
                </div>
                <div class="card-body pt-0 pb-6 px-8">
                    <div class="d-flex flex-wrap flex-sm-nowrap align-items-end gap-5" style="margin-top: -52px; position: relative; z-index: 2;">
                        <div class="position-relative">
                            <div class="symbol symbol-110px symbol-circle border border-4 border-white shadow">
                                <img id="profileHeroAvatar" src="{{ $avatarUrl }}" alt="{{ $user->name }}"
                                    style="object-fit: cover; background: #fff;">
                            </div>
                            <span class="position-absolute bottom-0 end-0 translate-middle-x bg-success border border-2 border-white rounded-circle"
                                style="width: 16px; height: 16px;" title="Aktif"></span>
                        </div>

                        <div class="flex-grow-1 pt-sm-12">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                                <div>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <h2 class="text-gray-900 fw-bolder fs-2 mb-0">{{ $user->name }}</h2>
                                        <span class="badge badge-light-primary fw-bolder fs-8 px-3 py-2">
                                            <i class="bi bi-shield-check me-1 text-primary"></i> {{ $userRole }}
                                        </span>
                                        @if ($isEmailVerified)
                                            <span class="badge badge-light-success fw-bold fs-8 px-3 py-2">
                                                <i class="bi bi-patch-check-fill me-1 text-success"></i> Terverifikasi
                                            </span>
                                        @else
                                            <span class="badge badge-light-warning fw-bold fs-8 px-3 py-2">
                                                <i class="bi bi-exclamation-circle-fill me-1 text-warning"></i> Belum Verifikasi
                                            </span>
                                        @endif
                                    </div>
                                    <div class="d-flex flex-wrap align-items-center gap-4 text-muted fw-semibold fs-7 mt-2">
                                        <span>
                                            <i class="bi bi-envelope-fill me-1 text-gray-500"></i> {{ $user->email }}
                                        </span>
                                        @if (!empty($user->no_hp))
                                            <span>
                                                <i class="bi bi-whatsapp me-1 text-success"></i> {{ $user->no_hp }}
                                            </span>
                                        @endif
                                        @if ($user->created_at)
                                            <span>
                                                <i class="bi bi-calendar3 me-1 text-gray-500"></i> Bergabung {{ $user->created_at->locale('id')->translatedFormat('d M Y') }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!--end::Profile Hero Header Card-->

            <!--begin::Main Content Grid-->
            <div class="row g-6">
                <!--begin::Left Column (Foto & Info Ringkas)-->
                <div class="col-lg-4">
                    <div class="card card-flush shadow-sm border-0 mb-6">
                        <div class="card-header border-bottom pt-5 pb-4">
                            <div class="card-title d-flex align-items-center gap-2">
                                <span class="symbol symbol-35px symbol-circle">
                                    <span class="symbol-label bg-light-warning text-warning">
                                        <i class="bi bi-camera-fill fs-5"></i>
                                    </span>
                                </span>
                                <div>
                                    <h3 class="fw-bolder text-dark fs-5 mb-0">Foto Profil</h3>
                                    <span class="text-muted fs-8">Perbarui foto tampilan akun Anda</span>
                                </div>
                            </div>
                        </div>
                        <div class="card-body pt-6">
                            @include('dashboard.profile.partials.update-profile-foto-form')
                        </div>
                    </div>

                    <div class="card card-flush shadow-sm border-0">
                        <div class="card-header border-bottom pt-5 pb-4">
                            <div class="card-title d-flex align-items-center gap-2">
                                <span class="symbol symbol-35px symbol-circle">
                                    <span class="symbol-label bg-light-info text-info">
                                        <i class="bi bi-info-circle-fill fs-5"></i>
                                    </span>
                                </span>
                                <h3 class="fw-bolder text-dark fs-5 mb-0">Ringkasan Akun</h3>
                            </div>
                        </div>
                        <div class="card-body pt-5">
                            <div class="d-flex justify-content-between align-items-center py-3 border-bottom border-dashed">
                                <span class="text-muted fs-7 fw-semibold">Hak Akses / Role</span>
                                <span class="fw-bolder text-gray-900 fs-7">{{ $userRole }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center py-3 border-bottom border-dashed">
                                <span class="text-muted fs-7 fw-semibold">Status Email</span>
                                @if ($isEmailVerified)
                                    <span class="badge badge-light-success fw-bold">Terverifikasi</span>
                                @else
                                    <span class="badge badge-light-warning fw-bold">Menunggu Verifikasi</span>
                                @endif
                            </div>
                            <div class="d-flex justify-content-between align-items-center py-3 border-bottom border-dashed">
                                <span class="text-muted fs-7 fw-semibold">No. WhatsApp</span>
                                <span class="fw-bold text-gray-800 fs-7">{{ $user->no_hp ?: 'Belum diisi' }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center pt-3">
                                <span class="text-muted fs-7 fw-semibold">Terakhir Diperbarui</span>
                                <span class="fw-semibold text-gray-700 fs-8">
                                    {{ $user->updated_at ? $user->updated_at->locale('id')->diffForHumans() : '-' }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                <!--end::Left Column-->

                <!--begin::Right Column (Informasi Profil & Ubah Password)-->
                <div class="col-lg-8">
                    <div class="card card-flush shadow-sm border-0 mb-6">
                        <div class="card-header border-bottom pt-5 pb-4">
                            <div class="card-title d-flex align-items-center gap-2">
                                <span class="symbol symbol-35px symbol-circle">
                                    <span class="symbol-label bg-light-primary text-primary">
                                        <i class="bi bi-person-lines-fill fs-5"></i>
                                    </span>
                                </span>
                                <div>
                                    <h3 class="fw-bolder text-dark fs-5 mb-0">Informasi Profil</h3>
                                    <span class="text-muted fs-8">Kelola nama, alamat email, dan nomor kontak Anda</span>
                                </div>
                            </div>
                        </div>
                        <div class="card-body pt-6">
                            @include('dashboard.profile.partials.update-profile-information-form')
                        </div>
                    </div>

                    <div class="card card-flush shadow-sm border-0">
                        <div class="card-header border-bottom pt-5 pb-4">
                            <div class="card-title d-flex align-items-center gap-2">
                                <span class="symbol symbol-35px symbol-circle">
                                    <span class="symbol-label bg-light-danger text-danger">
                                        <i class="bi bi-shield-lock-fill fs-5"></i>
                                    </span>
                                </span>
                                <div>
                                    <h3 class="fw-bolder text-dark fs-5 mb-0">Keamanan &amp; Ubah Password</h3>
                                    <span class="text-muted fs-8">Gunakan kata sandi yang kuat untuk menjaga keamanan akun Anda</span>
                                </div>
                            </div>
                        </div>
                        <div class="card-body pt-6">
                            @include('dashboard.profile.partials.update-password-form')
                        </div>
                    </div>
                </div>
                <!--end::Right Column-->
            </div>
            <!--end::Main Content Grid-->
        </div>
    </div>
    <!--end::Post-->
@endsection

@section('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Live preview foto profil saat user memilih file baru
            const photoInput = document.getElementById('profilePhotoInput');
            const photoPreview = document.getElementById('profilePhotoPreview');
            const heroAvatar = document.getElementById('profileHeroAvatar');

            if (photoInput) {
                photoInput.addEventListener('change', function(e) {
                    const file = e.target.files && e.target.files[0];
                    if (!file || !file.type.startsWith('image/')) return;
                    const reader = new FileReader();
                    reader.onload = function(ev) {
                        if (photoPreview) photoPreview.src = ev.target.result;
                        if (heroAvatar) heroAvatar.src = ev.target.result;
                    };
                    reader.readAsDataURL(file);
                });
            }

            // Toggle lihat/sembunyikan password
            document.querySelectorAll('.btn-toggle-password').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    const targetId = this.getAttribute('data-target');
                    const input = document.getElementById(targetId);
                    const icon = this.querySelector('i');
                    if (!input) return;
                    const isPassword = input.type === 'password';
                    input.type = isPassword ? 'text' : 'password';
                    if (icon) {
                        icon.className = isPassword ? 'bi bi-eye-slash fs-5' : 'bi bi-eye fs-5';
                    }
                });
            });
        });
    </script>
@endsection
