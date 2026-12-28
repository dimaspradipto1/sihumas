<?php

namespace App\Http\Controllers;

use App\Http\Requests\PublikasiRequest;
use App\Models\Publikasi;
use Illuminate\Http\Request;
use App\Models\TahunAkademik;
use App\Models\LaporanPublikasi;
use App\DataTables\PublikasiDataTable;
use App\Models\Pengajuan;
use App\Services\SimKinerjaService;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RealRashid\SweetAlert\Facades\Alert;

class PublikasiController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(PublikasiDataTable $dataTable)
    {
        return $dataTable->render('pages.publikasi.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $tahunAkademik = TahunAkademik::all();
        return view('pages.publikasi.create', compact('tahunAkademik'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(PublikasiRequest $request)
    {
        // Data untuk tabel pengajuan
        $data['tahun_akademik_id'] = $request->input('tahun_akademik_id') ?: (\App\Models\TahunAkademik::getActive()?->id);
        $data['user_id'] = auth()->user()->id;
        $data['pengajuan_id'] = $request->pengajuan_id;

        // Bersihkan tag HTML dari laporan (TinyMCE)
        $rawLaporan = (string) $request->input('upload_laporan', '');
        $cleanLaporan = preg_replace('/<br\s*\/?>/i', "\n", $rawLaporan);
        $cleanLaporan = preg_replace('/<\/(p|div|h[1-6]|li)>/i', "\n", $cleanLaporan);
        $cleanLaporan = html_entity_decode(strip_tags($cleanLaporan), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $cleanLaporan = preg_replace("/[\r\n]{3,}/", "\n\n", $cleanLaporan);
        $data['upload_laporan'] = trim($cleanLaporan) !== '' ? trim($cleanLaporan) : null;

        $data['link_dokumentasi'] = !empty(trim($request->input('link_dokumentasi', ''))) ? trim($request->input('link_dokumentasi')) : null;

        // Simpan multiple link publikasi sebagai JSON
        $links = $request->input('link_publikasi');
        if (is_array($links)) {
            $filteredLinks = array_values(array_filter(array_map('trim', $links)));
            $data['link_publikasi'] = !empty($filteredLinks) ? json_encode($filteredLinks) : null;
        } elseif (is_string($links)) {
            $trimmed = trim($links);
            $data['link_publikasi'] = $trimmed !== '' ? $trimmed : null;
        } else {
            $data['link_publikasi'] = null;
        }

        // Upload multi file / gambar dokumentasi (optional)
        if ($request->hasFile('dokumentasi_files')) {
            $uploadedFiles = [];
            foreach ($request->file('dokumentasi_files') as $file) {
                if ($file && $file->isValid()) {
                    $uploadedFiles[] = [
                        'path' => $file->store('publikasi/dokumentasi', 'public'),
                        'original_name' => $file->getClientOriginalName(),
                        'mime' => $file->getClientMimeType(),
                        'size' => $file->getSize(),
                    ];
                }
            }
            if (!empty($uploadedFiles)) {
                $data['dokumentasi_files'] = $uploadedFiles;
            }
        }

        // Membuat Publikasi terlebih dahulu
        $publikasi = Publikasi::create($data);

        // Kemudian buat LaporanPublikasi dengan menggunakan ID dari Publikasi yang sudah dibuat
        $pengajuan = Pengajuan::find($request->pengajuan_id);
        if ($pengajuan && ($request->has('link_desain') || $request->has('keterangan_desain'))) {
            $updatePengajuan = [];
            $linkDesain = trim((string) $request->input('link_desain', ''));
            if ($request->has('link_desain')) {
                $updatePengajuan['link_desain'] = $linkDesain !== '' ? $linkDesain : null;
            }
            if ($request->has('keterangan_desain')) {
                $ketDesain = trim((string) $request->input('keterangan_desain', ''));
                if ($ketDesain === '' && $linkDesain !== '') {
                    $ketDesain = 'Berikut untuk link desain kegiatan:';
                }
                if ($ketDesain !== '') {
                    $updatePengajuan['alasan_ditolak'] = $ketDesain;
                }
            } elseif ($linkDesain !== '' && empty($pengajuan->alasan_ditolak)) {
                $updatePengajuan['alasan_ditolak'] = 'Berikut untuk link desain kegiatan:';
            }
            if (!empty($updatePengajuan)) {
                $pengajuan->update($updatePengajuan);
            }
        }
        LaporanPublikasi::create([
            'publikasi_id' => $publikasi->id,
            'user_id' => auth()->user()->id,
            'pengajuan_id' => $request->pengajuan_id,
            'tgl_awal' => $pengajuan?->tgl_awal,
            'tgl_selesai' => $pengajuan?->tgl_selesai,
        ]);

        SimKinerjaService::logPelaporan($publikasi, auth()->user());

        Alert::success('Success, Data Successfully added')->toToast()->autoclose();
        return redirect()->route('publikasi.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(Publikasi $publikasi)
    {
        $publikasi->loadMissing(['tahunAkademik', 'pengajuan', 'user', 'validator']);
        $tahunAkademik = TahunAkademik::all();

        return view('pages.publikasi.show', compact('publikasi', 'tahunAkademik'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Publikasi $publikasi)
    {
        $publikasi->loadMissing(['pengajuan', 'validator', 'laporanPublikasi']);
        $pengajuan = $publikasi->pengajuan;  
        return view('pages.publikasi.edit', compact('publikasi', 'pengajuan'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(PublikasiRequest $request, Publikasi $publikasi)
    {
        $wasUnreported = $publikasi->isBelumDilaporkan();
        $submittedPicLinks = $request->input('pic_laporan_links', []);
        $hasPicLinkContent = collect($submittedPicLinks)
            ->flatten()
            ->contains(fn ($link) => is_string($link) && trim($link) !== '');
        $hadReportContent = filled($publikasi->upload_laporan)
            || filled($publikasi->link_dokumentasi)
            || filled($publikasi->link_publikasi)
            || !empty($publikasi->dokumentasi_files_array);
        $data = $request->only([
            'tahun_akademik_id',
        ]);

        $data['tahun_akademik_id'] = $request->input('tahun_akademik_id') 
            ?: ($publikasi->tahun_akademik_id ?: \App\Models\TahunAkademik::getActive()?->id);

        // Bersihkan tag HTML dari laporan (TinyMCE)
        if ($request->has('upload_laporan')) {
            $rawLaporan = (string) $request->input('upload_laporan', '');
            $cleanLaporan = preg_replace('/<br\s*\/?>/i', "\n", $rawLaporan);
            $cleanLaporan = preg_replace('/<\/(p|div|h[1-6]|li)>/i', "\n", $cleanLaporan);
            $cleanLaporan = html_entity_decode(strip_tags($cleanLaporan), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $cleanLaporan = preg_replace("/[\r\n]{3,}/", "\n\n", $cleanLaporan);
            $data['upload_laporan'] = trim($cleanLaporan) !== '' ? trim($cleanLaporan) : null;
        }

        if ($request->has('link_dokumentasi')) {
            $data['link_dokumentasi'] = !empty(trim($request->input('link_dokumentasi', ''))) ? trim($request->input('link_dokumentasi')) : null;
        }

        if ($publikasi->pengajuan && ($request->has('link_desain') || $request->has('keterangan_desain'))) {
            $updatePengajuan = [];
            $linkDesain = $request->has('link_desain')
                ? trim((string) $request->input('link_desain', ''))
                : trim((string) ($publikasi->pengajuan->link_desain ?? ''));

            if ($request->has('link_desain')) {
                $updatePengajuan['link_desain'] = $linkDesain !== '' ? $linkDesain : null;
            }

            if ($request->has('keterangan_desain')) {
                $ketDesain = trim((string) $request->input('keterangan_desain', ''));
                if ($ketDesain === '' && $linkDesain !== '') {
                    $ketDesain = 'Berikut untuk link desain kegiatan:';
                }
                $updatePengajuan['alasan_ditolak'] = $ketDesain !== '' ? $ketDesain : null;
            } elseif ($linkDesain !== '' && empty($publikasi->pengajuan->alasan_ditolak)) {
                $updatePengajuan['alasan_ditolak'] = 'Berikut untuk link desain kegiatan:';
            }

            if (!empty($updatePengajuan)) {
                $publikasi->pengajuan->update($updatePengajuan);
            }
        }

        // Simpan multiple link publikasi sebagai JSON
        if ($request->has('link_publikasi')) {
            $links = $request->input('link_publikasi');
            if (is_array($links)) {
                $filteredLinks = array_values(array_filter(array_map('trim', $links)));
                $data['link_publikasi'] = !empty($filteredLinks) ? json_encode($filteredLinks) : null;
            } elseif (is_string($links)) {
                $trimmed = trim($links);
                $data['link_publikasi'] = $trimmed !== '' ? $trimmed : null;
            } else {
                $data['link_publikasi'] = null;
            }
        }

        // Upload multi file / gambar dokumentasi (optional)
        $currentFiles = $publikasi->dokumentasi_files_array;
        
        // Hapus file terpilih jika ada instruksi delete
        if ($request->has('delete_dokumentasi_files') && is_array($request->input('delete_dokumentasi_files'))) {
            $deletePaths = $request->input('delete_dokumentasi_files');
            $retainedFiles = [];
            foreach ($currentFiles as $item) {
                $p = is_array($item) ? ($item['path'] ?? '') : (string) $item;
                if (in_array($p, $deletePaths)) {
                    if (Storage::disk('public')->exists($p)) {
                        Storage::disk('public')->delete($p);
                    }
                } else {
                    $retainedFiles[] = $item;
                }
            }
            $currentFiles = $retainedFiles;
        }

        if ($request->hasFile('dokumentasi_files')) {
            foreach ($request->file('dokumentasi_files') as $file) {
                if ($file && $file->isValid()) {
                    $currentFiles[] = [
                        'path' => $file->store('publikasi/dokumentasi', 'public'),
                        'original_name' => $file->getClientOriginalName(),
                        'mime' => $file->getClientMimeType(),
                        'size' => $file->getSize(),
                    ];
                }
            }
        }
        $data['dokumentasi_files'] = !empty($currentFiles) ? $currentFiles : null;

        // Pengaturan status validasi
        if (auth()->user()->is_admin) {
            if ($request->filled('status_validasi')) {
                $data['status_validasi'] = $request->input('status_validasi');
                $data['catatan_validasi'] = $request->input('catatan_validasi');
                $data['validated_by'] = auth()->id();
                $data['validated_at'] = now();
            }
        } else {
            // Ketika PIC Humas submit laporan, status otomatis menjadi "menunggu_validasi"
            $data['status_validasi'] = 'menunggu_validasi';
        }

        $publikasi->update($data);

        if ($publikasi->pengajuan_id) {
            $laporanPublikasi = $publikasi->laporanPublikasi()->firstOrCreate(
                [],
                [
                    'user_id' => $publikasi->user_id ?? auth()->id(),
                    'pengajuan_id' => $publikasi->pengajuan_id,
                    'tgl_awal' => $publikasi->pengajuan?->tgl_awal,
                    'tgl_selesai' => $publikasi->pengajuan?->tgl_selesai,
                ]
            );

            $hasReportContent = filled($publikasi->upload_laporan)
                || filled($publikasi->link_dokumentasi)
                || filled($publikasi->link_publikasi)
                || filled($publikasi->pengajuan?->link_desain)
                || !empty($publikasi->dokumentasi_files_array)
                || $hasPicLinkContent;
            $isFirstReportSubmission = $wasUnreported
                && !$hadReportContent
                && ($hasReportContent || !$publikasi->isBelumDilaporkan());

            $hasSnapshotColumn = Schema::hasColumn('laporan_publikasis', 'pic_petugas_snapshot');
            $hasSnapshotSourceColumn = Schema::hasColumn('laporan_publikasis', 'pic_petugas_snapshot_source');

            if ($hasSnapshotColumn && $laporanPublikasi->pic_petugas_snapshot === null && ($isFirstReportSubmission || $hasPicLinkContent)) {
                $picSnapshot = $this->buildPicPetugasSnapshot($publikasi->pengajuan);
                if ($request->has('pic_laporan_links')) {
                    $picSnapshot = $this->attachPicReportLinks($picSnapshot, $submittedPicLinks);
                }

                $laporanPublikasi->pic_petugas_snapshot = $picSnapshot;
                if ($hasSnapshotSourceColumn) {
                    $laporanPublikasi->pic_petugas_snapshot_source = $isFirstReportSubmission
                        ? 'first_submission'
                        : 'legacy_update';
                }
                $laporanPublikasi->save();
            } elseif ($hasSnapshotColumn && is_array($laporanPublikasi->pic_petugas_snapshot) && $request->has('pic_laporan_links')) {
                $laporanPublikasi->pic_petugas_snapshot = $this->attachPicReportLinks(
                    $laporanPublikasi->pic_petugas_snapshot,
                    $submittedPicLinks
                );
                if ($hasSnapshotSourceColumn) {
                    $laporanPublikasi->pic_petugas_snapshot_source ??= 'legacy_update';
                }
                $laporanPublikasi->save();
            }
        }

        if (!empty($hasReportContent)) {
            SimKinerjaService::logPelaporan($publikasi, auth()->user());
        }

        $toastMsg = auth()->user()->is_admin 
            ? 'Laporan kegiatan berhasil diperbarui' 
            : 'Laporan kegiatan berhasil dikirim dan menunggu validasi Admin';

        Alert::success('Berhasil', $toastMsg)->toToast()->autoclose(3000);
        return redirect()->route('publikasi.index');
    }

    private function buildPicPetugasSnapshot(?Pengajuan $pengajuan): array
    {
        $picPetugas = $pengajuan?->pic_petugas ?? [];
        if (empty($picPetugas) && !empty($pengajuan?->petugas_ditugaskan)) {
            $names = preg_split('/[,;\r\n]+/', $pengajuan->petugas_ditugaskan);
            $picPetugas = array_map(
                fn ($name) => ['nama' => trim($name), 'peran' => ''],
                array_filter($names, fn ($name) => trim($name) !== '')
            );
        }

        return array_values(array_filter(array_map(function ($pic) {
            if (!is_array($pic)) {
                return null;
            }

            $name = trim((string) ($pic['nama'] ?? $pic['name'] ?? ''));
            if ($name === '') {
                return null;
            }

            return [
                'nama' => $name,
                'peran' => trim((string) ($pic['peran'] ?? $pic['role'] ?? '')),
                'links' => [],
            ];
        }, is_array($picPetugas) ? $picPetugas : [])));
    }

    private function attachPicReportLinks(array $picPetugas, array $submittedLinks): array
    {
        $normalized = [];

        foreach ($picPetugas as $index => $pic) {
            $picLinks = $submittedLinks[$index] ?? [];
            $links = array_values(array_filter(
                array_map(fn ($link) => trim((string) $link), is_array($picLinks) ? $picLinks : []),
                fn ($link) => $link !== ''
            ));

            $normalized[] = [
                'nama' => trim((string) ($pic['nama'] ?? $pic['name'] ?? '')),
                'peran' => trim((string) ($pic['peran'] ?? $pic['role'] ?? '')),
                'links' => $links,
            ];
        }

        return $normalized;
    }

    /**
     * Validasi pelaporan kegiatan oleh Super Admin.
     */
    public function validasi(Request $request, Publikasi $publikasi)
    {
        abort_unless(auth()->user()->is_admin, 403, 'Hanya Super Admin yang berhak memvalidasi pelaporan kegiatan.');

        $request->validate([
            'status_validasi'  => 'required|in:disetujui,perlu_revisi,ditolak,menunggu_validasi',
            'catatan_validasi' => 'nullable|string|max:1000',
        ]);

        $statusValidasi = $request->input('status_validasi');

        $publikasi->update([
            'status_validasi'  => $statusValidasi,
            'catatan_validasi' => $request->input('catatan_validasi'),
            'validated_by'     => auth()->id(),
            'validated_at'     => now(),
        ]);

        $statusText = match ($statusValidasi) {
            'disetujui' => 'disetujui / valid',
            'ditolak' => 'ditolak',
            'perlu_revisi' => 'dikembalikan untuk revisi ke PIC Humas',
            default => 'diatur ke menunggu validasi',
        };

        if ($statusValidasi === 'disetujui') {
            SimKinerjaService::logValidasi($publikasi, auth()->user());
        }

        Alert::success('Berhasil', "Status pelaporan kegiatan berhasil diperbarui menjadi {$statusText}.")->toToast()->autoclose(3500);
        return back();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Publikasi $publikasi)
    {
        $publikasiId = $publikasi->id;
        $publikasi->delete();

        SimKinerjaService::hapusByPrefix("sihumas-pelaporan-{$publikasiId}");
        SimKinerjaService::hapusByPrefix("sihumas-validasi-{$publikasiId}");

        Alert::success('Success, Data Successfully Deleted')->toToast()->autoclose(3000);
        return redirect()->route('publikasi.index');
    }
}
