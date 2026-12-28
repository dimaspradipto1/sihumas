<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SsoCallbackController extends Controller
{
    public function handle(Request $request)
    {
        $token = (string) $request->query('token', '');
        $secret = (string) config('services.simkinerja.sso_secret', '');

        if ($token === '' || $secret === '' || !str_contains($token, '.')) {
            return redirect('/login')->with('error', 'Token SSO tidak valid.');
        }

        [$encodedPayload, $signature] = explode('.', $token, 2);
        $expectedSig = rtrim(strtr(base64_encode(hash_hmac('sha256', $encodedPayload, $secret, true)), '+/', '-_'), '=');

        if (!hash_equals($expectedSig, $signature)) {
            return redirect('/login')->with('error', 'Tanda tangan SSO tidak cocok.');
        }

        $payload = json_decode(base64_decode(strtr($encodedPayload, '-_', '+/')), true);
        if (!is_array($payload) || empty($payload['exp']) || time() > (int) $payload['exp']) {
            return redirect('/login')->with('error', 'Sesi SSO sudah kadaluarsa. Silakan coba lagi.');
        }

        // Cegah replay attack (token hanya boleh dipakai 1 kali)
        $nonce = $payload['nonce'] ?? null;
        if (!$nonce || !Cache::add('uis_sso_nonce_' . $nonce, true, 120)) {
            return redirect('/login')->with('error', 'Token SSO sudah pernah digunakan.');
        }

        $email = trim((string) ($payload['email'] ?? ''));
        $username = trim((string) ($payload['username'] ?? ''));
        $hasUsernameCol = Schema::hasColumn('users', 'username');

        if ($email === '' && (!$hasUsernameCol || $username === '')) {
            return redirect('/login')->with('error', 'Identitas akun SSO tidak ditemukan.');
        }

        $user = User::query()
            ->where(function ($q) use ($email, $username, $hasUsernameCol) {
                if ($email !== '') {
                    $q->where('email', $email);
                }
                if ($hasUsernameCol && $username !== '') {
                    $email !== '' ? $q->orWhere('username', $username) : $q->where('username', $username);
                }
            })
            ->first();

        if (!$user) {
            return redirect('/login')->with('error', 'Akun Anda belum terdaftar pada modul ini. Hubungi LPTI UIS.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended('/dashboard');
    }
}
