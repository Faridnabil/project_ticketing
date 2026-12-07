<section>
    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    @if (session('status') === 'profile-updated')
        <div class="alert alert-success d-flex align-items-center gap-3 py-3 px-4 mb-5">
            <i class="bi bi-check-circle-fill fs-3 text-success"></i>
            <div class="fw-semibold fs-7">Informasi profil Anda berhasil diperbarui.</div>
        </div>
    @endif

    <form method="post" action="{{ route('profile.update') }}">
        @csrf
        @method('patch')

        <div class="row g-5">
            <div class="col-md-6">
                <label for="name" class="form-label fw-bolder text-gray-800 fs-7 required">Nama Lengkap</label>
                <div class="input-group input-group-solid">
                    <span class="input-group-text bg-light border-0">
                        <i class="bi bi-person text-gray-600"></i>
                    </span>
                    <input id="name" name="name" type="text"
                        class="form-control form-control-solid @error('name') is-invalid @enderror"
                        value="{{ old('name', $user->name) }}" required autofocus autocomplete="name"
                        placeholder="Masukkan nama lengkap">
                </div>
                @error('name')
                    <div class="text-danger fs-8 mt-1">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label for="email" class="form-label fw-bolder text-gray-800 fs-7 required">Alamat Email</label>
                <div class="input-group input-group-solid">
                    <span class="input-group-text bg-light border-0">
                        <i class="bi bi-envelope text-gray-600"></i>
                    </span>
                    <input id="email" name="email" type="email"
                        class="form-control form-control-solid @error('email') is-invalid @enderror"
                        value="{{ old('email', $user->email) }}" required autocomplete="username"
                        placeholder="nama@email.com">
                </div>
                @error('email')
                    <div class="text-danger fs-8 mt-1">{{ $message }}</div>
                @enderror

                @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && !$user->hasVerifiedEmail())
                    <div class="alert alert-warning py-2 px-3 mt-3 mb-0 fs-8">
                        Email Anda belum diverifikasi.
                        <button form="send-verification" class="btn btn-link btn-sm p-0 fw-bolder text-decoration-underline align-baseline">
                            Kirim ulang email verifikasi
                        </button>
                    </div>
                    @if (session('status') === 'verification-link-sent')
                        <div class="text-success fw-semibold fs-8 mt-2">
                            Tautan verifikasi baru telah dikirim ke alamat email Anda.
                        </div>
                    @endif
                @endif
            </div>

            <div class="col-12">
                <label for="no_hp" class="form-label fw-bolder text-gray-800 fs-7">
                    No. Telepon / WhatsApp
                    @if ($user->hasRole('Helpdesk'))
                        <span class="badge badge-light-success ms-2 fs-9">Kontak Standby Helpdesk</span>
                    @endif
                </label>
                <div class="input-group input-group-solid">
                    <span class="input-group-text bg-light border-0">
                        <i class="bi bi-whatsapp text-success"></i>
                    </span>
                    <input id="no_hp" name="no_hp" type="text"
                        class="form-control form-control-solid @error('no_hp') is-invalid @enderror"
                        value="{{ old('no_hp', $user->no_hp) }}"
                        placeholder="Contoh: 081234567890 atau +62 812-3456-7890" autocomplete="tel">
                </div>
                <div class="form-text text-muted fs-8 mt-1">
                    @if ($user->hasRole('Helpdesk'))
                        Digunakan sebagai kontak WhatsApp petugas Helpdesk standby saat pengguna membutuhkan bantuan langsung.
                    @else
                        Nomor telepon atau WhatsApp aktif untuk keperluan koordinasi layanan.
                    @endif
                </div>
                @error('no_hp')
                    <div class="text-danger fs-8 mt-1">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="d-flex justify-content-end pt-6 mt-6 border-top">
            <button type="submit" class="btn btn-primary fw-bold px-6" style="background: #002147; border: none;">
                <i class="bi bi-check-lg text-warning me-1"></i> Simpan Perubahan
            </button>
        </div>
    </form>
</section>
