@extends('layouts.app')

@section('title', 'Katalog Sewa & Beli Alat Camping')
@section('description', 'Tenda, sleeping bag, matras, kompor, dan alat masak camping untuk disewa per hari atau dibeli di Adzra Camping, Pacet. Cek stok sesuai tanggal sewa.')

@section('content')
@php
    $hasRental = empty($selectedTypes) || in_array('rental', $selectedTypes);

    $startCarbon = \Carbon\Carbon::parse($startDate);
    $endCarbon = \Carbon\Carbon::parse($endDate);
    $durationDays = max(1, $startCarbon->diffInDays($endCarbon));

    // Keadaan filter yang sudah dinormalkan; dipakai untuk chip "hapus satu filter"
    $state = array_filter([
        'q' => request()->filled('q') ? (string) request('q') : null,
        'types' => count($selectedTypes) === 1 ? $selectedTypes : null,
        'categories' => $categoryIds ?: null,
        'urut' => $sort !== 'relevan' ? $sort : null,
        'tersedia' => $hideOut ? 1 : null,
        'start_date' => $startDate,
        'end_date' => $endDate,
    ]);
    $without = function (string $key, $value = null) use ($state) {
        $next = $state;
        if ($value === null) {
            unset($next[$key]);
        } else {
            $next[$key] = array_values(array_diff($next[$key], [$value]));
        }
        return route('katalog', $next);
    };
    $typeLabels = ['rental' => 'Disewakan', 'sale' => 'Dijual'];

    $chips = [];
    if (isset($state['q'])) $chips[] = ['Cari: “'.$state['q'].'”', $without('q')];
    foreach ($state['types'] ?? [] as $t) $chips[] = [$typeLabels[$t], $without('types', $t)];
    foreach ($state['categories'] ?? [] as $cId) {
        if ($cat = $categories->firstWhere('id', $cId)) $chips[] = [$cat->name, $without('categories', $cId)];
    }
    if ($hideOut) $chips[] = ['Hanya yang tersedia', $without('tersedia')];

    $field = 'rounded border-[var(--border)] text-[var(--primary)] focus:ring-[var(--focus-ring)] w-4 h-4';
@endphp

