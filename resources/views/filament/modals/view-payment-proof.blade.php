@php
    $payment = $order->payments()->latest()->first();
    $isPdf = $payment && $payment->proof_path && str_ends_with(strtolower($payment->proof_path), '.pdf');
    $proofUrl = $payment && $payment->proof_path ? route('admin.view-proof', $payment->id) : null;
@endphp

<div class="grid grid-cols-1 md:grid-cols-12 gap-6 text-sm">
    
    <!-- KOLOM KIRI: PREVIEW GAMBAR / STRUK TRANSFER (LANDSCAPE) -->
    <div class="md:col-span-7 flex flex-col justify-between space-y-3">
        <div class="flex items-center justify-between border-b border-gray-200 dark:border-gray-700 pb-2">
            <span class="font-extrabold text-xs uppercase tracking-wider text-gray-700 dark:text-gray-200 flex items-center gap-1.5">
                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                <span>Foto Bukti Pembayaran Pelanggan</span>
            </span>

            @if($proofUrl)
                <a href="{{ $proofUrl }}" target="_blank" class="text-[11px] font-bold text-emerald-600 dark:text-emerald-400 hover:underline inline-flex items-center gap-1">
                    <span>Buka Penuh / Tab Baru</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                </a>
            @endif
        </div>

        @if($payment && $payment->proof_path)
            @if($isPdf)
                <div class="p-8 rounded-2xl border-2 border-dashed border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-center space-y-3 min-h-[320px] flex flex-col items-center justify-center">
                    <svg class="w-16 h-16 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                    <div>
                        <p class="font-bold text-sm text-gray-800 dark:text-gray-200">File Bukti Format PDF</p>
                        <p class="text-xs text-gray-500">Struk transfer diunggah dalam format dokumen PDF.</p>
                    </div>
                    <a href="{{ $proofUrl }}" target="_blank" class="inline-flex items-center gap-2 py-2.5 px-5 rounded-xl bg-emerald-600 text-white text-xs font-bold shadow-md hover:bg-emerald-700 transition-colors">
                        <span>Lihat Dokumen PDF di Tab Baru</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                    </a>
                </div>
            @else
                <div class="border-2 border-gray-200 dark:border-gray-700 rounded-2xl p-2 bg-slate-900/5 dark:bg-black/50 flex items-center justify-center min-h-[360px] max-h-[500px] overflow-hidden group">
                    <img src="{{ $proofUrl }}" alt="Bukti Transfer {{ $order->order_no }}" class="max-h-[480px] max-w-full rounded-xl object-contain shadow-md transition-transform group-hover:scale-[1.02]">
                </div>
            @endif
        @else
            <div class="p-8 bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-amber-200 rounded-2xl border-2 border-dashed border-amber-300 dark:border-amber-800 text-center text-xs space-y-2 min-h-[300px] flex flex-col items-center justify-center">
                <svg class="w-12 h-12 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <strong class="text-sm">Tidak Ada File Bukti Transfer</strong>
                <p class="max-w-xs text-gray-500 dark:text-gray-400 leading-relaxed">Transaksi ini dibuat secara tunai langsung di toko atau belum melampirkan berkas bukti.</p>
            </div>
        @endif
    </div>

    <!-- KOLOM KANAN: KETERANGAN DETAIL PEMESANAN & TAGIHAN -->
    <div class="md:col-span-5 flex flex-col justify-between space-y-4 bg-gray-50 dark:bg-gray-800/60 p-5 rounded-2xl border border-gray-200 dark:border-gray-700">
        
        <div class="space-y-4">
            <!-- Header Ringkas Pesanan -->
            <div class="border-b border-gray-200 dark:border-gray-700 pb-3">
                <span class="text-[10px] font-extrabold uppercase tracking-wider px-2 py-0.5 rounded bg-emerald-100 dark:bg-emerald-950 text-emerald-800 dark:text-emerald-200 border border-emerald-300 dark:border-emerald-800">
                    {{ $order->type === 'rental' ? 'Penyewaan Alat' : 'Pembelian Barang' }}
                </span>
                <h3 class="font-mono text-xl font-black text-gray-900 dark:text-white mt-1">#{{ $order->order_no }}</h3>
                <span class="text-[11px] text-gray-500 dark:text-gray-400 block mt-0.5">Waktu Order: {{ $order->created_at->format('d/m/Y, H:i') }} WIB</span>
            </div>

            <!-- Identitas Pemesan -->
            <div class="space-y-2 text-xs">
                <div>
                    <span class="text-gray-500 dark:text-gray-400 block text-[10px] uppercase font-bold tracking-wider">Nama Pelanggan:</span>
                    <strong class="text-gray-900 dark:text-white text-sm">{{ $order->user->name }}</strong>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <span class="text-gray-500 dark:text-gray-400 block text-[10px] uppercase font-bold tracking-wider">WhatsApp:</span>
                        <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $order->user->phone) }}" target="_blank" class="font-mono font-bold text-emerald-600 hover:underline">
                            {{ $order->user->phone }}
                        </a>
                    </div>
                    <div>
                        <span class="text-gray-500 dark:text-gray-400 block text-[10px] uppercase font-bold tracking-wider">Status Order:</span>
                        <span class="font-bold text-gray-800 dark:text-gray-200">{{ $order->status_label }}</span>
                    </div>
                </div>

                @if($order->type === 'rental')
                    <div class="p-2.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                        <span class="text-gray-500 block text-[10px] uppercase font-bold tracking-wider">Periode Sewa:</span>
                        <strong class="text-gray-900 dark:text-white text-xs">
                            {{ $order->start_date?->format('d/m/Y') }} s/d {{ $order->end_date?->format('d/m/Y') }} ({{ $order->duration_days }} Hari)
                        </strong>
                    </div>
                @endif
            </div>

            <!-- Rincian Item Dipesan (Ringkas) -->
            <div class="space-y-1.5 pt-1">
                <span class="text-gray-500 dark:text-gray-400 block text-[10px] uppercase font-bold tracking-wider">Daftar Barang:</span>
                <div class="max-h-36 overflow-y-auto divide-y divide-gray-200 dark:divide-gray-700 text-xs">
                    @foreach($order->orderItems as $item)
                        <div class="py-1.5 flex items-center justify-between">
                            <span class="font-medium text-gray-800 dark:text-gray-200 truncate max-w-[180px]">{{ $item->qty }}x {{ $item->item_name }}</span>
                            <span class="font-mono text-gray-600 dark:text-gray-400 text-[11px]">Rp {{ number_format($item->subtotal * ($order->type === 'rental' ? $order->duration_days : 1), 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Rincian Finansial Transaksi -->
        <div class="p-3.5 rounded-2xl bg-white dark:bg-gray-800 border-2 border-gray-200 dark:border-gray-700 space-y-1.5 text-xs">
            <div class="flex justify-between text-gray-600 dark:text-gray-400">
                <span>Total Tagihan:</span>
                <strong class="text-gray-900 dark:text-white font-mono">Rp {{ number_format($order->total, 0, ',', '.') }}</strong>
            </div>
            <div class="flex justify-between text-gray-600 dark:text-gray-400">
                <span>Metode Bayar:</span>
                <span class="font-bold text-gray-800 dark:text-gray-200 uppercase">{{ $payment?->kind_label ?? 'Penuh' }} ({{ $payment?->method_label ?? 'Transfer' }})</span>
            </div>
            <div class="flex justify-between text-emerald-600 font-bold border-t border-gray-100 dark:border-gray-700 pt-1 text-sm">
                <span>Nominal Ditransfer:</span>
                <span class="font-black font-mono">Rp {{ number_format($payment?->amount ?? $order->total, 0, ',', '.') }}</span>
            </div>
            @if($order->remaining_payment > 0)
                <div class="flex justify-between text-red-600 font-bold text-xs pt-1 border-t border-dashed border-gray-200 dark:border-gray-700">
                    <span>Sisa di Toko:</span>
                    <span class="font-mono">Rp {{ number_format($order->remaining_payment, 0, ',', '.') }}</span>
                </div>
            @endif
        </div>

    </div>

</div>
