<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sewa & Beli Alat Camping Terlengkap') — Adzra Camping Equipment</title>
    
    <!-- Script pencegah flash warna tema & cookie consent -->
    <script>
        (function() {
            try {
                const saved = localStorage.getItem('adzra-theme');
                const systemDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (saved === 'dark' || (!saved && systemDark)) {
                    document.documentElement.setAttribute('data-theme', 'dark');
                } else if (saved === 'light') {
                    document.documentElement.setAttribute('data-theme', 'light');
                }
            } catch (e) {}
        })();
    </script>

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <!-- Progressive Enhancement for Cross-Document Transitions (Modern Web Guidance) -->
    <link rel="expect" href="#main-content" blocking="render">
</head>
<body class="min-h-screen flex flex-col antialiased selection:bg-[#3E8A5E] selection:text-[#F7F4EA] pb-24 md:pb-0">

    <!-- Loading Skeleton Screen & 3D Mini Tent Pitching Animation -->
    @include('partials.loading_skeleton')

    <!-- Floating Modern Navbar (Warna Solid Bersih & Kontras Tinggi) -->
    <div class="sticky top-3 sm:top-5 z-40 max-w-7xl mx-auto w-full px-3 sm:px-6 lg:px-8 pointer-events-none mb-4 sm:mb-8">
        <header class="pointer-events-auto bg-white dark:bg-[#12261A] border-2 border-[var(--border)] shadow-xl shadow-black/10 rounded-2xl transition-all duration-200 px-4 sm:px-6">
            <div class="flex items-center justify-between h-14 sm:h-16">
                
                <!-- Brand / Logo -->
                <div class="flex items-center gap-3">
                    <a href="{{ route('home') }}" class="flex items-center gap-2.5 sm:gap-3 group">
                        <!-- Shield Outdoor Mountain Icon -->
                        <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-gradient-to-br from-[#12261A] to-[#255238] flex items-center justify-center text-[#F7F4EA] shadow-md border border-[var(--border)] group-hover:scale-105 transition-transform">
                            <svg class="w-5 h-5 sm:w-6 sm:h-6 text-[#93C4A8]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21h18M3 21l9-18 9 18M7.5 12l4.5-4.5 4.5 4.5"></path>
                            </svg>
                        </div>
                        <div>
                            <span class="block text-base sm:text-lg font-black tracking-tight text-[var(--text)] group-hover:text-[var(--primary)] transition-colors leading-none">ADZRA</span>
                            <span class="text-[9px] sm:text-[10px] font-bold uppercase tracking-wider text-[var(--text-muted)]">Camping Equipment</span>
                        </div>
                    </a>
                </div>

                <!-- Desktop Navigation Links (Tampil di Desktop/Tablet Lebar) -->
                <nav class="hidden md:flex items-center gap-6 text-sm font-semibold text-[var(--text)]">
                    <a href="{{ route('home') }}" class="py-1 transition-all hover:text-[var(--primary)] {{ request()->routeIs('home') ? 'text-[var(--primary)] font-extrabold border-b-2 border-[var(--primary)]' : '' }}">Beranda</a>
                    <a href="{{ route('katalog') }}" class="py-1 transition-all hover:text-[var(--primary)] {{ request()->routeIs('katalog*') ? 'text-[var(--primary)] font-extrabold border-b-2 border-[var(--primary)]' : '' }}">Katalog Alat</a>
                    <a href="{{ route('paket') }}" class="py-1 transition-all hover:text-[var(--primary)] {{ request()->routeIs('paket*') ? 'text-[var(--primary)] font-extrabold border-b-2 border-[var(--primary)]' : '' }}">Paket Bundle</a>
                    <a href="{{ route('cek-pesanan') }}" class="py-1 transition-all hover:text-[var(--primary)] {{ request()->routeIs('cek-pesanan*') ? 'text-[var(--primary)] font-extrabold border-b-2 border-[var(--primary)]' : '' }}">Lacak Pesanan</a>
                </nav>

                <!-- Actions: Theme Toggle, Cart, Auth -->
                <div class="flex items-center gap-2 sm:gap-3">
                    
                    <!-- Theme Selector Dropdown -->
                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open" type="button" class="p-2 rounded-xl bg-[var(--surface-muted)] text-[var(--text)] hover:bg-[var(--tertiary)] border border-[var(--border)] transition-colors" title="Ubah Tema Tampilan">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path>
                            </svg>
                        </button>
                        <div x-show="open" @click.away="open = false" x-cloak class="absolute right-0 mt-2 w-36 bg-white dark:bg-[#12261A] border-2 border-[var(--border)] rounded-2xl shadow-xl py-1.5 z-50 text-xs font-semibold text-[var(--text)]">
                            <button onclick="setAdzraTheme('light');" @click="open = false" class="w-full text-left px-3 py-2 hover:bg-[var(--surface-muted)] flex items-center gap-2">
                                <svg class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m8.66-8.66h-1M4.34 12.34h-1m14.14-5.66l-.7.7M6.22 17.78l-.7.7m12.02 0l-.7-.7M6.22 6.22l-.7-.7M12 7a5 5 0 100 10 5 5 0 000-10z"></path></svg>
                                <span>Mode Terang</span>
                            </button>
                            <button onclick="setAdzraTheme('dark');" @click="open = false" class="w-full text-left px-3 py-2 hover:bg-[var(--surface-muted)] flex items-center gap-2">
                                <svg class="w-4 h-4 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
                                <span>Mode Gelap</span>
                            </button>
                            <button onclick="setAdzraTheme('system');" @click="open = false" class="w-full text-left px-3 py-2 hover:bg-[var(--surface-muted)] flex items-center gap-2">
                                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                                <span>Ikuti Sistem</span>
                            </button>
                        </div>
                    </div>

                    <!-- Cart Link with Badge & Animation Ref -->
                    <a href="{{ route('cart') }}" id="navbar-cart-btn" class="relative p-2 rounded-xl bg-[var(--surface-muted)] text-[var(--text)] hover:bg-[var(--tertiary)] border border-[var(--border)] transition-all duration-200" title="Keranjang Belanja">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                        </svg>
                        @php
                            $cartRentalCount = count(session('cart_rental', []));
                            $cartSaleCount = count(session('cart_sale', []));
                            $totalCart = $cartRentalCount + $cartSaleCount;
                        @endphp
                        <span id="navbar-cart-badge" class="{{ $totalCart > 0 ? '' : 'hidden' }} absolute -top-1.5 -right-1.5 bg-[var(--secondary)] text-[var(--on-primary)] text-[10px] font-black rounded-full w-5 h-5 flex items-center justify-center shadow-md">
                            {{ $totalCart }}
                        </span>
                    </a>

                    <!-- User Account (Desktop & Mobile) -->
                    @auth
                        <div class="relative" x-data="{ userMenu: false }">
                            <button @click="userMenu = !userMenu" type="button" class="flex items-center gap-1.5 sm:gap-2 py-1.5 px-2.5 sm:px-3 rounded-xl bg-[var(--surface-muted)] border border-[var(--border)] text-xs sm:text-sm font-semibold text-[var(--text)] hover:bg-[var(--tertiary)] transition-colors">
                                <span class="w-6 h-6 rounded-full bg-[var(--primary)] text-[var(--on-primary)] flex items-center justify-center text-xs uppercase font-bold shrink-0">
                                    {{ substr(auth()->user()->name, 0, 1) }}
                                </span>
                                <span class="hidden sm:inline max-w-[90px] truncate">{{ auth()->user()->name }}</span>
                                <svg class="w-3.5 h-3.5 text-[var(--text-muted)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                            </button>
                            <div x-show="userMenu" @click.away="userMenu = false" x-cloak class="absolute right-0 mt-2 w-52 bg-white dark:bg-[#12261A] border-2 border-[var(--border)] rounded-2xl shadow-xl py-2 z-50 text-sm">
                                <div class="px-4 py-2 border-b border-[var(--border)]">
                                    <p class="font-bold text-[var(--text)] truncate">{{ auth()->user()->name }}</p>
                                    <p class="text-xs text-[var(--text-muted)] truncate">{{ auth()->user()->email ?? auth()->user()->phone }}</p>
                                </div>
                                @if(auth()->user()->hasAnyRole(['owner', 'admin']))
                                    <a href="/admin" class="flex items-center gap-2 px-4 py-2 text-[var(--text)] hover:bg-[var(--surface-muted)] font-semibold">
                                        <svg class="w-4 h-4 text-[var(--primary)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                                        <span>Panel Admin Toko</span>
                                    </a>
                                @endif
                                <a href="{{ route('pesanan-saya') }}" class="flex items-center gap-2 px-4 py-2 text-[var(--text)] hover:bg-[var(--surface-muted)]">
                                    <svg class="w-4 h-4 text-[var(--text-muted)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                                    <span>Pesanan Saya</span>
                                </a>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="w-full flex items-center gap-2 text-left px-4 py-2 text-red-600 hover:bg-[var(--surface-muted)] font-semibold">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                                        <span>Keluar</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @else
                        <a href="{{ route('login') }}" class="btn-primary text-xs font-bold py-2 px-3 sm:py-2.5 sm:px-4 rounded-xl inline-flex items-center gap-1 shadow-sm">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"></path></svg>
                            <span class="hidden sm:inline">Masuk</span>
                        </a>
                    @endauth

                </div>
            </div>
        </header>
    </div>

    <!-- Top-Right Fixed Floating Toast Notifications (Diberi Jarak Bernapas yang Pas dari Atas) -->
    <div id="toast-container" class="fixed top-8 sm:top-10 right-4 sm:right-8 z-50 flex flex-col gap-3 max-w-sm sm:max-w-md w-full pointer-events-none">
        @if(session('success'))
            <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-[-10px] scale-95" x-transition:enter-end="opacity-100 translate-y-0 scale-100" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95" class="pointer-events-auto bg-white dark:bg-[#12261A] p-4 rounded-2xl border-2 border-emerald-500 shadow-2xl flex items-start gap-3.5 text-xs sm:text-sm font-bold text-gray-900 dark:text-gray-100">
                <div class="p-2 rounded-xl bg-emerald-100 dark:bg-emerald-950 text-emerald-600 dark:text-emerald-300 shrink-0 mt-0.5">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                </div>
                <div class="flex-1 space-y-0.5">
                    <h5 class="text-xs uppercase tracking-wider font-extrabold text-emerald-600 dark:text-emerald-400">Pemberitahuan Sukses</h5>
                    <p class="font-semibold text-xs leading-relaxed text-[var(--text)]">{{ session('success') }}</p>
                </div>
                <button @click="show = false" type="button" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 p-1">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
        @endif

        @if(session('error'))
            <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 6000)" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-[-10px] scale-95" x-transition:enter-end="opacity-100 translate-y-0 scale-100" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95" class="pointer-events-auto bg-white dark:bg-[#12261A] p-4 rounded-2xl border-2 border-red-500 shadow-2xl flex items-start gap-3.5 text-xs sm:text-sm font-bold text-gray-900 dark:text-gray-100">
                <div class="p-2 rounded-xl bg-red-100 dark:bg-red-950 text-red-600 dark:text-red-300 shrink-0 mt-0.5">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                </div>
                <div class="flex-1 space-y-0.5">
                    <h5 class="text-xs uppercase tracking-wider font-extrabold text-red-600 dark:text-red-400">Peringatan</h5>
                    <p class="font-semibold text-xs leading-relaxed text-[var(--text)]">{{ session('error') }}</p>
                </div>
                <button @click="show = false" type="button" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 p-1">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
        @endif
    </div>

    <!-- Main Content Slot (Spasi Lega Sesuai Panduan Modern Web Design 1.0) -->
    <main id="main-content" class="flex-1 w-full max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 py-6 sm:py-10">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-white dark:bg-[#12261A] border-t-2 border-[var(--border)] text-[var(--text)] mt-16 transition-colors duration-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <!-- Col 1: Brand Info -->
                <div class="md:col-span-1 space-y-3">
                    <div class="flex items-center gap-3 mb-2">
                        <div class="w-8 h-8 rounded-lg bg-[var(--primary)] flex items-center justify-center text-[var(--on-primary)] shadow-sm">
                            <svg class="w-5 h-5 text-[#93C4A8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21h18M3 21l9-18 9 18M7.5 12l4.5-4.5 4.5 4.5"></path></svg>
                        </div>
                        <span class="font-extrabold text-lg tracking-tight">ADZRA CAMPING</span>
                    </div>
                    <p class="text-xs leading-relaxed text-[var(--text-muted)]">
                        Penyedia peralatan camping berkualitas untuk sewa dan jual di Mojokerto, Jawa Timur dengan peralatan standar keselamatan tinggi.
                    </p>
                    <p class="text-xs text-[var(--text-muted)] flex items-start gap-1.5">
                        <svg class="w-4 h-4 text-[var(--secondary)] shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                        <span>{{ \App\Models\Setting::get('store_address', 'Jl. Merbabu No. 12, Malang, Jawa Timur') }}</span>
                    </p>
                </div>

                <!-- Col 2: Navigasi Cepat -->
                <div>
                    <h4 class="text-xs font-bold uppercase tracking-wider text-[var(--text)] mb-3">Layanan Kami</h4>
                    <ul class="space-y-2 text-xs font-medium text-[var(--text-muted)]">
                        <li><a href="{{ route('katalog', ['type' => 'rental']) }}" class="hover:text-[var(--primary)] transition-colors">Sewa Alat Camping</a></li>
                        <li><a href="{{ route('paket') }}" class="hover:text-[var(--primary)] transition-colors">Paket Bundle Hemat</a></li>
                        <li><a href="{{ route('katalog', ['type' => 'sale']) }}" class="hover:text-[var(--primary)] transition-colors">Penjualan Aksesoris &amp; Gas</a></li>
                        <li><a href="{{ route('cek-pesanan') }}" class="hover:text-[var(--primary)] transition-colors">Lacak Status Booking</a></li>
                    </ul>
                </div>

                <!-- Col 3: Sosial Media (alamat diatur owner di Pengaturan Toko) -->
                @php
                    $socials = array_filter([
                        'Instagram' => \App\Models\Setting::get('social_instagram'),
                        'TikTok' => \App\Models\Setting::get('social_tiktok'),
                        'Facebook' => \App\Models\Setting::get('social_facebook'),
                        'WhatsApp' => 'https://wa.me/'.\App\Models\Setting::get('whatsapp_number', '6281234567890'),
                        'Google Maps' => 'https://maps.app.goo.gl/iHFoPnoTwf9URnJJ7',
                    ]);
                    $socialIcons = [
                        'Instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>',
                        'TikTok' => '<path d="M14 3v11.5a3.5 3.5 0 1 1-3.5-3.5"/><path d="M14 3c.4 2.6 2.2 4.4 5 4.6"/>',
                        'Facebook' => '<path d="M14 8h3V4h-3a4 4 0 0 0-4 4v3H7v4h3v6h4v-6h3l1-4h-4V8.5a.5.5 0 0 1 .5-.5Z"/>',
                        'WhatsApp' => '<path d="M4 20l1.3-3.9A8 8 0 1 1 8 18.7L4 20Z"/><path d="M9 9.5c0 3 2.5 5.5 5.5 5.5l1-1.5-2-1-1 .8a4 4 0 0 1-1.8-1.8l.8-1-1-2L9 9.5Z"/>',
                        'Google Maps' => '<path d="M12 21s-7-6.1-7-11.5A7 7 0 0 1 19 9.5C19 14.9 12 21 12 21Z"/><circle cx="12" cy="9.5" r="2.5"/>',
                    ];
                @endphp
                <div>
                    <h4 class="text-xs font-bold uppercase tracking-wider text-[var(--text)] mb-3">Ikuti Kami</h4>
                    <ul class="space-y-2.5 text-xs font-medium text-[var(--text-muted)]">
                        @foreach($socials as $name => $url)
                            <li>
                                <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="group inline-flex items-center gap-2.5 hover:text-[var(--primary)] transition-colors">
                                    <span class="w-8 h-8 rounded-lg border border-[var(--border)] bg-[var(--surface-muted)] flex items-center justify-center text-[var(--text)] group-hover:border-[var(--primary)] group-hover:text-[var(--primary)] transition-colors">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $socialIcons[$name] !!}</svg>
                                    </span>
                                    <span>{{ $name }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <!-- Col 4: Jam Operasional -->
                <div>
                    <h4 class="text-xs font-bold uppercase tracking-wider text-[var(--text)] mb-3">Jam Operasional</h4>
                    <p class="text-xs text-[var(--text-muted)] leading-relaxed mb-3">
                        Senin - Minggu: <strong>08.00 - 22.00 WIB</strong><br>
                        (Buka setiap hari termasuk hari libur nasional)
                    </p>
                    <div>
                        <a href="https://wa.me/{{ \App\Models\Setting::get('whatsapp_number', '6281234567890') }}" target="_blank" rel="noopener noreferrer" class="btn-primary text-xs font-bold py-2.5 px-4 rounded-xl inline-flex items-center gap-2 shadow-sm">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.711 2.598 2.669-.699c.96.523 1.834.79 2.791.79h.001c3.181 0 5.767-2.586 5.768-5.766 0-3.18-2.586-5.766-5.769-5.766zm9.969 5.766c0 5.514-4.486 10-10 10-1.748 0-3.392-.451-4.835-1.242l-5.165 1.304 1.353-4.945c-.886-1.503-1.353-3.238-1.353-5.117 0-5.514 4.486-10 10-10s10 4.486 10 10z"/></svg>
                            <span>Chat WhatsApp Toko</span>
                        </a>
                    </div>
                </div>
            </div>

            <div class="mt-8 pt-8 border-t border-[var(--border)] flex flex-col sm:flex-row items-center justify-between text-xs text-[var(--text-muted)]">
                <p>© {{ date('Y') }} Adzra Camping Equipment. Seluruh hak cipta dilindungi.</p>
                <p class="mt-2 sm:mt-0 font-medium">Pusat Peralatan Camping &amp; Petualangan Alam Bebas</p>
            </div>
        </div>
    </footer>

    <!-- MOBILE BOTTOM APP DOCK BAR (ERGONOMIS UNTUK SMARTPHONE) -->
    <div class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 dark:bg-[#12261A]/95 backdrop-blur-lg border-t-2 border-[var(--border)] px-4 py-2 flex items-center justify-around shadow-2xl">
        <a href="{{ route('home') }}" class="flex flex-col items-center gap-1 text-[10px] font-bold {{ request()->routeIs('home') ? 'text-[var(--primary)]' : 'text-[var(--text-muted)]' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
            <span>Beranda</span>
        </a>
        <a href="{{ route('katalog') }}" class="flex flex-col items-center gap-1 text-[10px] font-bold {{ request()->routeIs('katalog*') ? 'text-[var(--primary)]' : 'text-[var(--text-muted)]' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21h18M3 21l9-18 9 18M7.5 12l4.5-4.5 4.5 4.5"></path></svg>
            <span>Katalog</span>
        </a>
        <a href="{{ route('paket') }}" class="flex flex-col items-center gap-1 text-[10px] font-bold {{ request()->routeIs('paket*') ? 'text-[var(--primary)]' : 'text-[var(--text-muted)]' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
            <span>Paket</span>
        </a>
        <a href="{{ route('cart') }}" class="flex flex-col items-center gap-1 text-[10px] font-bold relative {{ request()->routeIs('cart') ? 'text-[var(--primary)]' : 'text-[var(--text-muted)]' }}">
            <div class="relative">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                @if($totalCart > 0)
                    <span class="absolute -top-1 -right-2 bg-[var(--secondary)] text-white text-[9px] font-black rounded-full w-4 h-4 flex items-center justify-center">
                        {{ $totalCart }}
                    </span>
                @endif
            </div>
            <span>Keranjang</span>
        </a>
        <a href="{{ route('cek-pesanan') }}" class="flex flex-col items-center gap-1 text-[10px] font-bold {{ request()->routeIs('cek-pesanan*') ? 'text-[var(--primary)]' : 'text-[var(--text-muted)]' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
            <span>Lacak</span>
        </a>
    </div>

    <!-- Trusted Cookie Consent Banner (Persistent State) -->
    <div id="cookie-consent-banner" class="hidden fixed bottom-20 md:bottom-6 left-3 right-3 md:left-8 md:right-auto md:max-w-md z-50 bg-white dark:bg-[#12261A] p-5 sm:p-6 rounded-3xl border-2 border-[var(--border)] shadow-2xl space-y-4 animate-fade-in text-gray-900 dark:text-gray-100">
        <div class="flex items-start gap-3.5">
            <div class="p-2.5 rounded-2xl bg-[#E3EFE7] dark:bg-[#1B3D29] text-[var(--primary)] shrink-0">
                <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
            </div>
            <div class="space-y-1">
                <h4 class="font-extrabold text-xs sm:text-sm text-gray-900 dark:text-white">Pemberitahuan &amp; Persetujuan Cookies</h4>
                <p class="text-[11px] sm:text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                    Kami menggunakan cookie kepatuhan anonim sesuai regulasi privasi standar (UU PDP) untuk memantau performa trafik rujukan situs dan meningkatkan pengalaman reservasi Anda tanpa menyimpan data pribadi sensitif.
                </p>
            </div>
        </div>
        <div class="flex items-center justify-end gap-3 pt-2 border-t border-gray-100 dark:border-gray-800">
            <button onclick="declineCookies()" type="button" class="py-1.5 px-3.5 rounded-xl text-xs font-bold text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors">
                Tolak
            </button>
            <button onclick="acceptCookies()" type="button" class="btn-primary text-xs font-bold py-2 px-4 rounded-xl shadow-md transition-transform hover:scale-105">
                Saya Setuju
            </button>
        </div>
    </div>

    <!-- Script to check cookie consent state immediately to avoid reappearing -->
    <script>
        (function() {
            try {
                const consent = localStorage.getItem('adzra_cookie_consent') || (document.cookie.match(/adzra_cookie_consent=([^;]+)/) || [])[1];
                if (!consent) {
                    const banner = document.getElementById('cookie-consent-banner');
                    if (banner) banner.classList.remove('hidden');
                }
            } catch (e) {}
        })();
    </script>

    @livewireScripts
</body>
</html>
