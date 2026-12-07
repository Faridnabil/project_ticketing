<section>
    @php
        $previewPhotoUrl = asset($user->photo ? $user->photo : 'template/dist/assets/media/avatars/blank.png');
    @endphp

    @if (session('data') === 'photo')
        <div class="alert alert-success d-flex align-items-center gap-2 py-2 px-3 mb-4 fs-8">
            <i class="bi bi-check-circle-fill text-success fs-5"></i>
            <span class="fw-semibold">Foto profil berhasil diperbarui.</span>
        </div>
    @endif

    <form action="{{ route('profile.update_foto', $user->id) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('patch')

        <div class="d-flex flex-column align-items-center text-center">
            <div class="position-relative mb-4">
                <img id="profilePhotoPreview" src="{{ $previewPhotoUrl }}" alt="{{ $user->name }}"
                    class="rounded-circle shadow-sm"
                    style="width: 150px; height: 150px; object-fit: cover; border: 4px solid #f1f5f9;">
            </div>

            <div class="w-100 text-start mb-4">
                <label for="profilePhotoInput" class="form-label fw-bold text-gray-800 fs-7">Pilih Foto Baru</label>
                <input type="file" id="profilePhotoInput" name="photo" accept="image/jpeg,image/png,image/jpg,image/gif"
                    class="form-control form-control-sm form-control-solid @error('photo') is-invalid @enderror">
                <input type="hidden" name="pathFile" value="{{ $user->photo }}">
                <div class="form-text text-muted fs-8 mt-1">Format didukung: JPG, PNG, GIF.</div>
                @error('photo')
                    <div class="text-danger fs-8 mt-1">{{ $message }}</div>
                @enderror
            </div>

            <button type="submit" class="btn btn-primary btn-sm fw-bold w-100 py-3" style="background: #002147; border: none;">
                <i class="bi bi-upload text-warning me-1"></i> Unggah Foto Profil
            </button>
        </div>
    </form>
</section>
