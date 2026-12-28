<?php

namespace App\Console\Commands;

use App\Models\Publikasi;
use App\Models\User;
use App\Services\SimKinerjaService;
use Illuminate\Console\Command;

class BackfillSimKinerjaCommand extends Command
{
    protected $signature = 'simkinerja:backfill {--dry-run : Hanya cek jumlah data tanpa mengirim}';
    protected $description = 'Sinkronkan seluruh riwayat pelaporan SIHUMAS lama ke SIM Kinerja (aman anti-duplikat)';

    public function handle(): int
    {
        if (!SimKinerjaService::isConfigured()) {
            $this->error('SIMKINERJA_URL atau SIMKINERJA_API_KEY belum dikonfigurasi di .env SIHUMAS.');
            return self::FAILURE;
        }

        $publikasis = Publikasi::with(['pengajuan', 'user'])
            ->where(function ($q) {
                $q->whereNotNull('upload_laporan')
                    ->orWhereNotNull('link_dokumentasi')
                    ->orWhereNotNull('link_publikasi')
                    ->orWhereNotNull('dokumentasi_files')
                    ->orWhereIn('status_validasi', ['disetujui', 'menunggu_validasi', 'perlu_revisi'])
                    ->orWhereHas('pengajuan', fn ($pq) => $pq->whereNotNull('link_desain'));
            })
            ->orderBy('id')
            ->get();

        $this->info("Ditemukan {$publikasis->count()} pelaporan SIHUMAS untuk disinkronkan.");

        $allUsers = User::all();
        $sent = 0;

        foreach ($publikasis as $pub) {
            $pengajuan = $pub->pengajuan;
            $actors = collect();

            // 1. Ambil seluruh PIC Humas yang ditugaskan pada pengajuan
            $picList = is_array($pengajuan?->pic_petugas) ? $pengajuan->pic_petugas : [];
            foreach ($picList as $pic) {
                $picName = trim((string) ($pic['nama'] ?? $pic['name'] ?? ''));
                if ($picName === '') {
                    continue;
                }
                $basePicName = trim(explode(',', $picName)[0]);
                if ($basePicName === '') {
                    continue;
                }
                $matched = $allUsers->first(fn ($u) => stripos((string) $u->name, $basePicName) !== false);
                if ($matched) {
                    $actors->push($matched);
                }
            }

            // 2. Fallback ke user pelapor jika PIC kosong
            if ($actors->isEmpty() && $pub->user) {
                $actors->push($pub->user);
            }

            foreach ($actors->unique('id') as $actor) {
                if ($this->option('dry-run')) {
                    $this->line("[DRY-RUN] Publikasi #{$pub->id} -> {$actor->name} ({$pub->status_validasi})");
                } else {
                    SimKinerjaService::logPelaporan($pub, $actor);
                    usleep(120000); // jeda 0.12 dtk agar server tetap ringan
                }
                $sent++;
            }
        }

        $this->info("Selesai! Total {$sent} catatan kinerja " . ($this->option('dry-run') ? 'akan dikirim.' : 'berhasil disinkronkan ke SIM Kinerja.'));

        return self::SUCCESS;
    }
}
