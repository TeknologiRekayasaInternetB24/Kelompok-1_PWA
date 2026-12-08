@extends('layouts.app')

@section('title', 'Unggah Foto KTP')
@section('noindex', true)

@section('content')
@php
    $doc = $order->identityDocument;
    $firstName = \Illuminate\Support\Str::of($order->user?->name ?? '')->before(' ');
@endphp
<div class="max-w-md mx-auto space-y-6">
    <div class="space-y-1">
        <h1 class="text-2xl font-black text-[var(--text)]">Unggah foto KTP</h1>
        <p class="text-sm text-[var(--text-muted)]">
            Pesanan <strong class="font-mono text-[var(--text)]">{{ $order->order_no }}</strong>@if($firstName->isNotEmpty()) atas nama {{ $firstName }}@endif.
        </p>
    </div>

    <div class="bg-[var(--surface)] p-6 rounded-3xl border-2 border-[var(--border)] space-y-4">
        @if ($order->acceptsKtpUpload())
            @if ($doc?->status === 'menunggu_cek')
                <p class="text-sm text-[var(--text)]">Foto KTP sudah diterima dan sedang dicek kasir. Unggah lagi hanya kalau diminta.</p>
            @elseif ($doc?->status === 'ditolak')
                <p class="text-sm font-semibold text-red-700 dark:text-red-300">Foto sebelumnya tidak bisa dicocokkan. Foto ulang KTP dengan jelas, tanpa pantulan cahaya.</p>
            @else
                <p class="text-sm text-[var(--text)]">Foto KTP asli Anda. Kasir akan mencocokkannya sebelum alat diserahkan.</p>
            @endif

            <form method="POST" action="{{ request()->fullUrl() }}" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <label for="ktp" class="block text-sm font-bold text-[var(--text)]">Foto KTP (JPG/PNG, maks. 3 MB)</label>
                <input id="ktp" type="file" name="ktp" accept="image/jpeg,image/png" capture="environment" required
                       class="block w-full text-sm text-[var(--text)] file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:font-bold file:bg-[var(--primary)] file:text-[var(--on-primary)] border border-[var(--border)] rounded-xl bg-[var(--bg)] p-1">
                @error('ktp')
                    <p class="text-sm font-semibold text-red-700 dark:text-red-300">{{ $message }}</p>
                @enderror
                <button type="submit" class="btn-primary w-full py-3 rounded-xl text-sm font-bold">Kirim foto KTP</button>
            </form>
        @elseif ($doc?->status === 'terverifikasi')
            <p class="text-sm text-[var(--text)]">KTP Anda sudah diverifikasi. Tidak perlu mengunggah lagi.</p>
        @else
            <p class="text-sm text-[var(--text)]">Pesanan ini sedang tidak menunggu foto KTP. Tanyakan ke kasir kalau Anda merasa ini keliru.</p>
        @endif
    </div>

    <p class="text-xs text-[var(--text-muted)] leading-relaxed">
        Foto KTP disimpan terenkripsi, hanya bisa dibuka kasir dan owner, dan dihapus otomatis setelah alat dikembalikan.
        Tautan ini berlaku {{ \App\Http\Controllers\KtpLinkController::VALID_MINUTES }} menit sejak QR ditampilkan.
    </p>
</div>
@endsection
