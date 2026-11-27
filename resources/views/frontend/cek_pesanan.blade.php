@extends('layouts.app')

@section('title', 'Lacak Status Pesanan Publik')

@section('content')
<div class="max-w-2xl mx-auto space-y-8">

    <div class="text-center space-y-2">
        <span class="text-xs font-bold uppercase tracking-wider text-[var(--secondary)]">Pelacakan Cepat</span>
        <h1 class="text-2xl sm:text-3xl font-black text-[var(--text)]">Lacak Status Pesanan</h1>
        <p class="text-xs sm:text-sm text-[var(--text-muted)] leading-relaxed">
            Masukkan nomor order, 4 digit terakhir nomor HP, dan selesaikan verifikasi keamanan untuk melacak status pesanan secara langsung.
        </p>
    </div>

    <!-- Tracking Form dengan Verifikasi Keamanan -->
    <form method="POST" action="{{ route('cek-pesanan.search') }}" class="bg-white dark:bg-[#12261A] p-6 sm:p-8 rounded-3xl border-2 border-[var(--border)] shadow-xl space-y-5">
        @csrf
        
        <!-- Nomor Order -->
        <div class="space-y-1.5">
            <label class="block text-xs font-bold uppercase tracking-wider text-[var(--text)]">
                Nomor Order / Kode Booking <span class="text-red-500">*</span>
            </label>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[var(--text-muted)]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"></path></svg>
                </div>
                <input type="text" name="order_no" value="{{ old('order_no', request('order_no')) }}" placeholder="Contoh: ADZ-RT-ABC12345" required class="w-full text-xs sm:text-sm pl-10 pr-4 py-3 rounded-xl border-2 border-[var(--border)] bg-[var(--surface-muted)] text-[var(--text)] uppercase font-mono tracking-wider focus:ring-2 focus:ring-[var(--focus-ring)] focus:border-[var(--primary)] font-bold">
            </div>
        </div>

        <!-- 4 Digit Terakhir No. Handphone -->
        <div class="space-y-1.5">
            <label class="block text-xs font-bold uppercase tracking-wider text-[var(--text)]">
                4 Digit Terakhir No. Handphone <span class="text-red-500">*</span>
            </label>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[var(--text-muted)]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                </div>
                <input type="text" name="phone_last_4" value="{{ old('phone_last_4') }}" placeholder="Contoh: 1294" maxlength="4" pattern="\d{4}" required class="w-full text-xs sm:text-sm pl-10 pr-4 py-3 rounded-xl border-2 border-[var(--border)] bg-[var(--surface-muted)] text-[var(--text)] font-mono tracking-widest focus:ring-2 focus:ring-[var(--focus-ring)] focus:border-[var(--primary)] font-bold">
            </div>
            <p class="text-[10px] text-[var(--text-muted)]">4 digit paling belakang dari nomor HP yang didaftarkan saat pemesanan.</p>
        </div>

        <!-- VERIFIKASI KEAMANAN (ANTI-BOT / MATH CAPTCHA) -->
        @php
            $num1 = session('tracking_num1', rand(2, 9));
            $num2 = session('tracking_num2', rand(2, 9));
        @endphp
        <div class="p-4 rounded-2xl bg-[var(--surface-muted)] border border-[var(--border)] space-y-2">
            <label class="block text-xs font-bold uppercase tracking-wider text-[var(--text)] flex items-center gap-2">
                <svg class="w-4 h-4 text-[var(--primary)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                <span>Verifikasi Keamanan: Berapa {{ $num1 }} + {{ $num2 }}? <span class="text-red-500">*</span></span>
            </label>
            <div class="flex items-center gap-3">
                <input type="number" name="captcha_answer" placeholder="Hasil penjumlahan" required class="w-full text-xs sm:text-sm p-3 rounded-xl border-2 border-[var(--border)] bg-white dark:bg-[#12261A] text-[var(--text)] font-mono font-bold focus:ring-2 focus:ring-[var(--focus-ring)] focus:border-[var(--primary)]">
            </div>
            <span class="text-[10px] text-[var(--text-muted)]">Konfirmasikan bahwa Anda adalah manusia untuk mencegah penyalahgunaan data.</span>
        </div>

        <button type="submit" class="btn-primary w-full py-3.5 rounded-xl font-bold text-xs sm:text-sm shadow-md inline-flex items-center justify-center gap-2 transition-transform active:scale-95">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
            <span>Verifikasi &amp; Lacak Pesanan</span>
        </button>
    </form>

    <!-- Hasil Pencarian jika ada -->
    @if(isset($searchedOrder))
        <div class="bg-white dark:bg-[#12261A] p-6 sm:p-8 rounded-3xl border-2 border-[var(--border)] shadow-xl space-y-6 animate-fade-in">
            <div class="flex items-center justify-between border-b border-[var(--border)] pb-4">
                <div>
                    <span class="text-[10px] font-black uppercase tracking-wider bg-[var(--surface-muted)] py-0.5 px-2.5 rounded-md text-[var(--text-muted)] border border-[var(--border)]">
                        {{ $searchedOrder->type === 'rental' ? 'Penyewaan Alat Outdoor' : 'Pembelian Barang' }}
                    </span>
                    <h3 class="font-mono font-black text-xl sm:text-2xl text-[var(--text)] mt-1.5">#{{ $searchedOrder->order_no }}</h3>
                </div>
                <span class="py-1.5 px-3.5 rounded-full text-xs font-black bg-[var(--primary)] text-[var(--on-primary)] shadow-sm">
                    {{ $searchedOrder->status_label }}
                </span>
            </div>

            <!-- Visual Stepper Progress -->
            <div class="space-y-2.5">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[var(--text-muted)]">Status Perjalanan Order:</span>
                @php
                    $steps = $searchedOrder->type === 'rental' 
                        ? ['Verifikasi Bayar', 'Dibooking', 'Sedang Disewa', 'Selesai']
                        : ['Verifikasi Bayar', 'Siap Diambil di Toko', 'Selesai'];
                    $curr = match($searchedOrder->status) {
                        'menunggu_verifikasi' => 0,
                        'dibooking', 'dibayar' => 1,
                        'sedang_disewa' => 2,
                        'selesai' => $searchedOrder->type === 'rental' ? 3 : 2,
                        default => -1,
                    };
                @endphp
                <div class="grid grid-cols-{{ count($steps) }} gap-2 text-center text-[10px]">
                    @foreach($steps as $idx => $st)
                        <div class="p-2 rounded-xl border flex items-center justify-center gap-1 {{ $curr >= $idx ? 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-400 font-bold text-emerald-800 dark:text-emerald-200' : 'bg-gray-50 dark:bg-gray-800/40 border-gray-200 dark:border-gray-800 text-gray-500' }}">
                            @if($curr > $idx)
                                <svg class="w-3.5 h-3.5 text-emerald-600 inline shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                            @endif
                            <span>{{ $st }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4 text-xs">
                <div class="p-3.5 rounded-2xl bg-[var(--surface-muted)] border border-[var(--border)]">
                    <span class="text-[var(--text-muted)] block">Nama Pemesan (Inisial):</span>
                    <strong class="text-[var(--text)]">{{ substr($searchedOrder->user->name, 0, 1) . '***' }}</strong>
                </div>
                <div class="p-3.5 rounded-2xl bg-[var(--surface-muted)] border border-[var(--border)]">
                    <span class="text-[var(--text-muted)] block">No. HP:</span>
                    <strong class="text-[var(--text)] font-mono">******{{ substr($searchedOrder->user->phone, -4) }}</strong>
                </div>
                @if($searchedOrder->type === 'rental' && $searchedOrder->start_date && $searchedOrder->end_date)
                    <div class="p-3.5 rounded-2xl bg-[var(--surface-muted)] border border-[var(--border)]">
                        <span class="text-[var(--text-muted)] block">Tanggal Sewa:</span>
                        <strong class="text-[var(--text)]">{{ $searchedOrder->start_date->format('d/m/Y') }} - {{ $searchedOrder->end_date->format('d/m/Y') }}</strong>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-[var(--surface-muted)] border border-[var(--border)]">
                        <span class="text-[var(--text-muted)] block">Durasi:</span>
                        <strong class="text-[var(--text)]">{{ $searchedOrder->duration_days }} Hari Kalender</strong>
                    </div>
                @endif
            </div>

            <!-- Items -->
            <div class="space-y-2">
                <h4 class="text-xs font-bold text-[var(--text)] uppercase tracking-wider">Item Dipesan:</h4>
                <div class="divide-y divide-[var(--border)] text-xs">
                    @foreach($searchedOrder->orderItems as $oi)
                        <div class="py-2.5 flex items-center justify-between">
                            <span class="text-[var(--text)] font-medium">{{ $oi->qty }}x {{ $oi->item_name }}</span>
                            <span class="font-bold text-[var(--text-muted)]">Rp {{ number_format($oi->subtotal, 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Billing -->
            <div class="pt-4 border-t border-[var(--border)] text-xs space-y-1.5 text-right">
                <div class="flex justify-between">
                    <span class="text-[var(--text-muted)]">Total Tagihan:</span>
                    <strong class="text-[var(--text)]">Rp {{ number_format($searchedOrder->total, 0, ',', '.') }}</strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-[var(--text-muted)]">Pembayaran Terverifikasi:</span>
                    <strong class="text-emerald-600">Rp {{ number_format($searchedOrder->total_paid, 0, ',', '.') }}</strong>
                </div>
                <div class="flex justify-between text-sm font-black pt-1 border-t border-[var(--border)]">
                    <span class="text-[var(--text)]">Sisa yang Perlu Dilunasi di Toko:</span>
                    <span class="text-[var(--primary)]">Rp {{ number_format($searchedOrder->remaining_payment, 0, ',', '.') }}</span>
                </div>
            </div>

            <!-- Tombol Buka Rincian Lengkap / Upload KTP -->
            <div class="pt-2">
                <a href="{{ route('pesanan.detail', $searchedOrder->order_no) }}" class="btn-primary w-full py-3 rounded-xl text-xs font-bold block text-center shadow-md">
                    Buka Halaman Lengkap &amp; Upload KTP Pengambilan →
                </a>
            </div>
        </div>
    @endif

</div>
@endsection
