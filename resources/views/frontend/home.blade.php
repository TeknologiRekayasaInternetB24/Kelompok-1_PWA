@extends('layouts.app')

@section('title', 'Sewa & Beli Alat Camping Terlengkap di Malang')

@section('content')
<div class="space-y-24">

    <!-- 1. FULL SCREEN HERO SECTION (Bisa Diedit Owner di Admin Panel) -->
    <section class="relative rounded-[2.5rem] overflow-hidden min-h-[85vh] sm:min-h-[90vh] flex items-center justify-start p-8 sm:p-14 lg:p-24 shadow-2xl border-2 border-[var(--border)] group">
        
        <!-- Full-screen Hero Background Image -->
        <img 
            src="{{ \App\Models\Setting::get('hero_bg_image', 'https://images.unsplash.com/photo-1506744038136-46273834b3fb?auto=format&fit=crop&w=1920&q=80') }}" 
            alt="Hero Background Mountain" 
            class="absolute inset-0 w-full h-full object-cover object-center group-hover:scale-105 transition-transform duration-1000 ease-out"
        >

        <!-- Dynamic Dark Gradient Vignette for Readability -->
        <div class="absolute inset-0 bg-gradient-to-r from-[#0A140E] via-[#0A140E]/80 to-[#12261A]/40"></div>
        <div class="absolute inset-0 bg-gradient-to-t from-[#0A140E] via-transparent to-transparent"></div>

        <!-- Mountain Silhouette Line Art Overlay -->
        <div class="absolute inset-x-0 bottom-0 opacity-20 pointer-events-none flex items-end">
            <svg class="w-full h-40 sm:h-56 object-cover text-[#93C4A8]" viewBox="0 0 1440 320" fill="currentColor">
                <path d="M0,192L48,197.3C96,203,192,213,288,197.3C384,181,480,139,576,144C672,149,768,203,864,208C960,213,1056,171,1152,149.3C1248,128,1344,128,1392,128L1440,128L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path>
            </svg>
        </div>

        <!-- Content Overlay -->
        <div class="relative z-10 max-w-2xl sm:max-w-3xl space-y-6 text-[#F7F4EA]">
            <div class="inline-flex items-center gap-2.5 px-4 py-2 rounded-full bg-black/40 backdrop-blur-md border border-white/20 text-xs sm:text-sm font-semibold tracking-wide text-[#93C4A8] shadow-lg">
                <svg class="w-4 h-4 text-[#62A67F]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21h18M3 21l9-18 9 18M7.5 12l4.5-4.5 4.5 4.5"></path></svg>
                <span>{{ \App\Models\Setting::get('hero_badge', 'Perlengkapan Camping Terawat, Bersih & Higienis') }}</span>
            </div>

            <h1 class="text-3xl sm:text-5xl lg:text-6xl font-black tracking-tight leading-[1.15] drop-shadow-md">
                {{ \App\Models\Setting::get('hero_title', 'Jelajahi Puncak Impian Bersama Adzra Camping') }}
            </h1>

            <p class="text-sm sm:text-base lg:text-lg text-[#C2DDCD] leading-relaxed drop-shadow max-w-2xl">
                {{ \App\Models\Setting::get('hero_subtitle', 'Pusat persewaan dan penjualan alat outdoor terpercaya di Malang. Tenda waterproof, sleeping bag polar tebal, kompor windproof hingga paket bundle hemat keluarga.') }}
            </p>

            <div class="flex flex-wrap items-center gap-4 pt-4">
                <a href="{{ \App\Models\Setting::get('hero_cta_primary_url', '/katalog') }}" class="btn-primary font-bold text-sm sm:text-base py-4 px-8 rounded-2xl shadow-xl transition-all hover:scale-105 inline-flex items-center gap-2.5">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                    <span>{{ \App\Models\Setting::get('hero_cta_primary_text', 'Jelajahi Katalog Lengkap') }}</span>
                </a>

                <a href="{{ \App\Models\Setting::get('hero_cta_secondary_url', '/paket') }}" class="bg-white/10 hover:bg-white/20 text-[#F7F4EA] border border-white/20 font-bold text-sm sm:text-base py-4 px-8 rounded-2xl backdrop-blur-md transition-all hover:scale-105 inline-flex items-center gap-2.5">
                    <svg class="w-5 h-5 text-[#93C4A8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                    <span>{{ \App\Models\Setting::get('hero_cta_secondary_text', 'Lihat Paket Promo') }}</span>
                </a>
            </div>
        </div>

        <!-- Scroll down indicator -->
        <div class="absolute bottom-6 right-8 hidden sm:flex items-center gap-2 text-xs font-semibold text-[#93C4A8]/70 pointer-events-none">
            <span>Scroll untuk eksplorasi</span>
            <svg class="w-4 h-4 animate-bounce" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"></path></svg>
        </div>
    </section>

    <!-- 2. PROMO SPESIAL (FLUID HORIZONTAL GALLERY CAROUSEL) -->
    @if(isset($promotions) && $promotions->isNotEmpty())
        <section class="space-y-6 reveal-on-scroll" x-data="{
            scrollGallery(direction) {
                const container = this.$refs.galleryContainer;
                const scrollAmount = container.clientWidth * 0.75;
                container.scrollBy({
                    left: direction === 'left' ? -scrollAmount : scrollAmount,
                    behavior: 'smooth'
                });
            }
        }">
            <div class="flex items-end justify-between">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-[var(--secondary)]">Penawaran Eksklusif</span>
                    <h2 class="text-2xl sm:text-3xl font-black text-[var(--text)]">Promo Spesial</h2>
                    <p class="text-xs text-[var(--text-muted)] mt-1">Geser galeri promo untuk melihat penawaran terbaik bulan ini.</p>
                </div>

                <!-- Smooth Gallery Slide Controls -->
                <div class="flex items-center gap-2">
                    <button type="button" @click="scrollGallery('left')" class="p-3 rounded-2xl bg-white dark:bg-[#12261A] border-2 border-[var(--border)] text-[var(--text)] hover:bg-[var(--surface-muted)] transition-all shadow-sm active:scale-95" title="Geser ke Kiri">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"></path></svg>
                    </button>
                    <button type="button" @click="scrollGallery('right')" class="p-3 rounded-2xl bg-white dark:bg-[#12261A] border-2 border-[var(--border)] text-[var(--text)] hover:bg-[var(--surface-muted)] transition-all shadow-sm active:scale-95" title="Geser ke Kanan">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path></svg>
                    </button>
                </div>
            </div>

            <!-- Horizontal Scrollable Gallery Container with Snap -->
            <div 
                x-ref="galleryContainer"
                class="flex gap-6 overflow-x-auto pb-4 pt-1 snap-x snap-mandatory scroll-smooth no-scrollbar"
                style="scrollbar-width: none; -ms-overflow-style: none;"
            >
                @foreach($promotions as $promo)
                    <div class="snap-start shrink-0 w-[85%] sm:w-[60%] lg:w-[45%] relative rounded-3xl overflow-hidden border-2 border-[var(--border)] shadow-md group flex flex-col justify-end min-h-[380px] sm:min-h-[440px] hover:border-[var(--primary)] transition-all">
                        
                        <!-- Image -->
                        <img src="{{ $promo->image_url }}" alt="{{ $promo->title }}" loading="lazy" referrerpolicy="no-referrer" class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-700 ease-out">
                        
                        <!-- Vignette Gradient -->
                        <div class="absolute inset-0 bg-gradient-to-t from-[#0A140E] via-[#0A140E]/60 to-transparent"></div>

                        <!-- Card Body -->
                        <div class="relative z-10 p-6 sm:p-10 space-y-3 text-white">
                            @if($promo->badge)
                                <span class="inline-block px-3.5 py-1 rounded-full bg-[var(--primary)] text-[var(--on-primary)] text-[10px] font-black uppercase tracking-wider border border-white/20 shadow-md">
                                    {{ $promo->badge }}
                                </span>
                            @endif

                            <h3 class="text-xl sm:text-2xl font-black text-[#F7F4EA] leading-tight drop-shadow-md">
                                {{ $promo->title }}
                            </h3>

                            @if($promo->subtitle)
                                <p class="text-xs sm:text-sm text-[#C2DDCD] leading-relaxed drop-shadow line-clamp-2">
                                    {{ $promo->subtitle }}
                                </p>
                            @endif

                            <div class="pt-3">
                                <a href="{{ $promo->button_url ?? route('paket') }}" class="btn-primary text-xs sm:text-sm font-bold py-3 px-6 rounded-xl inline-flex items-center gap-2 shadow-lg transition-transform hover:scale-105">
                                    <span>{{ $promo->button_text ?? 'Lihat Promo' }}</span>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <!-- 3. KATALOG PERLENGKAPAN CAMPING -->
    <section class="space-y-8 reveal-on-scroll">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-b border-[var(--border)] pb-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-[var(--secondary)]">Resmi Toko</span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-[var(--text)]">Katalog Perlengkapan Camping</h2>
                <p class="text-xs text-[var(--text-muted)] mt-1">Pilihan perlengkapan outdoor siap sewa maupun siap beli.</p>
            </div>
            <a href="{{ route('katalog') }}" class="btn-primary py-2.5 px-5 rounded-xl text-xs font-bold shadow-sm inline-flex items-center gap-2 self-start sm:self-auto">
                <span>Lihat Semua di Katalog</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
            </a>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6">
            @foreach($popularItems as $item)
                <div class="bg-white dark:bg-[#12261A] rounded-2xl border-2 border-[var(--border)] overflow-hidden shadow-sm hover:shadow-md transition flex flex-col justify-between group">
                    <div>
                        <div class="relative h-44 bg-slate-100 overflow-hidden">
                            <img src="{{ $item->image_url ?? 'https://images.unsplash.com/photo-1510312305653-8ed496efae75?auto=format&fit=crop&w=600&q=80' }}" alt="{{ $item->name }}" loading="lazy" referrerpolicy="no-referrer" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                            <!-- Label Kategori Produk -->
                            <span class="absolute top-2 left-2 bg-white/95 dark:bg-black/75 backdrop-blur-sm text-[var(--text)] text-[10px] font-bold px-2.5 py-0.5 rounded-md border border-[var(--border)]">
                                {{ $item->category->name ?? ($item->type === 'rental' ? 'Sewa Alat' : 'Beli Alat') }}
                            </span>
                        </div>
                        <div class="p-4 space-y-1.5">
                            <h4 class="font-bold text-sm text-[var(--text)] line-clamp-2 leading-snug group-hover:text-[var(--primary)] transition-colors">
                                {{ $item->name }}
                            </h4>
                            <p class="text-[11px] text-[var(--text-muted)]">Stok: {{ $item->stock_total }} unit</p>
                        </div>
                    </div>

                    <div class="p-4 pt-0">
                        <div class="text-[var(--primary)] font-black text-sm sm:text-base mb-2">
                            Rp {{ number_format($item->price, 0, ',', '.') }}
                            <span class="text-[10px] font-medium text-[var(--text-muted)]">{{ $item->type === 'rental' ? '/ hari' : '/ unit' }}</span>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <a href="{{ route('item.detail', $item->slug) }}" class="btn-secondary py-2 rounded-xl text-xs font-bold block text-center">
                                Detail
                            </a>
                            <form method="POST" action="{{ route('cart.add') }}" onsubmit="event.preventDefault(); submitAddToCart(this);">
                                @csrf
                                <input type="hidden" name="type" value="{{ $item->type }}">
                                <input type="hidden" name="item_id" value="{{ $item->id }}">
                                <input type="hidden" name="qty" value="1">
                                @if($item->type === 'rental')
                                    <input type="hidden" name="start_date" value="{{ date('Y-m-d') }}">
                                    <input type="hidden" name="end_date" value="{{ date('Y-m-d', strtotime('+1 day')) }}">
                                @endif
                                <button type="submit" class="btn-primary w-full py-2 rounded-xl text-xs font-bold inline-flex items-center justify-center gap-1 shadow-sm">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                                    <span>{{ $item->type === 'rental' ? 'Sewa' : 'Beli' }}</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <!-- 4. KENAPA MEMILIH ADZRA CAMPING SECTION -->
    <section class="bg-white dark:bg-[#12261A] rounded-3xl p-8 sm:p-12 border-2 border-[var(--border)] shadow-sm space-y-10 reveal-on-scroll">
        <div class="text-center max-w-2xl mx-auto space-y-2">
            <span class="text-xs font-bold uppercase tracking-wider text-[var(--secondary)]">Kualitas &amp; Komitmen</span>
            <h2 class="text-2xl sm:text-4xl font-black text-[var(--text)]">Kenapa Memilih Adzra Camping?</h2>
            <p class="text-xs sm:text-sm text-[var(--text-muted)] leading-relaxed">
                Kami memastikan setiap momen bertualang Anda di alam bebas berjalan dengan aman, nyaman, dan berkesan melalui standar layanan outdoor terbaik.
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="p-6 rounded-2xl bg-[var(--surface-muted)] border border-[var(--border)] space-y-3">
                <div class="w-12 h-12 rounded-xl bg-white dark:bg-[#1B3D29] text-[var(--primary)] flex items-center justify-center shadow-sm">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                </div>
                <h3 class="font-bold text-base text-[var(--text)]">Peralatan Berkualitas</h3>
                <p class="text-xs text-[var(--text-muted)] leading-relaxed">
                    Semua peralatan kami terawat dengan baik dan berkualitas tinggi untuk kenyamanan Anda.
                </p>
            </div>

            <div class="p-6 rounded-2xl bg-[var(--surface-muted)] border border-[var(--border)] space-y-3">
                <div class="w-12 h-12 rounded-xl bg-white dark:bg-[#1B3D29] text-[var(--primary)] flex items-center justify-center shadow-sm">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                </div>
                <h3 class="font-bold text-base text-[var(--text)]">Alat Bersih &amp; Terawat</h3>
                <p class="text-xs text-[var(--text-muted)] leading-relaxed">
                    Setiap tenda, matras, dan sleeping bag selalu dicuci bersih, dikeringkan, dan dicek kelengkapannya sebelum diserahkan kepada penyewa.
                </p>
            </div>

            <div class="p-6 rounded-2xl bg-[var(--surface-muted)] border border-[var(--border)] space-y-3">
                <div class="w-12 h-12 rounded-xl bg-white dark:bg-[#1B3D29] text-[var(--primary)] flex items-center justify-center shadow-sm">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                </div>
                <h3 class="font-bold text-base text-[var(--text)]">Proses Cepat</h3>
                <p class="text-xs text-[var(--text-muted)] leading-relaxed">
                    Proses pemesanan dan pengambilan yang cepat dan mudah untuk menghemat waktu Anda.
                </p>
            </div>

            <div class="p-6 rounded-2xl bg-[var(--surface-muted)] border border-[var(--border)] space-y-3">
                <div class="w-12 h-12 rounded-xl bg-white dark:bg-[#1B3D29] text-[var(--primary)] flex items-center justify-center shadow-sm">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                </div>
                <h3 class="font-bold text-base text-[var(--text)]">Lokasi Strategis</h3>
                <p class="text-xs text-[var(--text-muted)] leading-relaxed">
                    Lokasi kami yang strategis di Mojokerto, dekat dengan berbagai destinasi camping populer.
                </p>
            </div>
        </div>
    </section>

    <!-- 5. ULASAN & TESTIMONI CLIENT (EMBED GOOGLE REVIEWS RESMI DARI LINK MAPS) -->
    @include('frontend.partials.reviews_section')

    <!-- 6. PETA LOKASI GOOGLE MAPS & INFORMASI TOKO RESMI PACET MOJOKERTO -->
    <section class="bg-white dark:bg-[#12261A] rounded-3xl p-6 sm:p-10 border-2 border-[var(--border)] shadow-sm space-y-8 reveal-on-scroll">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-[var(--secondary)]">Kunjungi Toko Kami</span>
                <h2 class="text-2xl sm:text-3xl font-black text-[var(--text)]">Lokasi &amp; Kontak Adzra Camp Pacet</h2>
                <p class="text-xs text-[var(--text-muted)] mt-1">
                    Silakan datang langsung ke toko kami di Pacet, Mojokerto untuk pengambilan alat sewa, pemeriksaan perlengkapan, atau transaksi langsung di toko.
                </p>
            </div>
            <a href="https://maps.app.goo.gl/kX75a0004cd64481a" target="_blank" rel="noopener noreferrer" class="btn-primary py-2.5 px-5 rounded-xl text-xs font-bold inline-flex items-center gap-2 shadow-sm self-start md:self-auto">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                <span>Buka di Aplikasi Google Maps</span>
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- Embedded Google Maps Frame Resmi Adzra Camp Pacet -->
            <div class="lg:col-span-2 rounded-2xl overflow-hidden border border-[var(--border)] shadow-inner h-80 sm:h-96 relative bg-slate-100">
                <iframe 
                    class="w-full h-full border-0"
                    src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3954.694652981874!2d112.52617497500319!3d-7.6081683924069745!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e787795231cfd2f%3A0x755a0004cd64481a!2sRental%20Tenda%20%22Adzra%20Camping%20Equipment%22!5e0!3m2!1sen!2sid!4v1748606696489!5m2!1sen!2sid" 
                    allowfullscreen="" 
                    loading="lazy" 
                    referrerpolicy="no-referrer-when-downgrade">
                </iframe>
            </div>

            <!-- Detail Info Toko (Tanpa Gambar Outdoor Store) -->
            <div class="p-6 rounded-2xl bg-[var(--surface-muted)] border border-[var(--border)] flex flex-col justify-between space-y-4 text-xs">
                <div class="space-y-4">
                    <div class="flex items-start gap-2.5">
                        <svg class="w-4 h-4 text-[var(--primary)] shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                        <div>
                            <strong class="text-[var(--text)] block mb-0.5">Alamat Toko:</strong>
                            <span class="text-[var(--text-muted)] leading-relaxed">{{ \App\Models\Setting::get('store_address') }}</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2.5 pt-2 border-t border-[var(--border)]">
                        <svg class="w-4 h-4 text-[var(--primary)] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <div>
                            <strong class="text-[var(--text)]">Jam Buka:</strong>
                            <span class="text-[var(--text-muted)] block">Senin - Minggu: 08.00 - 22.00 WIB</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2.5 pt-2 border-t border-[var(--border)]">
                        <svg class="w-4 h-4 text-[var(--primary)] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                        <div>
                            <strong class="text-[var(--text)]">Email Resmi:</strong>
                            <span class="text-[var(--text-muted)] block">{{ \App\Models\Setting::get('store_email', 'adzracampingequipment@gmail.com') }}</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2.5 pt-2 border-t border-[var(--border)]">
                        <svg class="w-4 h-4 text-[var(--primary)] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path></svg>
                        <div>
                            <strong class="text-[var(--text)]">Kontak Telepon:</strong>
                            <span class="text-[var(--text-muted)] block">081937681294 (Admin) / 082142551758 (Ridho)</span>
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t border-[var(--border)]">
                    <span class="text-[11px] font-semibold text-[var(--primary)]">Melayani reservasi online &amp; offline setiap hari.</span>
                </div>
            </div>

        </div>
    </section>

</div>
@endsection
