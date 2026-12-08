@extends('layouts.app')

@section('title', 'Dashboard Saya')
@section('noindex', true)

@php
    $rp = fn ($v) => 'Rp '.number_format($v, 0, ',', '.');
    $cartCount = count($cartLines['rental']) + count($cartLines['sale']);
    $tgl = fn ($d) => $d?->locale('id')->isoFormat('ddd, D MMM Y');

    // Tahapan untuk progres di kartu pesanan
    $steps = [
        'rental' => ['menunggu_verifikasi' => 'Verifikasi bayar', 'dibooking' => 'Ambil di toko', 'sedang_disewa' => 'Sedang disewa', 'selesai' => 'Selesai'],
        'sale' => ['menunggu_verifikasi' => 'Verifikasi bayar', 'dibayar' => 'Siap diambil', 'selesai' => 'Selesai'],
    ];
@endphp

@section('content')
<div class="max-w-5xl mx-auto space-y-8">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-b border-[var(--border)] pb-5">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-[var(--secondary)]">Dashboard Saya</p>
            <h1 class="text-2xl sm:text-3xl text-[var(--text)] mt-1">Halo, {{ auth()->user()->name }}</h1>
            <p class="text-sm text-[var(--text-muted)] mt-1">Semua pesanan Anda ada di sini: yang masih di keranjang, yang sedang berjalan, dan riwayatnya.</p>
        </div>
        <a href="{{ route('panduan') }}" class="btn-secondary py-2.5 px-4 rounded-xl text-xs font-bold inline-flex items-center gap-2 self-start sm:self-auto">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
            Panduan &amp; Aturan
        </a>
    </div>

    {{-- Ringkasan --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        @foreach ([
            ['Di keranjang', $cartCount, 'barang belum checkout'],
            ['Sedang berjalan', $activeOrders->count(), 'pesanan aktif'],
            ['Perlu KTP', $needsKtp->count(), 'unggah saat di toko'],
            ['Riwayat', $history->total(), 'pesanan selesai/batal'],
        ] as [$label, $value, $hint])
            <div class="bg-[var(--surface)] rounded-2xl border-2 border-[var(--border)] p-4">
                <p class="text-xs font-bold text-[var(--text-muted)]">{{ $label }}</p>
                <p class="text-2xl font-black text-[var(--text)] mt-1 tabular-nums">{{ $value }}</p>
                <p class="text-xs text-[var(--text-muted)]">{{ $hint }}</p>
            </div>
        @endforeach
    </div>

    {{-- Perlu tindakan: unggah KTP saat pengambilan --}}
    @foreach ($needsKtp as $order)
        <section id="ktp-{{ $order->order_no }}" class="bg-[var(--surface)] rounded-3xl border-2 border-[var(--primary)] p-5 sm:p-6 space-y-4 scroll-mt-28">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-[var(--secondary)]">Perlu tindakan · saat di toko</span>
                    <h2 class="text-lg text-[var(--text)] mt-0.5">Unggah foto KTP untuk #{{ $order->order_no }}</h2>
                    <p class="text-xs text-[var(--text-muted)] mt-1">
                        Sewa {{ $tgl($order->start_date) }} – {{ $tgl($order->end_date) }}.
                        Foto KTP asli Anda, lalu tunjukkan KTP-nya ke kasir untuk dicocokkan.
                        @if ($order->due_at_store > 0)
                            Siapkan juga sisa pembayaran <strong class="text-[var(--text)]">{{ $rp($order->due_at_store) }}</strong>.
                        @endif
                    </p>
                </div>
                @if ($order->identityDocument)
                    <span class="shrink-0 self-start py-1 px-3 rounded-full text-xs font-bold border {{ $order->identityDocument->status === 'ditolak' ? 'bg-red-100 text-red-800 border-red-300 dark:bg-red-950/60 dark:text-red-200 dark:border-red-800' : 'bg-amber-100 text-amber-900 border-amber-300 dark:bg-amber-950/60 dark:text-amber-200 dark:border-amber-800' }}">
                        KTP: {{ $order->identityDocument->status_label }}
                    </span>
                @endif
            </div>

            <form method="POST" action="{{ route('order.upload-ktp', $order->order_no) }}" enctype="multipart/form-data" class="flex flex-col sm:flex-row gap-3 sm:items-center">
                @csrf
                <input type="hidden" name="ktp_for" value="{{ $order->order_no }}">
                <label class="sr-only" for="ktp-input-{{ $order->order_no }}">Foto KTP</label>
                <input id="ktp-input-{{ $order->order_no }}" type="file" name="ktp" accept=".jpg,.jpeg,.png" capture="environment" required
                       class="block w-full text-xs text-[var(--text)] file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:font-bold file:bg-[var(--primary)] file:text-[var(--on-primary)] border border-[var(--border)] rounded-xl bg-[var(--bg)] p-1">
                <button type="submit" class="btn-primary py-2.5 px-5 rounded-xl text-xs font-bold whitespace-nowrap">
                    {{ $order->identityDocument ? 'Unggah ulang' : 'Unggah KTP' }}
                </button>
            </form>
            <p class="text-xs text-[var(--text-muted)]">JPG atau PNG, maksimal 3 MB. Disimpan terenkripsi dan dihapus otomatis setelah sewa selesai.</p>
            @if (old('ktp_for') === $order->order_no)
                @error('ktp')
                    <p class="text-xs font-bold text-red-600">{{ $message }}</p>
                @enderror
            @endif
        </section>
    @endforeach

    {{-- Tab --}}
    <nav class="flex gap-2 border-b border-[var(--border)]" aria-label="Bagian dashboard">
        @foreach (['berlangsung' => 'Sedang berlangsung', 'riwayat' => 'Riwayat'] as $key => $label)
            <a href="{{ route('dashboard', ['tab' => $key]) }}"
               @if ($tab === $key) aria-current="page" @endif
               class="px-4 py-2.5 text-sm font-bold -mb-px border-b-2 {{ $tab === $key ? 'border-[var(--primary)] text-[var(--primary)]' : 'border-transparent text-[var(--text-muted)] hover:text-[var(--text)]' }}">
                {{ $label }}
            </a>
        @endforeach
    </nav>

    @if ($tab === 'berlangsung')

        {{-- Keranjang --}}
        <section class="space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-lg text-[var(--text)]">Di keranjang <span class="text-sm font-sans font-semibold text-[var(--text-muted)]">(belum checkout)</span></h2>
                @if ($cartCount > 0)
                    <a href="{{ route('cart') }}" class="text-xs font-bold text-[var(--primary)] hover:underline">Buka keranjang →</a>
                @endif
            </div>

            @if ($cartCount === 0)
                <p class="text-sm text-[var(--text-muted)] bg-[var(--surface)] border border-dashed border-[var(--border)] rounded-2xl p-5">
                    Keranjang kosong. <a href="{{ route('katalog') }}" class="font-bold text-[var(--primary)] hover:underline">Lihat katalog</a>
                </p>
            @else
                <div class="grid sm:grid-cols-2 gap-3">
                    @foreach (['rental' => 'Sewa', 'sale' => 'Beli'] as $type => $typeLabel)
                        @continue(empty($cartLines[$type]))
                        <div class="bg-[var(--surface)] rounded-2xl border border-[var(--border)] p-4 space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-black uppercase tracking-wider bg-[var(--surface-muted)] py-0.5 px-2 rounded text-[var(--text-muted)]">{{ $typeLabel }}</span>
                                <span class="text-sm font-black text-[var(--text)]">{{ $rp($cartTotals[$type]) }}</span>
                            </div>
                            <ul class="text-xs space-y-1.5">
                                @foreach ($cartLines[$type] as $line)
                                    <li class="flex justify-between gap-3">
                                        <span class="text-[var(--text)] font-semibold">{{ $line['name'] }} × {{ $line['qty'] }}</span>
                                        @if (! empty($line['start_date']))
                                            <span class="text-[var(--text-muted)] whitespace-nowrap">{{ $line['duration'] ?? 1 }} hari</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                            <a href="{{ route('cart') }}" class="btn-primary block text-center py-2 rounded-xl text-xs font-bold">Lanjut checkout {{ strtolower($typeLabel) }}</a>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Pesanan berjalan --}}
        <section class="space-y-3">
            <h2 class="text-lg text-[var(--text)]">Sudah checkout</h2>

            @forelse ($activeOrders as $order)
                @php
                    $flow = $steps[$order->type];
                    $current = array_search($order->status, array_keys($flow), true);
                @endphp
                <article class="bg-[var(--surface)] rounded-2xl border border-[var(--border)] p-5 space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-black uppercase tracking-wider bg-[var(--surface-muted)] py-0.5 px-2 rounded text-[var(--text-muted)]">{{ $order->type === 'rental' ? 'Sewa' : 'Beli' }}</span>
                                <span class="font-mono font-bold text-sm text-[var(--text)]">#{{ $order->order_no }}</span>
                            </div>
                            <p class="text-xs text-[var(--text)] font-semibold">
                                {{ $order->orderItems->pluck('item_name')->take(2)->join(', ') }}
                                @if ($order->orderItems->count() > 2)
                                    <span class="text-[var(--text-muted)] font-normal">+{{ $order->orderItems->count() - 2 }} lainnya</span>
                                @endif
                            </p>
                            @if ($order->type === 'rental')
                                <p class="text-xs text-[var(--text-muted)]">{{ $tgl($order->start_date) }} – {{ $tgl($order->end_date) }} ({{ $order->duration_days }} hari)</p>
                            @endif
                        </div>
                        <span class="py-1 px-3 rounded-full text-xs font-bold bg-[var(--surface-muted)] text-[var(--text)] border border-[var(--border)]">{{ $order->status_label }}</span>
                    </div>

                    {{-- Progres --}}
                    <ol class="grid gap-1" style="grid-template-columns: repeat({{ count($flow) }}, minmax(0, 1fr))">
                        @foreach (array_values($flow) as $i => $stepLabel)
                            <li class="space-y-1">
                                <div class="h-1.5 rounded-full {{ $i <= $current ? 'bg-[var(--primary)]' : 'bg-[var(--surface-muted)]' }}"></div>
                                <p class="text-xs font-bold {{ $i === $current ? 'text-[var(--primary)]' : 'text-[var(--text-muted)]' }}">{{ $stepLabel }}</p>
                            </li>
                        @endforeach
                    </ol>

                    <div class="grid sm:grid-cols-2 gap-4 items-start">
                        @include('frontend.partials.payment_breakdown', ['order' => $order])

                        <div class="text-xs rounded-xl bg-[var(--surface-muted)] p-3 text-[var(--text)] leading-relaxed">
                            <p class="font-bold mb-0.5">Langkah berikutnya</p>
                            @switch($order->status)
                                @case('menunggu_verifikasi')
                                    Admin sedang mengecek bukti bayar.
                                    @if ($order->expires_at)
                                        Pesanan batal otomatis bila belum diverifikasi sampai {{ $order->expires_at->locale('id')->isoFormat('D MMM, HH:mm') }} WIB; hubungi admin lewat WhatsApp bila perlu.
                                    @endif
                                    @break
                                @case('dibooking')
                                    Datang ke toko pada {{ $tgl($order->start_date) }}. Bawa KTP asli, unggah fotonya di dashboard ini, dan
                                    {{ $order->due_at_store > 0 ? 'bayar sisa '.$rp($order->due_at_store).' sebelum barang dibawa.' : 'barang bisa langsung dibawa setelah KTP dicek.' }}
                                    @break
                                @case('dibayar')
                                    Pembayaran diterima. Barang siap diambil di toko.
                                    @break
                                @case('sedang_disewa')
                                    Kembalikan barang paling lambat {{ $tgl($order->end_date) }}. Keterlambatan dikenai denda tarif sewa harian × jumlah hari terlambat.
                                    @break
                            @endswitch
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2 pt-1">
                        <a href="{{ route('pesanan.detail', $order->order_no) }}" class="btn-secondary py-2 px-4 rounded-xl text-xs font-bold">Detail pesanan</a>
                        @if ($order->acceptsKtpUpload())
                            <a href="#ktp-{{ $order->order_no }}" class="btn-primary py-2 px-4 rounded-xl text-xs font-bold">Unggah KTP</a>
                        @endif
                        <a href="{{ route('order.nota', $order->order_no) }}" target="_blank" rel="noopener" class="btn-ghost py-2 px-4 rounded-xl text-xs font-bold">Nota (PDF)</a>
                    </div>
                </article>
            @empty
                <p class="text-sm text-[var(--text-muted)] bg-[var(--surface)] border border-dashed border-[var(--border)] rounded-2xl p-5">
                    Belum ada pesanan yang berjalan.
                </p>
            @endforelse
        </section>

    @else

        {{-- Riwayat --}}
        <section class="space-y-3">
            @forelse ($history as $order)
                <article class="bg-[var(--surface)] rounded-2xl border border-[var(--border)] p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-black uppercase tracking-wider bg-[var(--surface-muted)] py-0.5 px-2 rounded text-[var(--text-muted)]">{{ $order->type === 'rental' ? 'Sewa' : 'Beli' }}</span>
                            <span class="font-mono font-bold text-sm text-[var(--text)]">#{{ $order->order_no }}</span>
                            <span class="text-xs text-[var(--text-muted)]">{{ $order->created_at->locale('id')->isoFormat('D MMM Y') }}</span>
                        </div>
                        <p class="text-xs text-[var(--text)]">{{ $order->orderItems->pluck('item_name')->take(3)->join(', ') }}</p>
                        @if ($order->status_note && $order->status !== 'selesai')
                            <p class="text-xs text-[var(--text-muted)]">Catatan: {{ $order->status_note }}</p>
                        @endif
                    </div>
                    <div class="flex items-center justify-between sm:justify-end gap-4">
                        <div class="text-left sm:text-right">
                            <span class="inline-block py-0.5 px-2.5 rounded-full text-xs font-bold bg-[var(--surface-muted)] text-[var(--text)] border border-[var(--border)]">{{ $order->status_label }}</span>
                            <p class="font-black text-sm text-[var(--text)] mt-1">{{ $rp($order->total) }}</p>
                        </div>
                        <a href="{{ route('pesanan.detail', $order->order_no) }}" class="btn-secondary py-2 px-3 rounded-xl text-xs font-bold whitespace-nowrap">Detail</a>
                    </div>
                </article>
            @empty
                <p class="text-sm text-[var(--text-muted)] bg-[var(--surface)] border border-dashed border-[var(--border)] rounded-2xl p-5">
                    Belum ada riwayat pesanan.
                </p>
            @endforelse

            <div class="pt-2">{{ $history->links() }}</div>
        </section>

    @endif
</div>
@endsection
