{{-- QR unggah KTP untuk pelanggan di meja kasir. $url = tautan bertanda tangan. --}}
<div class="flex flex-col items-center gap-4 text-center">
    <div class="rounded-xl bg-white p-3 ring-1 ring-gray-950/10">
        {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(220)->margin(0)->generate($url) !!}
    </div>

    <ol class="max-w-sm list-decimal space-y-1 ps-5 text-start text-sm text-gray-600 dark:text-gray-300">
        <li>Minta pelanggan memindai QR ini dengan kamera HP.</li>
        <li>Pelanggan memotret KTP asli dan menekan <strong>Kirim foto KTP</strong>.</li>
        <li>Tutup jendela ini, lalu pilih <strong>Cek KTP</strong> di menu Aksi.</li>
    </ol>

    <div class="w-full max-w-sm space-y-2" x-data="{ copied: false }">
        <label for="ktp-link-{{ $orderNo }}" class="mb-1 block text-start text-xs font-medium text-gray-500 dark:text-gray-400">
            Atau kirim / buka tautan ini (berlaku {{ $minutes }} menit)
        </label>
        <div class="flex items-center gap-2">
            <input id="ktp-link-{{ $orderNo }}" type="text" readonly value="{{ $url }}" onfocus="this.select()"
                   class="block w-full rounded-lg border-gray-300 bg-gray-50 text-xs text-gray-700 dark:border-white/10 dark:bg-white/5 dark:text-gray-200">
            <button type="button"
                    @click="navigator.clipboard?.writeText(@js($url)); copied = true; setTimeout(() => copied = false, 2000)"
                    class="shrink-0 rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-white/10 dark:bg-white/10 dark:text-gray-200">
                <span x-show="!copied">Salin</span>
                <span x-show="copied" x-cloak class="text-emerald-600 dark:text-emerald-400">Tersalin!</span>
            </button>
        </div>
        <a href="{{ $url }}" target="_blank" rel="noopener"
           class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg bg-emerald-700 px-3 py-2 text-xs font-bold text-white hover:bg-emerald-800 transition">
            Buka Halaman Unggah KTP (Drag &amp; Drop) &rarr;
        </a>
    </div>
</div>
