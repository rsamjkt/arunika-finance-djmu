<div>
    {{-- Header halaman --}}
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-0 fw-bold">
                <i class="bi bi-gear text-primary me-2"></i>Pengaturan Sistem
            </h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Pengaturan Sistem</li>
                </ol>
            </nav>
        </div>
        <div class="text-muted small fst-italic">
            <i class="bi bi-info-circle me-1"></i>Klik nilai untuk mengedit
        </div>
    </div>

    {{-- Flash message --}}
    @if (session()->has('success'))
        <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
            <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Settings per grup --}}
    @if ($settings && $settings->isNotEmpty())
        @foreach ($settings as $grup => $items)
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white border-bottom py-3 d-flex align-items-center gap-2">
                    <i class="bi bi-sliders text-primary"></i>
                    <h6 class="mb-0 fw-semibold text-capitalize">{{ $grup }}</h6>
                    <span class="badge bg-secondary ms-auto">{{ $items->count() }} parameter</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-sm mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3" style="width:200px">Key</th>
                                    <th style="width:260px">Keterangan</th>
                                    <th>Nilai</th>
                                    @can('sistem.setting')
                                        <th class="text-center pe-3" style="width:80px">Aksi</th>
                                    @endcan
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($items as $s)
                                    <tr wire:key="setting-{{ $s->key }}">
                                        <td class="ps-3">
                                            <code class="text-dark">{{ $s->key }}</code>
                                        </td>
                                        <td class="text-muted small">
                                            {{ $s->keterangan ?? '-' }}
                                        </td>
                                        <td>
                                            @if ($editKey === $s->key)
                                                {{-- Inline edit form --}}
                                                <div class="d-flex align-items-center gap-2">
                                                    <input
                                                        type="text"
                                                        class="form-control form-control-sm"
                                                        wire:model="editValue"
                                                        wire:keydown.enter="save"
                                                        wire:keydown.escape="cancelEdit"
                                                        placeholder="{{ $editLabel }}"
                                                        autofocus
                                                        style="max-width:320px"
                                                    />
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-success"
                                                        wire:click="save"
                                                        title="Simpan"
                                                    >
                                                        <i class="bi bi-check-lg"></i>
                                                    </button>
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-outline-secondary"
                                                        wire:click="cancelEdit"
                                                        title="Batal"
                                                    >
                                                        <i class="bi bi-x-lg"></i>
                                                    </button>
                                                </div>
                                            @else
                                                {{-- Tampil nilai --}}
                                                <span class="font-monospace">
                                                    {{ $s->value ?? '<em class="text-muted">kosong</em>' }}
                                                </span>
                                            @endif
                                        </td>
                                        @can('sistem.setting')
                                            <td class="text-center pe-3">
                                                @if ($editKey !== $s->key)
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-outline-secondary"
                                                        wire:click="startEdit('{{ $s->key }}')"
                                                        title="Edit nilai"
                                                    >
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                @endif
                                            </td>
                                        @endcan
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endforeach
    @else
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5 text-muted">
                <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                Belum ada parameter sistem yang terdaftar.
            </div>
        </div>
    @endif
</div>
