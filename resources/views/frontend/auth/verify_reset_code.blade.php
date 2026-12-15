@extends('layouts.app')

@section('title', 'Verifikasi Kode Reset Sandi')
@section('noindex', true)

@section('content')
<div class="max-w-md mx-auto space-y-6">
    <div class="text-center space-y-2">
        <h1 class="text-2xl sm:text-3xl font-black text-[var(--text)]">Masukkan Kode Verifikasi</h1>
        <p class="text-xs text-[var(--text-muted)] max-w-sm mx-auto leading-relaxed">
            Kode 6 digit telah dikirim ke email <strong class="text-[var(--text)]">{{ $maskedEmail }}</strong>.
            @if(config('mail.default') === 'log')
                <span class="block mt-1 text-[11px]">(Mode lokal: jika email belum pakai SMTP, cek kode di <code>storage/logs/laravel.log</code> atau pakai opsi WhatsApp di bawah.)</span>
            @endif
        </p>
    </div>

    <div class="bg-[var(--surface)] p-6 sm:p-8 rounded-3xl border-2 border-[var(--border)] shadow-xl space-y-5">
        @if($errors->any())
            <div class="p-4 rounded-2xl bg-red-50 dark:bg-red-950/50 border border-red-300 dark:border-red-800 text-red-800 dark:text-red-200 text-xs font-semibold">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.verify.post') }}" class="space-y-4">
            @csrf
            <div class="space-y-1.5">
                <label for="code" class="block text-xs font-bold uppercase tracking-wider text-[var(--text)]">
                    Kode Verifikasi (6 Digit) <span class="text-red-500">*</span>
                </label>
                <input id="code" type="text" name="code" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" placeholder="123456" required autofocus
                       class="w-full text-center tracking-[0.5em] text-lg font-mono font-bold px-4 py-3 rounded-xl border-2 border-[var(--border)] bg-[var(--surface-muted)] text-[var(--text)] focus:ring-2 focus:ring-[var(--focus-ring)] focus:border-[var(--primary)]">
            </div>

            <button type="submit" class="btn-primary w-full py-3.5 rounded-xl font-bold text-xs sm:text-sm shadow-md">
                Verifikasi Kode
            </button>
        </form>

        @if($waUrl)
            <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-300 dark:border-emerald-800 space-y-2 text-center">
                <p class="text-xs font-semibold text-emerald-800 dark:text-emerald-200">
                    Link WhatsApp untuk nomor <strong>{{ $maskedPhone }}</strong> siap dibuka:
                </p>
                <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center justify-center gap-2 w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">
                    Buka WhatsApp untuk Terima Kode &rarr;
                </a>
            </div>
        @endif

        <div class="pt-4 border-t border-[var(--border)] space-y-3 text-center">
            @if($hasPhone)
                <p class="text-xs text-[var(--text-muted)]">Kode email tidak masuk atau gagal verifikasi?</p>
                <form method="POST" action="{{ route('password.forgot.whatsapp') }}">
                    @csrf
                    <button type="submit" class="btn-secondary w-full py-2.5 px-4 rounded-xl text-xs font-bold">
                        Kirim Kode Verifikasi lewat WhatsApp ({{ $maskedPhone }})
                    </button>
                </form>
            @endif

            <div class="text-xs text-[var(--text-muted)] pt-1">
                <a href="{{ route('password.forgot') }}" class="font-bold text-[var(--primary)] hover:underline">Ganti Email</a>
                &middot;
                <a href="{{ route('login') }}" class="font-bold text-[var(--primary)] hover:underline">Kembali ke Login</a>
            </div>
        </div>
    </div>
</div>
@endsection
