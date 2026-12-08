@extends('layouts.app')

@section('title', 'Paket Sewa Camping')
@section('description', 'Paket sewa camping berisi tenda, sleeping bag, matras, dan kompor dalam satu harga harian, lebih murah daripada menyewa satu per satu. Ambil di toko Pacet.')

@section('content')
<div class="space-y-8">

    <div class="text-center max-w-2xl mx-auto space-y-2">
        <h1 class="text-3xl sm:text-4xl font-black text-[var(--text)]">Paket Bundle Camping</h1>
        <p class="text-xs sm:text-sm text-[var(--text-muted)] leading-relaxed">
            Tenda, sleeping bag, matras, dan kompor dalam satu paket. Harga sewa hariannya lebih murah daripada menyewa barang yang sama satu per satu.
        </p>
    </div>

    <!-- Bundle Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
        @foreach($bundles as $bundle)
            <div class="bg-[var(--surface)] rounded-3xl border border-[var(--border)] overflow-hidden shadow-sm hover:shadow-md transition flex flex-col justify-between">
                <div>
                    <div class="relative h-64 bg-slate-100 overflow-hidden">
                        <img src="{{ $bundle->image_url ?? 'https://images.unsplash.com/photo-1504280390367-361c6d9f38f4?auto=format&fit=crop&w=800&q=80' }}" alt="{{ $bundle->name }}" loading="lazy" referrerpolicy="no-referrer" class="w-full h-full object-cover">
                        <div class="absolute top-4 right-4 bg-[var(--primary)] text-[var(--on-primary)] text-sm font-black px-4 py-2 rounded-full shadow-lg">
                            Rp {{ number_format($bundle->price, 0, ',', '.') }} / hari
                        </div>
                    </div>

                    <div class="p-6 sm:p-8 space-y-4">
                        <h2 class="text-2xl font-bold text-[var(--text)]">{{ $bundle->name }}</h2>
                        <p class="text-xs text-[var(--text-muted)] leading-relaxed">
                            {{ $bundle->description }}
                        </p>

                        <div class="bg-[var(--surface-muted)] p-4 rounded-2xl border border-[var(--border)]">
                            <h3 class="text-xs font-bold text-[var(--text)] uppercase tracking-wider mb-3">Isi Komponen Paket:</h3>
                            <ul class="space-y-2 text-xs text-[var(--text)]">
                                @foreach($bundle->bundleItems as $bi)
                                    <li class="flex items-center justify-between border-b border-[var(--border)]/50 pb-1.5 last:border-none last:pb-0">
                                        <div class="flex items-center gap-2">
                                            <svg class="w-3.5 h-3.5 text-[var(--secondary)] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                            <span>{{ $bi->item->name ?? 'Barang' }}</span>
                                        </div>
                                        <span class="font-bold text-[var(--text-muted)] whitespace-nowrap shrink-0">{{ $bi->qty }} Unit</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="p-6 sm:p-8 pt-0">
                    <a href="{{ route('paket.detail', $bundle->slug) }}" class="btn-primary w-full py-3 rounded-xl font-bold text-center block text-sm shadow-sm">
                        Lihat & Sewa Paket Ini
                    </a>
                </div>
            </div>
        @endforeach
    </div>

</div>
@endsection
