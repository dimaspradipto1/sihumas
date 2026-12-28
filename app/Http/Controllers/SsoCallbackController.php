<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class SsoCallbackController extends Controller
{
    public function handle(Request $request)
    {
        $token = (string) $request->query('token', '');
        $secret = (string) (config('services.simkinerja.sso_secret') ?: env('UIS_SSO_SECRET', ''));

        if ($secret === '') {
            return $this->fail('UIS_SSO_SECRET belum terbaca di SIHUMAS. Jalankan php artisan config:clear di cPanel SIHUMAS.');
        }

        if ($token === '' || !str_contains($token, '.')) {
            return $this->fail('Token SSO tidak valid.');
        }

        [$encodedPayload, $signature] = explode('.', $token, 2);
        $expectedSig = rtrim(strtr(base64_encode(hash_hmac('sha256', $encodedPayload, $secret, true)), '+/', '-_'), '=');

        if (!hash_equals($expectedSig, $signature)) {
            return $this->fail('Tanda tangan SSO tidak cocok (cek UIS_SSO_SECRET di .env SIHUMAS).');
        }

        $payload = json_decode(base64_decode(strtr($encodedPayload, '-_', '+/')), true);
        if (!is_array($payload) || empty($payload['exp']) || time() > (int) $payload['exp']) {
            return $this->fail('Sesi SSO kadaluarsa (> 60 detik). Silakan klik ulang kartu SIHUMAS dari Portal SIM Kinerja.');
        }

        $nonce = $payload['nonce'] ?? null;
        if (!$nonce || !Cache::add('uis_sso_nonce_' . $nonce, true, 120)) {
            return $this->fail('Token SSO sudah pernah digunakan.');
        }

        // 1. Cocokkan berdasarkan email (atau username jika kolom ada)
        $query = User::where('email', $payload['email'] ?? '');
        if (!empty($payload['username']) && Schema::hasColumn('users', 'username')) {
            $query->orWhere('username', $payload['username']);
        }
        $user = $query->first();

        // 2. Fallback: cocokkan nama inti tanpa gelar jika email di SIHUMAS berbeda
        if (!$user && !empty($payload['name'])) {
            $targetBase = $this->baseName($payload['name']);
            if (mb_strlen($targetBase) >= 4) {
                $user = User::all()->first(fn ($u) => $this->baseName((string) $u->name) === $targetBase);
            }
        }

        if (!$user) {
            return $this->fail('Akun "' . ($payload['name'] ?? $payload['email'] ?? '-') . '" belum terdaftar di SIHUMAS.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(url('/dashboard'));
    }

    private function fail(string $message)
    {
        $loginUrl = Route::has('login') ? route('login') : url('/');
        return response(
            '<div style="font-family:system-ui,sans-serif;max-width:520px;margin:80px auto;padding:24px;border:1px solid #fecaca;background:#fef2f2;border-radius:10px;color:#991b1b;">'
            . '<h3 style="margin-top:0;">SSO Login SIHUMAS Gagal</h3>'
            . '<p>' . e($message) . '</p>'
            . '<a href="' . e($loginUrl) . '" style="display:inline-block;margin-top:8px;padding:8px 14px;background:#046B26;color:#fff;text-decoration:none;border-radius:6px;">Buka Halaman Login SIHUMAS</a>'
            . '</div>',
            403
        );
    }

    private function baseName(string $fullName): string
    {
        $beforeComma = explode(',', $fullName)[0] ?? $fullName;
        $cleaned = preg_replace('/^(prof\.|dr\.|drs\.|dra\.|ir\.|h\.|hj\.)\s*/iu', '', trim($beforeComma));
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $cleaned)));
    }
}