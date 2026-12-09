@extends('layouts.app')

@section('title', 'Sewa ' . $bundle->name)
@section('description', \App\Support\SeoText::summary(
    'Sewa ' . $bundle->name . ' Rp ' . number_format($bundle->price, 0, ',', '.') . ' per hari di Adzra Camping, Pacet, Mojokerto.', $bundle->description))
@if ($bundle->image_url)
    @section('og_image', $bundle->image_url)
@endif

@section('content')
<div class="space-y-8 max-w-5xl mx-auto" x-data="{
    imageModalOpen: false,
    showFullDesc: false,
    zoomed: false,
    zoomX: 50,
    zoomY: 50,
    handleMouseMove(e) {
        const rect = e.currentTarget.getBoundingClientRect();
        this.zoomX = ((e.clientX - rect.left) / rect.width) * 100;
        this.zoomY = ((e.clientY - rect.top) / rect.height) * 100;
    }
}">

    <!-- Breadcrumb -->
    <nav class="text-xs text-[var(--text-muted)] flex items-center gap-2">
        <a href="{{ route('home') }}" class="hover:underline">Beranda</a>
        <span>/</span>
        <a href="{{ route('paket') }}" class="hover:underline">Paket Bundle</a>
        <span>/</span>
        <span class="text-[var(--text)] font-semibold truncate">{{ $bundle->name }}</span>
    </nav>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-8 lg:gap-12 bg-[var(--surface)] p-6 sm:p-8 rounded-3xl border-2 border-[var(--border)] shadow-sm">
        
        <!-- Image & Bundle Specs with Hover Zoom -->
        <div class="space-y-6">
            <div 
                class="relative h-80 sm:h-96 rounded-2xl overflow-hidden bg-slate-100 dark:bg-black/40 border border-[var(--border)] cursor-zoom-in group select-none"
                @mouseenter="zoomed = true"
                @mouseleave="zoomed = false"
                @mousemove="handleMouseMove($event)"
                @click="imageModalOpen = true"
                title="Arahkan kursor untuk zoom atau klik untuk layar penuh"
            >
                <img 
                    src="{{ $bundle->image_url ?? 'https://images.unsplash.com/photo-1504280390367-361c6d9f38f4?auto=format&fit=crop&w=800&q=80' }}" 
                    alt="{{ $bundle->name }}" 
                    loading="lazy" 
                    decoding="async"
                    referrerpolicy="no-referrer"
                    class="w-full h-full object-contain transition-transform duration-200 ease-out will-change-transform"
                    :style="zoomed ? `transform: scale(2.2); transform-origin: ${zoomX}% ${zoomY}%;` : 'transform: scale(1);'"
                >

                <div class="absolute bottom-3 right-3 bg-black/60 backdrop-blur-md text-white text-xs font-semibold py-1.5 px-3 rounded-xl flex items-center gap-1.5 pointer-events-none shadow-md">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v6m3-3H7"></path></svg>
                    <span>Arahkan / Klik Zoom</span>
                </div>
            </div>

            <div class="bg-[var(--surface-muted)] p-5 rounded-2xl border border-[var(--border)] space-y-3">
                <h3 class="text-xs font-bold text-[var(--text)] uppercase tracking-wider flex items-center gap-2">
                    <svg class="w-4 h-4 text-[var(--primary)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                    <span>Kelengkapan Paket yang Didapat:</span>
                </h3>
                <ul class="space-y-2 text-xs">
                    @foreach($bundle->bundleItems as $bi)
                        <li class="flex items-center justify-between border-b border-[var(--border)]/50 pb-2 last:border-none last:pb-0">
                            <span class="text-[var(--text)] font-medium">{{ $bi->item->name }}</span>
                            <span class="font-bold text-[var(--secondary)] whitespace-nowrap shrink-0">{{ $bi->qty }} Unit</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        <!-- Info & Order Form -->
        <div class="flex flex-col justify-between space-y-6">
            <div class="space-y-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-[var(--text)] leading-tight">{{ $bundle->name }}</h1>
                </div>

                <div class="text-2xl sm:text-3xl font-black text-[var(--primary)]">
                    Rp {{ number_format($bundle->price, 0, ',', '.') }}
                    <span class="text-xs font-semibold text-[var(--text-muted)]">/ hari kalender</span>
                </div>

                <!-- DESKRIPSI PAKET DENGAN EXPAND/COLLAPSE "BACA SELENGKAPNYA" -->
                <div class="space-y-2">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-[var(--text)]">Deskripsi Paket</h3>
                    
                    <div class="text-xs sm:text-sm text-[var(--text-muted)] leading-relaxed relative">
                        <div class="whitespace-pre-line" :class="showFullDesc ? '' : 'line-clamp-3 overflow-hidden'">{{ $bundle->description }}</div>
                    </div>

                    @if(strlen($bundle->description ?? '') > 140)
                        <button 
                            type="button" 
                            @click="showFullDesc = !showFullDesc" 
                            class="text-xs font-bold text-[var(--primary)] hover:underline inline-flex items-center gap-1 pt-1 transition-colors"
                        >
                            <span x-text="showFullDesc ? 'Tutup Deskripsi' : 'Baca Selengkapnya'"></span>
                            <svg class="w-3.5 h-3.5 transition-transform" :class="showFullDesc ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                    @endif
                </div>
            </div>

            <!-- Booking Form -->
            <form method="POST" action="{{ route('cart.add') }}" onsubmit="event.preventDefault(); submitAddToCart(this);" class="p-5 rounded-2xl border-2 border-[var(--border)] bg-[var(--surface-muted)] space-y-4">
                @csrf
                <input type="hidden" name="type" value="rental">
                <input type="hidden" name="bundle_id" value="{{ $bundle->id }}">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-[var(--text)] uppercase tracking-wider mb-1">Mulai Sewa</label>
                        <input type="date" name="start_date" value="{{ request('start_date', date('Y-m-d')) }}" min="{{ date('Y-m-d') }}" required class="w-full min-h-[44px] text-base sm:text-sm rounded-xl border-[var(--border)] bg-[var(--surface)] text-[var(--text)] focus:ring-[var(--focus-ring)] p-2.5 font-semibold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[var(--text)] uppercase tracking-wider mb-1">Selesai Sewa</label>
                        <input type="date" name="end_date" value="{{ request('end_date', date('Y-m-d', strtotime('+1 day'))) }}" min="{{ date('Y-m-d') }}" required class="w-full min-h-[44px] text-base sm:text-sm rounded-xl border-[var(--border)] bg-[var(--surface)] text-[var(--text)] focus:ring-[var(--focus-ring)] p-2.5 font-semibold">
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center gap-3 sm:gap-4">
                    <div class="sm:w-28">
                        <label class="block text-xs font-bold text-[var(--text)] uppercase tracking-wider mb-1">Jumlah</label>
                        <input type="number" name="qty" value="1" min="1" max="10" required class="w-full min-h-[44px] text-base sm:text-sm rounded-xl border-[var(--border)] bg-[var(--surface)] text-[var(--text)] focus:ring-[var(--focus-ring)] p-2.5 font-bold text-center">
                    </div>
                    <div class="sm:flex-1 sm:self-end">
                        <button type="submit" class="btn-primary w-full min-h-[48px] rounded-xl text-sm font-bold shadow-md inline-flex items-center justify-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                            <span>Masukkan ke Keranjang Sewa</span>
                        </button>
                    </div>
                </div>
            </form>

        </div>

    </div>

    <!-- FULLSCREEN IMAGE MODAL PREVIEW (LIGHTBOX) -->
    <div 
        x-show="imageModalOpen" 
        x-cloak 
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/85 backdrop-blur-md"
        @keydown.escape.window="imageModalOpen = false"
    >
        <div class="relative max-w-4xl max-h-[90vh] w-full flex flex-col items-center justify-center" @click.away="imageModalOpen = false">
            <button 
                type="button" 
                @click="imageModalOpen = false" 
                class="absolute -top-12 right-0 p-2 text-white/80 hover:text-white rounded-full bg-white/10 hover:bg-white/20 transition-colors"
                title="Tutup (Esc)"
            >
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>

            <img 
                src="{{ $bundle->image_url ?? 'https://images.unsplash.com/photo-1504280390367-361c6d9f38f4?auto=format&fit=crop&w=1200&q=80' }}" 
                alt="{{ $bundle->name }}" 
                class="max-w-full max-h-[85vh] object-contain rounded-2xl shadow-2xl border-2 border-white/20"
            >

            <div class="mt-3 text-center text-white/90 text-sm font-bold drop-shadow">
                {{ $bundle->name }}
            </div>
        </div>
    </div>

</div>
@endsection
