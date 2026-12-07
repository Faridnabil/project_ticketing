<section>
    @if (session('status') === 'password-updated')
        <div class="alert alert-success d-flex align-items-center gap-3 py-3 px-4 mb-5">
            <i class="bi bi-shield-check fs-3 text-success"></i>
            <div class="fw-semibold fs-7">Password Anda berhasil diperbarui.</div>
        </div>
    @endif

    <form method="post" action="{{ route('password.update') }}">
        @csrf
        @method('put')

        <div class="row g-5">
            <div class="col-12">
                <label for="current_password" class="form-label fw-bolder text-gray-800 fs-7 required">Password Saat Ini</label>
                <div class="input-group input-group-solid">
                    <span class="input-group-text bg-light border-0">
                        <i class="bi bi-lock text-gray-600"></i>
                    </span>
                    <input type="password" id="current_password" name="current_password"
                        class="form-control form-control-solid"
                        placeholder="Masukkan password saat ini" autocomplete="current-password">
                    <button type="button" class="btn btn-light border-0 btn-toggle-password" data-target="current_password" title="Lihat/Sembunyikan">
                        <i class="bi bi-eye fs-5"></i>
                    </button>
                </div>
                @if ($errors->updatePassword->get('current_password'))
                    <div class="text-danger fs-8 mt-1">{{ $errors->updatePassword->first('current_password') }}</div>
                @endif
            </div>

            <div class="col-md-6">
                <label for="password" class="form-label fw-bolder text-gray-800 fs-7 required">Password Baru</label>
                <div class="input-group input-group-solid">
                    <span class="input-group-text bg-light border-0">
                        <i class="bi bi-key text-gray-600"></i>
                    </span>
                    <input type="password" id="password" name="password"
                        class="form-control form-control-solid"
                        placeholder="Minimal 8 karakter" autocomplete="new-password">
                    <button type="button" class="btn btn-light border-0 btn-toggle-password" data-target="password" title="Lihat/Sembunyikan">
                        <i class="bi bi-eye fs-5"></i>
                    </button>
                </div>
                @if ($errors->updatePassword->get('password'))
                    <div class="text-danger fs-8 mt-1">{{ $errors->updatePassword->first('password') }}</div>
                @endif
            </div>

            <div class="col-md-6">
                <label for="password_confirmation" class="form-label fw-bolder text-gray-800 fs-7 required">Konfirmasi Password Baru</label>
                <div class="input-group input-group-solid">
                    <span class="input-group-text bg-light border-0">
                        <i class="bi bi-key-fill text-gray-600"></i>
                    </span>
                    <input type="password" id="password_confirmation" name="password_confirmation"
                        class="form-control form-control-solid"
                        placeholder="Ulangi password baru" autocomplete="new-password">
                    <button type="button" class="btn btn-light border-0 btn-toggle-password" data-target="password_confirmation" title="Lihat/Sembunyikan">
                        <i class="bi bi-eye fs-5"></i>
                    </button>
                </div>
                @if ($errors->updatePassword->get('password_confirmation'))
                    <div class="text-danger fs-8 mt-1">{{ $errors->updatePassword->first('password_confirmation') }}</div>
                @endif
            </div>
        </div>

        <div class="d-flex justify-content-end pt-6 mt-6 border-top">
            <button type="submit" class="btn btn-primary fw-bold px-6" style="background: #002147; border: none;">
                <i class="bi bi-shield-check text-warning me-1"></i> Perbarui Password
            </button>
        </div>
    </form>
</section>
