@extends('layouts.app')

@section('title', 'Ganti Password Akun')
@section('noindex', true)

@section('content')
<div class="max-w-md mx-auto space-y-6">
    <div class="space-y-1">
        <h1 class="text-2xl sm:text-3xl font-black text-[var(--text)]">Ganti Password Akun</h1>
        <p class="text-xs text-[var(--text-muted)] leading-relaxed">
            Perbarui password akun <strong>{{ auth()->user()->email ?? auth()->user()->name }}</strong> secara berkala untuk menjaga keamanan.
        </p>
    </div>

    <form method="POST" action="{{ route('password.change.update') }}" class="bg-[var(--surface)] p-6 sm:p-8 rounded-3xl border-2 border-[var(--border)] shadow-xl space-y-5">
        @csrf

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-red-50 dark:bg-red-950/50 border border-red-300 dark:border-red-800 text-red-800 dark:text-red-200 text-xs font-semibold">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="space-y-1.5" x-data="{ showCurrent: false }">
            <label for="current_password" class="block text-xs font-bold uppercase tracking-wider text-[var(--text)]">
                Password Saat Ini <span class="text-red-500">*</span>
            </label>
            <div class="relative">
                <input id="current_password" :type="showCurrent ? 'text' : 'password'" name="current_password" placeholder="••••••••" required autofocus
                       class="w-full text-xs sm:text-sm px-4 py-3 pr-10 rounded-xl border-2 border-[var(--border)] bg-[var(--surface-muted)] text-[var(--text)] focus:ring-2 focus:ring-[var(--focus-ring)] focus:border-[var(--primary)] font-medium">
                <button type="button" @click="showCurrent = !showCurrent" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-[var(--text-muted)] hover:text-[var(--text)]" title="Tampilkan Password Saat Ini">
                    <svg x-show="!showCurrent" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                    <svg x-show="showCurrent" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"></path></svg>
                </button>
            </div>
        </div>

        <div class="space-y-1.5" x-data="{ showNew: false }">
            <label for="password" class="block text-xs font-bold uppercase tracking-wider text-[var(--text)]">
                Password Baru <span class="text-red-500">*</span>
            </label>
            <div class="relative">
                <input id="password" :type="showNew ? 'text' : 'password'" name="password" placeholder="••••••••" required
                       class="w-full text-xs sm:text-sm px-4 py-3 pr-10 rounded-xl border-2 border-[var(--border)] bg-[var(--surface-muted)] text-[var(--text)] focus:ring-2 focus:ring-[var(--focus-ring)] focus:border-[var(--primary)] font-medium">
                <button type="button" @click="showNew = !showNew" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-[var(--text-muted)] hover:text-[var(--text)]" title="Tampilkan Password Baru">
                    <svg x-show="!showNew" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                    <svg x-show="showNew" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"></path></svg>
                </button>
            </div>
        </div>

        <div class="space-y-1.5" x-data="{ showConfirm: false }">
            <label for="password_confirmation" class="block text-xs font-bold uppercase tracking-wider text-[var(--text)]">
                Konfirmasi Password Baru <span class="text-red-500">*</span>
            </label>
            <div class="relative">
                <input id="password_confirmation" :type="showConfirm ? 'text' : 'password'" name="password_confirmation" placeholder="••••••••" required
                       class="w-full text-xs sm:text-sm px-4 py-3 pr-10 rounded-xl border-2 border-[var(--border)] bg-[var(--surface-muted)] text-[var(--text)] focus:ring-2 focus:ring-[var(--focus-ring)] focus:border-[var(--primary)] font-medium">
                <button type="button" @click="showConfirm = !showConfirm" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-[var(--text-muted)] hover:text-[var(--text)]" title="Tampilkan Konfirmasi Password">
                    <svg x-show="!showConfirm" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                    <svg x-show="showConfirm" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"></path></svg>
                </button>
            </div>
        </div>

        <button type="submit" class="btn-primary w-full py-3.5 rounded-xl font-bold text-xs sm:text-sm shadow-md">
            Simpan Password Baru
        </button>

        <div class="p-4 rounded-2xl bg-[var(--surface-muted)] border border-[var(--border)] space-y-1.5 text-xs text-[var(--text-muted)]">
            <p class="font-bold text-[var(--text)]">Ketentuan Password:</p>
            <ul class="list-disc pl-4 space-y-1">
                <li>Minimal <strong>8 karakter</strong>.</li>
                <li>Mengandung <strong>huruf besar (A–Z)</strong> dan <strong>huruf kecil (a–z)</strong>.</li>
                <li>Mengandung minimal 1 <strong>angka (0–9)</strong>.</li>
                <li>Mengandung minimal 1 <strong>simbol</strong> (contoh: <code>@</code>, <code>#</code>, <code>!</code>, <code>$</code>, <code>_</code>).</li>
                <li>Harus berbeda dari password saat ini dan sama dengan konfirmasi password.</li>
            </ul>
        </div>
    </form>
</div>
@endsection
