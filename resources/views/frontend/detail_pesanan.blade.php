@extends('layouts.app')

@section('title', 'Detail & Lacak Pesanan #' . $order->order_no)

@section('content')
<div class="max-w-4xl mx-auto space-y-8">

    <!-- Top Status & Stepper Tracking Box -->
    <div class="bg-white dark:bg-[#12261A] p-6 sm:p-8 rounded-3xl border border-[var(--border)] shadow-sm space-y-8">
        
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-[var(--border)] pb-6">
            <div>
                <span class="text-[10px] font-black uppercase tracking-wider bg-[var(--surface-muted)] py-1 px-2.5 rounded-md border border-[var(--border)] text-[var(--text-muted)]">
                    {{ $order->type === 'rental' ? 'Penyewaan Alat Outdoor' : 'Pembelian Perlengkapan' }}
                </span>
                <h1 class="text-2xl sm:text-3xl font-black text-[var(--text)] mt-2 font-mono">
                    #{{ $order->order_no }}
                </h1>
                <p class="text-xs text-[var(--text-muted)] mt-1">Dipesan pada {{ $order->created_at->isoFormat('D MMMM Y, HH:mm') }} WIB</p>
            </div>

            <!-- Status Badge -->
            <div class="self-start sm:self-auto text-left sm:text-right">
                <span class="text-xs text-[var(--text-muted)] block mb-1">Status Pesanan Saat Ini:</span>
                @php
                    $badgeBg = match($order->status) {
                        'menunggu_verifikasi' => 'bg-amber-100 dark:bg-amber-950/80 text-amber-800 dark:text-amber-200 border-amber-300 dark:border-amber-800',
                        'dibooking', 'dibayar' => 'bg-emerald-100 dark:bg-emerald-950/80 text-emerald-800 dark:text-emerald-200 border-emerald-300 dark:border-emerald-800',
                        'sedang_disewa' => 'bg-blue-100 dark:bg-blue-950/80 text-blue-800 dark:text-blue-200 border-blue-300 dark:border-blue-800',
                        'selesai' => 'bg-emerald-200 dark:bg-emerald-900/80 text-emerald-900 dark:text-emerald-100 border-emerald-400 dark:border-emerald-700',
                        'ditolak', 'kedaluwarsa', 'dibatalkan' => 'bg-red-100 dark:bg-red-950/80 text-red-800 dark:text-red-200 border-red-300 dark:border-red-800',
                        default => 'bg-[var(--surface-muted)] text-[var(--text)] border-[var(--border)]',
                    };
                @endphp
                <span class="inline-block py-1.5 px-3.5 rounded-full text-xs font-black border {{ $badgeBg }}">
                    {{ $order->status_label }}
                </span>
            </div>
        </div>

        <!-- VISUAL TRACKING STEPPER (PROGRESS ALUR PESANAN) -->
        <div class="space-y-3">
            <h3 class="text-xs font-bold uppercase tracking-wider text-[var(--text)]">Pelacakan Alur Pesanan (Live Tracking):</h3>
            
            @php
                if ($order->type === 'rental') {
                    $steps = [
                        ['id' => 'menunggu_verifikasi', 'label' => 'Menunggu Verifikasi', 'desc' => 'Admin cek bukti bayar'],
                        ['id' => 'dibooking', 'label' => 'Dibooking', 'desc' => 'Stok aman terpesan'],
                        ['id' => 'sedang_disewa', 'label' => 'Sedang Disewa', 'desc' => 'Alat dibawa pelanggan'],
                        ['id' => 'selesai', 'label' => 'Selesai', 'desc' => 'Alat kembali & KTP dihapus'],
                    ];
                    $currentIdx = match($order->status) {
                        'menunggu_verifikasi' => 0,
                        'dibooking' => 1,
                        'sedang_disewa' => 2,
                        'selesai' => 3,
                        default => -1,
                    };
                } else {
                    $steps = [
                        ['id' => 'menunggu_verifikasi', 'label' => 'Menunggu Verifikasi', 'desc' => 'Admin cek bukti bayar'],
                        ['id' => 'dibayar', 'label' => 'Dibayar & Siap Diambil', 'desc' => 'Barang siap di toko'],
                        ['id' => 'selesai', 'label' => 'Selesai', 'desc' => 'Telah diambil di toko'],
                    ];
                    $currentIdx = match($order->status) {
                        'menunggu_verifikasi' => 0,
                        'dibayar' => 1,
                        'selesai' => 2,
                        default => -1,
                    };
                }
            @endphp

            @if(in_array($order->status, ['ditolak', 'kedaluwarsa', 'dibatalkan']))
                <div class="p-4 rounded-2xl bg-red-50 dark:bg-red-950/50 border border-red-300 dark:border-red-800 text-red-800 dark:text-red-200 text-xs flex items-center gap-3">
                    <svg class="w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <div>
                        <strong class="block">Pesanan Dibatalkan / Ditolak</strong>
                        <span>{{ $order->status_note ?? 'Pembayaran tidak valid atau pesanan telah kedaluwarsa.' }}</span>
                    </div>
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-{{ count($steps) }} gap-3 pt-2">
                    @foreach($steps as $idx => $st)
                        @php
                            $isDone = $currentIdx > $idx;
                            $isCurrent = $currentIdx === $idx;
                        @endphp
                        <div class="p-3.5 rounded-2xl border transition-all flex sm:flex-col items-center sm:items-start gap-3 sm:gap-2 {{ $isCurrent ? 'bg-[var(--surface-muted)] border-[var(--primary)] ring-2 ring-[var(--primary)]/20' : ($isDone ? 'bg-emerald-50 dark:bg-emerald-950/30 border-emerald-300 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200' : 'bg-gray-50 dark:bg-gray-800/40 border-gray-200 dark:border-gray-800 opacity-60') }}">
                            <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold shrink-0 {{ $isDone ? 'bg-emerald-600 text-white' : ($isCurrent ? 'bg-[var(--primary)] text-white' : 'bg-gray-300 dark:bg-gray-700 text-gray-700 dark:text-gray-300') }}">
                                @if($isDone)
                                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                @else
                                    {{ $idx + 1 }}
                                @endif
                            </div>
                            <div>
                                <h4 class="font-bold text-xs text-[var(--text)]">{{ $st['label'] }}</h4>
                                <p class="text-[10px] text-[var(--text-muted)]">{{ $st['desc'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        @if($order->status_note)
            <div class="p-3.5 rounded-xl bg-red-50 dark:bg-red-950/40 border border-red-300 dark:border-red-800 text-red-800 dark:text-red-200 text-xs">
                <strong>Catatan Admin:</strong> {{ $order->status_note }}
            </div>
        @endif

        <!-- Quick Summary Details -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
            <div class="p-3.5 rounded-2xl bg-[var(--surface-muted)] border border-[var(--border)]">
                <span class="text-[var(--text-muted)] block mb-0.5">Pemesan</span>
                <strong class="text-[var(--text)]">{{ $order->user->name }}</strong>
            </div>
            <div class="p-3.5 rounded-2xl bg-[var(--surface-muted)] border border-[var(--border)]">
                <span class="text-[var(--text-muted)] block mb-0.5">No. HP</span>
                <strong class="text-[var(--text)]">{{ $order->user->phone }}</strong>
            </div>
            @if($order->type === 'rental')
                <div class="p-3.5 rounded-2xl bg-[var(--surface-muted)] border border-[var(--border)]">
                    <span class="text-[var(--text-muted)] block mb-0.5">Rentang Sewa</span>
                    <strong class="text-[var(--text)]">{{ $order->start_date->format('d/m/Y') }} - {{ $order->end_date->format('d/m/Y') }}</strong>
                </div>
                <div class="p-3.5 rounded-2xl bg-[var(--surface-muted)] border border-[var(--border)]">
                    <span class="text-[var(--text-muted)] block mb-0.5">Durasi</span>
                    <strong class="text-[var(--text)]">{{ $order->duration_days }} Hari Kalender</strong>
                </div>
            @else
                <div class="p-3.5 rounded-2xl bg-[var(--surface-muted)] border border-[var(--border)]">
                    <span class="text-[var(--text-muted)] block mb-0.5">Tipe Pembelian</span>
                    <strong class="text-[var(--text)]">Beli Putus</strong>
                </div>
                <div class="p-3.5 rounded-2xl bg-[var(--surface-muted)] border border-[var(--border)]">
                    <span class="text-[var(--text-muted)] block mb-0.5">Pengambilan</span>
                    <strong class="text-[var(--text)]">Ambil di Toko</strong>
                </div>
            @endif
        </div>
    </div>

    <!-- Items Table -->
    <div class="bg-white dark:bg-[#12261A] p-6 sm:p-8 rounded-3xl border border-[var(--border)] shadow-sm space-y-4">
        <h2 class="text-sm font-bold text-[var(--text)] uppercase tracking-wider">Rincian Barang yang Dipesan</h2>
        <div class="divide-y divide-[var(--border)] text-xs">
            @foreach($order->orderItems as $oi)
                <div class="py-3 flex items-center justify-between">
                    <div>
                        <p class="font-bold text-[var(--text)]">{{ $oi->item_name }}</p>
                        <p class="text-[var(--text-muted)]">
                            {{ $oi->qty }} unit × Rp {{ number_format($oi->unit_price, 0, ',', '.') }}
                            @if($order->type === 'rental')
                                × {{ $order->duration_days }} hari
                            @endif
                        </p>
                    </div>
                    <span class="font-extrabold text-[var(--primary)] text-sm">
                        Rp {{ number_format($oi->subtotal * ($order->type === 'rental' ? $order->duration_days : 1), 0, ',', '.') }}
                    </span>
                </div>
            @endforeach
        </div>

        <div class="pt-4 border-t border-[var(--border)] space-y-1.5 text-xs text-right">
            <div class="flex justify-between">
                <span class="text-[var(--text-muted)]">Total Tagihan:</span>
                <span class="font-bold text-[var(--text)]">Rp {{ number_format($order->total, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-[var(--text-muted)]">Sudah Terverifikasi Masuk:</span>
                <span class="font-bold text-emerald-600">Rp {{ number_format($order->total_paid, 0, ',', '.') }}</span>
            </div>
            @if($order->remaining_payment > 0)
                <div class="flex justify-between text-sm font-black pt-1 border-t border-[var(--border)]">
                    <span class="text-[var(--text)]">Sisa Tagihan yang Wajib Dilunasi di Toko:</span>
                    <span class="text-[var(--primary)]">Rp {{ number_format($order->remaining_payment, 0, ',', '.') }}</span>
                </div>
            @else
                <div class="flex justify-between text-xs font-bold text-emerald-600 pt-1 border-t border-[var(--border)]">
                    <span>Status Pembayaran:</span>
                    <span>LUNAS 100%</span>
                </div>
            @endif
        </div>
    </div>

    <!-- Upload KTP Section: Verifikasi Identitas Mandiri -->
    @if($order->type === 'rental' && in_array($order->status, ['dibooking', 'sedang_disewa']))
        <div class="bg-white dark:bg-[#12261A] p-6 sm:p-8 rounded-3xl border-2 border-[var(--primary)] shadow-sm space-y-4">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-[var(--secondary)]">Pengambilan Barang di Toko</span>
                    <h3 class="text-lg font-black text-[var(--text)] mt-0.5">Unggah Foto KTP Mandiri (Saat Pengambilan)</h3>
                </div>
                <div class="w-10 h-10 rounded-xl bg-[var(--surface-muted)] text-[var(--primary)] flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"></path></svg>
                </div>
            </div>

            <p class="text-xs text-[var(--text-muted)] leading-relaxed">
                Saat tiba di toko Adzra untuk mengambil alat, silakan unggah foto KTP asli Anda di bawah ini untuk dicocokkan oleh staf admin kami. <strong>Data KTP disimpan di disk privat terenkripsi dan dihapus otomatis</strong> begitu pengembalian alat selesai tanpa kehilangan (sesuai regulasi privasi UU PDP No. 27/2022).
            </p>

            @if($order->identityDocument)
                <div class="p-4 rounded-2xl bg-[var(--surface-muted)] border border-[var(--border)] flex items-center justify-between text-xs">
                    <div>
                        <span class="text-[var(--text-muted)] block">Status KTP:</span>
                        <strong class="text-[var(--text)]">{{ $order->identityDocument->status_label }}</strong>
                        <span class="text-[11px] text-[var(--text-muted)] block mt-0.5">Diunggah pada: {{ $order->identityDocument->uploaded_at?->isoFormat('D MMMM Y, HH:mm') ?? '-' }}</span>
                    </div>
                    @if($order->identityDocument->status === 'terverifikasi')
                        <span class="py-1 px-3 rounded-full bg-emerald-100 dark:bg-emerald-950 text-emerald-800 dark:text-emerald-200 font-bold border border-emerald-300 dark:border-emerald-800 inline-flex items-center gap-1">
                            <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                            <span>Terverifikasi Cocok</span>
                        </span>
                    @elseif($order->identityDocument->status === 'menunggu_cek')
                        <span class="py-1 px-3 rounded-full bg-amber-100 dark:bg-amber-950 text-amber-800 dark:text-amber-200 font-bold border border-amber-300 dark:border-amber-800 inline-flex items-center gap-1">
                            <svg class="w-3.5 h-3.5 text-amber-600 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            <span>Menunggu Cek Admin Toko</span>
                        </span>
                    @endif
                </div>
            @endif

            <!-- Form Upload KTP: hanya saat Dibooking & KTP belum diverifikasi (OrderPolicy::uploadKtp) -->
            @can('uploadKtp', $order)
                <form method="POST" action="{{ route('order.upload-ktp', $order->order_no) }}" enctype="multipart/form-data" class="space-y-3 pt-2">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-[var(--text)] mb-1">
                            Pilih Foto KTP Asli (Maks 3 MB, JPG/PNG):
                        </label>
                        <input type="file" name="ktp" accept=".jpg,.jpeg,.png" required class="block w-full text-xs text-[var(--text)] file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-[var(--primary)] file:text-[var(--on-primary)] hover:file:opacity-90 border border-[var(--border)] rounded-xl bg-[var(--bg)] p-1">
                    </div>
                    <button type="submit" class="btn-primary py-2.5 px-6 rounded-xl text-xs font-bold shadow-sm">
                        Unggah Foto KTP Sekarang
                    </button>
                </form>
            @endcan
        </div>
    @endif

    <!-- WhatsApp Confirmation Link -->
    <div class="flex items-center justify-between p-6 rounded-2xl bg-white dark:bg-[#12261A] border border-[var(--border)]">
        <div>
            <h4 class="font-bold text-sm text-[var(--text)]">Butuh bantuan atau konfirmasi langsung?</h4>
            <p class="text-xs text-[var(--text-muted)]">Hubungi nomor resmi WhatsApp Adzra Camping Equipment.</p>
        </div>
        <a href="https://wa.me/{{ \App\Models\Setting::get('whatsapp_number', '6281234567890') }}?text={{ urlencode('Halo Admin Adzra, saya ingin menanyakan pesanan #' . $order->order_no) }}" target="_blank" rel="noopener noreferrer" class="btn-secondary py-2.5 px-4 rounded-xl text-xs font-bold inline-flex items-center gap-1.5 shadow-sm">
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.711 2.598 2.669-.699c.96.523 1.834.79 2.791.79h.001c3.181 0 5.767-2.586 5.768-5.766 0-3.18-2.586-5.766-5.769-5.766zm9.969 5.766c0 5.514-4.486 10-10 10-1.748 0-3.392-.451-4.835-1.242l-5.165 1.304 1.353-4.945c-.886-1.503-1.353-3.238-1.353-5.117 0-5.514 4.486-10 10-10s10 4.486 10 10z"/></svg>
            <span>Chat Admin Toko</span>
        </a>
    </div>

</div>
@endsection
