{{--
    Hero beranda, gaya editorial (majalah petualangan).
    - Judul di atas latar halaman, bukan di atas foto gelap: terbaca di mode terang dan gelap.
    - Foto barang Adzra dipotong tegak; bagian bawahnya "terpotong" siluet pinus (motif identitas).
    - Warna olive utama hanya di tombol utama. Tidak ada animasi berulang.
    Teks, foto, dan tombol diubah owner di Pengaturan Toko.
--}}
@php

    $image = (string) \App\Models\Setting::get('hero_bg_image', \App\Support\HeroDefaults::IMAGE);

    // Foto Unsplash bisa diminta per lebar: HP tidak perlu mengunduh versi desktop.
    $srcset = null;
    if (str_contains($image, 'images.unsplash.com') && preg_match('/[?&]w=\d+/', $image)) {
        $srcset = collect([640, 960, 1280])
            ->map(fn ($w) => preg_replace('/([?&])w=\d+/', '${1}w='.$w, $image)." {$w}w")
            ->join(', ');
    }

    // Siluet hutan pinus: pohon berdempetan, lembah di antara pohon tetap tinggi
    // supaya terbaca sebagai barisan hutan, bukan gigi gergaji.
    $pines = [52, 70, 58, 84, 62, 76, 54, 92, 66, 58, 80, 60, 72, 50, 88, 64];
    $step = 600 / count($pines);
    $treeline = 'M0,120 L0,'.(120 - round($pines[0] * 0.45));
    foreach ($pines as $i => $h) {
        $x = $i * $step;
        $next = $pines[$i + 1] ?? $h;
        $treeline .= ' L'.round($x + $step * 0.5, 1).','.(120 - $h)
            .' L'.round($x + $step, 1).','.(120 - round(min($h, $next) * 0.45));
    }
    $treeline .= ' L600,120 Z';

    $mapsUrl = 'https://maps.app.goo.gl/iHFoPnoTwf9URnJJ7';
@endphp

<section class="pt-4 sm:pt-8" aria-labelledby="hero-title">
    <div class="grid lg:grid-cols-12 gap-8 lg:gap-10 items-end">

        <div class="lg:col-span-7 space-y-5 sm:space-y-7 lg:pb-10">
            <h1 id="hero-title" class="text-[2.1rem] leading-[1.06] sm:text-6xl lg:text-[4.75rem] lg:leading-[1.02] font-semibold tracking-[-0.02em] text-[var(--text)] text-balance">
                {{ \App\Models\Setting::get('hero_title', \App\Support\HeroDefaults::TITLE) }}
            </h1>

            <p class="max-w-xl text-base sm:text-lg leading-relaxed text-[var(--text-muted)] text-pretty">
                {{ \App\Models\Setting::get('hero_subtitle', \App\Support\HeroDefaults::SUBTITLE) }}
            </p>

            <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-x-7 gap-y-2">
                <a href="{{ \App\Models\Setting::get('hero_cta_primary_url', '/katalog?type=rental') }}"
                   class="inline-flex items-center justify-center gap-2.5 rounded-xl bg-[var(--primary)] px-6 py-3.5 text-base font-bold text-[var(--on-primary)] transition-colors hover:bg-[var(--primary-hover)] active:translate-y-px focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--focus-ring)]">
                    {{-- Ikon tenda: tombol ini menuju katalog sewa --}}
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3.5 20 12 4l8.5 16M2 20h20M12 4v16M9 20l3-6 3 6"/></svg>
                    <span>{{ \App\Models\Setting::get('hero_cta_primary_text', 'Sewa Alat Sekarang') }}</span>
                </a>
                <a href="{{ \App\Models\Setting::get('hero_cta_secondary_url', '/paket') }}"
                   class="self-center sm:self-auto py-3 text-base font-bold text-[var(--text)] underline decoration-2 underline-offset-[6px] decoration-[var(--border)] transition-colors hover:decoration-[var(--primary)] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[var(--focus-ring)] rounded-sm">
                    {{ \App\Models\Setting::get('hero_cta_secondary_text', 'Lihat Paket Bundle') }}
                </a>
            </div>

            {{-- Dua aturan yang paling sering ditanyakan sebelum memesan --}}
            <dl class="grid sm:grid-cols-2 gap-x-8 gap-y-3 max-w-xl border-t-2 border-[var(--text)] pt-4 text-sm">
                <div>
                    <dt class="text-[var(--text-muted)]">Bayar di muka</dt>
                    <dd class="font-bold text-[var(--text)]">Penuh, atau DP 50% untuk sewa</dd>
                </div>
                <div>
                    <dt class="text-[var(--text-muted)]">Ambil barang</dt>
                    <dd class="font-bold text-[var(--text)]">
                        Di toko, Pandanarum, Pacet.
                        <a href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer" class="inline-block py-3 -my-3 font-semibold text-[var(--primary)] underline underline-offset-2 hover:no-underline">Lihat peta</a>
                    </dd>
                </div>
            </dl>
        </div>

        <figure class="lg:col-span-5">
            <div class="relative overflow-hidden rounded-xl sm:rounded-b-none bg-[var(--surface-muted)]">
                <img
                    src="{{ $image }}"
                    @if ($srcset) srcset="{{ $srcset }}" sizes="(min-width: 1024px) 40vw, 100vw" @endif
                    width="1200"
                    height="1500"
                    alt="Perlengkapan camping sewaan Adzra Camping"
                    fetchpriority="high"
                    referrerpolicy="no-referrer"
                    class="block w-full aspect-[3/2] sm:aspect-[16/10] lg:aspect-[4/5] object-cover"
                >
                {{-- Bawah foto tertutup siluet pinus berwarna latar halaman; disembunyikan di HP karena terlalu sempit dan terlihat seperti gerigi --}}
                <svg class="hidden sm:block absolute inset-x-0 -bottom-px w-full h-[22%] text-[var(--bg)]" viewBox="0 0 600 120" preserveAspectRatio="none" fill="currentColor" aria-hidden="true">
                    <path d="{{ $treeline }}"/>
                </svg>
            </div>
        </figure>
    </div>
</section>
