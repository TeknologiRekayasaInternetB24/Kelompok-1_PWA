<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ForgotPasswordController extends Controller
{
    private const OTP_TTL_MINUTES = 10;

    private const MAX_ATTEMPTS = 5;

    public function showForgotForm(): View
    {
        return view('frontend.auth.forgot_password');
    }

    public function sendEmailCode(Request $request): RedirectResponse
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $user = User::where('email', $validated['email'])
            ->where('is_active', true)
            ->first();

        if (! $user) {
            return back()->withInput()->withErrors([
                'email' => 'Email tidak terdaftar atau akun sedang dinonaktifkan.',
            ]);
        }

        $otp = (string) random_int(100000, 999999);
        Cache::put($this->cacheKey($user->id), [
            'hash' => Hash::make($otp),
            'channel' => 'email',
            'attempts' => 0,
        ], now()->addMinutes(self::OTP_TTL_MINUTES));

        $mailSent = true;
        try {
            Mail::raw(
                "Halo {$user->name},\n\nKode verifikasi reset sandi Adzra Camping Anda adalah: {$otp}\nKode ini berlaku selama ".self::OTP_TTL_MINUTES." menit. Jangan bagikan kepada siapa pun.",
                fn ($message) => $message->to($user->email)->subject('Kode Verifikasi Lupa Sandi - Adzra Camping')
            );
        } catch (\Throwable $e) {
            $mailSent = false;
            Log::warning('password.reset_email_failed', ['user_id' => $user->id, 'error' => $e->getMessage()]);
        }

        Log::info('password.reset_otp_generated', ['user_id' => $user->id, 'channel' => 'email']);

        $request->session()->put('pwd_reset_email', $user->email);
        $request->session()->forget(['pwd_reset_wa_url', 'pwd_reset_verified_user_id', 'pwd_reset_verified_at']);

        return redirect()->route('password.verify')->with(
            $mailSent ? 'success' : 'warning',
            $mailSent
                ? 'Kode verifikasi 6 digit telah dikirim ke email Anda. Periksa kotak masuk/spam.'
                : 'Pengiriman email mengalami kendala. Silakan gunakan opsi kirim kode lewat WhatsApp di bawah.'
        );
    }

    public function showVerifyForm(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get('pwd_reset_email');
        if (! $email) {
            return redirect()->route('password.forgot');
        }

        $user = User::where('email', $email)->where('is_active', true)->first();
        if (! $user) {
            $request->session()->forget('pwd_reset_email');

            return redirect()->route('password.forgot');
        }

        return view('frontend.auth.verify_reset_code', [
            'maskedEmail' => $this->maskEmail($user->email),
            'maskedPhone' => $user->phone ? $this->maskPhone($user->phone) : null,
            'hasPhone' => filled($user->phone),
            'waUrl' => $request->session()->get('pwd_reset_wa_url'),
        ]);
    }

    public function sendWhatsappCode(Request $request): RedirectResponse
    {
        $email = $request->session()->get('pwd_reset_email');
        $user = $email ? User::where('email', $email)->where('is_active', true)->first() : null;

        if (! $user) {
            return redirect()->route('password.forgot');
        }

        if (blank($user->phone)) {
            return back()->withErrors([
                'code' => 'Akun ini belum memiliki nomor WhatsApp terdaftar.',
            ]);
        }

        $otp = (string) random_int(100000, 999999);
        Cache::put($this->cacheKey($user->id), [
            'hash' => Hash::make($otp),
            'channel' => 'whatsapp',
            'attempts' => 0,
        ], now()->addMinutes(self::OTP_TTL_MINUTES));

        $waDigits = preg_replace('/\D+/', '', (string) $user->phone);
        if (str_starts_with($waDigits, '0')) {
            $waDigits = '62'.substr($waDigits, 1);
        }

        $message = "Kode verifikasi lupa sandi Adzra Camping Anda adalah: {$otp} (berlaku ".self::OTP_TTL_MINUTES.' menit).';
        $waUrl = 'https://wa.me/'.$waDigits.'?text='.urlencode($message);

        Log::info('password.reset_otp_generated', ['user_id' => $user->id, 'channel' => 'whatsapp']);

        $request->session()->put('pwd_reset_wa_url', $waUrl);

        return redirect()->route('password.verify')
            ->with('success', 'Kode verifikasi WhatsApp telah dibuat untuk nomor '.$this->maskPhone($user->phone).'. Klik tombol Buka WhatsApp untuk melihat/mengirim pesan kode.');
    }

    public function verifyCode(Request $request): RedirectResponse
    {
        $email = $request->session()->get('pwd_reset_email');
        $user = $email ? User::where('email', $email)->where('is_active', true)->first() : null;

        if (! $user) {
            return redirect()->route('password.forgot');
        }

        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => 'Kode verifikasi wajib diisi.',
            'code.digits' => 'Kode verifikasi harus berupa 6 digit angka.',
        ]);

        $key = $this->cacheKey($user->id);
        $entry = Cache::get($key);

        if (! is_array($entry) || ($entry['attempts'] ?? 0) >= self::MAX_ATTEMPTS) {
            Cache::forget($key);

            return back()->withErrors([
                'code' => 'Kode verifikasi sudah kedaluwarsa atau terlalu banyak percobaan. Silakan kirim ulang kode.',
            ]);
        }

        if (! Hash::check($validated['code'], (string) ($entry['hash'] ?? ''))) {
            $entry['attempts'] = ($entry['attempts'] ?? 0) + 1;
            Cache::put($key, $entry, now()->addMinutes(self::OTP_TTL_MINUTES));

            return back()->withErrors([
                'code' => 'Kode verifikasi tidak cocok. Periksa kembali atau kirim kode lewat WhatsApp.',
            ]);
        }

        Cache::forget($key);
        $request->session()->forget(['pwd_reset_email', 'pwd_reset_wa_url']);
        $request->session()->put([
            'pwd_reset_verified_user_id' => $user->id,
            'pwd_reset_verified_at' => now()->timestamp,
        ]);

        return redirect()->route('password.reset.form')
            ->with('success', 'Kode terverifikasi! Silakan masukkan sandi baru Anda.');
    }

    public function showResetForm(Request $request): View|RedirectResponse
    {
        if (! $this->verifiedUser($request)) {
            return redirect()->route('password.forgot')
                ->withErrors(['email' => 'Sesi verifikasi sudah berakhir. Silakan ulangi proses lupa sandi.']);
        }

        return view('frontend.auth.reset_password');
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $user = $this->verifiedUser($request);
        if (! $user) {
            return redirect()->route('password.forgot')
                ->withErrors(['email' => 'Sesi verifikasi sudah berakhir. Silakan ulangi proses lupa sandi.']);
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->mixedCase()->numbers()->symbols()],
        ]);

        $user->update(['password' => $validated['password']]);
        $request->session()->forget(['pwd_reset_verified_user_id', 'pwd_reset_verified_at']);

        Log::info('password.reset_completed', ['user_id' => $user->id]);

        return redirect()->route('login')
            ->with('success', 'Sandi baru berhasil disimpan. Silakan masuk dengan sandi baru Anda.');
    }

    private function verifiedUser(Request $request): ?User
    {
        $userId = $request->session()->get('pwd_reset_verified_user_id');
        $verifiedAt = (int) $request->session()->get('pwd_reset_verified_at', 0);

        if (! $userId || now()->timestamp - $verifiedAt > 900) {
            return null;
        }

        return User::where('id', $userId)->where('is_active', true)->first();
    }

    private function cacheKey(int $userId): string
    {
        return "pwd_reset_otp:{$userId}";
    }

    private function maskEmail(string $email): string
    {
        [$local, $domain] = explode('@', $email, 2);

        return substr($local, 0, min(2, strlen($local))).str_repeat('*', max(1, strlen($local) - 2)).'@'.$domain;
    }

    private function maskPhone(string $phone): string
    {
        $len = strlen($phone);
        if ($len <= 6) {
            return str_repeat('*', $len);
        }

        return substr($phone, 0, 4).str_repeat('*', $len - 8).substr($phone, -4);
    }
}
