{{--
    Hero beranda: suasana malam di perkemahan.
    Foto, badge, judul, subjudul, dan tombol tetap bisa diubah owner di Pengaturan Toko.
    Satu titik perhatian: cahaya api unggun hangat di kiri bawah, di depan siluet pinus.
--}}
@php
    $pines = [38, 64, 46, 82, 54, 70, 42, 90, 58, 48, 76, 52, 66, 40, 86, 60, 44, 72, 56, 80, 50, 68, 46, 84, 62, 42, 74, 54, 88, 48, 70, 58, 44, 78, 52, 66, 40, 82, 60, 50];
    $step = 1440 / count($pines);
    $treeline = 'M0,160';
    foreach ($pines as $i => $h) {
        $x = $i * $step;
        $treeline .= ' L'.round($x + $step * 0.5, 1).','.(160 - $h).' L'.round($x + $step, 1).','.(150 - ($i % 3) * 4);
    }
    $treeline .= ' L1440,160 Z';
@endphp

<section class="hero-camp relative isolate overflow-hidden rounded-[2rem] sm:rounded-[2.5rem] min-h-[82vh] sm:min-h-[88vh] flex flex-col justify-end border-2 border-[var(--border)] shadow-2xl bg-[#0A140E]">

    <img
        src="{{ \App\Models\Setting::get('hero_bg_image', \App\Support\HeroDefaults::IMAGE) }}"
        alt=""
        fetchpriority="high"
        referrerpolicy="no-referrer"
        class="absolute inset-0 -z-20 w-full h-full object-cover object-center"
    >

    {{-- Malam turun: gelap di sisi teks, foto tetap terlihat di kanan --}}
    <div class="absolute inset-0 -z-10 bg-gradient-to-r from-[#07100B]/95 via-[#07100B]/70 to-[#07100B]/10"></div>
    <div class="absolute inset-0 -z-10 bg-gradient-to-t from-[#07100B] via-[#07100B]/30 to-transparent"></div>

    {{-- Cahaya api unggun --}}
    <div class="hero-campfire-glow absolute -z-10 -left-24 bottom-[-6rem] w-[34rem] h-[34rem] rounded-full pointer-events-none" aria-hidden="true"></div>

    {{-- Siluet hutan pinus --}}
    <svg class="absolute inset-x-0 bottom-0 -z-10 w-full h-24 sm:h-32 text-[#07100B]" viewBox="0 0 1440 160" preserveAspectRatio="none" fill="currentColor" aria-hidden="true">
        <path d="{{ $treeline }}"/>
    </svg>

    <div class="relative px-6 pt-24 pb-8 sm:px-12 sm:pb-12 lg:px-20 lg:pb-16 max-w-3xl space-y-6 text-[#F7F4EA]">
        <p class="inline-flex items-center gap-2 rounded-full border border-amber-200/25 bg-amber-950/40 px-3.5 py-1.5 text-xs sm:text-sm font-semibold text-amber-200 backdrop-blur-sm">
            {{-- Ikon api unggun --}}
            <svg class="w-4 h-4 text-amber-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 3c1.5 2.5 4 4.2 4 7.5A4 4 0 0 1 8 10.5c0-1.4.6-2.4 1.4-3.3.2 1.3 1 2.1 1.9 2.3C11.1 7.6 11.3 5.3 12 3Z"/>
                <path d="M4 21l16-4M20 21L4 17"/>
            </svg>
            <span>{{ \App\Models\Setting::get('hero_badge', \App\Support\HeroDefaults::BADGE) }}</span>
        </p>

        <h1 class="text-[2.25rem] leading-[1.08] sm:text-6xl lg:text-7xl font-extrabold tracking-[-0.025em] text-balance drop-shadow-[0_2px_12px_rgba(0,0,0,0.45)]">
            {{ \App\Models\Setting::get('hero_title', \App\Support\HeroDefaults::TITLE) }}
        </h1>

        <p class="max-w-xl text-sm sm:text-lg leading-relaxed text-[#D8E6DC] text-pretty">
            {{ \App\Models\Setting::get('hero_subtitle', \App\Support\HeroDefaults::SUBTITLE) }}
        </p>

        <div class="flex flex-wrap items-center gap-3 pt-2">
            <a href="{{ \App\Models\Setting::get('hero_cta_primary_url', '/katalog?type=rental') }}" class="btn-primary inline-flex items-center gap-2.5 rounded-2xl px-7 py-3.5 text-sm sm:text-base font-bold shadow-xl">
                {{-- Ikon tenda --}}
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3.5 20 12 4l8.5 16M2 20h20M12 4v16M9 20l3-6 3 6"/></svg>
                <span>{{ \App\Models\Setting::get('hero_cta_primary_text', 'Sewa Alat Sekarang') }}</span>
            </a>
            <a href="{{ \App\Models\Setting::get('hero_cta_secondary_url', '/paket') }}" class="inline-flex items-center gap-2.5 rounded-2xl border border-white/25 bg-white/10 px-7 py-3.5 text-sm sm:text-base font-bold text-[#F7F4EA] backdrop-blur-sm transition-colors hover:bg-white/20">
                {{-- Ikon carrier/ransel --}}
                <svg class="w-5 h-5 text-amber-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 6V5a4 4 0 0 1 8 0v1M6 10a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v9a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2v-9ZM9 14h6M10 21v-4h4v4"/></svg>
                <span>{{ \App\Models\Setting::get('hero_cta_secondary_text', 'Lihat Paket Bundle') }}</span>
            </a>
        </div>

        {{-- Info praktis sebelum berangkat --}}
        <ul class="flex flex-wrap gap-x-6 gap-y-2 pt-4 text-xs sm:text-sm text-[#C2DDCD]">
            <li class="inline-flex items-center gap-2">
                <svg class="w-4 h-4 text-amber-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                <span>Buka setiap hari, 08.00–22.00 WIB</span>
            </li>
            <li class="inline-flex items-center gap-2">
                <svg class="w-4 h-4 text-amber-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-6.1-7-11.5A7 7 0 0 1 19 9.5C19 14.9 12 21 12 21Z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
                <a href="https://maps.app.goo.gl/iHFoPnoTwf9URnJJ7" target="_blank" rel="noopener noreferrer" class="underline decoration-white/30 underline-offset-4 hover:text-white">Lihat lokasi toko</a>
            </li>
            <li class="inline-flex items-center gap-2">
                <svg class="w-4 h-4 text-amber-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l4 4L19 6"/></svg>
                <span>Pesan online, ambil di toko</span>
            </li>
        </ul>
    </div>
</section>
