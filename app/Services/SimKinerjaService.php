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

        self::logKegiatanHarian([
            'user_identifier' => $actor->email,
            'user_name' => $actor->name,
            'uraian_tugas' => "Pelaporan {$jenis} - {$judul}",
            'external_ref' => "sihumas-pelaporan-{$publikasi->id}-user-{$actor->id}",
            'kategori' => 'Rutinitas',
            'tanggal' => $tanggalPelaksanaan,
            'waktu_mulai' => $waktuMulai,
            'waktu_selesai' => $waktuSelesai,
            'url_external' => route('publikasi.show', $target),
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
}
