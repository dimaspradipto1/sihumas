@extends('layouts.dashboard.template')

@section('content')
    <div class="py-4">
        <nav aria-label="breadcrumb" class="d-none d-md-inline-block">
            <ol class="breadcrumb breadcrumb-dark breadcrumb-transparent">
                <li class="breadcrumb-item">
                    <a href="#">
                        <svg class="icon icon-xxs" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6">
                            </path>
                        </svg>
                    </a>
                </li>
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item active text-capitalize" aria-current="page">data pelaporan kegiatan

                </li>
            </ol>
        </nav>
        <div class="d-flex justify-content-between w-100 flex-wrap">
            <div class="mb-3 mb-lg-0">
                <h1 class="h4 text-capitalize">form edit pelaporan kegiatan</h1>
                <div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12 mb-4">
                @if ($publikasi->status_validasi === 'perlu_revisi' || $publikasi->status_validasi === 'ditolak')
                    <div class="alert alert-danger d-flex align-items-center shadow-sm mb-4" role="alert">
                        <i class="fa-solid fa-triangle-exclamation fa-2x me-3 text-danger"></i>
                        <div>
                            <h6 class="alert-heading fw-bold mb-1">{{ $publikasi->status_validasi === 'ditolak' ? 'Catatan Penolakan dari Super Admin:' : 'Catatan Revisi dari Super Admin:' }}</h6>
                            <p class="mb-0 text-danger fw-semibold">
                                {{ $publikasi->catatan_validasi ?? 'Mohon periksa dan perbaiki kelengkapan dokumentasi atau rilis laporan kegiatan Anda.' }}
                            </p>
                        </div>
                    </div>
                @elseif ($publikasi->status_validasi === 'menunggu_validasi')
                    <div class="alert alert-warning d-flex align-items-center shadow-sm mb-4" role="alert">
                        <i class="fa-solid fa-clock fa-2x me-3 text-warning"></i>
                        <div>
                            <h6 class="alert-heading fw-bold mb-1">Status: Menunggu Validasi Admin</h6>
                            <p class="mb-0">Laporan kegiatan ini sedang dalam antrean validasi oleh Super Admin.</p>
                        </div>
                    </div>
                @elseif ($publikasi->status_validasi === 'disetujui')
                    <div class="alert alert-success d-flex align-items-center shadow-sm mb-4" role="alert">
                        <i class="fa-solid fa-circle-check fa-2x me-3 text-success"></i>
                        <div>
                            <h6 class="alert-heading fw-bold mb-1">Status: Laporan Telah Tervalidasi &amp; Disetujui</h6>
                            <p class="mb-0">Laporan kegiatan ini telah disetujui oleh Super Admin.</p>
                        </div>
                    </div>
                @endif

                <div class="card border-0 shadow components-section">
                    <form action="{{ route('publikasi.update', $publikasi) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <div class="card-body">

                            <div class="row mb-4">
                                <div class="col-12">
                                    <!-- Tahun Akademik (Otomatis Aktif) -->
                                    <div class="mb-4">
                                        @php
                                            $activeTahun = $publikasi->tahunAkademik ?? \App\Models\TahunAkademik::getActive();
                                        @endphp
                                        <label for="tahun_akademik_display" class="form-label text-uppercase fw-bold d-flex justify-content-between align-items-center">
                                            <span><i class="fa-solid fa-calendar-check me-1 text-primary"></i> Tahun Akademik</span>
                                            <span class="badge bg-success text-white"><i class="fa-solid fa-check me-1"></i> Terpilih Otomatis (Aktif)</span>
                                        </label>
                                        <input type="text" id="tahun_akademik_display" class="form-control bg-light text-dark fw-bold"
                                            value="{{ $activeTahun?->tahun_akademik ?? '-' }}" readonly>
                                        <input type="hidden" name="tahun_akademik_id" value="{{ $activeTahun?->id ?? '' }}">
                                        <small class="text-muted"><i class="fa-solid fa-circle-info me-1"></i> Tahun akademik terinput otomatis dari tahun akademik yang berstatus aktif di sistem.</small>
                                    </div>

                                    <!-- Jenis Pengajuan -->
                                    <div class="mb-4">
                                        <label for="nama_kegiatan" class="text-uppercase">Jenis Pengajuan</label>
                                        <textarea name="nama_kegiatan" class="form-control" id="nama_kegiatan" readonly>{{ old('nama_kegiatan') ?? ($pengajuan?->nama_kegiatan ?? '') }}</textarea>
                                    </div>

                                    <div class="row mb-4">
                                        <div class="col-md-6">

                                            <div class="mb-4 mb-md-0">
                                                <label for="tgl_awal" class="text-uppercase">Tanggal Awal</label>
                                                <input type="date" name="tgl_awal"
                                                    value="{{ old('tgl_awal') ?? ($pengajuan?->tgl_awal ?? '') }}"
                                                    class="form-control" id="tgl_awal" readonly>
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="mb-4 mb-md-0">
                                                <label for="tgl_akhir" class="text-uppercase">Tanggal Akhir</label>
                                                <input type="date" name="tgl_akhir"
                                                    value="{{ old('tgl_akhir') ?? (old('tgl_selesai') ?? ($pengajuan?->tgl_selesai ?? '')) }}"
                                                    class="form-control" id="tgl_akhir" readonly>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- <div class="row mb-4">
                                        <div class="col-md-6">
                                            <div class="mb-4 mb-md-0">
                                                <label for="tgl_awal" class="text-uppercase">Tanggal Awal</label>
                                                <input type="date" name="tgl_awal"
                                                    value="{{ old('tgl_awal') ?? (isset($pengajuan->tgl_awal) ? \Carbon\Carbon::parse($pengajuan->tgl_awal)->format('Y-m-d') : '') }}"
                                                    class="form-control" id="tgl_awal" readonly>
                                            </div>
                                        </div>
                                    
                                        <div class="col-md-6">
                                            <div class="mb-4 mb-md-0">
                                                <label for="tgl_akhir" class="text-uppercase">Tanggal Akhir</label>
                                                <input type="date" name="tgl_akhir"
                                                    value="{{ old('tgl_selesai') ?? (isset($pengajuan->tgl_selesai) ? \Carbon\Carbon::parse($pengajuan->tgl_selesai)->format('Y-m-d') : '') }}"
                                                    class="form-control" id="tgl_akhir" readonly>
                                            </div>
                                        </div>
                                    </div> --}}
                                    

                                    @php
                                        $jenisPengajuan = $pengajuan?->nama_kegiatan ?? '';
                                        $isPublikasiOnly = ($jenisPengajuan === 'Publikasi');
                                        $isDesainDanPublikasi = ($jenisPengajuan === 'Desain dan Publikasi');
                                        $isDesainOnly = ($jenisPengajuan === 'Desain');
                                        $isDokumentasiOnly = ($jenisPengajuan === 'Dokumentasi');

                                        $showLaporan = Auth::user()->is_admin || $isPublikasiOnly || $isDesainDanPublikasi;
                                        $showLinkPublikasi = Auth::user()->is_admin || $isPublikasiOnly || $isDesainDanPublikasi;

                                        $showLinkDokumentasi = Auth::user()->is_admin
                                            ? ((!$isDesainOnly && !$isDesainDanPublikasi) || !empty($publikasi->link_dokumentasi))
                                            : ($pengajuan ? $pengajuan->isUserAssignedAs('dokumentasi', Auth::user()) : true);

                                        $showLinkDesain = Auth::user()->is_admin
                                            ? ((!$isDokumentasiOnly && !$isPublikasiOnly) || !empty($pengajuan?->link_desain))
                                            : ($pengajuan && !$isPublikasiOnly && !$isDokumentasiOnly ? $pengajuan->isUserAssignedAs('desain', Auth::user()) : false);

                                        if (!Auth::user()->is_admin && !$isPublikasiOnly && !$isDesainDanPublikasi && !$showLinkDokumentasi && !$showLinkDesain) {
                                            $showLinkDokumentasi = true;
                                            $showLinkDesain = true;
                                        }
                                    @endphp

                                    @if ($showLaporan)
                                    <!-- Laporan Kegiatan / Rilis Berita -->
                                    <div class="mb-4">
                                        <label for="upload_laporan" class="form-label text-uppercase fw-bold">
                                            <i class="fa-solid fa-file-lines me-1 text-primary"></i> {{ ($isPublikasiOnly || $isDesainDanPublikasi) ? 'Narasi / Rilis Berita Publikasi' : 'Laporan Kegiatan / Ringkasan Liputan' }}
                                        </label>
                                        <textarea name="upload_laporan" class="form-control" id="upload_laporan" rows="6"
                                            placeholder="{{ ($isPublikasiOnly || $isDesainDanPublikasi) ? 'Tuliskan narasi berita, caption publikasi, atau rilis yang ditayangkan...' : 'Tuliskan ringkasan hasil kegiatan, rilis berita, atau laporan peliputan...' }}">{{ old('upload_laporan') ?? ($publikasi->upload_laporan ?? ($pengajuan->upload_laporan ?? '')) }}</textarea>
                                        <small class="text-muted"><i class="fa-solid fa-circle-info me-1"></i> Format teks didukung, sistem akan otomatis membersihkan tag HTML agar data tersimpan rapi.</small>
                                    </div>
                                    @endif

                                    @php
                                        $savedPicSnapshot = $publikasi->laporanPublikasi?->pic_petugas_snapshot;
                                        $picReportEntries = is_array($savedPicSnapshot)
                                            ? $savedPicSnapshot
                                            : ($pengajuan?->pic_petugas ?? []);

                                        if (!is_array($picReportEntries)) {
                                            $decodedPicEntries = json_decode((string) $picReportEntries, true);
                                            $picReportEntries = is_array($decodedPicEntries) ? $decodedPicEntries : [];
                                        }

                                        if (empty($picReportEntries) && !empty($pengajuan?->petugas_ditugaskan)) {
                                            $legacyPicNames = preg_split('/[,;\r\n]+/', $pengajuan->petugas_ditugaskan);
                                            $picReportEntries = array_map(
                                                fn ($name) => ['nama' => trim($name), 'peran' => '', 'links' => []],
                                                array_filter($legacyPicNames, fn ($name) => trim($name) !== '')
                                            );
                                        }
                                    @endphp
                                    <div class="mb-4">
                                        <label class="form-label text-uppercase fw-bold">
                                            <i class="fa-solid fa-link me-1 text-primary"></i> Link Pelaporan per PIC
                                        </label>
                                        <small class="text-muted d-block mb-2">Masukkan satu atau lebih tautan di bawah nama PIC yang bertanggung jawab. Nomor WhatsApp dan catatan tugas tidak disimpan bersama tautan.</small>

                                        @unless($publikasi->laporanPublikasi?->pic_petugas_snapshot_source === 'first_submission')
                                            <div class="alert alert-warning py-2 px-3 small">
                                                Snapshot PIC historis belum tersedia. Daftar PIC saat ini akan digunakan saat tautan per PIC disimpan.
                                            </div>
                                        @endunless

                                        @forelse($picReportEntries as $picIndex => $picEntry)
                                            @php
                                                $picEntry = is_array($picEntry) ? $picEntry : ['nama' => (string) $picEntry];
                                                $picName = trim((string) ($picEntry['nama'] ?? $picEntry['name'] ?? 'PIC'));
                                                $picRole = strtolower(trim((string) ($picEntry['peran'] ?? $picEntry['role'] ?? '')));
                                                $picRoleLabels = [
                                                    'desain' => 'PIC Desain',
                                                    'dokumentasi' => 'PIC Dokumentasi',
                                                    'publikasi' => 'PIC Publikasi',
                                                    'general' => 'PIC General',
                                                ];
                                                $picRoleLabel = $picRoleLabels[$picRole] ?? ($picRole !== '' ? 'PIC ' . ucwords(str_replace(['_', '-'], ' ', $picRole)) : 'PIC');
                                                $picLinks = old('pic_laporan_links.' . $picIndex, $picEntry['links'] ?? []);
                                                if (!is_array($picLinks) || empty($picLinks)) {
                                                    $picLinks = [''];
                                                }
                                                $picLinkContainerId = 'picReportLinks' . $picIndex;
                                            @endphp
                                            <div class="card border mb-3">
                                                <div class="card-header py-2 bg-light">
                                                    <strong>{{ $picName }}</strong>
                                                    <span class="badge bg-secondary ms-1">{{ $picRoleLabel }}</span>
                                                </div>
                                                <div class="card-body py-2">
                                                    <div id="{{ $picLinkContainerId }}" class="pic-report-link-container">
                                                        @foreach($picLinks as $picLink)
                                                            <div class="input-group mb-2 pic-report-link-row">
                                                                <span class="input-group-text bg-white text-primary"><i class="fa-solid fa-link"></i></span>
                                                                <input type="url" name="pic_laporan_links[{{ $picIndex }}][]" class="form-control"
                                                                    value="{{ $picLink }}" placeholder="https://...">
                                                                <button type="button" class="btn btn-outline-danger btn-remove-pic-report-link"
                                                                    title="Hapus tautan" {{ count($picLinks) <= 1 ? 'style=display:none;' : '' }}>
                                                                    <i class="fa-solid fa-trash-can"></i>
                                                                </button>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                    <button type="button" class="btn btn-sm btn-outline-primary btn-add-pic-report-link"
                                                        data-target="{{ $picLinkContainerId }}" data-index="{{ $picIndex }}">
                                                        <i class="fa-solid fa-circle-plus me-1"></i> Tambah tautan
                                                    </button>
                                                </div>
                                            </div>
                                        @empty
                                            <div class="alert alert-light border small mb-0">Belum ada PIC yang ditugaskan untuk kegiatan ini.</div>
                                        @endforelse
                                    </div>

                                    @if ($showLinkDokumentasi)
                                    <!-- Link Dokumentasi -->
                                    <div class="mb-4">
                                        <label for="link_dokumentasi" class="form-label text-uppercase fw-bold">
                                            <i class="fa-solid fa-folder-open me-1 text-primary"></i> Link Dokumentasi Umum
                                        </label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-white text-primary">
                                                <i class="fa-solid fa-link"></i>
                                            </span>
                                            <input type="url" name="link_dokumentasi" class="form-control" id="link_dokumentasi"
                                                value="{{ old('link_dokumentasi') ?? ($publikasi->link_dokumentasi ?? ($pengajuan->link_dokumentasi ?? '')) }}"
                                                placeholder="https://drive.google.com/drive/folders/...">
                                            @if (!empty($publikasi->link_dokumentasi))
                                                <a href="{{ $publikasi->link_dokumentasi }}" target="_blank" class="btn btn-outline-primary d-inline-flex align-items-center">
                                                    <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Buka Link
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                    @endif

                                    @if ($showLinkDesain)
                                    <!-- Keterangan / Informasi Desain untuk Pengusul -->
                                    <div class="mb-4">
                                        <label for="keterangan_desain" class="form-label text-uppercase fw-bold d-flex justify-content-between align-items-center">
                                            <span><i class="fa-solid fa-comment-dots me-1 text-primary"></i> Keterangan / Informasi Desain</span>
                                            <span class="badge bg-secondary text-white fw-normal">Opsional</span>
                                        </label>
                                        <textarea name="keterangan_desain" id="keterangan_desain" class="form-control" rows="2"
                                            placeholder="Contoh: Berikut untuk link desain kegiatan ini / terkait desain estimasi selesai dalam 1 jam...">{{ old('keterangan_desain', $pengajuan?->alasan_ditolak ?? '') }}</textarea>
                                        <small class="text-muted d-block mt-1">
                                            <i class="fa-solid fa-circle-info me-1"></i> Keterangan ini dapat diisi oleh PIC Humas maupun Admin untuk menginformasikan status/link desain kepada pengusul di tabel Pengajuan Kegiatan.
                                        </small>
                                    </div>

                                    <!-- Link GDrive Desain atau Flayer (Opsional) -->
                                    @php
                                        $existingDesainLink = $pengajuan?->link_desain ?? '';
                                        if (empty($existingDesainLink) && !empty($publikasi->dokumentasi_files_array)) {
                                            $firstItem = $publikasi->dokumentasi_files_array[0] ?? '';
                                            if (is_string($firstItem) && filter_var($firstItem, FILTER_VALIDATE_URL)) {
                                                $existingDesainLink = $firstItem;
                                            } elseif (is_array($firstItem) && !empty($firstItem['url'])) {
                                                $existingDesainLink = $firstItem['url'];
                                            }
                                        }
                                    @endphp
                                    <div class="mb-4">
                                        <label for="link_gdrive_desain" class="form-label text-uppercase fw-bold d-flex justify-content-between align-items-center">
                                            <span><i class="fa-brands fa-google-drive me-1 text-info"></i> Link GDrive (Desain atau Flayer)</span>
                                            <span class="badge bg-secondary text-white fw-normal">Opsional</span>
                                        </label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-white text-info">
                                                <i class="fa-solid fa-link"></i>
                                            </span>
                                            <input type="url" name="link_desain" id="link_gdrive_desain" class="form-control"
                                                value="{{ old('link_desain', $existingDesainLink) }}"
                                                placeholder="https://drive.google.com/drive/folders/...">
                                            @if (!empty($existingDesainLink))
                                                <a href="{{ $existingDesainLink }}" target="_blank" class="btn btn-outline-info d-inline-flex align-items-center">
                                                    <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Buka Link
                                                </a>
                                            @endif
                                        </div>
                                        <small class="text-muted d-block mt-1">
                                            <i class="fa-solid fa-circle-info me-1"></i> Masukkan tautan Google Drive yang berisi desain atau flayer kegiatan (opsional). Saat link diisi, link akan otomatis tampil di kolom <strong>Keterangan</strong> pada menu Pengajuan.
                                        </small>
                                    </div>
                                    @endif

                                    @if ($showLinkPublikasi)
                                    <!-- Link Publikasi (Bisa Tambah Lebih Dari 1 Link) -->
                                    <div class="mb-4">
                                        <label class="form-label text-uppercase fw-bold d-flex justify-content-between align-items-center">
                                            <span><i class="fa-solid fa-globe me-1 text-success"></i> Link Publikasi Umum (Media Online / Website / Sosmed)</span>
                                            <small class="text-muted fw-normal">Bisa lebih dari 1 link</small>
                                        </label>
                                        <small class="text-muted d-block mb-2">Tautan di bagian ini tidak dikaitkan ke PIC tertentu. Untuk tautan milik PIC, gunakan bagian Link Pelaporan per PIC.</small>

                                        @php
                                            $existingLinks = old('link_publikasi', $publikasi->link_publikasi_array ?? []);
                                            if (empty($existingLinks)) {
                                                $existingLinks = [''];
                                            }
                                        @endphp

                                        <div id="linkPublikasiContainer">
                                            @foreach($existingLinks as $index => $link)
                                                <div class="input-group mb-2 link-publikasi-row">
                                                    <span class="input-group-text bg-white text-success">
                                                        <i class="fa-solid fa-link"></i>
                                                    </span>
                                                    <input type="url" name="link_publikasi[]" class="form-control input-link-pub"
                                                        value="{{ $link }}" placeholder="https://... (link berita website atau media sosial)">
                                                    @if(!empty($link) && filter_var($link, FILTER_VALIDATE_URL))
                                                        <a href="{{ $link }}" target="_blank" class="btn btn-outline-success d-inline-flex align-items-center" title="Buka Link">
                                                            <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                                        </a>
                                                    @endif
                                                    <button type="button" class="btn btn-outline-danger btn-remove-link d-inline-flex align-items-center px-3"
                                                        title="Hapus Link" {{ count($existingLinks) <= 1 ? 'style=display:none;' : '' }}>
                                                        <i class="fa-solid fa-trash-can"></i>
                                                    </button>
                                                </div>
                                            @endforeach
                                        </div>

                                        <button type="button" class="btn btn-sm btn-outline-success mt-1 d-inline-flex align-items-center" id="btnAddLinkPublikasi">
                                            <i class="fa-solid fa-circle-plus me-1"></i> Tambah Link Publikasi
                                        </button>
                                    </div>
                                    @endif
                                    @if (Auth::user()->is_admin)
                                    <!-- Validasi Pelaporan (Super Admin) -->
                                    <div class="card border border-light shadow-sm mb-4 bg-gray-50">
                                        <div class="card-header bg-gray-100 py-2">
                                            <h6 class="mb-0 text-gray-800 fw-bold">
                                                <i class="fa-solid fa-clipboard-check me-2 text-success"></i> Validasi Pelaporan (Super Admin)
                                            </h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col-md-5 mb-3">
                                                    <label for="status_validasi" class="form-label fw-bold">Status Validasi</label>
                                                    <select name="status_validasi" id="status_validasi" class="form-select">
                                                        <option value="disetujui" {{ old('status_validasi', $publikasi->status_validasi) == 'disetujui' ? 'selected' : '' }}>
                                                            ✅ Disetujui
                                                        </option>
                                                        <option value="ditolak" {{ old('status_validasi', $publikasi->status_validasi) == 'ditolak' ? 'selected' : '' }}>
                                                            ❌ Ditolak (Kembalikan ke PIC)
                                                        </option>
                                                        <option value="perlu_revisi" {{ old('status_validasi', $publikasi->status_validasi) == 'perlu_revisi' ? 'selected' : '' }}>
                                                            ⚠️ Perlu Revisi (Kembalikan ke PIC)
                                                        </option>
                                                        <option value="menunggu_validasi" {{ old('status_validasi', $publikasi->status_validasi) == 'menunggu_validasi' ? 'selected' : '' }}>
                                                            ⏳ Menunggu Validasi
                                                        </option>
                                                    </select>
                                                </div>
                                                <div class="col-md-7 mb-3">
                                                    <label for="catatan_validasi" class="form-label fw-bold">Catatan / Alasan Validasi</label>
                                                    <textarea name="catatan_validasi" id="catatan_validasi" class="form-control" rows="2" placeholder="Tuliskan catatan perbaikan jika perlu revisi...">{{ old('catatan_validasi', $publikasi->catatan_validasi) }}</textarea>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    @else
                                    <div class="alert alert-info py-2 px-3 mb-4 d-flex align-items-center" role="alert">
                                        <i class="fa-solid fa-circle-info me-2 text-primary"></i>
                                        <small class="mb-0">
                                            Setelah Anda menekan tombol <strong>SUBMIT / UPDATE LAPORAN</strong>, status laporan ini otomatis menjadi <strong>Menunggu Validasi</strong> untuk diverifikasi oleh Super Admin.
                                        </small>
                                    </div>
                                    @endif
                                </div>
                            </div>

                            <button type="submit" class="btn btn-gray-800 d-inline-flex align-items-center me-2">
                                <svg class="icon icon-xs me-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                    xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 6v6m0 0v6m0-6h6m-6 0H6">
                                    </path>
                                </svg>
                                UPDATE
                            </button>

                            <a href="{{ route('publikasi.index') }}" class="btn btn-sm btn-danger px-2 py-2">BACK <i
                                    class="fa-solid fa-right-from-bracket"></i></a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endsection

    @push('scripts')
    <!-- TinyMCE CDN -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/tinymce/6.8.3/tinymce.min.js" referrerpolicy="origin"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Inisialisasi TinyMCE untuk Laporan Kegiatan
            if (window.tinymce) {
                tinymce.init({
                    selector: '#upload_laporan',
                    menubar: false,
                    plugins: 'lists link wordcount',
                    toolbar: 'undo redo | bold italic underline | bullist numlist | removeformat',
                    branding: false,
                    promotion: false,
                    height: 250,
                    placeholder: 'Tuliskan rincian atau ringkasan laporan kegiatan hasil peliputan di sini...',
                    setup: function(editor) {
                        editor.on('change keyup', function() {
                            editor.save();
                        });
                    }
                });
            }

            // Pastikan TinyMCE disave ke textarea sebelum form disubmit
            const form = document.querySelector('form[action*="publikasi"]');
            if (form) {
                form.addEventListener('submit', function() {
                    if (window.tinymce) {
                        tinymce.triggerSave();
                    }
                });
            }

            // Fitur Tambah & Hapus Link Publikasi Dinamis
            const container = document.getElementById('linkPublikasiContainer');
            const btnAdd = document.getElementById('btnAddLinkPublikasi');

            function updateRemoveButtons() {
                if (!container) return;
                const rows = container.querySelectorAll('.link-publikasi-row');
                rows.forEach(function(row) {
                    const btn = row.querySelector('.btn-remove-link');
                    if (btn) {
                        btn.style.display = rows.length > 1 ? 'inline-flex' : 'none';
                    }
                });
            }

            if (btnAdd && container) {
                btnAdd.addEventListener('click', function () {
                    const newRow = document.createElement('div');
                    newRow.className = 'input-group mb-2 link-publikasi-row';
                    newRow.innerHTML = `
                        <span class="input-group-text bg-white text-success">
                            <i class="fa-solid fa-link"></i>
                        </span>
                        <input type="url" name="link_publikasi[]" class="form-control input-link-pub"
                            placeholder="https://... (link berita website atau media sosial)">
                        <button type="button" class="btn btn-outline-danger btn-remove-link d-inline-flex align-items-center px-3" title="Hapus Link">
                            <i class="fa-solid fa-trash-can"></i>
                        </button>
                    `;
                    container.appendChild(newRow);
                    updateRemoveButtons();
                    const input = newRow.querySelector('input');
                    if (input) input.focus();
                });

                container.addEventListener('click', function (e) {
                    const btn = e.target.closest('.btn-remove-link');
                    if (btn) {
                        const row = btn.closest('.link-publikasi-row');
                        if (row && container.querySelectorAll('.link-publikasi-row').length > 1) {
                            row.remove();
                            updateRemoveButtons();
                        }
                    }
                });

                updateRemoveButtons();
            }

            function updatePicLinkRemoveButtons(container) {
                const rows = container.querySelectorAll('.pic-report-link-row');
                rows.forEach(function(row) {
                    const button = row.querySelector('.btn-remove-pic-report-link');
                    if (button) {
                        button.style.display = rows.length > 1 ? 'inline-flex' : 'none';
                    }
                });
            }

            document.addEventListener('click', function(event) {
                const target = event.target instanceof Element ? event.target : null;
                if (!target) return;

                const addPicLinkButton = target.closest('.btn-add-pic-report-link');
                if (addPicLinkButton) {
                    const container = document.getElementById(addPicLinkButton.dataset.target);
                    if (!container) return;

                    const row = document.createElement('div');
                    row.className = 'input-group mb-2 pic-report-link-row';
                    row.innerHTML = `
                        <span class="input-group-text bg-white text-primary"><i class="fa-solid fa-link"></i></span>
                        <input type="url" name="pic_laporan_links[${addPicLinkButton.dataset.index}][]" class="form-control" placeholder="https://...">
                        <button type="button" class="btn btn-outline-danger btn-remove-pic-report-link" title="Hapus tautan">
                            <i class="fa-solid fa-trash-can"></i>
                        </button>
                    `;
                    container.appendChild(row);
                    updatePicLinkRemoveButtons(container);
                    row.querySelector('input').focus();
                    return;
                }

                const removePicLinkButton = target.closest('.btn-remove-pic-report-link');
                if (removePicLinkButton) {
                    const container = removePicLinkButton.closest('.pic-report-link-container');
                    const row = removePicLinkButton.closest('.pic-report-link-row');
                    if (container && row && container.querySelectorAll('.pic-report-link-row').length > 1) {
                        row.remove();
                        updatePicLinkRemoveButtons(container);
                    }
                }
            });
        });
    </script>
    @endpush

    @push('style')
        <style>
            .link-publikasi-row {
                display: flex !important;
                align-items: stretch !important;
            }
            .link-publikasi-row .input-group-text,
            .link-publikasi-row .form-control,
            .link-publikasi-row .btn,
            .link-publikasi-row a.btn {
                height: 42px !important;
                min-height: 42px !important;
                max-height: 42px !important;
                box-sizing: border-box !important;
                margin-top: 0 !important;
                margin-bottom: 0 !important;
                font-size: 0.875rem !important;
                line-height: 1.5 !important;
            }
            .link-publikasi-row .btn,
            .link-publikasi-row a.btn {
                display: inline-flex !important;
                align-items: center !important;
                justify-content: center !important;
                padding-top: 0 !important;
                padding-bottom: 0 !important;
                padding-left: 1rem !important;
                padding-right: 1rem !important;
            }
        </style>
    @endpush
