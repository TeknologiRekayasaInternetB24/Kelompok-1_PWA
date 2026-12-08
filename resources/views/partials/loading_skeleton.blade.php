{{--
    Layar muat untuk semua halaman situs.
    - Saat halaman dibuka: muncul kalau pemuatan > 250 ms (CSS .is-booting), hilang begitu HTML siap.
    - Tanpa blur: konten di belakangnya tidak boleh terlihat buram.
    - Saat pindah halaman (klik link / kirim form): langsung muncul, lihat resources/js/app.js.
--}}
<div
    id="page-loading-skeleton"
    class="is-booting fixed inset-0 z-[60] bg-black/35 flex flex-col items-center justify-center p-4 transition-opacity duration-300 opacity-0 pointer-events-none select-none"
    role="status"
    aria-live="polite"
>
    {{-- Kartu solid di atas latar gelap: tetap kontras di mode terang maupun gelap --}}
    <div class="w-full max-w-[17rem] text-center space-y-5 rounded-3xl border-2 border-[var(--border)] bg-[var(--surface)] px-6 py-7 shadow-2xl shadow-black/40" id="loading-card">

        {{-- Tenda kecil yang sedang didirikan --}}
        <div class="relative w-36 h-32 mx-auto flex items-center justify-center" aria-hidden="true">
            <div class="absolute bottom-1 w-32 h-2.5 rounded-full bg-adzra-200 dark:bg-adzra-700 opacity-75"></div>

            <svg class="w-32 h-28 overflow-visible" viewBox="0 0 120 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path class="stroke-adzra-400 anim-tent-rope" d="M12 85L45 28" stroke-width="2.5" stroke-linecap="round"/>
                <path class="stroke-adzra-400 anim-tent-rope" d="M108 85L75 28" stroke-width="2.5" stroke-linecap="round"/>
                <path class="stroke-adzra-800 anim-tent-peg" d="M10 88L14 82" stroke-width="3" stroke-linecap="round"/>
                <path class="stroke-adzra-800 anim-tent-peg" d="M110 88L106 82" stroke-width="3" stroke-linecap="round"/>
                <g class="anim-tent-pitch">
                    <polygon class="fill-adzra-700 stroke-adzra-800" points="60,18 20,84 100,84" stroke-width="2" stroke-linejoin="round"/>
                    <polygon class="fill-adzra-800" points="60,18 60,84 100,84" opacity="0.45"/>
                    <polygon class="fill-adzra-900 stroke-adzra-500" points="60,34 38,84 82,84" stroke-width="1.5"/>
                    <polygon class="fill-adzra-950" points="60,34 60,84 82,84" opacity="0.6"/>
                    <path class="fill-adzra-400" d="M50 24C55 20 65 20 70 24L60 16Z"/>
                </g>
            </svg>
        </div>

        <div class="space-y-1">
            <p class="font-extrabold text-sm sm:text-base text-[var(--text)] tracking-tight">Menyiapkan halaman…</p>
            <p class="text-xs text-[var(--text-muted)]">Sebentar, tenda sedang didirikan.</p>
        </div>

        <div class="h-1.5 w-40 mx-auto rounded-full skeleton-shimmer" aria-hidden="true"></div>
    </div>
</div>
