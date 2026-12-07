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

    .siak-brand-title {
        font-family: 'Poppins', sans-serif;
        font-size: 2.75rem;
        font-weight: 800;
        letter-spacing: -0.02em;
        line-height: 1.05;
        color: #ffffff;
        margin-bottom: 8px;
    }

    .siak-brand-sub {
        font-size: 0.78rem;
        font-weight: 600;
        letter-spacing: 0.22em;
        color: #c9a23f;
        line-height: 1.65;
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
                    <div class="siak-brand-title">SIAK</div>
                    <div class="siak-brand-sub">
                        DUKCAPIL<br>
                        KEMENDAGRI
                    </div>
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
