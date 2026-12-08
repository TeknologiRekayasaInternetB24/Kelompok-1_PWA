@extends('layouts.app')

@section('title', 'Masuk ke Akun Anda')
@section('noindex', true)

@section('content')
<div class="max-w-md mx-auto space-y-6">

    <!-- Header & Brand Icon -->
    <div class="text-center space-y-2">
        <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-adzra-900 to-adzra-700 flex items-center justify-center text-white mx-auto shadow-lg border-2 border-[var(--border)]">
            <svg class="w-7 h-7 text-adzra-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21h18M3 21l9-18 9 18M7.5 12l4.5-4.5 4.5 4.5"></path></svg>
        </div>
        <h1 class="text-2xl sm:text-3xl font-black text-[var(--text)]">Masuk ke Akun Anda</h1>
        <p class="text-xs text-[var(--text-muted)] max-w-xs mx-auto leading-relaxed">
            Akses keranjang belanja, status booking sewa, dan upload KTP pengambilan alat.
        </p>
    </div>

    <!-- Login Form Card -->
    <form method="POST" action="{{ route('login.post') }}" class="bg-[var(--surface)] p-6 sm:p-8 rounded-3xl border-2 border-[var(--border)] shadow-xl space-y-5">
        @csrf

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-red-50 dark:bg-red-950/50 border border-red-300 dark:border-red-800 text-red-800 dark:text-red-200 text-xs font-semibold flex items-start gap-3">
                <svg class="w-5 h-5 text-red-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <!-- Email Field with Icon -->
        <div class="space-y-1.5">
            <label class="block text-xs font-bold uppercase tracking-wider text-[var(--text)]">
                Alamat Email <span class="text-red-500">*</span>
            </label>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[var(--text-muted)]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                </div>
                <input type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required autofocus class="w-full text-xs sm:text-sm pl-10 pr-4 py-3 rounded-xl border-2 border-[var(--border)] bg-[var(--surface-muted)] text-[var(--text)] focus:ring-2 focus:ring-[var(--focus-ring)] focus:border-[var(--primary)] font-medium">
            </div>
        </div>

        <!-- Password Field with Icon -->
        <div class="space-y-1.5" x-data="{ showPass: false }">
            <div class="flex items-center justify-between">
                <label class="block text-xs font-bold uppercase tracking-wider text-[var(--text)]">
                    Password <span class="text-red-500">*</span>
                </label>
            </div>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[var(--text-muted)]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                </div>
                <input :type="showPass ? 'text' : 'password'" name="password" placeholder="••••••••" required class="w-full text-xs sm:text-sm pl-10 pr-10 py-3 rounded-xl border-2 border-[var(--border)] bg-[var(--surface-muted)] text-[var(--text)] focus:ring-2 focus:ring-[var(--focus-ring)] focus:border-[var(--primary)] font-medium">
                <button type="button" @click="showPass = !showPass" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-[var(--text-muted)] hover:text-[var(--text)]" title="Tampilkan Password">
                    <svg x-show="!showPass" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                    <svg x-show="showPass" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"></path></svg>
                </button>
            </div>
        </div>

        <!-- Remember Me Checkbox -->
        <div class="flex items-center justify-between text-xs pt-1">
            <label class="flex items-center gap-2.5 cursor-pointer text-[var(--text)]">
                <input type="checkbox" name="remember" class="rounded text-[var(--primary)] focus:ring-[var(--focus-ring)] border-2 border-[var(--border)] w-4 h-4">
                <span class="font-semibold">Ingat sesi saya</span>
            </label>
        </div>

        <!-- Submit Button -->
        <button type="submit" class="btn-primary w-full py-3.5 rounded-xl font-bold text-xs sm:text-sm shadow-md inline-flex items-center justify-center gap-2 transition-transform active:scale-95">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"></path></svg>
            <span>Masuk Sekarang</span>
        </button>

        <!-- Register Link -->
        <div class="pt-4 text-center border-t border-[var(--border)] text-xs text-[var(--text-muted)]">
            Belum memiliki akun? <a href="{{ route('register') }}" class="font-extrabold text-[var(--primary)] hover:underline">Daftar Akun Baru</a>
        </div>
    </form>

</div>
@endsection
