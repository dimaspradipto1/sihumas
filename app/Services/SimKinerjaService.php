<?php

namespace App\Services;

use App\Models\Pengajuan;
use App\Models\Publikasi;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SimKinerjaService
{
    public static function isConfigured(): bool
    {
        return filled(config('services.simkinerja.url'))
            && filled(config('services.simkinerja.api_key'));
    }

    /**
     * Kirim satu log kegiatan harian ke SIM Kinerja secara aman (non-blocking pada error).
     */
    public static function logKegiatanHarian(array $payload): void
    {
        if (!self::isConfigured()) {
            return;
        }

        $baseUrl = rtrim((string) config('services.simkinerja.url'), '/');
        $apiKey = (string) config('services.simkinerja.api_key');

        try {
            $response = Http::timeout(5)
                ->withHeaders([
                    'X-API-Key' => $apiKey,
                    'Accept' => 'application/json',
                    'User-Agent' => 'UIS-SIHUMAS-Integration/1.0',
                ])
                ->post($baseUrl . '/api/v1/integrations/kegiatan-harian', array_merge([
                    'source_app' => 'sihumas',
                    'kategori' => 'Rutinitas',
                    'tanggal' => now()->format('Y-m-d'),
                ], $payload));

            if ($response->failed()) {
                Log::warning('SIM Kinerja API returned non-success status', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'external_ref' => $payload['external_ref'] ?? null,
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim log kinerja ke SIM Kinerja: ' . $e->getMessage(), [
                'external_ref' => $payload['external_ref'] ?? null,
            ]);
        }
    }

    /**
     * Catat kinerja saat staf Humas / Admin melaporkan hasil kegiatan.
     */
    public static function logPelaporan(Publikasi $publikasi, ?User $actor = null): void
    {
        $actor ??= auth()->user();
        if (!$actor || empty($actor->email)) {
            return;
        }

        $pengajuan = $publikasi->pengajuan;
        $jenis = $pengajuan?->nama_kegiatan ?? 'Kegiatan';
        $judul = $pengajuan?->nama_kegiatan_display ?? ('Pelaporan #' . $publikasi->id);
        $target = !empty($publikasi->slug) ? $publikasi->slug : $publikasi->id;

        $waktuMulai = !empty($pengajuan?->jam_kegiatan) ? substr((string) $pengajuan->jam_kegiatan, 0, 5) : now()->format('H:i');
        $waktuSelesai = !empty($pengajuan?->waktu_selesai) ? substr((string) $pengajuan->waktu_selesai, 0, 5) : now()->format('H:i');
        $tanggalPelaksanaan = !empty($pengajuan?->tgl_awal)
            ? \Carbon\Carbon::parse($pengajuan->tgl_awal)->format('Y-m-d')
            : now()->format('Y-m-d');

        // Ambil link hasil kerja sesuai jenis pengajuan di SIHUMAS
        $firstPubLink = null;
        if (!empty($publikasi->link_publikasi)) {
            $decoded = json_decode((string) $publikasi->link_publikasi, true);
            $firstPubLink = is_array($decoded) ? ($decoded[0] ?? null) : trim((string) $publikasi->link_publikasi);
        }
        $jenisLower = strtolower((string) $jenis);
        $linkHasil = match (true) {
            str_contains($jenisLower, 'desain')      => $pengajuan?->link_desain ?: ($publikasi->link_dokumentasi ?: $firstPubLink),
            str_contains($jenisLower, 'dokumentasi') => $publikasi->link_dokumentasi ?: ($firstPubLink ?: $pengajuan?->link_desain),
            default                                  => $firstPubLink ?: ($publikasi->link_dokumentasi ?: $pengajuan?->link_desain),
        };
        $statusSim = match ($publikasi->status_validasi) {
            'disetujui'    => 'Disetujui',
            'perlu_revisi' => 'Perlu Revisi',
            'ditolak'      => 'Ditolak',
            default        => 'Menunggu Validasi',
        };

        self::logKegiatanHarian([
            'user_identifier' => $actor->email,
            'user_name'       => $actor->name,
            'uraian_tugas'    => "Pelaporan {$jenis} - {$judul}",
            'external_ref'    => "sihumas-pelaporan-{$publikasi->id}-user-{$actor->id}",
            'as_standalone'   => true,
            'kategori'        => 'Rutinitas',
            'tanggal'         => $tanggalPelaksanaan,
            'waktu_mulai'     => $waktuMulai,
            'waktu_selesai'   => $waktuSelesai,
            'status'          => $statusSim,
            'url_external'    => $linkHasil ?: route('publikasi.show', $target),
            'hasil_kerja'     => $publikasi->upload_laporan ?: "Pelaporan {$jenis} selesai diunggah pada SIHUMAS.",
        ]);
    }

    /**
     * Catat kinerja saat Admin memvalidasi laporan kegiatan.
     */
    public static function logValidasi(Publikasi $publikasi, ?User $admin = null): void
    {
        $admin ??= auth()->user();
        if (!$admin || empty($admin->email)) {
            return;
        }

        $pengajuan = $publikasi->pengajuan;
        $judul = $pengajuan?->nama_kegiatan_display ?? ('Pelaporan #' . $publikasi->id);
        $target = !empty($publikasi->slug) ? $publikasi->slug : $publikasi->id;

        self::logKegiatanHarian([
            'user_identifier' => $admin->email,
            'user_name' => $admin->name,
            'uraian_tugas' => "Validasi Pelaporan Humas - {$judul}",
            'external_ref' => "sihumas-validasi-{$publikasi->id}-admin-{$admin->id}",
            'kategori' => 'Rutinitas',
            'tanggal' => now()->format('Y-m-d'),
            'waktu_mulai' => now()->format('H:i'),
            'waktu_selesai' => now()->format('H:i'),
            'url_external' => route('publikasi.show', $target),
        ]);
    }

    /**
     * Catat kinerja saat Admin memverifikasi & menugaskan PIC pengajuan.
     */
    public static function logVerifikasiPengajuan(Pengajuan $pengajuan, ?User $admin = null): void
    {
        $admin ??= auth()->user();
        if (!$admin || empty($admin->email)) {
            return;
        }

        $judul = $pengajuan->nama_kegiatan_display ?? ('Pengajuan #' . $pengajuan->id);

        self::logKegiatanHarian([
            'user_identifier' => $admin->email,
            'user_name' => $admin->name,
            'uraian_tugas' => "Verifikasi & Penugasan ({$pengajuan->nama_kegiatan}) - {$judul}",
            'external_ref' => "sihumas-verifikasi-{$pengajuan->id}-admin-{$admin->id}",
            'kategori' => 'Rutinitas',
            'tanggal' => now()->format('Y-m-d'),
            'waktu_mulai' => now()->format('H:i'),
            'waktu_selesai' => now()->format('H:i'),
            'url_external' => route('pengajuan.show', $pengajuan->id),
        ]);
    }

    /**
     * Hapus log kinerja terkait di SIM Kinerja berdasarkan prefix external_ref.
     */
    public static function hapusByPrefix(string $prefix): void
    {
        if (!self::isConfigured()) {
            return;
        }

        try {
            Http::timeout(5)
                ->withHeaders([
                    'X-API-Key'  => (string) config('services.simkinerja.api_key'),
                    'Accept'     => 'application/json',
                    'User-Agent' => 'UIS-SIHUMAS-Integration/1.0',
                ])
                ->post(rtrim((string) config('services.simkinerja.url'), '/') . '/api/v1/integrations/kegiatan-harian/delete', [
                    'source_app'          => 'sihumas',
                    'external_ref_prefix' => $prefix,
                ]);
        } catch (\Throwable $e) {
            Log::warning('Gagal sync hapus ke SIM Kinerja: ' . $e->getMessage());
        }
    }
}
