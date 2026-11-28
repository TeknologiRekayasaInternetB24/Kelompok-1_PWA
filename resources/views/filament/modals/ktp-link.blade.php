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

    <div class="w-full max-w-sm">
        <label for="ktp-link-{{ $orderNo }}" class="mb-1 block text-start text-xs font-medium text-gray-500 dark:text-gray-400">
            Atau kirim tautan ini lewat WhatsApp (berlaku {{ $minutes }} menit)
        </label>
        <input id="ktp-link-{{ $orderNo }}" type="text" readonly value="{{ $url }}" onfocus="this.select()"
               class="block w-full rounded-lg border-gray-300 bg-gray-50 text-xs text-gray-700 dark:border-white/10 dark:bg-white/5 dark:text-gray-200">
    </div>
</div>
