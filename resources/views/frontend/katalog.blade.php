@extends('layouts.app')

@section('title', 'Katalog Perlengkapan Camping Terlengkap')

@section('content')
@php
    $hasRental = empty($selectedTypes) || in_array('rental', $selectedTypes);
    $hasSale = empty($selectedTypes) || in_array('sale', $selectedTypes);

    $startCarbon = \Carbon\Carbon::parse($startDate);
    $endCarbon = \Carbon\Carbon::parse($endDate);
    $durationDays = max(1, $startCarbon->diffInDays($endCarbon));
@endphp

<div class="space-y-6 sm:space-y-8" x-data="{
    mobileFilterOpen: false,
    rentalChecked: {{ $hasRental ? 'true' : 'false' }},
    saleChecked: {{ $hasSale ? 'true' : 'false' }},
    calendarDropdownOpen: false,
    updateDates() {
        const start = this.$refs.startDateInput.value;
        if (start) {
            this.$refs.endDateInput.min = start;
            if (this.$refs.endDateInput.value <= start) {
                const nextDay = new Date(start);
                nextDay.setDate(nextDay.getDate() + 1);
                this.$refs.endDateInput.value = nextDay.toISOString().split('T')[0];
            }
        }
    }
}">

    <!-- Header Bersih -->
    <div class="border-b border-[var(--border)] pb-4 sm:pb-6">
        <h1 class="text-2xl sm:text-3xl font-black text-[var(--text)] flex items-center gap-2">
            <svg class="w-7 h-7 sm:w-8 sm:h-8 text-[var(--primary)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21h18M3 21l9-18 9 18M7.5 12l4.5-4.5 4.5 4.5"></path></svg>
            <span>Katalog Perlengkapan Camping</span>
        </h1>
        <p class="text-xs sm:text-sm text-[var(--text-muted)] mt-1">
            Jelajahi seluruh peralatan outdoor siap sewa maupun beli dalam satu katalog terpadu.
        </p>
    </div>

    <!-- MAIN SEARCH BAR DI BAGIAN ATAS (Ketik nama & tekan Enter) -->
    <form method="GET" action="{{ route('katalog') }}" id="searchForm" class="relative">
        <input type="hidden" name="start_date" value="{{ $startDate }}">
        <input type="hidden" name="end_date" value="{{ $endDate }}">

        <div class="relative flex items-center">
            <div class="absolute inset-y-0 left-0 pl-3.5 sm:pl-4 flex items-center pointer-events-none text-[var(--text-muted)]">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
            </div>
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari apa saja (tenda, kompor, matras, gas, kursi)... lalu tekan Enter" class="w-full text-xs sm:text-sm pl-11 sm:pl-12 pr-24 sm:pr-28 py-3 sm:py-3.5 rounded-2xl border-2 border-[var(--border)] bg-white dark:bg-[#12261A] text-[var(--text)] placeholder:text-[var(--text-muted)]/60 focus:ring-2 focus:ring-[var(--focus-ring)] focus:border-[var(--primary)] shadow-sm">
            <button type="submit" class="absolute right-1.5 sm:right-2 btn-primary py-2 px-3.5 sm:px-4 rounded-xl text-xs font-bold shadow-sm inline-flex items-center gap-1.5">
                <span>Cari</span>
                <span class="text-[10px] opacity-75 hidden sm:inline">↵</span>
            </button>
        </div>
    </form>

    <!-- TOMBOL DROPDOWN FILTER KHUSUS MOBILE (Agar tidak menghalangi produk) -->
    <div class="lg:hidden flex items-center justify-between bg-white dark:bg-[#12261A] p-3 rounded-2xl border-2 border-[var(--border)] shadow-sm">
        <div class="text-xs font-bold text-[var(--text)] flex items-center gap-2">
            <svg class="w-4 h-4 text-[var(--primary)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path></svg>
            <span>Filter Kategori &amp; Tipe</span>
            @if(!empty($selectedTypes) || request()->has('categories'))
                <span class="w-2 h-2 rounded-full bg-[var(--primary)]"></span>
            @endif
        </div>
        <button 
            type="button" 
            @click="mobileFilterOpen = !mobileFilterOpen"
            class="py-1.5 px-3 rounded-xl bg-[var(--surface-muted)] text-[var(--text)] border border-[var(--border)] text-xs font-bold inline-flex items-center gap-1.5"
        >
            <span x-text="mobileFilterOpen ? 'Sembunyikan' : 'Buka Filter'"></span>
            <svg class="w-3.5 h-3.5 transition-transform" :class="mobileFilterOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
        </button>
    </div>

    <!-- 2-COLUMN LAYOUT: SIDEBAR FILTER RINGKAS (KIRI) & KATALOG ITEMS (KANAN) -->
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 lg:gap-8 items-start">
        
        <!-- SIDEBAR FILTER (RINGKAS TANPA MEMBUAT SIDEBAR PENUH) -->
        <aside 
            :class="mobileFilterOpen ? 'block' : 'hidden lg:block'" 
            class="lg:col-span-1 space-y-6 transition-all duration-200"
        >
            <form method="GET" action="{{ route('katalog') }}" class="bg-white dark:bg-[#12261A] p-5 sm:p-6 rounded-3xl border-2 border-[var(--border)] shadow-sm space-y-5">
                <input type="hidden" name="q" value="{{ request('q') }}">
                <input type="hidden" name="start_date" value="{{ $startDate }}">
                <input type="hidden" name="end_date" value="{{ $endDate }}">

                <div class="flex items-center justify-between border-b border-[var(--border)] pb-3">
                    <h3 class="font-bold text-xs uppercase tracking-wider text-[var(--text)] flex items-center gap-2">
                        <svg class="w-4 h-4 text-[var(--primary)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path></svg>
                        <span>Filter Katalog</span>
                    </h3>
                    <a href="{{ route('katalog') }}" class="text-[11px] font-semibold text-[var(--primary)] hover:underline">Reset</a>
                </div>

                <!-- 1. PILIHAN TIPE TRANSAKSI (BOX CENTANG: SEWA & BELI) -->
                <div class="space-y-2.5">
                    <label class="block text-[11px] font-bold text-[var(--text)] uppercase tracking-wider">
                        Tipe Transaksi
                    </label>

                    <div class="space-y-2 text-xs">
                        <label class="flex items-center gap-2.5 cursor-pointer group hover:text-[var(--primary)] transition-colors">
                            <input type="checkbox" name="types[]" value="rental" x-model="rentalChecked" class="rounded text-[var(--primary)] focus:ring-[var(--focus-ring)] border-[var(--border)] w-4 h-4">
                            <span class="text-[var(--text)] group-hover:text-[var(--primary)] font-semibold">Alat yang Disewakan</span>
                        </label>

                        <label class="flex items-center gap-2.5 cursor-pointer group hover:text-[var(--primary)] transition-colors">
                            <input type="checkbox" name="types[]" value="sale" x-model="saleChecked" class="rounded text-[var(--primary)] focus:ring-[var(--focus-ring)] border-[var(--border)] w-4 h-4">
                            <span class="text-[var(--text)] group-hover:text-[var(--primary)] font-semibold">Barang yang Dijual</span>
                        </label>
                    </div>
                </div>

                <!-- 2. PILIHAN KATEGORI -->
                <div class="space-y-2.5 pt-3 border-t border-[var(--border)]">
                    <label class="block text-[11px] font-bold text-[var(--text)] uppercase tracking-wider mb-1">
                        Pilih Kategori
                    </label>

                    @php
                        $selectedCats = (array) request('categories', request()->filled('category') ? [request('category')] : []);
                    @endphp

                    <div class="space-y-2 text-xs">
                        @foreach($categories as $cat)
                            <label class="flex items-center gap-2.5 cursor-pointer group hover:text-[var(--primary)] transition-colors">
                                <input type="checkbox" name="categories[]" value="{{ $cat->id }}" {{ in_array($cat->id, $selectedCats) ? 'checked' : '' }} class="rounded text-[var(--primary)] focus:ring-[var(--focus-ring)] border-[var(--border)] w-4 h-4">
                                <span class="text-[var(--text)] group-hover:text-[var(--primary)] font-medium">{{ $cat->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit" class="btn-primary w-full py-2.5 rounded-xl text-xs font-bold shadow-sm inline-flex items-center justify-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        <span>Terapkan Filter</span>
                    </button>
                </div>
            </form>
        </aside>

        <!-- MAIN CATALOG ITEMS -->
        <main class="lg:col-span-3 space-y-6">
            
            <!-- SECTION "KATALOG SIAP PESAN" ALA TRAVELOKA DENGAN KALENDER INTERAKTIF -->
            <div class="bg-white dark:bg-[#12261A] p-4 sm:p-5 rounded-3xl border-2 border-[var(--border)] shadow-sm space-y-4">
                
                <!-- Baris Atas: Title & Ringkasan Periode Traveloka Card -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-xl bg-[var(--surface-muted)] text-[var(--primary)] flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        </div>
                        <div>
                            <span class="font-extrabold text-sm sm:text-base text-[var(--text)] block leading-tight">Katalog Siap Pesan</span>
                            @if(request('q'))
                                <span class="text-[11px] text-[var(--text-muted)]">Hasil pencarian kata kunci: <strong>"{{ request('q') }}"</strong></span>
                            @else
                                <span class="text-[11px] text-[var(--text-muted)]">Peralatan camping terawat &amp; higienis</span>
                            @endif
                        </div>
                    </div>

                    @if($hasRental)
                        <!-- Card Ringkasan Periode Traveloka Style (Diperlebar & Tata Letak Ergonomis Sesuai Modern Web Design 1.0) -->
                        <div class="flex items-center gap-2.5 w-full sm:w-auto">
                            <div class="flex-1 sm:flex-initial py-2.5 px-4 sm:px-6 rounded-2xl bg-[var(--surface-muted)] border-2 border-[var(--border)] flex items-center justify-between sm:justify-center gap-4 sm:gap-6 shadow-sm min-w-[280px] sm:min-w-[340px]">
                                <!-- Kolom Mulai -->
                                <div class="text-left space-y-0.5">
                                    <span class="text-[10px] uppercase font-bold text-[var(--text-muted)] tracking-wider block">Mulai</span>
                                    <strong class="text-[var(--text)] text-xs sm:text-sm font-extrabold block whitespace-nowrap">{{ $startCarbon->isoFormat('D MMM Y') }}</strong>
                                </div>

                                <!-- Pill Durasi Menginap -->
                                <div class="px-3 py-1 rounded-full bg-[var(--primary)] text-[var(--on-primary)] text-[11px] font-black shrink-0 shadow-sm flex items-center gap-1">
                                    <svg class="w-3 h-3 text-[#93C4A8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
                                    <span>{{ $durationDays }} Malam</span>
                                </div>

                                <!-- Kolom Selesai -->
                                <div class="text-right space-y-0.5">
                                    <span class="text-[10px] uppercase font-bold text-[var(--text-muted)] tracking-wider block">Selesai</span>
                                    <strong class="text-[var(--text)] text-xs sm:text-sm font-extrabold block whitespace-nowrap">{{ $endCarbon->isoFormat('D MMM Y') }}</strong>
                                </div>
                            </div>

                            <!-- Tombol Ubah Tanggal (Membuka Dropdown Kalender) -->
                            <button 
                                type="button" 
                                @click="calendarDropdownOpen = !calendarDropdownOpen"
                                class="btn-secondary py-3 px-3.5 sm:px-4 rounded-2xl text-xs font-bold inline-flex items-center gap-1.5 shadow-sm shrink-0 hover:border-[var(--primary)] transition-all"
                                title="Ubah Periode Tanggal Sewa"
                            >
                                <svg class="w-4 h-4 text-[var(--primary)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                <span class="hidden sm:inline">Ubah</span>
                            </button>
                        </div>
                    @endif
                </div>

                <!-- Dropdown Form Kalender Traveloka (Bisa dibuka/tutup tanpa memenuhi sidebar) -->
                <div x-show="calendarDropdownOpen" x-cloak class="p-4 rounded-2xl bg-[var(--surface-muted)] border-2 border-[var(--border)] space-y-3 transition-all animate-fade-in">
                    <div class="flex items-center justify-between border-b border-[var(--border)] pb-2 text-xs">
                        <span class="font-bold text-[var(--text)] flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-[var(--primary)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                            <span>Sesuaikan Tanggal Sewa (Model Kalender Traveloka)</span>
                        </span>
                        <button type="button" @click="calendarDropdownOpen = false" class="text-[var(--text-muted)] hover:text-[var(--text)] font-bold text-xs">✕ Tutup</button>
                    </div>

                    <form method="GET" action="{{ route('katalog') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                        <input type="hidden" name="q" value="{{ request('q') }}">
                        @if(!empty($selectedTypes))
                            @foreach($selectedTypes as $t)
                                <input type="hidden" name="types[]" value="{{ $t }}">
                            @endforeach
                        @endif
                        @if(request()->has('categories'))
                            @foreach((array)request('categories') as $cId)
                                <input type="hidden" name="categories[]" value="{{ (int)$cId }}">
                            @endforeach
                        @endif

                        <div>
                            <label class="block text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider mb-1">Pilih Tanggal Mulai Sewa:</label>
                            <input type="date" x-ref="startDateInput" @change="updateDates()" name="start_date" value="{{ $startDate }}" min="{{ date('Y-m-d') }}" class="w-full text-xs rounded-xl border-2 border-[var(--border)] bg-white dark:bg-[#12261A] text-[var(--text)] font-semibold p-2.5 focus:ring-[var(--focus-ring)]">
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider mb-1">Pilih Tanggal Selesai Sewa:</label>
                            <input type="date" x-ref="endDateInput" name="end_date" value="{{ $endDate }}" min="{{ $startDate }}" class="w-full text-xs rounded-xl border-2 border-[var(--border)] bg-white dark:bg-[#12261A] text-[var(--text)] font-semibold p-2.5 focus:ring-[var(--focus-ring)]">
                        </div>

                        <div>
                            <button type="submit" class="btn-primary w-full py-2.5 rounded-xl text-xs font-bold shadow-sm inline-flex items-center justify-center gap-1.5">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                <span>Cek Ketersediaan Stok</span>
                            </button>
                        </div>
                    </form>
                </div>

            </div>

            <!-- Items Grid (Grid 2 Kolom di Ponsel Model Shopee, 3 Kolom di Tablet/Desktop) -->
            @if($items->isEmpty())
                <div class="text-center py-20 bg-white dark:bg-[#12261A] rounded-3xl border-2 border-[var(--border)] p-8 space-y-3">
                    <div class="w-16 h-16 rounded-full bg-[var(--surface-muted)] text-[var(--text-muted)] flex items-center justify-center mx-auto">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                    <h3 class="text-base font-bold text-[var(--text)]">Tidak Ada Alat yang Sesuai</h3>
                    <p class="text-xs text-[var(--text-muted)]">Coba gunakan kata kunci lain atau bersihkan centang filter Anda.</p>
                    <div class="pt-2">
                        <a href="{{ route('katalog') }}" class="btn-secondary py-2 px-4 rounded-xl text-xs font-bold inline-block">
                            Reset Semua Filter
                        </a>
                    </div>
                </div>
            @else
                <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-6">
                    @foreach($items as $item)
                        @php
                            // Dihitung massal di CatalogController (tanpa query per item)
                            $available = $item->available ?? $item->stock_total;
                        @endphp
                        <div class="bg-white dark:bg-[#12261A] rounded-2xl sm:rounded-3xl border-2 border-[var(--border)] overflow-hidden shadow-sm hover:shadow-md transition-all flex flex-col justify-between group">
                            
                            <div>
                                <!-- Image Card (Model Rasio Padat Shopee) -->
                                <div class="relative h-36 sm:h-48 bg-slate-100 dark:bg-black/40 overflow-hidden">
                                    <img src="{{ $item->image_url ?? 'https://images.unsplash.com/photo-1510312305653-8ed496efae75?auto=format&fit=crop&w=600&q=80' }}" alt="{{ $item->name }}" loading="lazy" referrerpolicy="no-referrer" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                    
                                    <!-- Badge Kategori / Tipe -->
                                    <span class="absolute top-2 left-2 bg-white/95 dark:bg-black/80 backdrop-blur-sm text-[var(--text)] text-[9px] sm:text-[10px] font-bold px-2 py-0.5 rounded-md border border-[var(--border)] max-w-[80%] truncate">
                                        {{ $item->category->name ?? ($item->type === 'rental' ? 'Sewa' : 'Beli') }}
                                    </span>

                                    @if($available <= 0)
                                        <div class="absolute inset-0 bg-black/60 backdrop-blur-[2px] flex items-center justify-center">
                                            <span class="bg-red-600 text-white text-[10px] sm:text-xs font-black uppercase px-2 py-0.5 sm:px-3 sm:py-1 rounded-md sm:rounded-lg shadow-md">Habis</span>
                                        </div>
                                    @endif
                                </div>

                                <!-- Info Produk Compact -->
                                <div class="p-3 sm:p-5 space-y-1.5 sm:space-y-2">
                                    <h3 class="font-bold text-xs sm:text-sm text-[var(--text)] line-clamp-2 leading-tight group-hover:text-[var(--primary)] transition-colors">
                                        {{ $item->name }}
                                    </h3>
                                    <div class="flex items-center justify-between text-[10px] sm:text-[11px] text-[var(--text-muted)]">
                                        <span>Stok: <strong class="{{ $available > 0 ? 'text-[var(--secondary)]' : 'text-red-500' }}">{{ $available }}</strong></span>
                                        <span class="hidden sm:inline">Total: {{ $item->stock_total }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="p-3 sm:p-5 pt-0 space-y-2 sm:space-y-3">
                                <!-- Harga -->
                                <div class="text-[var(--primary)] font-black text-sm sm:text-base leading-tight">
                                    Rp {{ number_format($item->price, 0, ',', '.') }}
                                    <span class="text-[9px] sm:text-[10px] font-medium text-[var(--text-muted)] block sm:inline">{{ $item->type === 'rental' ? '/ hari' : '/ pcs' }}</span>
                                </div>

                                <!-- Action Buttons: Compact Shopee Style -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 sm:gap-2">
                                    <a href="{{ route('item.detail', $item->slug) }}" class="btn-secondary py-1.5 sm:py-2 rounded-lg sm:rounded-xl text-[11px] sm:text-xs font-bold text-center block">
                                        Detail
                                    </a>

                                    @if($available > 0)
                                        <form method="POST" action="{{ route('cart.add') }}" onsubmit="event.preventDefault(); submitAddToCart(this);">
                                            @csrf
                                            <input type="hidden" name="type" value="{{ $item->type }}">
                                            <input type="hidden" name="item_id" value="{{ $item->id }}">
                                            <input type="hidden" name="qty" value="1">
                                            @if($item->type === 'rental')
                                                <input type="hidden" name="start_date" value="{{ $startDate }}">
                                                <input type="hidden" name="end_date" value="{{ $endDate }}">
                                            @endif
                                            <button type="submit" class="btn-primary w-full py-1.5 sm:py-2 rounded-lg sm:rounded-xl text-[11px] sm:text-xs font-bold inline-flex items-center justify-center gap-1 shadow-sm">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                                                <span>{{ $item->type === 'rental' ? 'Sewa' : 'Beli' }}</span>
                                            </button>
                                        </form>
                                    @else
                                        <button disabled class="bg-[var(--surface-muted)] text-[var(--text-muted)] py-1.5 sm:py-2 rounded-lg sm:rounded-xl text-[11px] sm:text-xs font-bold opacity-50 cursor-not-allowed">
                                            Habis
                                        </button>
                                    @endif
                                </div>
                            </div>

                        </div>
                    @endforeach
                </div>

                <!-- PAGINATION BERSIH DENGAN ANGKA (1, 2, 3...) -->
                <div class="pt-8">
                    {{ $items->links('vendor.pagination.custom') }}
                </div>
            @endif

        </main>
    </div>

</div>
@endsection
