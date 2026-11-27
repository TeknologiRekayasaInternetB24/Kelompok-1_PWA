@extends('layouts.app')

@section('title', 'Pembayaran & Konfirmasi Pesanan')

@section('content')
<div class="max-w-3xl mx-auto space-y-8" x-data="{
    paymentKind: '{{ $type === 'rental' ? 'penuh' : 'penuh' }}',
    paymentMethod: 'bca',
    subtotal: {{ $totalAfterDiscount ?? $subtotal }},
    copied: false,
    activeAccordion: 'm-banking',
    copyToClipboard(text) {
        navigator.clipboard.writeText(text);
        this.copied = true;
        setTimeout(() => this.copied = false, 2000);
    },
    get totalAmount() {
        if ('{{ $type }}' === 'rental' && this.paymentKind === 'dp') {
            return Math.round(this.subtotal / 2);
        }
        return this.subtotal;
    }
}">

    <!-- Header -->
    <div class="flex items-center justify-between border-b border-[var(--border)] pb-4">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-[var(--secondary)]">Langkah Terakhir</span>
            <h1 class="text-2xl sm:text-3xl font-black text-[var(--text)]">Pembayaran &amp; Konfirmasi</h1>
            <p class="text-xs text-[var(--text-muted)] mt-1">
                Pesanan jenis: <strong>{{ $type === 'rental' ? 'Penyewaan Alat Camping' : 'Pembelian Aksesoris/Gas' }}</strong>.
            </p>
        </div>
        <a href="{{ route('cart') }}" class="btn-secondary py-2 px-3.5 rounded-xl text-xs font-bold inline-flex items-center gap-1.5 shadow-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            <span>Kembali ke Keranjang</span>
        </a>
    </div>

    <!-- Order Items Summary Box -->
    <div class="bg-white dark:bg-[#12261A] p-6 rounded-3xl border border-[var(--border)] shadow-sm space-y-4">
        <h2 class="text-sm font-bold text-[var(--text)] uppercase tracking-wider flex items-center gap-2">
            <svg class="w-4 h-4 text-[var(--primary)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
            <span>Ringkasan Barang yang Dipesan</span>
        </h2>
        <div class="divide-y divide-[var(--border)] text-xs">
            @foreach($cartItems as $item)
                @php
                    $isRentalItem = isset($item['start_date']) && isset($item['end_date']);
                    $itemDuration = $item['duration'] ?? 1;
                    $itemTotal = $item['price'] * $item['qty'] * ($isRentalItem ? $itemDuration : 1);
                @endphp
                <div class="py-2.5 flex items-center justify-between">
                    <div>
                        <p class="font-bold text-[var(--text)]">{{ $item['name'] }}</p>
                        <p class="text-[var(--text-muted)]">
                            {{ $item['qty'] }} unit 
                            @if($isRentalItem)
                                × {{ $itemDuration }} hari ({{ $item['start_date'] }} s/d {{ $item['end_date'] }})
                            @else
                                (Beli Putus)
                            @endif
                        </p>
                    </div>
                    <span class="font-bold text-[var(--primary)]">
                        Rp {{ number_format($itemTotal, 0, ',', '.') }}
                    </span>
                </div>
            @endforeach
        </div>
        <div class="pt-3 border-t border-[var(--border)] space-y-1.5 text-xs">
            <div class="flex items-center justify-between">
                <span class="text-[var(--text-muted)]">Subtotal Barang:</span>
                <span class="font-bold text-[var(--text)]">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
            </div>
            @if(isset($discountAmount) && $discountAmount > 0)
                <div class="flex items-center justify-between text-emerald-600 font-bold">
                    <span>Diskon Kode Promo:</span>
                    <span>-Rp {{ number_format($discountAmount, 0, ',', '.') }}</span>
                </div>
            @endif
            <div class="flex items-center justify-between pt-1 border-t border-[var(--border)]">
                <span class="font-bold text-sm text-[var(--text)]">Total Akhir:</span>
                <span class="text-lg font-black text-[var(--primary)]">Rp {{ number_format($totalAfterDiscount ?? $subtotal, 0, ',', '.') }}</span>
            </div>
        </div>
    </div>

    <!-- Main Payment & Upload Form -->
    <form method="POST" action="{{ route('checkout.process') }}" enctype="multipart/form-data" class="bg-white dark:bg-[#12261A] p-6 sm:p-8 rounded-3xl border border-[var(--border)] shadow-sm space-y-6">
        @csrf
        <input type="hidden" name="type" value="{{ $type }}">

        <!-- User Information Validation -->
        <div class="space-y-4">
            <h2 class="text-sm font-bold text-[var(--text)] uppercase tracking-wider">Data Pemesan</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                <div>
                    <label class="block font-bold text-[var(--text)] mb-1">Nama Lengkap</label>
                    <input type="text" value="{{ auth()->user()->name }}" disabled class="w-full text-xs rounded-xl bg-[var(--surface-muted)] border-[var(--border)] text-[var(--text)]">
                </div>
                <div>
                    <label class="block font-bold text-[var(--text)] mb-1">Nomor WhatsApp / HP Aktif</label>
                    <input type="text" value="{{ auth()->user()->phone }}" disabled class="w-full text-xs rounded-xl bg-[var(--surface-muted)] border-[var(--border)] text-[var(--text)]">
                </div>
            </div>
        </div>

        <!-- Rental Only: Pilihan Pembayaran Penuh atau DP 50% -->
        @if($type === 'rental')
            <div class="space-y-3 pt-4 border-t border-[var(--border)]">
                <label class="block text-xs font-bold uppercase tracking-wider text-[var(--text)]">Pilihan Nominal Pembayaran</label>
                <div class="grid grid-cols-2 gap-4">
                    <label class="relative flex flex-col p-4 rounded-2xl border cursor-pointer transition-all" :class="paymentKind === 'penuh' ? 'border-[var(--primary)] bg-[var(--surface-muted)]' : 'border-[var(--border)] bg-[var(--surface)]'">
                        <div class="flex items-center gap-2">
                            <input type="radio" name="payment_kind" value="penuh" x-model="paymentKind" class="text-[var(--primary)] focus:ring-[var(--focus-ring)]">
                            <span class="font-bold text-xs text-[var(--text)]">Bayar Penuh (100%)</span>
                        </div>
                        <span class="text-sm font-black text-[var(--primary)] mt-2">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                        <span class="text-[10px] text-[var(--text-muted)] mt-0.5">Lunas langsung tanpa sisa tagihan di toko.</span>
                    </label>

                    <label class="relative flex flex-col p-4 rounded-2xl border cursor-pointer transition-all" :class="paymentKind === 'dp' ? 'border-[var(--primary)] bg-[var(--surface-muted)]' : 'border-[var(--border)] bg-[var(--surface)]'">
                        <div class="flex items-center gap-2">
                            <input type="radio" name="payment_kind" value="dp" x-model="paymentKind" class="text-[var(--primary)] focus:ring-[var(--focus-ring)]">
                            <span class="font-bold text-xs text-[var(--text)]">Uang Muka (DP 50%)</span>
                        </div>
                        <span class="text-sm font-black text-[var(--primary)] mt-2">Rp {{ number_format(round($subtotal / 2), 0, ',', '.') }}</span>
                        <span class="text-[10px] text-[var(--text-muted)] mt-0.5">Sisa 50% dilunasi saat serah terima barang di toko.</span>
                    </label>
                </div>
            </div>
        @else
            <input type="hidden" name="payment_kind" value="penuh">
            <div class="p-3.5 rounded-2xl bg-[var(--surface-muted)] border border-[var(--border)] text-xs text-[var(--text)] flex items-center gap-2">
                <svg class="w-4 h-4 text-[var(--primary)] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span>Pembelian barang jual diwajibkan <strong>Bayar Penuh</strong> dan diambil langsung di toko.</span>
            </div>
        @endif

        <!-- PANDUAN PEMBAYARAN MODEL BANK DENGAN DROPDOWN & TUTORIAL LENGKAP -->
        <div class="space-y-4 pt-4 border-t border-[var(--border)]">
            <div class="flex items-center justify-between">
                <label class="block text-xs font-bold uppercase tracking-wider text-[var(--text)]">Pilih Metode Pembayaran &amp; Panduan Bank</label>
                <span class="text-[11px] text-[var(--text-muted)]">Verifikasi Manual Admin</span>
            </div>

            <!-- Custom Bank Dropdown Selector (Professional SVG Vector Icon & Clean Typography) -->
            <div class="relative">
                <select name="payment_method_select" x-model="paymentMethod" class="w-full text-xs sm:text-sm font-semibold rounded-2xl border-2 border-[var(--border)] bg-[var(--surface-muted)] text-[var(--text)] p-3.5 pl-4 pr-10 focus:ring-2 focus:ring-[var(--focus-ring)] focus:border-[var(--primary)] shadow-sm appearance-none cursor-pointer">
                    <option value="bca">Bank BCA — Transfer Manual / Virtual Account</option>
                    <option value="mandiri">Bank Mandiri — Livin' by Mandiri / ATM</option>
                    <option value="bni">Bank BNI — Mobile Banking / ATM</option>
                    <option value="bri">Bank BRI — BRImo / Internet Banking</option>
                    <option value="qris">QRIS Statis — GoPay, OVO, Dana, ShopeePay &amp; Semua E-Wallet</option>
                </select>
                <div class="absolute inset-y-0 right-0 flex items-center pr-3.5 pointer-events-none text-[var(--text-muted)]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                </div>
                <!-- Hidden input mapped to backend payment method -->
                <input type="hidden" name="payment_method" :value="paymentMethod === 'qris' ? 'qris' : 'transfer'">
            </div>

            <!-- Detail Bank Card with Copy Account Number -->
            <div class="p-5 rounded-2xl bg-[var(--surface-muted)] border border-[var(--border)] space-y-4">
                
                <!-- If BCA -->
                <div x-show="paymentMethod === 'bca'" class="space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Bank BCA</span>
                            <h4 class="font-mono font-black text-lg text-[var(--text)]">123-456-7890</h4>
                            <p class="text-xs text-[var(--text-muted)]">Atas Nama: <strong>ADZRA CAMPING MALANG</strong></p>
                        </div>
                        <button type="button" @click="copyToClipboard('1234567890')" class="btn-primary py-1.5 px-3 rounded-lg text-xs font-bold inline-flex items-center gap-1.5 shadow-sm">
                            <span x-text="copied ? 'Tersalin!' : 'Salin No. Rekening'"></span>
                        </button>
                    </div>
                </div>

                <!-- If Mandiri -->
                <div x-show="paymentMethod === 'mandiri'" class="space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Bank Mandiri</span>
                            <h4 class="font-mono font-black text-lg text-[var(--text)]">987-654-3210</h4>
                            <p class="text-xs text-[var(--text-muted)]">Atas Nama: <strong>ADZRA CAMPING MALANG</strong></p>
                        </div>
                        <button type="button" @click="copyToClipboard('9876543210')" class="btn-primary py-1.5 px-3 rounded-lg text-xs font-bold inline-flex items-center gap-1.5 shadow-sm">
                            <span x-text="copied ? 'Tersalin!' : 'Salin No. Rekening'"></span>
                        </button>
                    </div>
                </div>

                <!-- If BNI -->
                <div x-show="paymentMethod === 'bni'" class="space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Bank BNI</span>
                            <h4 class="font-mono font-black text-lg text-[var(--text)]">023-456-7891</h4>
                            <p class="text-xs text-[var(--text-muted)]">Atas Nama: <strong>ADZRA CAMPING MALANG</strong></p>
                        </div>
                        <button type="button" @click="copyToClipboard('0234567891')" class="btn-primary py-1.5 px-3 rounded-lg text-xs font-bold inline-flex items-center gap-1.5 shadow-sm">
                            <span x-text="copied ? 'Tersalin!' : 'Salin No. Rekening'"></span>
                        </button>
                    </div>
                </div>

                <!-- If BRI -->
                <div x-show="paymentMethod === 'bri'" class="space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Bank BRI</span>
                            <h4 class="font-mono font-black text-lg text-[var(--text)]">034-101-002345-501</h4>
                            <p class="text-xs text-[var(--text-muted)]">Atas Nama: <strong>ADZRA CAMPING MALANG</strong></p>
                        </div>
                        <button type="button" @click="copyToClipboard('034101002345501')" class="btn-primary py-1.5 px-3 rounded-lg text-xs font-bold inline-flex items-center gap-1.5 shadow-sm">
                            <span x-text="copied ? 'Tersalin!' : 'Salin No. Rekening'"></span>
                        </button>
                    </div>
                </div>

                <!-- If QRIS -->
                <div x-show="paymentMethod === 'qris'" class="space-y-3 text-center">
                    <span class="text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider block">QRIS Standar Indonesia (NMID: ID1020030040)</span>
                    <div class="inline-block p-3 bg-white rounded-2xl border border-[var(--border)] shadow-md">
                        <img src="{{ \App\Models\Setting::get('qris_image_url') }}" alt="QRIS Adzra" class="w-48 h-48 object-contain mx-auto">
                    </div>
                    <p class="text-xs text-[var(--text-muted)]">Buka GoPay, OVO, DANA, ShopeePay, BCA Mobile, atau Livin Mandiri lalu scan QR code di atas.</p>
                </div>

                <!-- Total Payment Summary Display -->
                <div class="pt-3 border-t border-[var(--border)] flex items-center justify-between text-xs font-bold text-[var(--text)]">
                    <span>Jumlah yang Harus Dibayar:</span>
                    <span class="text-base text-[var(--primary)] font-black" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(totalAmount)"></span>
                </div>
            </div>

            <!-- TUTORIAL CARA PEMBAYARAN (DROPDOWN ACCORDION SEPERTI DI BANK) -->
            <div class="rounded-2xl border border-[var(--border)] overflow-hidden bg-white dark:bg-[#12261A]">
                <div class="p-4 bg-[var(--surface-muted)] border-b border-[var(--border)] flex items-center justify-between">
                    <h4 class="font-bold text-xs text-[var(--text)] flex items-center gap-2">
                        <svg class="w-4 h-4 text-[var(--primary)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <span>Panduan &amp; Tutorial Langkah Pembayaran</span>
                    </h4>
                    <span class="text-[10px] text-[var(--text-muted)]">Pilih Kanal</span>
                </div>

                <div class="divide-y divide-[var(--border)] text-xs text-[var(--text)]">
                    
                    <!-- Accordion 1: Mobile Banking -->
                    <div>
                        <button type="button" @click="activeAccordion = (activeAccordion === 'm-banking' ? '' : 'm-banking')" class="w-full p-3.5 text-left font-bold flex items-center justify-between hover:bg-[var(--surface-muted)] transition-colors">
                            <span class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-[var(--secondary)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                                <span>Petunjuk via Mobile Banking (BCA Mobile, Livin, BRImo, BNI Mobile)</span>
                            </span>
                            <span x-text="activeAccordion === 'm-banking' ? '▲' : '▼'" class="text-xs text-[var(--text-muted)]"></span>
                        </button>
                        <div x-show="activeAccordion === 'm-banking'" x-cloak class="p-4 bg-[var(--surface-muted)]/50 space-y-2 text-[11px] leading-relaxed text-[var(--text-muted)]">
                            <ol class="list-decimal pl-4 space-y-1">
                                <li>Buka aplikasi Mobile Banking di smartphone Anda dan lakukan login.</li>
                                <li>Pilih menu <strong>Transfer</strong> &gt; <strong>Antar Rekening Bank</strong> (atau sesama bank).</li>
                                <li>Masukkan nomor rekening tujuan yang tertera di atas sesuai bank pilihan Anda.</li>
                                <li>Masukkan nominal transfer tepat sebesar: <strong class="text-[var(--text)]" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(totalAmount)"></strong>.</li>
                                <li>Pada kolom berita/keterangan, sertakan nama pemesan Anda.</li>
                                <li>Konfirmasi transaksi dengan PIN Mobile Banking Anda.</li>
                                <li><strong>Simpan bukti struk transfer</strong> (screenshot/PDF) untuk diunggah pada form di bawah.</li>
                            </ol>
                        </div>
                    </div>

                    <!-- Accordion 2: ATM -->
                    <div>
                        <button type="button" @click="activeAccordion = (activeAccordion === 'atm' ? '' : 'atm')" class="w-full p-3.5 text-left font-bold flex items-center justify-between hover:bg-[var(--surface-muted)] transition-colors">
                            <span class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-[var(--secondary)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg>
                                <span>Petunjuk via Mesin ATM</span>
                            </span>
                            <span x-text="activeAccordion === 'atm' ? '▲' : '▼'" class="text-xs text-[var(--text-muted)]"></span>
                        </button>
                        <div x-show="activeAccordion === 'atm'" x-cloak class="p-4 bg-[var(--surface-muted)]/50 space-y-2 text-[11px] leading-relaxed text-[var(--text-muted)]">
                            <ol class="list-decimal pl-4 space-y-1">
                                <li>Masukkan kartu ATM dan 6 digit PIN kartu Anda di mesin ATM terdekat.</li>
                                <li>Pilih menu <strong>Transaksi Lainnya</strong> &gt; <strong>Transfer</strong>.</li>
                                <li>Pilih rekening tujuan dan masukkan nomor rekening yang tertera di atas.</li>
                                <li>Masukkan jumlah pembayaran tepat sebesar nominal tagihan Anda.</li>
                                <li>Periksa kesesuaian nama penerima <strong>ADZRA CAMPING</strong> lalu tekan <strong>Benar / Ya</strong>.</li>
                                <li>Ambil struk bukti transaksi fisik, foto dengan jelas melalui kamera HP Anda.</li>
                            </ol>
                        </div>
                    </div>

                    <!-- Accordion 3: E-Wallet & QRIS -->
                    <div>
                        <button type="button" @click="activeAccordion = (activeAccordion === 'qris' ? '' : 'qris')" class="w-full p-3.5 text-left font-bold flex items-center justify-between hover:bg-[var(--surface-muted)] transition-colors">
                            <span class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-[var(--secondary)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path></svg>
                                <span>Petunjuk via QRIS / Dompet Digital (GoPay, OVO, DANA, ShopeePay)</span>
                            </span>
                            <span x-text="activeAccordion === 'qris' ? '▲' : '▼'" class="text-xs text-[var(--text-muted)]"></span>
                        </button>
                        <div x-show="activeAccordion === 'qris'" x-cloak class="p-4 bg-[var(--surface-muted)]/50 space-y-2 text-[11px] leading-relaxed text-[var(--text-muted)]">
                            <ol class="list-decimal pl-4 space-y-1">
                                <li>Buka aplikasi e-wallet pilihan Anda (GoPay, DANA, OVO, ShopeePay).</li>
                                <li>Ketuk tombol <strong>Bayar / Pay / Scan QR</strong>.</li>
                                <li>Arahkan kamera ke gambar QRIS Adzra Camping di atas.</li>
                                <li>Ketikkan nominal bayar sesuai tagihan Anda dan selesaikan otorisasi PIN.</li>
                                <li>Tangkapan layar (screenshot) bukti berhasil transaksi e-wallet Anda.</li>
                            </ol>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- Upload Bukti Pembayaran -->
        <div class="space-y-2 pt-4 border-t border-[var(--border)]">
            <label class="block text-xs font-bold uppercase tracking-wider text-[var(--text)]">
                Unggah Bukti Pembayaran <span class="text-red-500">*</span>
            </label>
            <input type="file" name="proof" accept=".jpg,.jpeg,.png,.pdf" required class="block w-full text-xs text-[var(--text)] file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-[var(--primary)] file:text-[var(--on-primary)] hover:file:opacity-90 cursor-pointer border border-[var(--border)] rounded-xl bg-[var(--bg)] p-1">
            <p class="text-[11px] text-[var(--text-muted)]">
                Format: JPG, JPEG, PNG, atau PDF. Maksimal ukuran file 2 MB.
            </p>
        </div>

        <!-- Notice KTP -->
        <div class="p-3.5 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-800 text-amber-900 dark:text-amber-200 text-xs flex items-start gap-2.5">
            <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <div>
                <strong>Pengingat Identitas KTP:</strong> Foto KTP <em>tidak diminta sekarang</em> saat booking. Anda akan mengunggah foto KTP secara mandiri melalui HP Anda saat pengambilan barang di toko.
            </div>
        </div>

        <!-- Submit Button -->
        <div class="pt-4">
            <button type="submit" class="btn-primary w-full py-3.5 rounded-xl font-extrabold text-sm shadow-md transition-transform hover:-translate-y-0.5 flex items-center justify-center gap-2">
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.711 2.598 2.669-.699c.96.523 1.834.79 2.791.79h.001c3.181 0 5.767-2.586 5.768-5.766 0-3.18-2.586-5.766-5.769-5.766zm9.969 5.766c0 5.514-4.486 10-10 10-1.748 0-3.392-.451-4.835-1.242l-5.165 1.304 1.353-4.945c-.886-1.503-1.353-3.238-1.353-5.117 0-5.514 4.486-10 10-10s10 4.486 10 10z"/></svg>
                <span>Kirim Pesanan &amp; Konfirmasi WhatsApp Admin Toko</span>
            </button>
        </div>

    </form>

</div>
@endsection
