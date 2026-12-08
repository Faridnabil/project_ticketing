{{--
    Field FAQ bersama (Tambah / Ubah / Jadikan FAQ) — mengikuti kolom ChatBot-template.xlsx:
    ID (otomatis) | Modul | Kode Singkatan + Kategori | Pengguna Chatbot | Pertanyaan Utama | Variasi Pertanyaan | Jawaban Chatbot
    Parameter: $p (prefix id), $rows (tinggi textarea jawaban)
--}}
<div class="row g-4 mb-4">
    <div class="col-md-3">
        <label class="form-label fw-bold fs-7">ID FAQ:</label>
        <input type="text" id="{{ $p }}CodePreview" class="form-control form-control-solid fs-7 fw-bolder" value="Otomatis" readonly />
        <small class="text-muted fs-9 mt-1 d-block">Dibuat otomatis per modul.</small>
    </div>
    <div class="col-md-3">
        <label class="required form-label fw-bold fs-7">Modul:</label>
        <input type="text" id="{{ $p }}Module" name="module" class="form-control form-control-solid fs-7 text-uppercase" list="moduleOptions" placeholder="IKD / SIAK" maxlength="50" autocomplete="off" required />
        <small class="text-muted fs-9 mt-1 d-block">Setara nama sheet Excel.</small>
    </div>
    <div class="col-md-6">
        <label class="required form-label fw-bold fs-7">Kategori:</label>
        <select id="{{ $p }}CategoryCode" name="category_code" class="form-select form-select-solid fs-7" required>
            @foreach($categoryMap as $code => $label)
                <option value="{{ $code }}" data-name="{{ $label }}">{{ $code }} &mdash; {{ $label }}</option>
            @endforeach
        </select>
        <input type="hidden" id="{{ $p }}Category" name="category" value="" />
        <small class="text-muted fs-9 mt-1 d-block">Kode Singkatan &amp; Kategori sesuai template Excel.</small>
    </div>
</div>

<div class="mb-4">
    <label class="form-label fw-bold fs-7">Pengguna Chatbot:</label>
    <input type="text" id="{{ $p }}Audience" name="audience" class="form-control form-control-solid fs-7" value="{{ \App\Models\Faq::DEFAULT_AUDIENCE }}" placeholder="ADB/Pegawai Dukcapil" maxlength="100" />
</div>

<div class="mb-4">
    <label class="required form-label fw-bold fs-7">Pertanyaan Utama:</label>
    <input type="text" id="{{ $p }}Question" name="question" class="form-control form-control-solid fs-7" placeholder="Contoh: Bagaimana cara reset password SIAK?" required />
</div>

<div class="mb-4">
    <label class="form-label fw-bold fs-7">Variasi Pertanyaan:</label>
    <textarea id="{{ $p }}Variations" name="variations" rows="2" class="form-control form-control-solid fs-7" placeholder="lupa password SIAK; reset kata sandi; akun terkunci"></textarea>
    <small class="text-muted fs-9 mt-1 d-block">Pisahkan dengan titik koma (<code>;</code>) &mdash; dipakai chatbot untuk mengenali pertanyaan serupa.</small>
</div>

<div class="mb-4">
    <label class="required form-label fw-bold fs-7">Jawaban Chatbot:</label>
    <textarea id="{{ $p }}Answer" name="answer" rows="{{ $rows ?? 10 }}" class="form-control form-control-solid fs-7" style="line-height: 1.6; resize: vertical; min-height: 200px;" placeholder="Tuliskan jawaban / langkah solusi lengkap..." required></textarea>
</div>

<div class="mb-4">
    <label class="form-label fw-bold fs-7">Kata Kunci Tambahan (opsional):</label>
    <input type="text" id="{{ $p }}Keywords" name="keywords" class="form-control form-control-solid fs-7" placeholder="Contoh: login, password, reset, akun, siak" />
    <small class="text-muted fs-9 mt-1 d-block">Pisahkan dengan koma.</small>
</div>

<div class="mb-4">
    <label class="form-label fw-bold fs-7">
        <i class="bi bi-file-earmark-pdf-fill text-danger me-1"></i> Dokumen Pendukung PDF (opsional):
    </label>
    <input type="file" id="{{ $p }}DocumentPdf" name="document_pdf" accept="application/pdf,.pdf" class="form-control form-control-solid fs-7" />
    <small class="text-muted fs-9 mt-1 d-block">Unggah file panduan/dokumentasi berformat <code>.pdf</code> (maks. 10 MB). Akan tampil di jawaban chatbot agar dapat dibuka/diunduh pengguna.</small>
    <div id="{{ $p }}CurrentDocumentBox" class="d-none mt-2 p-3 rounded border border-danger border-opacity-25 bg-light-danger d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2 min-w-0">
            <i class="bi bi-file-earmark-pdf-fill text-danger fs-4"></i>
            <div class="min-w-0">
                <div class="fs-8 fw-bold text-dark text-truncate" id="{{ $p }}CurrentDocumentName">-</div>
                <a href="#" id="{{ $p }}CurrentDocumentLink" target="_blank" class="fs-9 fw-bold text-primary text-decoration-underline">
                    <i class="bi bi-box-arrow-up-right me-1"></i>Lihat PDF Saat Ini
                </a>
            </div>
        </div>
        <div class="form-check form-check-custom form-check-solid form-check-sm">
            <input class="form-check-input" type="checkbox" name="remove_document" value="1" id="{{ $p }}RemoveDocument" />
            <label class="form-check-label fs-8 fw-bold text-danger" for="{{ $p }}RemoveDocument">
                Hapus PDF saat ini
            </label>
        </div>
    </div>
</div>

