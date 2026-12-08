@extends('layouts.app')

@section('title', 'Keranjang Belanja & Sewa')
@section('noindex', true)

@section('content')
@php
    $totalAllItems = count($cartRental) + count($cartSale);
    $subtotalRental = 0;
    foreach($cartRental as $r) {
        $subtotalRental += ($r['price'] * $r['qty'] * ($r['duration'] ?? 1));
    }
    $subtotalSale = 0;
    foreach($cartSale as $s) {
        $subtotalSale += ($s['price'] * $s['qty']);
    }
    $rawGrandTotal = $subtotalRental + $subtotalSale;
    $appliedPromo = session('applied_promo');
    $discountAmount = $appliedPromo ? (float)($appliedPromo['discount_amount'] ?? 0) : 0;
    $finalGrandTotal = max(0, $rawGrandTotal - $discountAmount);
@endphp

<div class="space-y-8 max-w-4xl mx-auto" x-data="{
    termsOpen: false,
    scrolledBottom: false,
    promoInput: @js($appliedPromo['code'] ?? ''),
    hasPromo: {{ $appliedPromo ? 'true' : 'false' }},
    promoCodeDisplay: @js($appliedPromo['code'] ?? ''),
    promoDescDisplay: @js($appliedPromo['desc'] ?? ''),
    discountVal: {{ $discountAmount }},
    grandTotalVal: {{ $finalGrandTotal }},
    subtotalRental: {{ $subtotalRental }},
    subtotalSale: {{ $subtotalSale }},
    isApplyingPromo: false,

    async applyPromoAjax() {
        if (this.isApplyingPromo) return;
        const code = this.promoInput ? this.promoInput.trim() : '';
        if (!code) {
            showToast('Silakan masukkan kode voucher terlebih dahulu.', 'error');
            return;
        }

        this.isApplyingPromo = true;
        try {
            const formData = new FormData();
            formData.append('promo_code', code);
            formData.append('_token', '{{ csrf_token() }}');

            const res = await fetch('{{ route('cart.promo.apply') }}', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });

            const data = await res.json();

            if (res.ok && data.success) {
                this.hasPromo = true;
                this.promoCodeDisplay = data.promo.code;
                this.promoDescDisplay = data.promo.desc;
                this.discountVal = data.discount_amount;
                this.grandTotalVal = data.final_total;
                showToast(data.message, 'success');
            } else if (res.status === 429) {
                showToast('Terlalu banyak permintaan voucher. Mohon tunggu sejenak.', 'error');
            } else {
                showToast(data.message || 'Kode voucher tidak valid.', 'error');
            }
        } catch(e) {
            showToast('Koneksi sedang sibuk, silakan coba lagi.', 'error');
        } finally {
            setTimeout(() => {
                this.isApplyingPromo = false;
            }, 500);
        }
    },

    async removePromoAjax() {
        if (this.isApplyingPromo) return;
        this.isApplyingPromo = true;
        try {
            const formData = new FormData();
            formData.append('_token', '{{ csrf_token() }}');

            const res = await fetch('{{ route('cart.promo.remove') }}', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });

            const data = await res.json();

            if (res.ok && data.success) {
                this.hasPromo = false;
                this.promoInput = '';
                this.promoCodeDisplay = '';
                this.promoDescDisplay = '';
                this.discountVal = 0;
                this.grandTotalVal = data.final_total;
                showToast(data.message, 'success');
            } else {
                showToast(data.message || 'Gagal menghapus kode voucher.', 'error');
            }
        } catch(e) {
            showToast('Gagal menghapus kode voucher.', 'error');
        } finally {
            setTimeout(() => {
                this.isApplyingPromo = false;
            }, 500);
        }
    },

    checkTermsScroll() {
        this.$nextTick(() => {
            const el = this.$refs.termsBox;
            if (el && el.scrollHeight <= el.clientHeight + 10) {
                this.scrolledBottom = true;
            }
        });
    },
    onScroll(e) {
        const el = e.target;
        if (el.scrollTop + el.clientHeight >= el.scrollHeight - 15) {
            this.scrolledBottom = true;
        }
    }
}">

    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-[var(--border)] pb-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-black text-[var(--text)] flex items-center gap-2.5">
                <svg class="w-8 h-8 text-[var(--primary)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                <span>Keranjang Belanja &amp; Sewa</span>
            </h1>
            <p class="text-xs text-[var(--text-muted)] mt-1">
                Seluruh barang sewa dan perlengkapan beli terpadu dalam satu keranjang pesanan.
            </p>
        </div>

        @if($totalAllItems > 0)
            <form method="POST" action="{{ route('cart.clear') }}">
                @csrf
                <button type="submit" class="text-xs font-bold text-red-600 hover:text-red-700 bg-red-50 dark:bg-red-950/40 py-2 px-3.5 rounded-xl border border-red-200 dark:border-red-800 transition-colors inline-flex items-center gap-1.5 self-start">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                    <span>Kosongkan Semua</span>
                </button>
            </form>
        @endif
    </div>

    @if($totalAllItems === 0)
        <!-- Empty State -->
        <div class="text-center py-20 bg-[var(--surface)] rounded-3xl border-2 border-[var(--border)] p-8 space-y-4 shadow-sm">
            <div class="w-20 h-20 rounded-full bg-[var(--surface-muted)] text-[var(--text-muted)] flex items-center justify-center mx-auto">
                <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
            </div>
            <h3 class="text-lg font-bold text-[var(--text)]">Keranjang Anda Masih Kosong</h3>
            <p class="text-xs text-[var(--text-muted)] max-w-sm mx-auto leading-relaxed">
                Temukan tenda, sleeping bag hangat, alat masak, atau paket bundle lengkap untuk petualangan Anda.
            </p>
            <div class="pt-2 flex justify-center gap-3">
                <a href="{{ route('katalog') }}" class="btn-primary py-2.5 px-6 rounded-xl text-xs font-bold shadow-sm">
                    Jelajahi Katalog Lengkap
                </a>
                <a href="{{ route('paket') }}" class="btn-secondary py-2.5 px-6 rounded-xl text-xs font-bold shadow-sm">
                    Lihat Paket Bundle
                </a>
            </div>
        </div>
    @else
        <!-- Cart Items Unified Card -->
        <div class="bg-[var(--surface)] p-6 sm:p-8 rounded-3xl border-2 border-[var(--border)] shadow-sm space-y-6">
            <div class="flex items-center justify-between border-b border-[var(--border)] pb-3">
                <span class="text-xs font-bold uppercase tracking-wider text-[var(--text)]">Daftar Barang ({{ $totalAllItems }} Item)</span>
                <span class="text-xs text-[var(--text-muted)]">Harga Termasuk Pengecekan Fisik</span>
            </div>

            <div class="divide-y divide-[var(--border)]">
                
                <!-- 1. Sewa Items -->
                @foreach($cartRental as $key => $item)
                    @php $itemSubtotal = $item['price'] * $item['qty'] * ($item['duration'] ?? 1); @endphp
                    <div class="py-4 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 group">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="text-xs uppercase font-bold tracking-wider px-2 py-0.5 rounded bg-emerald-100 dark:bg-emerald-950/80 text-emerald-800 dark:text-emerald-200 border border-emerald-300 dark:border-emerald-800">
                                    Sewa ({{ $item['kind'] === 'bundle' ? 'Paket' : 'Satuan' }})
                                </span>
                                <h3 class="font-bold text-sm text-[var(--text)]">{{ $item['name'] }}</h3>
                            </div>
                            <p class="text-xs text-[var(--text-muted)]">
                                Periode: <strong>{{ date('d/m/Y', strtotime($item['start_date'])) }}</strong> s/d <strong>{{ date('d/m/Y', strtotime($item['end_date'])) }}</strong> ({{ $item['duration'] }} hari)
                            </p>
                            <p class="text-xs text-[var(--text-muted)]">
                                {{ $item['qty'] }} unit × Rp {{ number_format($item['price'], 0, ',', '.') }} / hari
                            </p>
                        </div>

                        <div class="flex items-center justify-between w-full sm:w-auto gap-6">
                            <div class="text-right">
                                <span class="text-xs text-[var(--text-muted)] block">Subtotal</span>
                                <span class="font-black text-sm sm:text-base text-[var(--primary)]">
                                    Rp {{ number_format($itemSubtotal, 0, ',', '.') }}
                                </span>
                            </div>
                            <form method="POST" action="{{ route('cart.remove') }}">
                                @csrf
                                <input type="hidden" name="type" value="rental">
                                <input type="hidden" name="key" value="{{ $key }}">
                                <button type="submit" class="p-2 rounded-xl text-red-500 hover:bg-red-50 dark:hover:bg-red-950/50 transition-colors" title="Hapus dari Keranjang">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach

                <!-- 2. Beli Items -->
                @foreach($cartSale as $key => $item)
                    @php $itemSubtotal = $item['price'] * $item['qty']; @endphp
                    <div class="py-4 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 group">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="text-xs uppercase font-bold tracking-wider px-2 py-0.5 rounded bg-blue-100 dark:bg-blue-950/80 text-blue-800 dark:text-blue-200 border border-blue-300 dark:border-blue-800">
                                    Beli Putus
                                </span>
                                <h3 class="font-bold text-sm text-[var(--text)]">{{ $item['name'] }}</h3>
                            </div>
                            <p class="text-xs text-[var(--text-muted)]">
                                {{ $item['qty'] }} unit × Rp {{ number_format($item['price'], 0, ',', '.') }} (Ambil di Toko)
                            </p>
                        </div>

                        <div class="flex items-center justify-between w-full sm:w-auto gap-6">
                            <div class="text-right">
                                <span class="text-xs text-[var(--text-muted)] block">Subtotal</span>
                                <span class="font-black text-sm sm:text-base text-[var(--primary)]">
                                    Rp {{ number_format($itemSubtotal, 0, ',', '.') }}
                                </span>
                            </div>
                            <form method="POST" action="{{ route('cart.remove') }}">
                                @csrf
                                <input type="hidden" name="type" value="sale">
                                <input type="hidden" name="key" value="{{ $key }}">
                                <button type="submit" class="p-2 rounded-xl text-red-500 hover:bg-red-50 dark:hover:bg-red-950/50 transition-colors" title="Hapus dari Keranjang">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach

            </div>
        </div>

        <!-- PROMO CODE & SUMMARY CHECKOUT -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-start">
            
            <!-- KOLOM KODE PROMO -->
            <div class="bg-[var(--surface)] p-6 rounded-3xl border-2 border-[var(--border)] shadow-sm space-y-4">
                <div class="flex items-center gap-2">
                    <svg class="w-5 h-5 text-[var(--primary)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path></svg>
                    <h3 class="font-bold text-xs uppercase tracking-wider text-[var(--text)]">Punya Kode Promo / Voucher?</h3>
                </div>

                <!-- Box Tampil jika promo aktif -->
                <div x-show="hasPromo" x-cloak class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border-2 border-emerald-400 dark:border-emerald-700 flex items-center justify-between text-xs transition-all shadow-sm">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="inline-block px-2.5 py-0.5 rounded-md bg-emerald-600 text-white font-mono font-black text-xs" x-text="promoCodeDisplay"></span>
                            <span class="text-xs font-bold text-emerald-800 dark:text-emerald-200">Voucher Aktif</span>
                        </div>
                        <p class="text-xs font-semibold text-emerald-700 dark:text-emerald-300" x-text="promoDescDisplay + ' (-Rp ' + new Intl.NumberFormat('id-ID').format(discountVal) + ')'"></p>
                    </div>
                    <button type="button" @click="removePromoAjax()" :disabled="isApplyingPromo" class="py-1.5 px-3 rounded-xl bg-red-100 dark:bg-red-950/60 text-red-700 dark:text-red-300 hover:bg-red-200 text-xs font-bold transition-colors disabled:opacity-50">
                        Hapus
                    </button>
                </div>

                <!-- Form Input jika belum pasang promo -->
                <div x-show="!hasPromo" class="space-y-3">
                    <div class="flex items-center gap-2">
                        <input type="text" x-model="promoInput" @keydown.enter.prevent="applyPromoAjax()" placeholder="Ketik: ADZRAHEMAT atau OUTDOOR10" class="w-full text-xs sm:text-sm font-mono uppercase tracking-wider rounded-xl border-2 border-[var(--border)] bg-[var(--surface-muted)] text-[var(--text)] p-3 focus:ring-2 focus:ring-[var(--focus-ring)] focus:border-[var(--primary)]">
                        <button type="button" @click="applyPromoAjax()" :disabled="isApplyingPromo" class="btn-primary py-3 px-5 rounded-xl text-xs sm:text-sm font-bold whitespace-nowrap shadow-md disabled:opacity-50 inline-flex items-center gap-1.5 transition-transform active:scale-95">
                            <span x-show="!isApplyingPromo">Terapkan</span>
                            <span x-show="isApplyingPromo" class="text-xs">Memproses...</span>
                        </button>
                    </div>

                    <!-- Hidden Fallback Form -->
                    <form x-ref="fallbackPromoForm" method="POST" action="{{ route('cart.promo.apply') }}" class="hidden">
                        @csrf
                        <input type="hidden" name="promo_code" :value="promoInput">
                    </form>

                    <div class="p-3 rounded-xl bg-[var(--surface-muted)] text-xs text-[var(--text-muted)] space-y-1">
                        <p class="font-bold text-[var(--text)]">Voucher yang dapat langsung digunakan:</p>
                        <div class="flex flex-wrap gap-2 pt-1">
                            <button type="button" @click="promoInput = 'ADZRAHEMAT'; applyPromoAjax()" class="py-1 px-2.5 rounded-lg bg-[var(--surface)] border border-[var(--border)] font-mono font-bold text-[var(--primary)] hover:border-[var(--primary)] transition-colors">
                                ADZRAHEMAT (-Rp 15.000)
                            </button>
                            <button type="button" @click="promoInput = 'OUTDOOR10'; applyPromoAjax()" class="py-1 px-2.5 rounded-lg bg-[var(--surface)] border border-[var(--border)] font-mono font-bold text-[var(--primary)] hover:border-[var(--primary)] transition-colors">
                                OUTDOOR10 (Diskon 10%)
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TOTAL SUMMARY & ACTION BUTTON -->
            <div class="bg-[var(--surface)] p-6 rounded-3xl border-2 border-[var(--border)] shadow-sm space-y-4">
                <h3 class="font-bold text-xs uppercase tracking-wider text-[var(--text)] border-b border-[var(--border)] pb-2">
                    Ringkasan Pembayaran
                </h3>

                <div class="space-y-2.5 text-xs">
                    @if(count($cartRental) > 0)
                        <div class="flex justify-between text-[var(--text-muted)]">
                            <span>Subtotal Sewa:</span>
                            <span class="font-semibold text-[var(--text)]">Rp {{ number_format($subtotalRental, 0, ',', '.') }}</span>
                        </div>
                    @endif

                    @if(count($cartSale) > 0)
                        <div class="flex justify-between text-[var(--text-muted)]">
                            <span>Subtotal Pembelian Barang:</span>
                            <span class="font-semibold text-[var(--text)]">Rp {{ number_format($subtotalSale, 0, ',', '.') }}</span>
                        </div>
                    @endif

                    <!-- Baris Diskon Promo Reaktif Alpine.js -->
                    <div x-show="hasPromo && discountVal > 0" x-cloak class="flex justify-between text-emerald-600 dark:text-emerald-400 font-bold transition-all pt-1 border-t border-dashed border-[var(--border)]">
                        <span x-text="'Potongan Voucher (' + promoCodeDisplay + '):'"></span>
                        <span x-text="'-Rp ' + new Intl.NumberFormat('id-ID').format(discountVal)"></span>
                    </div>

                    <div class="pt-3 border-t-2 border-[var(--border)] flex justify-between items-center text-sm">
                        <span class="font-bold text-[var(--text)]">Total Akhir:</span>
                        <span class="text-xl font-black text-[var(--primary)]" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(grandTotalVal)">
                            Rp {{ number_format($finalGrandTotal, 0, ',', '.') }}
                        </span>
                    </div>
                </div>

                <div class="pt-3">
                    @if(count($cartRental) > 0)
                        <button @click="termsOpen = true; checkTermsScroll()" type="button" class="btn-primary w-full py-3.5 rounded-xl font-bold text-xs sm:text-sm shadow-md inline-flex items-center justify-center gap-2 transition-transform hover:scale-[1.02]">
                            <span>Lanjutkan ke Pembayaran</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                        </button>
                    @else
                        <a href="{{ route('checkout', ['type' => 'sale']) }}" class="btn-primary w-full py-3.5 rounded-xl font-bold text-xs sm:text-sm shadow-md inline-flex items-center justify-center gap-2 transition-transform hover:scale-[1.02]">
                            <span>Checkout Pembelian Barang</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                        </a>
                    @endif
                </div>
            </div>

        </div>
    @endif

    <!-- S&K Modal with Smart Scroll Detection (Untuk Item Sewa) -->
    <div x-show="termsOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
        <div @click.away="termsOpen = false" class="bg-[var(--surface)] max-w-xl w-full rounded-3xl border-2 border-[var(--border)] shadow-2xl p-6 sm:p-8 space-y-4 max-h-[90vh] flex flex-col">
            <div class="flex items-center justify-between border-b border-[var(--border)] pb-3">
                <h3 class="text-base font-extrabold text-[var(--text)] flex items-center gap-2">
                    <svg class="w-5 h-5 text-[var(--primary)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    <span>Syarat &amp; Ketentuan Sewa Adzra</span>
                </h3>
                <button @click="termsOpen = false" class="text-[var(--text-muted)] hover:text-[var(--text)] text-sm p-1">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <p class="text-xs text-[var(--text-muted)]">
                Mohon baca dan pahami ketentuan di bawah ini untuk mengaktifkan tombol persetujuan sewa.
            </p>

            <div x-ref="termsBox" @scroll="onScroll($event)" class="flex-1 overflow-y-auto p-4 rounded-2xl bg-[var(--surface-muted)] border border-[var(--border)] text-xs text-[var(--text)] leading-relaxed whitespace-pre-line space-y-3 font-normal">
                {{ \App\Models\Setting::get('terms_and_conditions') }}
            </div>

            <div class="pt-3 border-t border-[var(--border)] flex items-center justify-between gap-4">
                <button @click="termsOpen = false" type="button" class="btn-ghost text-xs font-semibold py-2 px-4 rounded-xl">
                    Batal
                </button>
                <a href="{{ route('checkout', ['type' => count($cartRental) > 0 ? 'rental' : 'sale']) }}" :class="scrolledBottom ? 'btn-primary' : 'bg-gray-300 dark:bg-gray-800 text-gray-500 cursor-not-allowed pointer-events-none'" class="py-2.5 px-6 rounded-xl text-xs sm:text-sm font-bold transition-all shadow-sm">
                    Saya Setuju &amp; Lanjutkan Pembayaran
                </a>
            </div>
        </div>
    </div>

</div>
@endsection
