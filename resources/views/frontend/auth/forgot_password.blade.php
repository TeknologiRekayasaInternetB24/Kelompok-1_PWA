@extends('layouts.app')

@section('title', 'Lupa Sandi')
@section('noindex', true)

@section('content')
<div class="max-w-md mx-auto space-y-6">
    <div class="text-center space-y-2">
        <a href="{{ route('home') }}" class="inline-block">
            <img src="{{ asset('images/brand/logo.png') }}" alt="Adzra Camping Equipment" width="244" height="256" class="h-16 w-auto mx-auto">
        </a>
        <h1 class="text-2xl sm:text-3xl font-black text-[var(--text)]">Lupa Sandi</h1>
        <p class="text-xs text-[var(--text-muted)] max-w-xs mx-auto leading-relaxed">
            Masukkan email yang Anda daftarkan. Kami akan mengirimkan kode verifikasi 6 digit untuk mereset sandi Anda.
        </p>
    </div>

    <form method="POST" action="{{ route('password.forgot.send') }}" class="bg-[var(--surface)] p-6 sm:p-8 rounded-3xl border-2 border-[var(--border)] shadow-xl space-y-5">
        @csrf

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-red-50 dark:bg-red-950/50 border border-red-300 dark:border-red-800 text-red-800 dark:text-red-200 text-xs font-semibold">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="space-y-1.5">
            <label for="email" class="block text-xs font-bold uppercase tracking-wider text-[var(--text)]">
                Alamat Email Terdaftar <span class="text-red-500">*</span>
            </label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required autofocus
                   class="w-full text-xs sm:text-sm px-4 py-3 rounded-xl border-2 border-[var(--border)] bg-[var(--surface-muted)] text-[var(--text)] focus:ring-2 focus:ring-[var(--focus-ring)] focus:border-[var(--primary)] font-medium">
        </div>

        <button type="submit" class="btn-primary w-full py-3.5 rounded-xl font-bold text-xs sm:text-sm shadow-md">
            Kirim Kode Verifikasi ke Email
        </button>

        <div class="pt-4 text-center border-t border-[var(--border)] text-xs text-[var(--text-muted)]">
            Sudah ingat sandi Anda? <a href="{{ route('login') }}" class="font-extrabold text-[var(--primary)] hover:underline">Kembali ke Login</a>
        </div>
    </form>
</div>
@endsection
