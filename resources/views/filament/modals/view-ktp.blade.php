<div class="space-y-4 text-sm">
    <div class="p-3 bg-gray-50 dark:bg-gray-800 rounded-lg border">
        <p><strong>Nama Pemesan:</strong> {{ $order->user->name }}</p>
        <p><strong>No. HP / WA:</strong> {{ $order->user->phone }}</p>
        <p><strong>Alamat Domisili:</strong> {{ $order->user->address }}</p>
        <p><strong>Status Dokumen:</strong> <span class="font-bold">{{ $order->identityDocument->status_label ?? 'Belum Diunggah' }}</span></p>
    </div>

    @if($order->identityDocument && $order->identityDocument->file_path)
        <div class="space-y-2">
            <p class="font-bold">Foto KTP Pelanggan (Disk Privat):</p>
            <div class="border rounded-xl p-2 bg-black/5 flex items-center justify-center max-h-96 overflow-hidden">
                <img src="{{ route('admin.view-ktp', $order->identityDocument->id) }}" alt="KTP Pemesan" class="max-h-80 max-w-full rounded-lg object-contain">
            </div>
            <p class="text-xs text-gray-500">
                Cocokkan foto wajah, nama, dan NIK pada KTP dengan pelanggan yang hadir di toko.
            </p>
        </div>
    @else
        <div class="p-4 bg-yellow-50 text-yellow-800 rounded-lg text-xs">
            Pelanggan belum mengunggah foto KTP melalui HP. Arahkan pelanggan membuka halaman status pesanan di website untuk upload mandiri.
        </div>
    @endif
</div>
