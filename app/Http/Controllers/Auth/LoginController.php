<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use App\Models\User;
use GuzzleHttp\Client;
use Throwable;

class LoginController extends Controller
{
    public function index(Request $request)
    {
        $turnstileConfigured = trim((string) config('services.turnstile.site_key')) !== ''
            && trim((string) config('services.turnstile.secret_key')) !== '';
        $lockoutSeconds = $this->activeLockoutSeconds($this->limiterKey($request->ip()));

        return view('auth.login', compact('turnstileConfigured', 'lockoutSeconds'));
    }

    public function authenticate(Request $request)
    {
        $limiterKey = $this->limiterKey($request->ip());
        $remaining = $this->activeLockoutSeconds($limiterKey);
        if ($remaining > 0) {
            return $this->lockoutResponse($request, $remaining);
        }

        $credentials = $request->validate([
            'nik' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'max:1000'],
        ]);

        $siteKey = trim((string) config('services.turnstile.site_key'));
        $secretKey = trim((string) config('services.turnstile.secret_key'));
        if (!$siteKey || !$secretKey) {
            return back()->withErrors([
                'nik' => 'Login belum dapat digunakan karena verifikasi keamanan belum dikonfigurasi. Hubungi administrator TI.',
            ])->onlyInput('nik');
        }

        $token = $request->input('cf-turnstile-response');
        if (!is_string($token) || trim($token) === '' || strlen($token) > 2048 || !$this->verifyTurnstile($token, $secretKey, $request)) {
            return $this->failedAttempt(
                $request,
                $limiterKey,
                'Verifikasi keamanan gagal atau kedaluwarsa. Silakan coba kembali.'
            );
        }

        $user = User::where('nik', $credentials['nik'])
            ->where('status_hapus', 0)
            ->where('freeze', 0)
            ->first();

        if (!$user || !Hash::check(
            $credentials['password'],
            $user->password_hash
        )) {
            return $this->failedAttempt($request, $limiterKey, 'NIK atau password tidak valid.');
        }

        RateLimiter::clear($limiterKey . ':attempts');
        RateLimiter::clear($limiterKey . ':lockout');
        Cache::forget($limiterKey . ':level');
        Auth::login($user);

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    private function failedAttempt(Request $request, $limiterKey, $message)
    {
        $attemptKey = $limiterKey . ':attempts';
        $levelKey = $limiterKey . ':level';
        $level = (int) Cache::get($levelKey, 0);
        $attemptLimit = $level === 0 ? 3 : 2;
        $attempts = RateLimiter::hit($attemptKey, 900);
        Cache::put($levelKey, $level, 2592000);

        if ($attempts >= $attemptLimit) {
            $waitSeconds = min(60 * (2 ** min($level, 11)), 86400);
            Cache::put($levelKey, min($level + 1, 11), 2592000);
            RateLimiter::clear($attemptKey);
            RateLimiter::hit($limiterKey . ':lockout', $waitSeconds);

            return $this->lockoutResponse($request, $waitSeconds);
        }

        return back()->withErrors(['nik' => $message])->onlyInput('nik');
    }

    private function limiterKey($ip)
    {
        return 'login:ip:' . hash('sha256', (string) $ip);
    }

    private function activeLockoutSeconds($limiterKey)
    {
        $lockoutKey = $limiterKey . ':lockout';

        return RateLimiter::tooManyAttempts($lockoutKey, 1)
            ? RateLimiter::availableIn($lockoutKey)
            : 0;
    }

    private function lockoutResponse(Request $request, $seconds)
    {
        return back()->withErrors([
            'nik' => 'Terlalu banyak percobaan login.',
        ])->with('login_lockout_seconds', (int) $seconds)->onlyInput('nik');
    }

    private function verifyTurnstile($token, $secretKey, Request $request)
    {
        try {
            $client = new Client(['connect_timeout' => 3, 'timeout' => 5, 'http_errors' => false]);
            $response = $client->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'form_params' => [
                    'secret' => $secretKey,
                    'response' => $token,
                    'remoteip' => $request->ip(),
                ],
            ]);

            if ($response->getStatusCode() !== 200) {
                return false;
            }

            $result = json_decode((string) $response->getBody(), true);
            // The Turnstile token is bound to the hostname that rendered the login page.
            // Compare with this request host so localhost and 127.0.0.1 work consistently.
            $expectedHost = $request->getHost();
            $actualHost = isset($result['hostname']) && is_string($result['hostname'])
                ? strtolower(rtrim($result['hostname'], '.'))
                : '';

            return is_array($result)
                && !empty($result['success'])
                && isset($result['action'])
                && $result['action'] === 'login'
                && is_string($expectedHost)
                && hash_equals(strtolower(rtrim($expectedHost, '.')), $actualHost);
        } catch (Throwable $exception) {
            // Fail closed without logging request data, which may contain the Turnstile token.
            return false;
        }
    }
}
