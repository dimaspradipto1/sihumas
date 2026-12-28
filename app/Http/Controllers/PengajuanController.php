<?php

namespace App\Http\Controllers;

use App\Models\Pengajuan;
use App\Models\Publikasi;
use App\Models\User;
use App\Models\UnitKerja;
use App\Models\UnitKegiatan;
use Illuminate\Http\Request;
use App\Models\TahunAkademik;
use App\Mail\PengajuanSubmitted;
use App\Models\LaporanPublikasi;
use App\Mail\PengajuanUpdatedMail;
use App\Models\KotakMasukPengajuan;
use Illuminate\Support\Facades\Mail;
use App\DataTables\PengajuanDataTable;
use App\Http\Requests\PengajuanRequest;
use RealRashid\SweetAlert\Facades\Alert;
use App\Models\Setting;
use App\Services\SimKinerjaService;
use App\Services\WhatsAppService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class PengajuanController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(PengajuanDataTable $dataTable)
{
    $user = auth()->user();

    // Tandai seluruh notifikasi pengajuan telah dibaca saat membuka halaman ini
    if ($user) {
        try {
            if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'pengajuan_read_at')) {
                $user->update(['pengajuan_read_at' => now()]);
            }
        } catch (\Throwable $e) {}
        session(['pengajuan_read_at' => now()]);
    }

    // Inisialisasi variabel untuk menyimpan jumlah pengajuan berdasarkan status dan fakultas pengguna
    $pendingPengajuanFST = $pendingPengajuanFEB = $pendingPengajuanFIKES = $pendingPengajuanRektorat = 0;
    $diterimaPengajuanFST = $diterimaPengajuanFEB = $diterimaPengajuanFIKES = $diterimaPengajuanRektorat = 0;
    $ditolakPengajuanFST = $ditolakPengajuanFEB = $ditolakPengajuanFIKES = $ditolakPengajuanRektorat = 0;

    // Hitung jumlah pengajuan berdasarkan status dan fakultas pengguna
    if ($user->is_feb) {
        $pendingPengajuanFEB = Pengajuan::where('status', 'pending')->whereHas('user', fn($query) => $query->where('is_feb', true))->count();
        $ditolakPengajuanFEB = Pengajuan::where('status', 'ditolak')->whereHas('user', fn($query) => $query->where('is_feb', true))->count();
        $diterimaPengajuanFEB = Pengajuan::where('status', 'diterima')->whereHas('user', fn($query) => $query->where('is_feb', true))->count();
        session(['notifikasi_pengajuan_feb' => $pendingPengajuanFEB]);
        session(['notifikasi_pengajuan_feb_diterima' => $diterimaPengajuanFEB]);
        session(['notifikasi_pengajuan_feb_ditolak' => $ditolakPengajuanFEB]);
    }

    if ($user->is_fikes) {
        $pendingPengajuanFIKES = Pengajuan::where('status', 'pending')->whereHas('user', fn($query) => $query->where('is_fikes', true))->count();
        $ditolakPengajuanFIKES = Pengajuan::where('status', 'ditolak')->whereHas('user', fn($query) => $query->where('is_fikes', true))->count();
        $diterimaPengajuanFIKES = Pengajuan::where('status', 'diterima')->whereHas('user', fn($query) => $query->where('is_fikes', true))->count();
        session(['notifikasi_pengajuan_fikes' => $pendingPengajuanFIKES]);
        session(['notifikasi_pengajuan_fikes_diterima' => $diterimaPengajuanFIKES]);
        session(['notifikasi_pengajuan_fikes_ditolak' => $ditolakPengajuanFIKES]);
    }

    if ($user->is_fst) {
        $pendingPengajuanFST = Pengajuan::where('status', 'pending')->whereHas('user', fn($query) => $query->where('is_fst', true))->count();
        $ditolakPengajuanFST = Pengajuan::where('status', 'ditolak')->whereHas('user', fn($query) => $query->where('is_fst', true))->count();
        $diterimaPengajuanFST = Pengajuan::where('status', 'diterima')->whereHas('user', fn($query) => $query->where('is_fst', true))->count();
        session(['notifikasi_pengajuan_fst' => $pendingPengajuanFST]);
        session(['notifikasi_pengajuan_fst_diterima' => $diterimaPengajuanFST]);
        session(['notifikasi_pengajuan_fst_ditolak' => $ditolakPengajuanFST]);
    }

    if ($user->is_rektorat) {
        $pendingPengajuanRektorat = Pengajuan::where('status', 'pending')->whereHas('user', fn($query) => $query->where('is_rektorat', true))->count();
        $ditolakPengajuanRektorat = Pengajuan::where('status', 'ditolak')->whereHas('user', fn($query) => $query->where('is_rektorat', true))->count();
        $diterimaPengajuanRektorat = Pengajuan::where('status', 'diterima')->whereHas('user', fn($query) => $query->where('is_rektorat', true))->count();
        session(['notifikasi_pengajuan_rektorat' => $pendingPengajuanRektorat]);
        session(['notifikasi_pengajuan_rektorat_diterima' => $diterimaPengajuanRektorat]);
        session(['notifikasi_pengajuan_rektorat_ditolak' => $ditolakPengajuanRektorat]);
    }

    // Kirimkan data ke view
    return $dataTable->render('pages.pengajuan.index');
}


    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $unitKegiatan = UnitKegiatan::getOrderedList();
        $tahunAkademik = TahunAkademik::orderBy('tahun_akademik', 'desc')->get();
        return view('pages.pengajuan.create', compact('tahunAkademik', 'unitKegiatan'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(PengajuanRequest $request)
    {
        $data = $request->validated();

        // Cegah double/triple submit dari klik berulang saat proses kirim email di server
        $submissionToken = trim((string) $request->input('submission_token', ''));
        if ($submissionToken !== '') {
            $tokenKey = 'pengajuan_submit_' . auth()->id() . '_' . $submissionToken;
            if (!Cache::add($tokenKey, true, now()->addMinutes(5))) {
                Alert::info('Info', 'Pengajuan sudah diproses sebelumnya.')->toToast()->autoclose(3000)->timerProgressBar();
                return redirect()->route('pengajuan.index');
            }
        }

        $user = auth()->user();
        $unitKegiatanVal = !empty($data['unit_kegiatan'])
            ? $data['unit_kegiatan']
            : ($user?->unitKegiatan?->unit_kegiatan ?? ($user?->fakultas ?? '-'));

        $isFlexibleSchedule = in_array($data['nama_kegiatan'] ?? '', ['Desain', 'Publikasi', 'Desain dan Publikasi'], true);
        $tglSelesai = !empty($data['tgl_selesai']) ? $data['tgl_selesai'] : $data['tgl_awal'];
        $jamKegiatan = !$isFlexibleSchedule && !empty($data['jam_kegiatan']) ? $data['jam_kegiatan'] : ($data['jam_kegiatan'] ?? null);
        $waktuSelesai = !$isFlexibleSchedule && !empty($data['waktu_selesai']) ? $data['waktu_selesai'] : ($data['waktu_selesai'] ?? null);
        $tempatKegiatan = !$isFlexibleSchedule && !empty($data['tempat_kegiatan']) ? $data['tempat_kegiatan'] : ($data['tempat_kegiatan'] ?? null);
        $cleanDeskripsi = Pengajuan::cleanRichText($data['deskripsi_kegiatan'] ?? null);

        // Cek apakah pengajuan dengan seluruh data identik sudah ada (kecuali yang sudah ditolak)
        $existingDuplicate = Pengajuan::where('user_id', auth()->id())
            ->where('status', '!=', 'ditolak')
            ->where('nama_kegiatan', $data['nama_kegiatan'])
            ->where('judul_kegiatan', $data['judul_kegiatan'])
            ->whereDate('tgl_awal', $data['tgl_awal'])
            ->whereDate('tgl_selesai', $tglSelesai)
            ->where('unit_kegiatan', $unitKegiatanVal)
            ->when($jamKegiatan !== null && $jamKegiatan !== '', fn($q) => $q->where('jam_kegiatan', $jamKegiatan), fn($q) => $q->whereNull('jam_kegiatan'))
            ->when($waktuSelesai !== null && $waktuSelesai !== '', fn($q) => $q->where('waktu_selesai', $waktuSelesai), fn($q) => $q->whereNull('waktu_selesai'))
            ->when($tempatKegiatan !== null && $tempatKegiatan !== '', fn($q) => $q->where('tempat_kegiatan', $tempatKegiatan), fn($q) => $q->whereNull('tempat_kegiatan'))
            ->when($cleanDeskripsi !== null && $cleanDeskripsi !== '', fn($q) => $q->where('deskripsi_kegiatan', $cleanDeskripsi), fn($q) => $q->where(function ($sub) {
                $sub->whereNull('deskripsi_kegiatan')->orWhere('deskripsi_kegiatan', '');
            }))
            ->latest('id')
            ->first();

        if ($existingDuplicate) {
            Carbon::setLocale('id');
            $tglAwalFmt = Carbon::parse($existingDuplicate->tgl_awal)->translatedFormat('d M Y');
            $tglSelesaiFmt = Carbon::parse($existingDuplicate->tgl_selesai ?? $existingDuplicate->tgl_awal)->translatedFormat('d M Y');
            $statusUpper = strtoupper((string) $existingDuplicate->status);

            session()->flash('duplicate_pengajuan', [
                'id' => $existingDuplicate->id,
                'judul_kegiatan' => $existingDuplicate->nama_kegiatan_display,
                'nama_kegiatan' => $existingDuplicate->nama_kegiatan,
                'unit_kegiatan' => $existingDuplicate->unit_kegiatan,
                'status' => $statusUpper,
                'tgl_awal' => $tglAwalFmt,
                'tgl_selesai' => $tglSelesaiFmt,
                'created_at' => $existingDuplicate->created_at?->format('d M Y H:i') ?? '-',
                'show_url' => route('pengajuan.show', $existingDuplicate->id),
                'index_url' => route('pengajuan.index'),
            ]);

            Alert::warning(
                'Data Sudah Ada!',
                "Pengajuan \"{$existingDuplicate->nama_kegiatan_display}\" dengan data yang sama persis sudah terdaftar (ID #{$existingDuplicate->id}, Status: {$statusUpper})."
            )->persistent(true, false);

            return redirect()->back()->withInput($request->except('submission_token', 'upload_file', 'upload_png'));
        }

        $uploadFilePath = null;
        if ($request->hasFile('upload_file')) {
            $uploadFilePath = $request->file('upload_file')->store('pengajuan/files', 'public');
        }

        $uploadPngPath = null;
        if ($request->hasFile('upload_png')) {
            $uploadPngPath = $request->file('upload_png')->store('pengajuan/images', 'public');
        }

        $pengajuan = Pengajuan::create([
            'user_id'           => auth()->id(),
            'nama_kegiatan'     => $data['nama_kegiatan'],
            'judul_kegiatan'    => $data['judul_kegiatan'],
            'tgl_awal'          => $data['tgl_awal'],
            'tgl_selesai'       => $tglSelesai,
            'jam_kegiatan'      => $jamKegiatan,
            'waktu_selesai'     => $waktuSelesai,
            'deskripsi_kegiatan' => $cleanDeskripsi,
            'perlengkapan'      => !$isFlexibleSchedule ? Pengajuan::cleanRichText($data['perlengkapan'] ?? null) : null,
            'link_zoom'         => !$isFlexibleSchedule ? ($data['link_zoom'] ?? null) : null,
            'unit_kegiatan'     => $unitKegiatanVal,
            'tempat_kegiatan'   => $tempatKegiatan,
            'alasan_ditolak'    => $data['alasan_ditolak'] ?? null,
            'email_tujuan'      => $data['email_tujuan'] ?? null,
            'upload_file'       => $uploadFilePath,
            'upload_png'        => $uploadPngPath,
            'status'            => 'pending',
        ]);

        // Buat Publikasi terkait pengajuan yang baru
        $pengajuan->publikasi()->create([
            'user_id'           => auth()->id(),
            'tahun_akademik_id' => \App\Models\TahunAkademik::getActive()?->id,
            'upload_laporan'    => null,
            'link_dokumentasi'  => null,
            'link_publikasi'    => null,
        ]);

        // Buat LaporanPublikasi terkait publikasi yang baru
        LaporanPublikasi::create([
            'user_id'       => auth()->id(),
            'publikasi_id'  => $pengajuan->publikasi->id,
            'pengajuan_id'  => $pengajuan->id,
            'tgl_awal'      => $data['tgl_awal'],
            'tgl_selesai'   => $tglSelesai,
        ]);

        // Buat KotakMasukPengajuan terkait pengajuan yang baru
        KotakMasukPengajuan::create([
            'pengajuan_id'  => $pengajuan->id,
        ]);

        if ((auth()->user()->is_admin || auth()->user()->is_humas) && isset($data['email_tujuan'])) {
            $emailTujuan = $data['email_tujuan'];  // Gunakan email_tujuan jika diisi
        } else {
            $emailTujuan = 'humasuis@gmail.com';  // Jika bukan admin/humas atau email_tujuan tidak diisi, kirim ke email default
        }

        // Kirim email setelah pengajuan berhasil
        try {
            Mail::to($emailTujuan)
                ->send(new PengajuanSubmitted($pengajuan));
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim email pengajuan: ' . $e->getMessage());
        }


        // Kirim notifikasi WhatsApp (Manual Redirect) ke seluruh nomor WA admin yang aktif
        $activeAdminWaList = Setting::getActiveAdminWhatsapps();
        if (!empty($activeAdminWaList)) {
            $defaultTemplate = "Halo Admin, ada pengajuan kegiatan baru:\n\n*Nama Kegiatan:* {nama_kegiatan}\n*Tanggal:* {tgl_awal} s.d {tgl_selesai}\n*Tempat:* {tempat_kegiatan}\n*Pemohon:* {nama_user} (WA: {no_wa_user})\n\nSilakan cek di sistem SIHUMAS:\nhttps://sihumas.uisbatam.com/";
            $waTemplate = Setting::getValue('wa_message_template', $defaultTemplate) ?: $defaultTemplate;

            // Format pesan
            $waMessage = strtr($waTemplate, [
                '{nama_kegiatan}' => $pengajuan->nama_kegiatan,
                '{tgl_awal}' => Carbon::parse($pengajuan->tgl_awal)->translatedFormat('d F Y'),
                '{tgl_selesai}' => Carbon::parse($pengajuan->tgl_selesai ?? $pengajuan->tgl_awal)->translatedFormat('d F Y'),
                '{tempat_kegiatan}' => $pengajuan->tempat_kegiatan ?: '-',
                '{nama_user}' => auth()->user()->name,
                '{no_wa_user}' => auth()->user()->no_wa ?? '-',
                '{link_sistem}' => 'https://sihumas.uisbatam.com/',
            ]);

            if (!str_contains($waMessage, 'sihumas.uisbatam.com')) {
                $waMessage = rtrim($waMessage) . "\nhttps://sihumas.uisbatam.com/";
            }

            $encodedMsg = urlencode($waMessage);
            $waAdminLinks = array_map(function ($item) use ($encodedMsg) {
                return [
                    'nama' => $item['nama'] ?? 'Admin Humas',
                    'no_wa' => $item['no_wa'],
                    'url' => 'https://wa.me/' . $item['no_wa'] . '?text=' . $encodedMsg,
                ];
            }, $activeAdminWaList);

            session()->flash('wa_admin_list', $waAdminLinks);
            session()->flash('wa_redirect_url', $waAdminLinks[0]['url']);
        } else {
            Alert::success('Success', 'Data berhasil ditambahkan dan email telah dikirim.')->toToast()->autoclose(3000)->timerProgressBar();
        }

        return redirect()->route('pengajuan.index');
    }


    /**
     * Display the specified resource.
     */
    public function show(Pengajuan $pengajuan)
    {
        $tahunAkademik = TahunAkademik::all();
        return view('pages.pengajuan.show', compact('pengajuan', 'tahunAkademik'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    private function isPengajuanCompleted(Pengajuan $pengajuan): bool
    {
        return in_array(strtolower((string) $pengajuan->status), ['diterima', 'selesai'], true)
            || ($pengajuan->publikasi?->status_validasi === 'disetujui');
    }

    public function edit(Pengajuan $pengajuan)
    {
        $user = auth()->user();
        if (!$user->is_admin && !$user->is_humas && (int) $pengajuan->user_id !== (int) $user->id) {
            abort(403, 'Anda tidak memiliki akses untuk mengedit pengajuan ini.');
        }

        if (!$user->is_admin && !$user->is_humas && $this->isPengajuanCompleted($pengajuan)) {
            Alert::warning('Tidak Dapat Diedit', 'Pengajuan yang sudah diterima/selesai tidak dapat diubah lagi.')->autoclose(3000)->toToast();
            return redirect()->route('pengajuan.index');
        }

        $tahunAkademik = TahunAkademik::all();
        $petugasHumas = User::where('is_humas', true)
            ->orderBy('name')
            ->get(['id', 'name', 'no_wa', 'is_humas'])
            ->unique('name')
            ->values();
        return view('pages.pengajuan.edit', compact('pengajuan', 'tahunAkademik', 'petugasHumas'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Pengajuan $pengajuan)
    {
        $user = auth()->user();
        if (!$user->is_admin && !$user->is_humas && (int) $pengajuan->user_id !== (int) $user->id) {
            abort(403, 'Anda tidak memiliki akses untuk memperbarui pengajuan ini.');
        }

        if (!$user->is_admin && !$user->is_humas && $this->isPengajuanCompleted($pengajuan)) {
            Alert::warning('Tidak Dapat Diperbarui', 'Pengajuan yang sudah diterima/selesai tidak dapat diubah lagi.')->autoclose(3000)->toToast();
            return redirect()->route('pengajuan.index');
        }

        // Cek jika status pengajuan adalah 'ditolak', simpan alasan ditolak (hanya untuk Admin/Humas)
        if ($user->is_admin || $user->is_humas) {
            if ($request->status == 'ditolak') {
                $pengajuan->alasan_ditolak = $request->alasan_ditolak;
            } elseif ($request->status == 'diterima') {
                $pengajuan->alasan_ditolak = null; // Hapus alasan jika diterima
            } else {
                $pengajuan->alasan_ditolak = null; // Jika status bukan 'ditolak' atau 'diterima'
            }
        }

        // Mengambil email tujuan dari input admin, jika tidak diisi maka ambil dari email user yang login
        $emailTujuan = $request->email_tujuan ?? $pengajuan->user->email;  // Mengambil email pengguna yang mengajukan

        // Cek jika email tujuan valid
        if ($emailTujuan && filter_var($emailTujuan, FILTER_VALIDATE_EMAIL)) {
            $isEmailValid = true;
        } else {
            $isEmailValid = false;
        }

        // Cek jika pengguna adalah admin atau petugas humas
        if (auth()->user()->is_admin || auth()->user()->is_humas) {
            // Mengupdate data pengajuan
            $data = $request->all();

            if ($request->hasFile('upload_file')) {
                if ($pengajuan->upload_file && Storage::disk('public')->exists($pengajuan->upload_file)) {
                    Storage::disk('public')->delete($pengajuan->upload_file);
                }
                $data['upload_file'] = $request->file('upload_file')->store('pengajuan/files', 'public');
            }

            if ($request->hasFile('upload_png')) {
                if ($pengajuan->upload_png && Storage::disk('public')->exists($pengajuan->upload_png)) {
                    Storage::disk('public')->delete($pengajuan->upload_png);
                }
                $data['upload_png'] = $request->file('upload_png')->store('pengajuan/images', 'public');
            }

            if (isset($data['deskripsi_kegiatan'])) {
                $data['deskripsi_kegiatan'] = Pengajuan::cleanRichText($data['deskripsi_kegiatan']);
            }
            if (isset($data['perlengkapan'])) {
                $data['perlengkapan'] = Pengajuan::cleanRichText($data['perlengkapan']);
            }

            // Memproses daftar Petugas / PIC yang ditugaskan (dibagi menjadi PIC Desain & PIC Dokumentasi dengan Catatan tugas)
            $pics = [];
            if ($request->has('pic_nama') && is_array($request->pic_nama)) {
                foreach ($request->pic_nama as $index => $nama) {
                    $nama = trim($nama ?? '');
                    if ($nama === '__clear__') {
                        $nama = '';
                    }
                    $noWa = trim($request->pic_no_wa[$index] ?? '');
                    $peran = trim($request->pic_peran[$index] ?? 'desain');
                    $catatanPic = trim($request->pic_catatan[$index] ?? '');
                    if ($nama !== '' || $noWa !== '') {
                        $pics[] = [
                            'nama'    => $nama,
                            'no_wa'   => $noWa,
                            'peran'   => $peran,
                            'catatan' => $catatanPic,
                        ];
                    }
                }
            } elseif ($request->has('pic_petugas') && is_array($request->pic_petugas)) {
                foreach ($request->pic_petugas as $item) {
                    $nama = trim($item['nama'] ?? '');
                    $noWa = trim($item['no_wa'] ?? '');
                    $peran = trim($item['peran'] ?? 'desain');
                    $catatanPic = trim($item['catatan'] ?? '');
                    if ($nama !== '' || $noWa !== '' || $catatanPic !== '') {
                        $pics[] = [
                            'nama'    => $nama,
                            'no_wa'   => $noWa,
                            'peran'   => $peran,
                            'catatan' => $catatanPic,
                        ];
                    }
                }
            } elseif ($request->filled('petugas_ditugaskan') || $request->filled('no_wa_tujuan')) {
                $pics[] = [
                    'nama'    => trim($request->petugas_ditugaskan ?? ''),
                    'no_wa'   => trim($request->no_wa_tujuan ?? ''),
                    'peran'   => 'desain',
                    'catatan' => '',
                ];
            }

            if (!empty($pics)) {
                $data['pic_petugas'] = $pics;
                $data['petugas_ditugaskan'] = implode(', ', array_filter(array_column($pics, 'nama')));
                $data['no_wa_tujuan'] = implode(', ', array_filter(array_column($pics, 'no_wa')));
            } else {
                $data['pic_petugas'] = null;
                $data['petugas_ditugaskan'] = null;
                $data['no_wa_tujuan'] = null;
            }

            unset($data['pic_nama'], $data['pic_no_wa'], $data['pic_peran'], $data['pic_catatan']);
            $pengajuan->update($data);

            if ($pengajuan->status === 'diterima') {
                SimKinerjaService::logVerifikasiPengajuan($pengajuan, auth()->user());
            }

            // Generate link WhatsApp untuk setiap PIC yang memiliki nomor WA
            $waPicList = [];
            $kegiatan = $pengajuan->nama_kegiatan;
            $unit = $pengajuan->unit_kegiatan;
            $status = strtoupper($pengajuan->status);
            $tglAwal = Carbon::parse($pengajuan->tgl_awal)->locale('id')->isoFormat('dddd, D MMMM Y');
            $tglSelesai = $pengajuan->tgl_selesai
                ? Carbon::parse($pengajuan->tgl_selesai)->locale('id')->isoFormat('dddd, D MMMM Y')
                : $tglAwal;
            $waktu = !empty($pengajuan->jam_kegiatan)
                ? "{$pengajuan->jam_kegiatan}" . (!empty($pengajuan->waktu_selesai) ? " - {$pengajuan->waktu_selesai} WIB" : ' WIB')
                : '-';
            $tempat = $pengajuan->tempat_kegiatan ?: '-';
            $catatan = $pengajuan->alasan_ditolak ?: '-';
            $pemohon = $pengajuan->user?->name ?? '-';
            $pemohonWa = $pengajuan->user?->no_wa ?? '-';

            foreach ($pics as $pic) {
                $rawWa = preg_replace('/[^0-9]/', '', $pic['no_wa'] ?? '');
                if (!$rawWa) {
                    continue;
                }
                if (str_starts_with($rawWa, '0')) {
                    $cleanPhone = '62' . substr($rawWa, 1);
                } elseif (str_starts_with($rawWa, '8')) {
                    $cleanPhone = '62' . $rawWa;
                } else {
                    $cleanPhone = $rawWa;
                }

                $namaPic = $pic['nama'] ?: 'Petugas Humas';
                $rawPeran = trim((string) ($pic['peran'] ?? 'desain'));
                $peranPic = match (strtolower($rawPeran)) {
                    'desain' => 'PIC Desain',
                    'dokumentasi' => 'PIC Dokumentasi',
                    'publikasi' => 'PIC Publikasi',
                    'general' => 'PIC General',
                    default => str_starts_with(strtolower($rawPeran), 'pic ') ? $rawPeran : 'PIC ' . $rawPeran,
                };
                $catatanKhusus = !empty($pic['catatan']) ? $pic['catatan'] : '-';

                $message = "*PENUGASAN KEGIATAN HUMAS*\n\n" .
                    "Halo *{$namaPic}*,\n" .
                    "Anda telah ditugaskan untuk kegiatan berikut:\n\n" .
                    "- *Peran Penugasan:* {$peranPic}\n" .
                    "- *Nama Kegiatan:* {$kegiatan}\n" .
                    "- *Unit:* {$unit}\n" .
                    "- *Tanggal:* {$tglAwal} s/d {$tglSelesai}\n" .
                    "- *Waktu:* {$waktu}\n" .
                    "- *Tempat:* {$tempat}\n" .
                    "- *Pemohon:* {$pemohon} ({$pemohonWa})\n" .
                    "- *Catatan Tugas:* {$catatanKhusus}\n" .
                    "- *Status / Catatan Verifikasi:* {$status} (" . ($catatan !== '-' ? $catatan : 'Telah diverifikasi') . ")\n\n" .
                    "Silakan login ke SIHUMAS:\n" .
                    "https://sihumas.uisbatam.com/\n\n" .
                    "Mohon untuk dikoordinasikan dan dipersiapkan dengan baik. Terima kasih.\n\n" .
                    "_Sistem Informasi Humas (SIHUMAS)_";

                $waPicList[] = [
                    'nama' => $namaPic,
                    'peran' => $peranPic,
                    'no_wa' => $pic['no_wa'],
                    'phone' => $cleanPhone,
                    'url' => 'https://wa.me/' . $cleanPhone . '?text=' . urlencode($message),
                ];
            }

            if (!empty($waPicList)) {
                session()->flash('wa_pic_list', $waPicList);
            }

            // Cek apakah laporanPublikasi ada dan update jika ada
            if ($pengajuan->laporanPublikasi) {
                // Jika tgl_awal atau tgl_selesai diupdate, update juga pada laporan_publikasi
                if ($request->has('tgl_awal') || $request->has('tgl_selesai')) {
                    $pengajuan->laporanPublikasi->update([
                        'tgl_awal'    => $request->tgl_awal ?? $pengajuan->tgl_awal,
                        'tgl_selesai' => $request->tgl_selesai ?? $pengajuan->tgl_selesai,
                    ]);
                }
            } elseif ($pengajuan->publikasi && ($request->has('tgl_awal') || $request->has('tgl_selesai'))) {
                // Jika laporanPublikasi tidak ada dan publikasi ada, buat data laporanPublikasi baru
                $pengajuan->laporanPublikasi()->create([
                    'user_id'      => $pengajuan->user_id ?? auth()->id(),
                    'publikasi_id' => $pengajuan->publikasi->id,
                    'tgl_awal'     => $request->tgl_awal ?? $pengajuan->tgl_awal,
                    'tgl_selesai'  => $request->tgl_selesai ?? $pengajuan->tgl_selesai,
                ]);
            }

            // Mengirimkan email jika email valid
            if ($isEmailValid) {
                try {
                    Mail::to($emailTujuan)->send(new PengajuanUpdatedMail($pengajuan));  // Kirim email ke tujuan yang sudah dipilih
                    if (empty($waPicList)) {
                        Alert::success('SUCCESS', 'Data berhasil diperbarui dan email telah dikirim.')->autoclose(2000)->toToast();
                    }
                } catch (\Exception $e) {
                    if (empty($waPicList)) {
                        Alert::error('Error', 'Email gagal dikirim, tetapi data berhasil diperbarui.')->toToast()->autoclose(3000)->timerProgressBar();
                    }
                }
            } else {
                // Jika email tidak valid atau kosong, beri tahu pengguna
                if (empty($waPicList)) {
                    Alert::info('Info', 'Email tidak valid atau kosong. Data berhasil diperbarui, tetapi email tidak dikirim.')->toToast()->autoclose(3000)->timerProgressBar();
                }
            }

            if (!empty($waPicList)) {
                session()->forget('alert.config');
            }

            return redirect()->route('kotak-masuk-pengajuan.index');
        }

        // Cek jika pengguna adalah pemilik pengajuan atau role unit/fakultas/rektorat
        elseif ((int) $pengajuan->user_id === (int) auth()->id() || auth()->user()->is_users || auth()->user()->is_feb || auth()->user()->is_fst || auth()->user()->is_fikes || auth()->user()->is_rektorat) {
            // Jika status bukan 'ditolak', ubah status menjadi 'pending'
            if ($request->status != 'ditolak') {
                $pengajuan->status = 'pending';
            }

            $data = $request->all();

            if ($request->hasFile('upload_file')) {
                if ($pengajuan->upload_file && Storage::disk('public')->exists($pengajuan->upload_file)) {
                    Storage::disk('public')->delete($pengajuan->upload_file);
                }
                $data['upload_file'] = $request->file('upload_file')->store('pengajuan/files', 'public');
            }

            if ($request->hasFile('upload_png')) {
                if ($pengajuan->upload_png && Storage::disk('public')->exists($pengajuan->upload_png)) {
                    Storage::disk('public')->delete($pengajuan->upload_png);
                }
                $data['upload_png'] = $request->file('upload_png')->store('pengajuan/images', 'public');
            }

            if (isset($data['deskripsi_kegiatan'])) {
                $data['deskripsi_kegiatan'] = Pengajuan::cleanRichText($data['deskripsi_kegiatan']);
            }
            if (isset($data['perlengkapan'])) {
                $data['perlengkapan'] = Pengajuan::cleanRichText($data['perlengkapan']);
            }

            $pengajuan->update($data);

            // Cek apakah laporanPublikasi ada dan update jika ada
            if ($pengajuan->laporanPublikasi) {
                // Jika tgl_awal atau tgl_selesai diupdate, update juga pada laporan_publikasi
                if ($request->has('tgl_awal') || $request->has('tgl_selesai')) {
                    $pengajuan->laporanPublikasi->update([
                        'tgl_awal'    => $request->tgl_awal ?? $pengajuan->tgl_awal,
                        'tgl_selesai' => $request->tgl_selesai ?? $pengajuan->tgl_selesai,
                    ]);
                }
            } elseif ($pengajuan->publikasi && ($request->has('tgl_awal') || $request->has('tgl_selesai'))) {
                // Jika laporanPublikasi tidak ada dan publikasi ada, buat data laporanPublikasi baru
                $pengajuan->laporanPublikasi()->create([
                    'user_id'      => $pengajuan->user_id ?? auth()->id(),
                    'publikasi_id' => $pengajuan->publikasi->id,
                    'tgl_awal'     => $request->tgl_awal ?? $pengajuan->tgl_awal,
                    'tgl_selesai'  => $request->tgl_selesai ?? $pengajuan->tgl_selesai,
                ]);
            }

            // Mengirimkan email jika email valid
            if ($isEmailValid) {
                try {
                    Mail::to($emailTujuan)->send(new PengajuanUpdatedMail($pengajuan));  // Kirim email ke tujuan yang sudah dipilih
                    Alert::success('SUCCESS', 'Data berhasil diperbarui dan email telah dikirim.')->autoclose(2000)->toToast();
                } catch (\Exception $e) {
                    Alert::error('Error', 'Email gagal dikirim, tetapi data berhasil diperbarui.')->toToast()->autoclose(3000)->timerProgressBar();
                }
            } else {
                // Jika email tidak valid atau kosong, beri tahu pengguna
                Alert::info('Info', 'Email kosong. Data berhasil diperbarui, tetapi email tidak dikirim.')->toToast()->autoclose(3000)->timerProgressBar();
            }

            return redirect()->route('pengajuan.index');
        }

        // Jika tidak ada role yang cocok
        return redirect()->back()->with('error', 'Akses ditolak.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Pengajuan $pengajuan)
    {
        $user = auth()->user();
        if (!$user->is_admin && (int) $pengajuan->user_id !== (int) $user->id) {
            abort(403, 'Anda tidak memiliki akses untuk menghapus pengajuan ini.');
        }

        if (!$user->is_admin && $this->isPengajuanCompleted($pengajuan)) {
            Alert::warning('Tidak Dapat Dihapus', 'Pengajuan yang sudah diterima/selesai tidak dapat dihapus lagi.')->autoclose(3000)->toToast();
            return redirect()->route('pengajuan.index');
        }

        $pengajuanId = $pengajuan->id;
        $publikasiId = $pengajuan->publikasi?->id;
        $pengajuan->delete();

        SimKinerjaService::hapusByPrefix("sihumas-verifikasi-{$pengajuanId}");
        if ($publikasiId) {
            SimKinerjaService::hapusByPrefix("sihumas-pelaporan-{$publikasiId}");
            SimKinerjaService::hapusByPrefix("sihumas-validasi-{$publikasiId}");
        }

        Alert::success('SUSSCESS', 'data deleted successfully')->autoclose(2000)->toToast()->timerProgressBar();
        return redirect()->route('pengajuan.index');
    }
}
