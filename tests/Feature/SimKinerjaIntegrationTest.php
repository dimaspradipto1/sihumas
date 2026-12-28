<?php

namespace Tests\Feature;

use App\Models\Pengajuan;
use App\Models\Publikasi;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SimKinerjaIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    private function buildSsoToken(array $payload, string $secret): string
    {
        $encodedPayload = rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=');
        $signature = rtrim(strtr(base64_encode(hash_hmac('sha256', $encodedPayload, $secret, true)), '+/', '-_'), '=');
        return $encodedPayload . '.' . $signature;
    }

    public function test_sso_callback_logs_in_valid_user_and_blocks_replay_or_bad_signature(): void
    {
        $secret = 'LHGkhKaVdcvI1YBFPAxgeLVS7qDF3zVCNUcSMcnpoQ262B2e';
        Config::set('services.simkinerja.sso_secret', $secret);

        $user = User::factory()->create([
            'email' => 'humas.sso@uis.ac.id',
            'is_humas' => true,
        ]);

        $token = $this->buildSsoToken([
            'email' => $user->email,
            'exp' => time() + 60,
            'nonce' => 'nonce-' . uniqid(),
        ], $secret);

        // 1. Login sukses
        $resp = $this->get(route('sso.callback', ['token' => $token]));
        $resp->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        // 2. Replay attack dengan nonce yang sama harus ditolak
        $this->get(route('logout'));
        $replayResp = $this->get(route('sso.callback', ['token' => $token]));
        $replayResp->assertStatus(403)->assertSee('Token SSO sudah pernah digunakan.');
        $this->assertGuest();

        // 3. Signature salah harus ditolak
        $badToken = $this->buildSsoToken([
            'email' => $user->email,
            'exp' => time() + 60,
            'nonce' => 'nonce-' . uniqid(),
        ], 'wrong-secret');
        $badResp = $this->get(route('sso.callback', ['token' => $badToken]));
        $badResp->assertStatus(403)->assertSee('Tanda tangan SSO tidak cocok');
        $this->assertGuest();
    }

    public function test_pelaporan_and_validasi_send_activity_log_to_simkinerja(): void
    {
        Config::set('services.simkinerja.url', 'https://simkinerja.uisbatam.com');
        Config::set('services.simkinerja.api_key', 'test-api-key-123');

        Http::fake([
            'https://simkinerja.uisbatam.com/api/v1/integrations/kegiatan-harian' => Http::response(['status' => 'ok'], 200),
        ]);

        $admin = User::factory()->create(['is_admin' => true, 'is_humas' => false, 'email' => 'admin.kinerja@uis.ac.id']);
        $humas = User::factory()->create(['is_admin' => false, 'is_humas' => true, 'email' => 'humas.kinerja@uis.ac.id']);

        $pengajuan = Pengajuan::create([
            'user_id' => $admin->id,
            'unit_kegiatan' => 'BAAK',
            'nama_kegiatan' => 'Dokumentasi',
            'judul_kegiatan' => 'Wisuda Sarjana UIS',
            'tgl_awal' => now()->toDateString(),
            'tgl_selesai' => now()->toDateString(),
            'jam_kegiatan' => '08:00',
            'waktu_selesai' => '12:00',
            'status' => 'diterima',
            'petugas_ditugaskan' => $humas->name,
            'pic_petugas' => [['nama' => $humas->name, 'no_wa' => '081234567890', 'peran' => 'dokumentasi']],
        ]);

        $publikasi = Publikasi::create([
            'pengajuan_id' => $pengajuan->id,
            'user_id' => $admin->id,
        ]);

        // 1. Humas submit pelaporan -> harus mengirim log ke SIM Kinerja
        $this->actingAs($humas)->put(route('publikasi.update', $publikasi->id), [
            'link_dokumentasi' => 'https://drive.google.com/drive/folders/abc123',
        ])->assertRedirect(route('publikasi.index'));

        // 2. Admin memvalidasi disetujui -> harus mengirim log validasi ke SIM Kinerja
        $this->actingAs($admin)->post(route('publikasi.validasi', $publikasi->id), [
            'status_validasi' => 'disetujui',
        ])->assertRedirect();

        Http::assertSentCount(2);
        Http::assertSent(function (HttpRequest $request) use ($humas, $pengajuan) {
            return $request->url() === 'https://simkinerja.uisbatam.com/api/v1/integrations/kegiatan-harian'
                && $request->hasHeader('X-API-Key', 'test-api-key-123')
                && $request->hasHeader('User-Agent', 'UIS-SIHUMAS-Integration/1.0')
                && $request['source_app'] === 'sihumas'
                && $request['user_identifier'] === $humas->email
                && $request['user_name'] === $humas->name
                && $request['tanggal'] === $pengajuan->tgl_awal
                && str_contains($request['uraian_tugas'], 'Wisuda Sarjana UIS');
        });
    }

    public function test_desain_report_with_link_desain_sends_activity_log_to_simkinerja(): void
    {
        Config::set('services.simkinerja.url', 'https://simkinerja.uisbatam.com');
        Config::set('services.simkinerja.api_key', 'test-api-key-123');

        Http::fake([
            'https://simkinerja.uisbatam.com/api/v1/integrations/kegiatan-harian' => Http::response(['status' => 'ok'], 200),
        ]);

        $humas = User::factory()->create(['is_admin' => false, 'is_humas' => true, 'email' => 'andi.desain@uis.ac.id']);
        $pengajuan = Pengajuan::create([
            'user_id' => $humas->id,
            'unit_kegiatan' => 'BAAK',
            'nama_kegiatan' => 'Desain',
            'judul_kegiatan' => 'Flyer Seminar Nasional',
            'tgl_awal' => now()->toDateString(),
            'tgl_selesai' => now()->toDateString(),
            'status' => 'diterima',
            'petugas_ditugaskan' => $humas->name,
            'pic_petugas' => [['nama' => $humas->name, 'no_wa' => '081234567890', 'peran' => 'desain']],
        ]);

        $publikasi = Publikasi::create([
            'pengajuan_id' => $pengajuan->id,
            'user_id' => $humas->id,
        ]);

        $this->actingAs($humas)->put(route('publikasi.update', $publikasi->id), [
            'link_desain' => 'https://drive.google.com/file/d/desain123/view',
        ])->assertRedirect(route('publikasi.index'));

        Http::assertSentCount(1);
        Http::assertSent(function (HttpRequest $request) use ($humas) {
            return $request['user_identifier'] === $humas->email
                && $request['as_standalone'] === true
                && $request['status'] === 'Menunggu Validasi'
                && $request['url_external'] === 'https://drive.google.com/file/d/desain123/view'
                && str_contains($request['hasil_kerja'], 'Pelaporan Desain')
                && str_contains($request['uraian_tugas'], 'Flyer Seminar Nasional');
        });
    }

    public function test_deleting_publikasi_calls_simkinerja_delete_by_prefix(): void
    {
        Config::set('services.simkinerja.url', 'https://simkinerja.uisbatam.com');
        Config::set('services.simkinerja.api_key', 'test-api-key-123');

        Http::fake([
            'https://simkinerja.uisbatam.com/api/v1/integrations/kegiatan-harian/delete' => Http::response(['status' => 'ok'], 200),
        ]);

        $admin = User::factory()->create(['is_admin' => true, 'is_humas' => false]);
        $pengajuan = Pengajuan::create([
            'user_id' => $admin->id,
            'unit_kegiatan' => 'BAAK',
            'nama_kegiatan' => 'Desain',
            'judul_kegiatan' => 'Hapus Test',
            'tgl_awal' => now()->toDateString(),
            'tgl_selesai' => now()->toDateString(),
            'status' => 'diterima',
        ]);
        $publikasi = Publikasi::create([
            'pengajuan_id' => $pengajuan->id,
            'user_id' => $admin->id,
        ]);

        $this->actingAs($admin)->delete(route('publikasi.destroy', $publikasi->id))
            ->assertRedirect(route('publikasi.index'));

        Http::assertSent(function (HttpRequest $request) use ($publikasi) {
            return $request->url() === 'https://simkinerja.uisbatam.com/api/v1/integrations/kegiatan-harian/delete'
                && $request['source_app'] === 'sihumas'
                && $request['external_ref_prefix'] === "sihumas-pelaporan-{$publikasi->id}";
        });
    }

    public function test_backfill_simkinerja_command_supports_dry_run_and_sync(): void
    {
        Config::set('services.simkinerja.url', 'https://simkinerja.uisbatam.com');
        Config::set('services.simkinerja.api_key', 'test-api-key-123');

        Http::fake([
            'https://simkinerja.uisbatam.com/api/v1/integrations/kegiatan-harian' => Http::response(['status' => 'ok'], 200),
        ]);

        $pic = User::factory()->create(['name' => 'Habib Backfill Test', 'email' => 'habib.backfill@uis.ac.id', 'is_humas' => true]);
        $pengajuan = Pengajuan::create([
            'user_id' => $pic->id,
            'unit_kegiatan' => 'BAAK',
            'nama_kegiatan' => 'Dokumentasi',
            'judul_kegiatan' => 'Backfill Test Event',
            'tgl_awal' => now()->toDateString(),
            'tgl_selesai' => now()->toDateString(),
            'status' => 'diterima',
            'petugas_ditugaskan' => $pic->name,
            'pic_petugas' => [['nama' => $pic->name, 'no_wa' => '081234567890', 'peran' => 'dokumentasi']],
        ]);
        Publikasi::create([
            'pengajuan_id' => $pengajuan->id,
            'user_id' => $pic->id,
            'link_dokumentasi' => 'https://drive.google.com/drive/folders/backfill',
            'status_validasi' => 'disetujui',
        ]);

        // Dry-run tidak mengirim HTTP request
        $this->artisan('simkinerja:backfill --dry-run')->assertExitCode(0);
        Http::assertNothingSent();

        // Eksekusi backfill mengirim ke SIM Kinerja
        $this->artisan('simkinerja:backfill')->assertExitCode(0);
        Http::assertSent(function (HttpRequest $request) use ($pic) {
            return $request->url() === 'https://simkinerja.uisbatam.com/api/v1/integrations/kegiatan-harian'
                && $request['user_identifier'] === $pic->email
                && $request['status'] === 'Disetujui';
        });
    }
}
