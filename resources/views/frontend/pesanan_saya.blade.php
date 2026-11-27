@extends('layouts.app')

@section('title', 'Riwayat Pesanan Saya')

@section('content')
<div class="space-y-8 max-w-4xl mx-auto">

    <div class="border-b border-[var(--border)] pb-4">
        <h1 class="text-2xl sm:text-3xl font-black text-[var(--text)]">Pesanan Saya</h1>
        <p class="text-xs text-[var(--text-muted)] mt-1">
            Riwayat seluruh booking sewa dan pembelian alat camping Anda di Adzra Camping Equipment.
        </p>
    </div>

    @if($orders->isEmpty())
        <div class="text-center py-16 bg-white dark:bg-[#12261A] rounded-3xl border-2 border-[var(--border)] p-8 space-y-3 shadow-sm">
            <div class="w-16 h-16 rounded-full bg-[var(--surface-muted)] text-[var(--text-muted)] flex items-center justify-center mx-auto">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
            </div>
            <h3 class="text-base font-bold text-[var(--text)]">Anda Belum Memiliki Pesanan</h3>
            <p class="text-xs text-[var(--text-muted)]">Yuk jelajahi katalog alat dan paket sewa kami untuk petualangan seru Anda!</p>
            <div class="pt-2">
                <a href="{{ route('katalog', ['type' => 'rental']) }}" class="btn-primary py-2.5 px-6 rounded-xl text-xs font-bold inline-block">
                    Lihat Katalog Sewa
                </a>
            </div>
        </div>
    @else
        <div class="space-y-4">
            @foreach($orders as $order)
                <div class="bg-[var(--surface)] p-6 rounded-2xl border border-[var(--border)] shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:border-[var(--secondary)] transition-colors">
                    <div class="space-y-1.5">
                        <div class="flex items-center gap-2">
                            <span class="text-[10px] font-black uppercase tracking-wider bg-[var(--surface-muted)] py-0.5 px-2 rounded text-[var(--text-muted)]">
                                {{ $order->type === 'rental' ? 'Sewa' : 'Beli' }}
                            </span>
                            <span class="font-mono font-bold text-sm text-[var(--text)]">#{{ $order->order_no }}</span>
                            <span class="text-xs text-[var(--text-muted)]">• {{ $order->created_at->format('d/m/Y') }}</span>
                        </div>
                        <p class="text-xs font-semibold text-[var(--text)]">
                            {{ $order->orderItems->count() }} Item: {{ $order->orderItems->first()->item_name ?? '' }} 
                            @if($order->orderItems->count() > 1)
                                <span class="text-[var(--text-muted)] font-normal">(+{{ $order->orderItems->count() - 1 }} lainnya)</span>
                            @endif
                        </p>
                        @if($order->type === 'rental')
                            <p class="text-[11px] text-[var(--text-muted)]">
                                Tanggal: {{ $order->start_date?->format('d/m/Y') }} s/d {{ $order->end_date?->format('d/m/Y') }} ({{ $order->duration_days }} hari)
                            </p>
                        @endif
                    </div>

                    <div class="flex items-center justify-between sm:justify-end gap-6 pt-3 sm:pt-0 border-t sm:border-0 border-[var(--border)]">
                        <div class="text-left sm:text-right">
                            <span class="inline-block py-1 px-3 rounded-full text-[11px] font-bold bg-[var(--surface-muted)] text-[var(--text)] border border-[var(--border)] mb-1">
                                {{ $order->status_label }}
                            </span>
                            <p class="font-black text-sm text-[var(--primary)]">Rp {{ number_format($order->total, 0, ',', '.') }}</p>
                        </div>
                        <a href="{{ route('pesanan.detail', $order->order_no) }}" class="btn-secondary py-2 px-4 rounded-xl text-xs font-bold whitespace-nowrap">
                            Detail &amp; KTP →
                        </a>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="pt-4">
            {{ $orders->links() }}
        </div>
    @endif

</div>
@endsection
