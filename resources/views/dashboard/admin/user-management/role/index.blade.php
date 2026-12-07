@extends('layouts.dashboard.app')

@section('title')
    Hak Akses | SIAK Dukcapil
@endsection

@section('content')
    <div class="toolbar" id="kt_toolbar">
        <div id="kt_toolbar_container" class="container-fluid d-flex flex-stack flex-wrap gap-2">
            <div data-kt-place="true" data-kt-place-mode="prepend"
                data-kt-place-parent="{default: '#kt_content_container', 'lg': '#kt_toolbar_container'}"
                class="page-title d-flex align-items-center me-3 flex-wrap mb-2 mb-lg-0 lh-1">
                <h1 class="d-flex align-items-center text-dark fw-bolder my-1 fs-3">
                    Hak Akses
                    <span class="h-20px border-gray-200 border-start ms-3 mx-2"></span>
                    <small class="text-muted fs-7 fw-bold my-1 ms-1">Master Data Peran &amp; Izin Akses</small>
                </h1>
            </div>
            <a href="{{ route('admin.role.create') }}" class="btn btn-sm btn-primary fw-bold px-4" style="background:#002147; border:none;">
                <i class="bi bi-plus-circle-fill text-warning me-1"></i> Tambah Hak Akses
            </a>
        </div>
    </div>

    <div class="post d-flex flex-column-fluid" id="kt_post">
        <div id="kt_content_container" class="container-fluid">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-3 border-0 shadow-sm mb-5" role="alert">
                    <i class="bi bi-check-circle-fill fs-3 text-success"></i>
                    <div class="fw-semibold fs-7">{{ session('success') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <div class="card card-flush shadow-sm border-0">
                <div class="card-header border-bottom py-5">
                    <div class="card-title d-flex align-items-center gap-3">
                        <span class="symbol symbol-38px symbol-circle">
                            <span class="symbol-label bg-light-primary text-primary">
                                <i class="bi bi-shield-lock-fill fs-4"></i>
                            </span>
                        </span>
                        <div>
                            <h3 class="fw-bolder text-dark fs-5 mb-0">Daftar Hak Akses / Peran</h3>
                            <span class="text-muted fs-8">Total {{ $roles->count() }} peran terdaftar</span>
                        </div>
                    </div>
                </div>
                <div class="card-body p-6">
                    <div class="table-responsive">
                        <table id="kt_datatable_example_1" class="table table-row-bordered align-middle gs-4 gy-3">
                            <thead>
                                <tr>
                                    <th class="w-50px text-center">No</th>
                                    <th class="min-w-200px">Nama Peran</th>
                                    <th class="min-w-175px text-center">Akses Chatbot</th>
                                    <th class="min-w-110px text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="fw-semibold text-gray-700 fs-7">
                                @foreach ($roles as $role)
                                    @php
                                        $rBadge = match ($role->name) {
                                            'Super Admin', 'Admin' => 'badge-light-primary text-primary',
                                            'Helpdesk' => 'badge-light-success text-success',
                                            'Koordinator' => 'badge-light-info text-info',
                                            'Pejabat' => 'badge-light-warning text-warning',
                                            default => 'badge-light-dark text-gray-800',
                                        };
                                        $chatbotEnabled = (bool) ($role->can_use_chatbot ?? true);
                                    @endphp
                                    <tr>
                                        <td class="text-center text-muted fw-bold">{{ $loop->iteration }}</td>
                                        <td>
                                            <span class="badge {{ $rBadge }} fw-bolder px-4 py-2 fs-8">
                                                <i class="bi bi-shield-check me-1"></i>{{ $role->name }}
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <div class="d-inline-flex align-items-center justify-content-center gap-3">
                                                <div class="form-check form-switch form-check-custom form-check-solid m-0">
                                                    <input class="form-check-input h-22px w-40px js-chatbot-toggle"
                                                           type="checkbox"
                                                           role="switch"
                                                           id="chatbotSwitch_{{ $role->id }}"
                                                           data-role-id="{{ $role->id }}"
                                                           data-url="{{ route('admin.role.toggleChatbot', $role->id) }}"
                                                           {{ $chatbotEnabled ? 'checked' : '' }}
                                                           style="cursor: pointer;" />
                                                </div>
                                                <span id="chatbotStatusBadge_{{ $role->id }}"
                                                      class="badge fw-bold fs-9 px-3 py-1 {{ $chatbotEnabled ? 'badge-light-success text-success' : 'badge-light-danger text-danger' }}"
                                                      style="min-width: 58px;">
                                                    {{ $chatbotEnabled ? 'ON' : 'OFF' }}
                                                </span>
                                            </div>
                                        </td>
                                        <td class="text-end">
                                            <div class="d-inline-flex align-items-center gap-1">
                                                @can('Edit Role')
                                                    <a href="{{ route('admin.role.edit', $role->id) }}"
                                                        class="btn btn-icon btn-sm btn-light-warning" style="width:32px;height:32px;border-radius:8px;" title="Edit">
                                                        <i class="bi bi-pencil-square fs-6"></i>
                                                    </a>
                                                @endcan
                                                @can('Delete Role')
                                                    <button type="button"
                                                        class="btn btn-icon btn-sm btn-light-danger" style="width:32px;height:32px;border-radius:8px;"
                                                        data-bs-toggle="modal" data-bs-target="#kt_modal_1{{ $role->id }}" title="Hapus">
                                                        <i class="bi bi-trash-fill fs-6"></i>
                                                    </button>
                                                @endcan
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @foreach ($roles as $role)
        <div class="modal fade" tabindex="-1" id="kt_modal_1{{ $role->id }}">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4 border-0 shadow">
                    <div class="modal-header bg-danger border-0">
                        <h5 class="modal-title text-white fw-bolder">
                            <i class="bi bi-trash-fill me-2"></i> Hapus Hak Akses
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-6">
                        <p class="fw-bold text-gray-800 fs-6 mb-3">Apakah Anda yakin ingin menghapus hak akses ini?</p>
                        <div class="p-4 bg-light rounded-3 border">
                            <div class="fw-bolder text-dark fs-5">{{ $role->name }}</div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light border-0">
                        <button type="button" class="btn btn-sm btn-light fw-bold" data-bs-dismiss="modal">Batal</button>
                        <form action="{{ route('admin.role.destroy', $role->id) }}" method="POST" class="d-inline">
                            @method('delete')
                            @csrf
                            <button class="btn btn-sm btn-danger fw-bold px-5" type="submit">Ya, Hapus</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

        document.querySelectorAll('.js-chatbot-toggle').forEach(function (toggleEl) {
            toggleEl.addEventListener('change', async function () {
                const roleId = this.dataset.roleId;
                const url = this.dataset.url;
                const desiredState = this.checked;
                const badgeEl = document.getElementById('chatbotStatusBadge_' + roleId);

                this.disabled = true;

                try {
                    const response = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({ can_use_chatbot: desiredState })
                    });

                    const data = await response.json();
                    if (!response.ok || !data.success) {
                        throw new Error(data.message || 'Gagal memperbarui status chatbot.');
                    }

                    const isOn = !!data.can_use_chatbot;
                    this.checked = isOn;

                    if (badgeEl) {
                        badgeEl.textContent = isOn ? 'ON' : 'OFF';
                        badgeEl.classList.remove('badge-light-success', 'text-success', 'badge-light-danger', 'text-danger');
                        if (isOn) {
                            badgeEl.classList.add('badge-light-success', 'text-success');
                        } else {
                            badgeEl.classList.add('badge-light-danger', 'text-danger');
                        }
                    }

                    if (typeof toastr !== 'undefined') {
                        toastr.success(data.message);
                    }
                } catch (err) {
                    this.checked = !desiredState;
                    if (typeof toastr !== 'undefined') {
                        toastr.error(err.message || 'Terjadi kesalahan saat menyimpan perubahan.');
                    } else {
                        alert(err.message || 'Terjadi kesalahan saat menyimpan perubahan.');
                    }
                } finally {
                    this.disabled = false;
                }
            });
        });
    });
</script>
@endsection
