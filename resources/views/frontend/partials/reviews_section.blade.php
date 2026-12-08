    <!-- 5. ULASAN & TESTIMONI CLIENT (OTENTIK DARI GOOGLE MAPS OUTSCRAPER) -->
    @php
        $reviews = !empty($googleReviews) ? $googleReviews : [
            [
                'name' => 'Nanaaa',
                'badge' => 'Local Guide • 15 Ulasan',
                'text' => 'Adzra Camp jadi pilihan yang cocok buat sewa alat naik gunung. Peralatannya cukup lengkap, mulai dari carrier, tenda, sleeping bag, sampai perlengkapan lainnya. Kondisi alat juga terawat dan nyaman dipakai. Harganya terjangkau, pelayanannya ramah, dan proses sewanya gampang.',
                'rating' => 5,
                'avatar' => 'https://lh3.googleusercontent.com/a-/ALV-UjUTAe_tRQVzZSAphe6IFSsNXQxzHZUlBWKxbuvL6E-tJoIIq_0=s64-c-rp-mo-br100',
                'photo' => 'https://lh3.googleusercontent.com/grass-cs/AABkmLc0Uy_04WC2sAR0AophIa6OTQQ3J1NkCPb7fbv2owTbp5WIndMsWtDp05LRbReAto4Xn_LJKX0TzG-nDXTx5juxt0CzzLAlccK4EgbVazOhe6sa4asixpImNQEQQJwxaNYqk9UO-tZXIu-a=k-no',
                'date' => 'Baru saja',
                'map_url' => 'https://maps.app.goo.gl/B8F386v2hzfVUbj97',
            ]
        ];
    @endphp

    {{-- Carousel bergeser sendiri tiap 5 detik, tanpa tombol play/pause.
         Berhenti sementara saat kursor/fokus/jari ada di carousel dan saat tab tidak terlihat;
         tidak bergeser sendiri untuk pengguna "kurangi animasi".
         Bisa digeser kiri-kanan dengan jari atau mouse; kartu mengikuti geseran. --}}
    <section class="space-y-8 reveal-on-scroll" aria-roledescription="carousel" aria-label="Ulasan pelanggan" x-data="{
        currentSlide: 0,
        totalCards: {{ count($reviews) }},
        perPage: 1,
        playing: !window.matchMedia('(prefers-reduced-motion: reduce)').matches,
        hovering: false,
        timer: null,
        touchX: null,
        touchY: null,
        dragX: 0,
        axis: null,
        moved: false,
        get trackStyle() {
            return 'transform: translateX(calc(-' + this.currentSlide + ' * (100% + 1.5rem) / ' + this.perPage + ' + ' + this.dragX + 'px))'
                + (this.touchX !== null ? '; transition: none' : '');
        },
        dragStart(e) {
            if (e.button !== 0 || !this.canSlide) return;
            this.touchX = e.clientX;
            this.touchY = e.clientY;
            this.dragX = 0;
            this.axis = null;
            this.moved = false;
            this.hovering = true;
        },
        dragMove(e) {
            if (this.touchX === null) return;
            const dx = e.clientX - this.touchX;
            const dy = e.clientY - this.touchY;
            if (!this.axis && Math.abs(dx) + Math.abs(dy) > 6) this.axis = Math.abs(dx) > Math.abs(dy) ? 'x' : 'y';
            if (this.axis === 'x') { this.dragX = dx; this.moved = true; }
        },
        dragEnd(e) {
            if (this.touchX === null) return;
            if (this.axis === 'x' && Math.abs(this.dragX) > 50) {
                this.dragX < 0 ? this.next() : this.prev();
            }
            this.touchX = null;
            this.dragX = 0;
            if (e.pointerType !== 'mouse') this.hovering = false;
            this.restart();
        },
        restart() {
            clearInterval(this.timer);
            this.timer = setInterval(() => this.tick(), 5000);
        },
        get maxSlide() {
            return Math.max(0, this.totalCards - this.perPage);
        },
        get canSlide() {
            return this.maxSlide > 0;
        },
        measure() {
            this.perPage = window.innerWidth < 640 ? 1 : (window.innerWidth < 1024 ? 2 : 3);
            this.currentSlide = Math.min(this.currentSlide, this.maxSlide);
        },
        next() {
            this.currentSlide = (this.currentSlide >= this.maxSlide) ? 0 : this.currentSlide + 1;
        },
        prev() {
            this.currentSlide = (this.currentSlide <= 0) ? this.maxSlide : this.currentSlide - 1;
        },
        tick() {
            if (this.playing && !this.hovering && !document.hidden && this.canSlide) this.next();
        },
        init() {
            this.measure();
            this.restart();
        },
        destroy() {
            clearInterval(this.timer);
        }
    }" @resize.window.debounce.150ms="measure()" @mouseenter="hovering = true" @mouseleave="hovering = false" @focusin="hovering = true" @focusout="hovering = $el.contains($event.relatedTarget)">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-1.5 flex-wrap">
                    <!-- Google Logo Badge -->
                    <span class="inline-flex items-center gap-1.5 text-xs font-bold px-3 py-1 rounded-full bg-[var(--surface)] border-2 border-[var(--border)] shadow-sm">
                        <svg class="w-4 h-4" viewBox="0 0 24 24">
                            <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                            <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                            <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                            <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                        </svg>
                        <span>Google Reviews Resmi</span>
                    </span>
                    <a href="https://maps.app.goo.gl/iHFoPnoTwf9URnJJ7" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 text-xs font-bold text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/60 px-3 py-1 rounded-full border border-amber-300 dark:border-amber-800 hover:bg-amber-100 transition-colors">
                        <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                        <span>Rating {{ number_format(collect($reviews)->avg(fn ($r) => $r['rating'] ?? 5), 1, ',', '.') }} dari {{ count($reviews) }} ulasan</span>
                    </a>
                </div>
                <h2 class="text-2xl sm:text-3xl font-black text-[var(--text)]">Kata Pelanggan Kami</h2>
                <p class="text-xs text-[var(--text-muted)] mt-1">Ulasan nyata dan foto dokumentasi langsung dari pelanggan Rental Tenda "Adzra Camping Equipment" Pacet Mojokerto.</p>
            </div>
            
            <!-- Controls & Direct Link -->
            <div class="flex items-center gap-3 self-start sm:self-auto">
                <a href="https://maps.app.goo.gl/iHFoPnoTwf9URnJJ7" target="_blank" rel="noopener noreferrer" class="hidden sm:inline-flex items-center gap-1.5 text-xs font-bold text-[var(--primary)] hover:underline">
                    <span>Lihat di Google Maps</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                </a>
                <div class="flex items-center gap-1.5" x-show="canSlide">
                    <button type="button" @click="prev(); restart()" aria-label="Ulasan sebelumnya" class="min-w-[44px] min-h-[44px] inline-flex items-center justify-center rounded-xl bg-[var(--surface)] border-2 border-[var(--border)] text-[var(--text)] hover:bg-[var(--surface-muted)] transition-all shadow-sm active:scale-95" title="Sebelumnya">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"></path></svg>
                    </button>
                    <button type="button" @click="next(); restart()" aria-label="Ulasan berikutnya" class="min-w-[44px] min-h-[44px] inline-flex items-center justify-center rounded-xl bg-[var(--surface)] border-2 border-[var(--border)] text-[var(--text)] hover:bg-[var(--surface-muted)] transition-all shadow-sm active:scale-95" title="Berikutnya">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path></svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Carousel Slider Track with Real Customer Photos & Direct Link Per Review -->
        {{-- Pointer event: satu kode untuk jari dan mouse. Klik setelah menggeser dibatalkan agar tautan tidak ikut terbuka. --}}
        <div class="overflow-hidden relative touch-pan-y select-none" :class="canSlide && 'cursor-grab active:cursor-grabbing'"
             @pointerdown="dragStart($event)"
             @pointermove="dragMove($event)"
             @pointerup="dragEnd($event)"
             @pointercancel="dragEnd($event)"
             @pointerleave="dragEnd($event)"
             @dragstart.prevent
             @click.capture="if (moved) { $event.preventDefault(); $event.stopPropagation(); moved = false }">
            <div
                class="flex transition-transform duration-500 ease-out gap-6 motion-reduce:transition-none"
                :style="trackStyle"
                :aria-live="playing ? 'off' : 'polite'"
            >
                @foreach($reviews as $rev)
                    <div role="group" aria-roledescription="slide" aria-label="Ulasan {{ $loop->iteration }} dari {{ count($reviews) }}"
                         :inert="{{ $loop->index }} < currentSlide || {{ $loop->index }} >= currentSlide + perPage"
                         class="shrink-0 w-full sm:w-[calc(50%-12px)] lg:w-[calc(33.333%-16px)] bg-[var(--surface)] p-5 sm:p-6 rounded-3xl border-2 border-[var(--border)] shadow-sm space-y-4 flex flex-col justify-between hover:border-[var(--primary)] transition-all group">
                        
                        <!-- Top Review Head -->
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-1 text-amber-500">
                                    @for($i = 0; $i < ($rev['rating'] ?? 5); $i++)
                                        <svg class="w-4 h-4 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                    @endfor
                                </div>
                                <span class="text-xs text-[var(--text-muted)] font-medium">{{ $rev['date'] ?? 'Google Review' }}</span>
                            </div>

                            <p class="text-xs sm:text-sm text-[var(--text)] leading-relaxed italic line-clamp-4">
                                "{{ $rev['text'] }}"
                            </p>

                            <!-- Foto Dokumentasi Review Nyata Pelanggan -->
                            @if(!empty($rev['photo']))
                                <div class="relative h-36 rounded-2xl overflow-hidden bg-slate-100 dark:bg-black/40 border border-[var(--border)] mt-2">
                                    <img src="{{ $rev['photo'] }}" alt="{{ $rev['name'] }} review photo" loading="lazy" referrerpolicy="no-referrer" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                                    <div class="absolute bottom-1.5 left-2 bg-black/60 backdrop-blur-sm text-white text-xs font-semibold py-0.5 px-2 rounded-md flex items-center gap-1">
                                        <svg class="w-3 h-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                        <span>Dokumentasi Google Maps</span>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <!-- Author Profile with Realistic Avatar Photo & Direct Map Review Link -->
                        <div class="pt-3 border-t border-[var(--border)] flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 overflow-hidden">
                                <img 
                                    src="{{ $rev['avatar'] ?: 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&w=150&q=80' }}" 
                                    alt="{{ $rev['name'] }}" 
                                    loading="lazy" 
                                    referrerpolicy="no-referrer"
                                    class="w-10 h-10 rounded-full object-cover border-2 border-[var(--border)] shadow-sm shrink-0"
                                >
                                <div class="overflow-hidden">
                                    <h4 class="font-bold text-xs text-[var(--text)] truncate">{{ $rev['name'] }}</h4>
                                    <span class="text-xs text-[var(--text-muted)] block truncate">{{ $rev['badge'] ?? 'Pelanggan Terverifikasi' }}</span>
                                </div>
                            </div>

                            <!-- Link ke Google Maps Ulasan Spesifik -->
                            <a href="{{ $rev['map_url'] ?? 'https://maps.app.goo.gl/iHFoPnoTwf9URnJJ7' }}" target="_blank" rel="noopener noreferrer" class="shrink-0 p-2 rounded-xl bg-[var(--surface-muted)] text-[var(--text-muted)] hover:text-[var(--primary)] hover:bg-[var(--tertiary)] border border-[var(--border)] transition-colors" title="Buka ulasan ini di Google Maps">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                            </a>
                        </div>

                    </div>
                @endforeach
            </div>
        </div>
    </section>
