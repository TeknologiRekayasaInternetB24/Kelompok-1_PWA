@extends('layouts.app')

@section('title', 'Daftar Akun Pelanggan')

@section('content')
<div class="max-w-lg mx-auto space-y-6">

    <!-- Header & Brand Icon -->
    <div class="text-center space-y-2">
        <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-[#12261A] to-[#255238] flex items-center justify-center text-white mx-auto shadow-lg border-2 border-[var(--border)]">
            <svg class="w-7 h-7 text-[#93C4A8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
        </div>
        <h1 class="text-2xl sm:text-3xl font-black text-[var(--text)]">Buat Akun Pelanggan</h1>
        <p class="text-xs text-[var(--text-muted)] max-w-sm mx-auto leading-relaxed">
            Daftarkan diri Anda untuk kemudahan booking sewa alat, simpan keranjang belanja, dan pelacakan pesanan.
        </p>
    </div>

    <!-- Register Form Card -->
    <form method="POST" action="{{ route('register.post') }}" class="bg-white dark:bg-[#12261A] p-6 sm:p-8 rounded-3xl border-2 border-[var(--border)] shadow-xl space-y-5">
        @csrf

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-red-50 dark:bg-red-950/50 border border-red-300 dark:border-red-800 text-red-800 dark:text-red-200 text-xs font-semibold space-y-1">
                <div class="flex items-center gap-2 font-bold text-red-700 dark:text-red-300">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                    <span>Terdapat beberapa kesalahan pengisian:</span>
                </div>
                <ul class="list-disc pl-5 space-y-0.5 text-[11px]">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Nama Lengkap (Min 3 Huruf) -->
        <div class="space-y-1.5">
            <label class="block text-xs font-bold uppercase tracking-wider text-[var(--text)]">
                Nama Lengkap <span class="text-red-500">*</span>
            </label>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[var(--text-muted)]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                </div>
                <input type="text" name="name" value="{{ old('name') }}" placeholder="Minimal 3 huruf (sesuai KTP)" minlength="3" required class="w-full text-xs sm:text-sm pl-10 pr-4 py-3 rounded-xl border-2 border-[var(--border)] bg-[var(--surface-muted)] text-[var(--text)] focus:ring-2 focus:ring-[var(--focus-ring)] focus:border-[var(--primary)] font-medium">
            </div>
        </div>

        <!-- Nomor WhatsApp dengan Pilihan Kode Negara (Dial Code + Input Digit 9-13) -->
        <div class="space-y-1.5">
            <label class="block text-xs font-bold uppercase tracking-wider text-[var(--text)]">
                Nomor WhatsApp / HP Aktif <span class="text-red-500">*</span>
            </label>
            <div class="flex items-center gap-2">
                <!-- Dropdown Kode Negara -->
                <div class="relative w-36 shrink-0">
                    <select name="dial_code" class="w-full text-xs font-bold rounded-xl border-2 border-[var(--border)] bg-[var(--surface-muted)] text-[var(--text)] p-3 pr-8 focus:ring-2 focus:ring-[var(--focus-ring)] focus:border-[var(--primary)] appearance-none cursor-pointer">
                        <option value="+62" {{ old('dial_code', '+62') === '+62' ? 'selected' : '' }}>🇮🇩 +62 (ID)</option>
                        <option value="+60" {{ old('dial_code') === '+60' ? 'selected' : '' }}>🇲🇾 +60 (MY)</option>
                        <option value="+65" {{ old('dial_code') === '+65' ? 'selected' : '' }}>🇸🇬 +65 (SG)</option>
                        <option value="+61" {{ old('dial_code') === '+61' ? 'selected' : '' }}>🇦🇺 +61 (AU)</option>
                        <option value="+1" {{ old('dial_code') === '+1' ? 'selected' : '' }}>🇺🇸 +1 (US)</option>
                    </select>
                    <div class="absolute inset-y-0 right-0 flex items-center pr-2.5 pointer-events-none text-[var(--text-muted)]">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                    </div>
                </div>

                <!-- Input Nomor Telepon (9 s/d 13 digit) -->
                <div class="relative flex-1">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[var(--text-muted)]">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path></svg>
                    </div>
                    <input type="tel" name="phone" value="{{ old('phone') }}" placeholder="81234567890 (9-13 digit)" maxlength="13" pattern="[0-9]{9,13}" required class="w-full text-xs sm:text-sm pl-10 pr-4 py-3 rounded-xl border-2 border-[var(--border)] bg-[var(--surface-muted)] text-[var(--text)] focus:ring-2 focus:ring-[var(--focus-ring)] focus:border-[var(--primary)] font-mono font-medium">
                </div>
            </div>
            <p class="text-[10px] text-[var(--text-muted)]">Masukkan 9 sampai 13 digit angka (tanpa awalan 0 atau tanda strip).</p>
        </div>

        <!-- Email Aktif -->
        <div class="space-y-1.5">
            <label class="block text-xs font-bold uppercase tracking-wider text-[var(--text)]">
                Email Aktif <span class="text-red-500">*</span>
            </label>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[var(--text-muted)]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                </div>
                <input type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required class="w-full text-xs sm:text-sm pl-10 pr-4 py-3 rounded-xl border-2 border-[var(--border)] bg-[var(--surface-muted)] text-[var(--text)] focus:ring-2 focus:ring-[var(--focus-ring)] focus:border-[var(--primary)] font-medium">
            </div>
        </div>

        <!-- Alamat Domisili (Min 10 Huruf) -->
        <div class="space-y-1.5">
            <label class="block text-xs font-bold uppercase tracking-wider text-[var(--text)]">
                Alamat Domisili Lengkap <span class="text-red-500">*</span>
            </label>
            <div class="relative">
                <textarea name="address" rows="2" placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, kecamatan, kota (minimal 10 huruf)" minlength="10" required class="w-full text-xs sm:text-sm p-3.5 rounded-xl border-2 border-[var(--border)] bg-[var(--surface-muted)] text-[var(--text)] focus:ring-2 focus:ring-[var(--focus-ring)] focus:border-[var(--primary)] font-medium leading-relaxed">{{ old('address') }}</textarea>
            </div>
        </div>

        <!-- Password (Besar, Kecil, Angka, Simbol, Min 8 Karakter) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4" x-data="{ showP: false, showC: false }">
            <div class="space-y-1.5">
                <label class="block text-xs font-bold uppercase tracking-wider text-[var(--text)]">
                    Password <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <input :type="showP ? 'text' : 'password'" name="password" placeholder="Min 8 karakter" minlength="8" required class="w-full text-xs sm:text-sm pl-3.5 pr-9 py-3 rounded-xl border-2 border-[var(--border)] bg-[var(--surface-muted)] text-[var(--text)] focus:ring-2 focus:ring-[var(--focus-ring)] focus:border-[var(--primary)] font-medium">
                    <button type="button" @click="showP = !showP" class="absolute inset-y-0 right-0 pr-3 flex items-center text-[var(--text-muted)]">
                        <svg x-show="!showP" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                        <svg x-show="showP" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"></path></svg>
                    </button>
                </div>
            </div>

            <div class="space-y-1.5">
                <label class="block text-xs font-bold uppercase tracking-wider text-[var(--text)]">
                    Ulangi Password <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <input :type="showC ? 'text' : 'password'" name="password_confirmation" placeholder="Ketik ulang password" minlength="8" required class="w-full text-xs sm:text-sm pl-3.5 pr-9 py-3 rounded-xl border-2 border-[var(--border)] bg-[var(--surface-muted)] text-[var(--text)] focus:ring-2 focus:ring-[var(--focus-ring)] focus:border-[var(--primary)] font-medium">
                    <button type="button" @click="showC = !showC" class="absolute inset-y-0 right-0 pr-3 flex items-center text-[var(--text-muted)]">
                        <svg x-show="!showC" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                        <svg x-show="showC" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"></path></svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Password Requirements Guide Badge -->
        <div class="p-3.5 rounded-2xl bg-[var(--surface-muted)] border border-[var(--border)] text-[11px] text-[var(--text-muted)] space-y-1">
            <span class="font-bold text-[var(--text)] block">Ketentuan Keamanan Password:</span>
            <ul class="grid grid-cols-2 gap-1 text-[10px]">
                <li class="flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-[var(--secondary)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                    <span>Minimal 8 Karakter</span>
                </li>
                <li class="flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-[var(--secondary)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                    <span>Huruf Besar &amp; Kecil</span>
                </li>
                <li class="flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-[var(--secondary)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                    <span>Minimal 1 Angka</span>
                </li>
                <li class="flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-[var(--secondary)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                    <span>Minimal 1 Simbol (@#$!)</span>
                </li>
            </ul>
        </div>

        <!-- Submit Button -->
        <button type="submit" class="btn-primary w-full py-3.5 rounded-xl font-bold text-xs sm:text-sm shadow-md inline-flex items-center justify-center gap-2 transition-transform active:scale-95">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
            <span>Daftar Akun Sekarang</span>
        </button>

        <!-- Login Redirect Link -->
        <div class="pt-4 text-center border-t border-[var(--border)] text-xs text-[var(--text-muted)]">
            Sudah memiliki akun? <a href="{{ route('login') }}" class="font-extrabold text-[var(--primary)] hover:underline">Masuk di Sini</a>
        </div>
    </form>

</div>
@endsection
