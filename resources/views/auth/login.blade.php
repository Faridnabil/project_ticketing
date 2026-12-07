@extends('layouts.auth.app')

@section('title')
    Login | SIAK DUKCAPIL
@endsection

@push('auth_styles')
<style>
    .siak-login-backdrop {
        min-height: 100vh;
        background-color: #eef2f7;
        background-image:
            radial-gradient(#cbd5e1 1px, transparent 1px),
            radial-gradient(circle at 88% 82%, rgba(212, 175, 55, 0.14), transparent 42%);
        background-size: 22px 22px, 100% 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 24px;
    }

    .siak-login-card {
        width: 100%;
        max-width: 790px;
        background: #ffffff;
        border-radius: 18px;
        overflow: hidden;
        box-shadow: 0 24px 48px -12px rgba(15, 23, 42, 0.16);
        font-family: 'Poppins', sans-serif;
    }

    .siak-login-brand {
        background: radial-gradient(circle at 82% 28%, #06397a 0%, #00204a 52%, #001432 100%);
        color: #ffffff;
        padding: 36px 32px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-height: 410px;
    }

    .siak-instansi-pill {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        background: rgba(255, 255, 255, 0.06);
        border: 1px solid rgba(255, 255, 255, 0.13);
        border-radius: 999px;
        padding: 6px 14px 6px 7px;
        width: fit-content;
    }

    .siak-instansi-logo {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        background: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 3px;
        flex-shrink: 0;
    }

    .siak-instansi-logo img {
        width: 100%;
        height: 100%;
        object-fit: contain;
    }

    .siak-ticket-logo-wrap {
        position: relative;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 82px;
        height: 82px;
        margin-bottom: 14px;
    }

    .siak-ticket-logo-wrap::before {
        content: '';
        position: absolute;
        inset: 4px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(229, 190, 83, 0.28) 0%, rgba(56, 189, 248, 0.12) 48%, transparent 72%);
        filter: blur(8px);
        pointer-events: none;
    }

    .siak-ticket-logo-wrap svg {
        position: relative;
        z-index: 1;
        filter: drop-shadow(0 12px 20px rgba(0, 10, 28, 0.48));
    }

    .siak-brand-title {
        font-family: 'Poppins', sans-serif;
        font-size: 1.7rem;
        font-weight: 800;
        letter-spacing: -0.01em;
        line-height: 1.15;
        color: #ffffff;
        margin-bottom: 6px;
    }

    .siak-brand-sub {
        font-size: 0.7rem;
        font-weight: 600;
        letter-spacing: 0.18em;
        color: #c9a23f;
        line-height: 1.5;
        text-transform: uppercase;
    }

    .siak-brand-desc {
        font-size: 0.76rem;
        line-height: 1.55;
        color: rgba(226, 232, 240, 0.85);
        margin: 0;
    }

    .siak-login-form-panel {
        padding: 36px 40px 24px 40px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-height: 410px;
        background: #ffffff;
    }

    .siak-login-heading {
        font-family: 'Poppins', sans-serif;
        color: #002147;
        font-size: 1.5rem;
        font-weight: 800;
        letter-spacing: -0.015em;
        line-height: 1.15;
        margin-bottom: 4px;
    }

    .siak-login-sub {
        color: #8a99ad;
        font-size: 0.68rem;
        font-weight: 600;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    .siak-field-label {
        display: block;
        color: #8594a7;
        font-size: 0.66rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        margin-bottom: 6px;
    }

    .siak-input-group {
        position: relative;
        display: flex;
        align-items: center;
    }

    .siak-input-icon {
        position: absolute;
        left: 13px;
        color: #94a3b8;
        font-size: 0.92rem;
        pointer-events: none;
    }

    .siak-form-control {
        width: 100%;
        background-color: #f6f8fb !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 9px !important;
        padding: 10px 38px 10px 38px !important;
        font-size: 0.85rem !important;
        font-weight: 500;
        color: #1e293b !important;
        transition: border-color 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease;
    }

    .siak-form-control::placeholder {
        color: #94a3b8;
        font-weight: 400;
    }

    .siak-form-control:focus {
        background-color: #ffffff !important;
        border-color: #cbd5e1 !important;
        box-shadow: 0 0 0 2px rgba(0, 33, 71, 0.08) !important;
        outline: none !important;
    }

    .siak-toggle-pass {
        position: absolute;
        right: 12px;
        background: transparent;
        border: none;
        color: #94a3b8;
        cursor: pointer;
        padding: 4px;
        line-height: 1;
    }

    .siak-toggle-pass:hover {
        color: #002147;
    }

    .siak-submit-btn {
        width: 100%;
        background: #001d42;
        color: #ffffff;
        border: none;
        border-radius: 9px;
        padding: 12px 18px;
        font-size: 0.78rem;
        font-weight: 700;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        box-shadow: 0 6px 14px -4px rgba(0, 29, 66, 0.35);
        transition: background-color 0.2s ease, transform 0.15s ease;
        cursor: pointer;
    }

    .siak-submit-btn:hover {
        background: #002d62;
        transform: translateY(-1px);
    }

    @media (max-width: 767.98px) {
        .siak-login-brand {
            min-height: auto;
            padding: 28px 24px;
            gap: 24px;
        }
        .siak-login-form-panel {
            min-height: auto;
            padding: 28px 24px 20px 24px;
        }
    }
</style>
@endpush

@section('full_auth')
<div class="siak-login-backdrop">
    <div class="siak-login-card">
        <div class="row g-0">
            <!-- Panel Kiri: Identitas SIAK Dukcapil -->
            <div class="col-md-5 siak-login-brand">
                <div class="siak-instansi-pill">
                    <div class="siak-instansi-logo">
                        <img src="{{ asset('template/dist/assets/media/logos/logos.png') }}" alt="Logo Kemendagri">
                    </div>
                    <div style="font-size: 8.5px; line-height: 1.3; letter-spacing: 0.04em;">
                        <div class="fw-bolder text-white">DIREKTORAT JENDERAL KEPENDUDUKAN<br>DAN PENCATATAN SIPIL</div>
                        <div style="color: rgba(226, 232, 240, 0.72); font-size: 7.5px;">KEMENTERIAN DALAM NEGERI REPUBLIK INDONESIA</div>
                    </div>
                </div>

                <div class="my-4">
                    <div class="siak-ticket-logo-wrap" aria-hidden="true">
                        <svg width="82" height="82" viewBox="0 0 88 88" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <defs>
                                <linearGradient id="siakBackTicket" x1="12" y1="12" x2="72" y2="66" gradientUnits="userSpaceOnUse">
                                    <stop offset="0%" stop-color="#38bdf8" stop-opacity="0.45"/>
                                    <stop offset="100%" stop-color="#1e40af" stop-opacity="0.35"/>
                                </linearGradient>
                                <linearGradient id="siakFrontBody" x1="14" y1="22" x2="74" y2="68" gradientUnits="userSpaceOnUse">
                                    <stop offset="0%" stop-color="#ffffff"/>
                                    <stop offset="100%" stop-color="#dbeafe"/>
                                </linearGradient>
                                <linearGradient id="siakGoldStub" x1="14" y1="24" x2="36" y2="66" gradientUnits="userSpaceOnUse">
                                    <stop offset="0%" stop-color="#fde68a"/>
                                    <stop offset="50%" stop-color="#e5be53"/>
                                    <stop offset="100%" stop-color="#b4861e"/>
                                </linearGradient>
                                <linearGradient id="siakNavyCheck" x1="42" y1="36" x2="62" y2="56" gradientUnits="userSpaceOnUse">
                                    <stop offset="0%" stop-color="#0f3d7a"/>
                                    <stop offset="100%" stop-color="#001b3d"/>
                                </linearGradient>
                            </defs>

                            <!-- Tiket Lapisan Belakang (Efek 3D Miring) -->
                            <g transform="rotate(-11 44 44)">
                                <rect x="15" y="21" width="58" height="38" rx="9" fill="url(#siakBackTicket)" stroke="rgba(255,255,255,0.38)" stroke-width="1.4"/>
                            </g>

                            <!-- Tiket Lapisan Depan -->
                            <g transform="rotate(4 44 46)">
                                <!-- Badan Utama Tiket dengan Notch Samping -->
                                <path d="M14 31C14 27.6863 16.6863 25 20 25H68C71.3137 25 74 27.6863 74 31V39.2C70.9 39.75 68.6 42.35 68.6 45.5C68.6 48.65 70.9 51.25 74 51.8V60C74 63.3137 71.3137 66 68 66H20C16.6863 66 14 63.3137 14 60V51.8C17.1 51.25 19.4 48.65 19.4 45.5C19.4 42.35 17.1 39.75 14 39.2V31Z" fill="url(#siakFrontBody)"/>

                                <!-- Bagian Stub Kiri Berwarna Emas Metalik -->
                                <path d="M14 31C14 27.6863 16.6863 25 20 25H32V66H20C16.6863 66 14 63.3137 14 60V51.8C17.1 51.25 19.4 48.65 19.4 45.5C19.4 42.35 17.1 39.75 14 39.2V31Z" fill="url(#siakGoldStub)"/>

                                <!-- Garis Perforasi Pemisah Stub -->
                                <line x1="32" y1="29" x2="32" y2="62" stroke="#00204a" stroke-opacity="0.22" stroke-width="1.8" stroke-linecap="round" stroke-dasharray="3 3.5"/>

                                <!-- Lingkaran & Centang Layanan di Sisi Kanan Tiket -->
                                <circle cx="51" cy="45.5" r="11.5" fill="url(#siakNavyCheck)"/>
                                <path d="M46 45.8L49.4 49.2L56.5 41.8" stroke="#fde68a" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                            </g>
                        </svg>
                    </div>
                    <div class="siak-brand-title">SIAK TICKETING</div>
                    <div class="siak-brand-sub">HELPDESK &amp; LAYANAN TERPUSAT</div>
                </div>

                <p class="siak-brand-desc">
                    Sistem Informasi Administrasi Kependudukan terpusat untuk pelayanan publik yang terintegrasi dan akuntabel di seluruh Indonesia.
                </p>
            </div>

            <!-- Panel Kanan: Form Masuk Sistem -->
            <div class="col-md-7 siak-login-form-panel">
                <div>
                    <div class="mb-5">
                        <h2 class="siak-login-heading">MASUK SISTEM</h2>
                        <div class="siak-login-sub">
                            GUNAKAN KREDENSIAL RESMI ANDA
                        </div>
                    </div>

                    @if (session('message'))
                        <div class="alert alert-warning py-2 px-3 fs-8 mb-3">
                            {{ session('message') }}
                        </div>
                    @endif

                    @if (session('status'))
                        <div class="alert alert-success py-2 px-3 fs-8 mb-3">
                            {{ session('status') }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login') }}" novalidate="novalidate" id="kt_sign_in_form">
                        @csrf

                        <div class="mb-4">
                            <label for="email" class="siak-field-label">
                                Alamat Email
                            </label>
                            <div class="siak-input-group">
                                <i class="bi bi-envelope siak-input-icon"></i>
                                <input type="email"
                                       id="email"
                                       name="email"
                                       class="siak-form-control @error('email') is-invalid @enderror"
                                       value="{{ old('email') }}"
                                       placeholder="nama@kemendagri.go.id"
                                       required
                                       autofocus
                                       autocomplete="username" />
                            </div>
                            @error('email')
                                <div class="text-danger fs-8 mt-1 fw-semibold">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-5">
                            <label for="password" class="siak-field-label">
                                Kata Sandi
                            </label>
                            <div class="siak-input-group">
                                <i class="bi bi-lock siak-input-icon"></i>
                                <input type="password"
                                       id="password"
                                       name="password"
                                       class="siak-form-control @error('password') is-invalid @enderror"
                                       placeholder="••••••••"
                                       required
                                       autocomplete="current-password" />
                                <button type="button" id="toggleLoginPassword" class="siak-toggle-pass" title="Tampilkan / Sembunyikan Kata Sandi">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            @error('password')
                                <div class="text-danger fs-8 mt-1 fw-semibold">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="submit" class="siak-submit-btn">
                            <span>Masuk Sekarang</span>
                            <i class="bi bi-arrow-right"></i>
                        </button>
                    </form>
                </div>

                <div class="d-flex align-items-center justify-content-between pt-4 mt-5 border-top border-gray-100 fw-semibold" style="color: #94a3b8; font-size: 0.64rem; letter-spacing: 0.06em;">
                    <span>&copy; {{ date('Y') }} SIAK TEAM</span>
                    <span>VERSI 2.4.0</span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const toggleBtn = document.getElementById('toggleLoginPassword');
        const passInput = document.getElementById('password');
        if (toggleBtn && passInput) {
            toggleBtn.addEventListener('click', function() {
                const isPass = passInput.getAttribute('type') === 'password';
                passInput.setAttribute('type', isPass ? 'text' : 'password');
                this.innerHTML = isPass ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
            });
        }
    });
</script>
@endsection