<div class="space-y-6 sm:space-y-8" x-data="{
    mobileFilterOpen: false,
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

    <div class="border-b border-[var(--border)] pb-4 sm:pb-6">
        <h1 class="text-2xl sm:text-3xl font-black text-[var(--text)]">Katalog Perlengkapan Camping</h1>
        <p class="text-sm text-[var(--text-muted)] mt-1">
            Alat camping untuk disewa per hari atau dibeli. Pilih tanggal sewa untuk melihat stok yang masih kosong di tanggal itu.
        </p>
    </div>

    {{-- Satu form untuk semua filter. Input di sidebar dan panel tanggal ikut lewat atribut form="katalogForm". --}}
    <form method="GET" action="{{ route('katalog') }}" id="katalogForm" class="relative" role="search">
        <label for="katalog-q" class="sr-only">Cari barang</label>
        <div class="relative flex items-center">
            <div class="absolute inset-y-0 left-0 pl-3.5 sm:pl-4 flex items-center pointer-events-none text-[var(--text-muted)]">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
            </div>
            {{-- text-base di HP: iPhone tidak memperbesar halaman saat input disentuh --}}
            <input id="katalog-q" type="search" name="q" value="{{ request()->filled('q') ? (string) request('q') : '' }}" placeholder="Cari tenda, kompor, matras, gas, kursi…" class="w-full text-base sm:text-sm pl-11 sm:pl-12 pr-24 sm:pr-28 py-3 sm:py-3.5 rounded-2xl border-2 border-[var(--border)] bg-[var(--surface)] text-[var(--text)] placeholder:text-[var(--text-muted)] focus:ring-2 focus:ring-[var(--focus-ring)] focus:border-[var(--primary)]">
            <button type="submit" class="absolute right-1.5 sm:right-2 btn-primary min-h-[44px] px-4 rounded-xl text-sm font-bold">Cari</button>
        </div>
    </form>

    <div class="lg:hidden">
        <button type="button" @click="mobileFilterOpen = !mobileFilterOpen" :aria-expanded="mobileFilterOpen.toString()" aria-controls="katalog-filter"
                class="w-full flex items-center justify-between bg-[var(--surface)] p-3 rounded-2xl border-2 border-[var(--border)] text-sm font-bold text-[var(--text)]">
            <span>Filter &amp; urutkan @if (count($chips)) <span class="text-[var(--primary)]">({{ count($chips) }} aktif)</span> @endif</span>
            <svg class="w-4 h-4 transition-transform" :class="mobileFilterOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
        </button>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 lg:gap-8 items-start">

        <aside id="katalog-filter" :class="mobileFilterOpen ? 'block' : 'hidden lg:block'" class="lg:col-span-1">
            <div class="bg-[var(--surface)] p-5 sm:p-6 rounded-3xl border-2 border-[var(--border)] space-y-5 text-sm">
                <div class="flex items-center justify-between border-b border-[var(--border)] pb-3">
                    <h2 class="font-bold text-base text-[var(--text)]">Filter</h2>
                    <a href="{{ route('katalog') }}" class="text-xs font-semibold text-[var(--primary)] hover:underline">Reset semua</a>
                </div>

                <div class="space-y-1.5">
                    <label for="katalog-urut" class="block text-xs font-bold text-[var(--text)]">Urutkan</label>
                    <select id="katalog-urut" name="urut" form="katalogForm" @change="$el.form.requestSubmit()"
                            class="w-full text-base sm:text-sm rounded-xl border-2 border-[var(--border)] bg-[var(--surface)] text-[var(--text)] p-2.5 focus:ring-[var(--focus-ring)]">
                        @foreach (['relevan' => 'Paling relevan', 'termurah' => 'Harga termurah', 'termahal' => 'Harga termahal', 'nama' => 'Nama A–Z'] as $value => $label)
                            <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <label class="flex items-center gap-2.5 cursor-pointer">
                    <input type="checkbox" name="tersedia" value="1" form="katalogForm" @checked($hideOut) @change="$el.form.requestSubmit()" class="{{ $field }}">
                    <span class="font-semibold text-[var(--text)]">Sembunyikan yang habis</span>
                </label>

                <fieldset class="space-y-2 pt-4 border-t border-[var(--border)]">
                    <legend class="text-xs font-bold text-[var(--text)] mb-2">Tipe</legend>
                    @foreach ($typeLabels as $value => $label)
                        <label class="flex items-center gap-2.5 cursor-pointer">
                            <input type="checkbox" name="types[]" value="{{ $value }}" form="katalogForm" @checked(in_array($value, $selectedTypes, true)) @change="$el.form.requestSubmit()" class="{{ $field }}">
                            <span class="text-[var(--text)]">{{ $value === 'rental' ? 'Alat yang disewakan' : 'Barang yang dijual' }}</span>
                        </label>
                    @endforeach
                </fieldset>

                <fieldset class="space-y-2 pt-4 border-t border-[var(--border)]">
                    <legend class="text-xs font-bold text-[var(--text)] mb-2">Kategori</legend>
                    @foreach ($categories as $cat)
                        <label class="flex items-center gap-2.5 cursor-pointer">
                            <input type="checkbox" name="categories[]" value="{{ $cat->id }}" form="katalogForm" @checked(in_array($cat->id, $categoryIds, true)) @change="$el.form.requestSubmit()" class="{{ $field }}">
                            <span class="text-[var(--text)] flex-1">{{ $cat->name }}</span>
                            <span class="text-xs text-[var(--text-muted)] tabular-nums">{{ $categoryCounts[$cat->id] ?? 0 }}</span>
                        </label>
                    @endforeach
                </fieldset>

                {{-- Cadangan bila JavaScript mati; biasanya filter langsung diterapkan saat diklik --}}
                <noscript>
                    <button type="submit" form="katalogForm" class="btn-primary w-full py-2.5 rounded-xl text-sm font-bold">Terapkan filter</button>
                </noscript>
            </div>
        </aside>

        <main class="lg:col-span-3 space-y-6">

            <div class="bg-[var(--surface)] p-4 sm:p-5 rounded-3xl border-2 border-[var(--border)] space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <p class="text-sm text-[var(--text)]" aria-live="polite">
                        <strong class="text-base">{{ $items->total() }}</strong> barang
                    </p>

                    @if ($hasRental)
                        <div class="flex flex-wrap items-center gap-2.5 w-full sm:w-auto">
                            <div class="flex-1 min-w-0 sm:flex-initial py-2.5 px-4 sm:px-6 rounded-2xl bg-[var(--surface-muted)] border-2 border-[var(--border)] flex items-center justify-between sm:justify-center gap-4 sm:gap-6">
                                <div>
                                    <span class="text-xs font-bold text-[var(--text-muted)] block">Mulai</span>
                                    <strong class="text-[var(--text)] text-sm font-extrabold block whitespace-nowrap">{{ $startCarbon->isoFormat('D MMM Y') }}</strong>
                                </div>
                                <span class="px-3 py-1 rounded-full bg-[var(--primary)] text-[var(--on-primary)] text-xs font-bold shrink-0">{{ $durationDays }} malam</span>
                                <div class="text-right">
                                    <span class="text-xs font-bold text-[var(--text-muted)] block">Selesai</span>
                                    <strong class="text-[var(--text)] text-sm font-extrabold block whitespace-nowrap">{{ $endCarbon->isoFormat('D MMM Y') }}</strong>
                                </div>
                            </div>
                            <button type="button" @click="calendarDropdownOpen = !calendarDropdownOpen" :aria-expanded="calendarDropdownOpen.toString()"
                                    class="btn-secondary min-h-[44px] w-full sm:w-auto px-4 rounded-2xl text-sm font-bold shrink-0">Ubah tanggal</button>
                        </div>
                    @endif
                </div>

                @if ($chips)
                    <ul class="flex flex-wrap gap-2" aria-label="Filter aktif">
                        @foreach ($chips as [$label, $url])
                            <li>
                                <a href="{{ $url }}" class="inline-flex items-center gap-1.5 py-1 pl-3 pr-2 rounded-full bg-[var(--surface-muted)] border border-[var(--border)] text-xs font-semibold text-[var(--text)] hover:border-[var(--primary)]">
                                    {{ $label }}
                                    <span aria-hidden="true">✕</span><span class="sr-only">hapus filter</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if ($hasRental)
                    <div x-show="calendarDropdownOpen" x-cloak class="p-4 rounded-2xl bg-[var(--surface-muted)] border-2 border-[var(--border)] grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                        <div>
                            <label for="katalog-start" class="block text-xs font-bold text-[var(--text-muted)] mb-1">Tanggal mulai sewa</label>
                            <input id="katalog-start" type="date" form="katalogForm" x-ref="startDateInput" @change="updateDates()" name="start_date" value="{{ $startDate }}" min="{{ date('Y-m-d') }}" class="w-full text-base sm:text-sm rounded-xl border-2 border-[var(--border)] bg-[var(--surface)] text-[var(--text)] font-semibold p-2.5 focus:ring-[var(--focus-ring)]">
                        </div>
                        <div>
                            <label for="katalog-end" class="block text-xs font-bold text-[var(--text-muted)] mb-1">Tanggal selesai sewa</label>
                            <input id="katalog-end" type="date" form="katalogForm" x-ref="endDateInput" name="end_date" value="{{ $endDate }}" min="{{ $startDate }}" class="w-full text-base sm:text-sm rounded-xl border-2 border-[var(--border)] bg-[var(--surface)] text-[var(--text)] font-semibold p-2.5 focus:ring-[var(--focus-ring)]">
                        </div>
                        <button type="submit" form="katalogForm" class="btn-primary w-full py-2.5 rounded-xl text-sm font-bold">Cek stok di tanggal ini</button>
                    </div>
                @else
                    <input type="hidden" form="katalogForm" name="start_date" value="{{ $startDate }}">
                    <input type="hidden" form="katalogForm" name="end_date" value="{{ $endDate }}">
                @endif
            </div>

            <!-- Items Grid (Grid 2 Kolom di Ponsel Model Shopee, 3 Kolom di Tablet/Desktop) -->
            @if($items->isEmpty())
                <div class="text-center py-20 bg-[var(--surface)] rounded-3xl border-2 border-[var(--border)] p-8 space-y-3">
                    <div class="w-16 h-16 rounded-full bg-[var(--surface-muted)] text-[var(--text-muted)] flex items-center justify-center mx-auto">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                    <h3 class="text-base font-bold text-[var(--text)]">Tidak ada barang yang cocok</h3>
                    <p class="text-xs text-[var(--text-muted)]">Coba kata kunci lain, hapus salah satu filter di atas, atau pilih tanggal sewa lain.</p>
                    <div class="pt-2">
                        <a href="{{ route('katalog') }}" class="btn-secondary py-2 px-4 rounded-xl text-xs font-bold inline-block">
                            Reset semua filter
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
                        <div class="bg-[var(--surface)] rounded-2xl sm:rounded-3xl border-2 border-[var(--border)] overflow-hidden shadow-sm hover:shadow-md transition-all flex flex-col justify-between group">
                            
                            <div>
                                <!-- Image Card (Model Rasio Padat Shopee) -->
                                <div class="relative h-36 sm:h-48 bg-[var(--surface-muted)] overflow-hidden">
                                    <img src="{{ $item->image_url ?? 'https://images.unsplash.com/photo-1510312305653-8ed496efae75?auto=format&fit=crop&w=600&q=80' }}" alt="{{ $item->name }}" loading="lazy" referrerpolicy="no-referrer" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                    
                                    <!-- Badge Kategori / Tipe -->
                                    <span class="absolute top-2 left-2 bg-[var(--surface)] text-[var(--text)] text-xs font-bold px-2 py-0.5 rounded-md border border-[var(--border)] max-w-[80%] truncate">
                                        {{ $item->category->name ?? ($item->type === 'rental' ? 'Sewa' : 'Beli') }}
                                    </span>

                                    @if($available <= 0)
                                        <div class="absolute inset-0 bg-black/50 flex items-center justify-center">
                                            <span class="bg-[var(--status-danger)] text-white text-xs font-black uppercase px-2 py-0.5 sm:px-3 sm:py-1 rounded-md sm:rounded-lg shadow-md">Habis</span>
                                        </div>
                                    @endif
                                </div>

                                <!-- Info Produk Compact -->
                                <div class="p-3 sm:p-5 space-y-1.5 sm:space-y-2">
                                    <h3 class="font-bold text-xs sm:text-sm text-[var(--text)] line-clamp-2 leading-tight group-hover:text-[var(--primary)] transition-colors">
                                        {{ $item->name }}
                                    </h3>
                                    <div class="flex items-center justify-between text-xs text-[var(--text-muted)]">
                                        <span>Stok: <strong class="{{ $available > 0 ? 'text-[var(--secondary)]' : 'text-[var(--status-danger)]' }}">{{ $available }}</strong></span>
                                        <span class="hidden sm:inline">Total: {{ $item->stock_total }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="p-3 sm:p-5 pt-0 space-y-2 sm:space-y-3">
                                <!-- Harga -->
                                <div class="text-[var(--primary)] font-black text-base leading-tight">
                                    Rp {{ number_format($item->price, 0, ',', '.') }}
                                    <span class="text-xs font-medium text-[var(--text-muted)] block sm:inline">{{ $item->type === 'rental' ? '/ hari' : '/ pcs' }}</span>
                                </div>

                                <!-- Action Buttons: Compact Shopee Style -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 sm:gap-2">
                                    <a href="{{ route('item.detail', $item->slug) }}" class="btn-secondary min-h-[44px] flex items-center justify-center rounded-lg sm:rounded-xl text-xs font-bold text-center block">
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
                                            <button type="submit" class="btn-primary w-full min-h-[44px] rounded-lg sm:rounded-xl text-xs font-bold inline-flex items-center justify-center gap-1 shadow-sm">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                                                <span>{{ $item->type === 'rental' ? 'Sewa' : 'Beli' }}</span>
                                            </button>
                                        </form>
                                    @else
                                        <button disabled class="bg-[var(--surface-muted)] text-[var(--text-muted)] min-h-[44px] rounded-lg sm:rounded-xl text-xs font-bold opacity-50 cursor-not-allowed">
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
